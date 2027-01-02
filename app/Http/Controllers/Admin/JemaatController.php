<?php

namespace App\Http\Controllers\Admin;

use App\Support\Akses;
use App\Support\PetaWilayah;
use App\Support\Wilayah;
use App\Http\Controllers\Controller;
use App\Models\Jemaat;
use App\Models\Klasis;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\JemaatExport;
use App\Imports\JemaatImport;
use Maatwebsite\Excel\Validators\ValidationException;
use Maatwebsite\Excel\Concerns\FromCollection;
use Barryvdh\DomPDF\Facade\Pdf;

class JemaatController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth']);
        $this->middleware(Akses::role('jemaat_lihat'))->only(['index', 'show', 'cetakPdf']);
        $this->middleware(Akses::role('jemaat_tambah'))->only(['create', 'store']);
        $this->middleware(Akses::role('jemaat_ubah'))->only(['edit', 'update']);
        $this->middleware(Akses::role('jemaat_hapus'))->only(['destroy']);
    }

    public function index(Request $request)
    {
        // 1. MULAI TANPA WITHCOUNT DULU (Agar tidak terjadi konflik SQL Agregat)
        $query = Jemaat::with('klasis'); 
        
        $user = Auth::user();

        Wilayah::scopeKolom($query, 'id', 'klasis_id');

        if ($request->filled('klasis_id')) {
            $query->where('klasis_id', $request->klasis_id);
        }

        // 2. HITUNG STATISTIK (Saat query masih murni, belum disuntik withCount)
        $statsQuery = clone $query;
        $stats = $statsQuery->reorder()->selectRaw('
            count(*) as total,
            sum(case when status_jemaat = "Mandiri" then 1 else 0 end) as total_mandiri,
            sum(case when status_jemaat = "Bakal Jemaat" then 1 else 0 end) as total_bakal,
            sum(case when status_jemaat = "Pos Pelayanan" then 1 else 0 end) as total_pos
        ')->first();

        // Total jiwa resmi: per jemaat data anggota, atau isian manual bila data anggota belum ada
        // (aturan yang sama dengan beranda dan Laporan Jiwa, lihat App\Support\Hitungan).
        $stats->total_jiwa = \App\Support\Hitungan::totalJemaat($query)->jiwa;

        // 3. SETELAH STATS SELESAI, BARU TAMBAHKAN WITHCOUNT UNTUK TABEL
        $query->withCount([
            'anggotaJemaat as real_jiwa' => fn ($q) => $q->dihitung(),
            'anggotaJemaat as real_kk' => function($q) {
                $q->dihitung()->where('status_dalam_keluarga', 'Kepala Keluarga');
            }
        ]);

         if ($request->filled('search')) {
             $searchTerm = '%' . $request->search . '%';
             $query->where(function($q) use ($searchTerm) {
                 $q->where('nama_jemaat', 'like', $searchTerm)
                   ->orWhere('kode_jemaat', 'like', $searchTerm);
             });
         }

        // 4. Lakukan Pagination
        $jemaatData = $query->latest()->paginate(15)->appends($request->query());

        // Angka resmi per baris (aturan yang sama dengan Laporan Jiwa).
        $hitungHalaman = \App\Support\Hitungan::perJemaat($jemaatData->pluck('id')->all());
        $jemaatData->getCollection()->each(function ($j) use ($hitungHalaman) {
            $r = \App\Support\Hitungan::resmi($j, $hitungHalaman->get($j->id) ?? \App\Support\Hitungan::kosong());
            $j->jiwa_resmi = $r->jiwa;
            $j->kk_resmi = $r->kk;
        });

        $klasisFilterOptions = in_array(Wilayah::level(), ['sinode', 'klasis'], true)
            ? Wilayah::daftarKlasis()->pluck('nama_klasis', 'id')
            : collect();

        return view('admin.jemaat.index', compact('jemaatData', 'klasisFilterOptions', 'request', 'stats'));
    }

    public function create()
    {
        $klasisOptionsQuery = Klasis::orderBy('nama_klasis');
        $user = Auth::user();

        if (! Wilayah::isSinode()) {
            if (Wilayah::level() !== 'klasis') {
                return redirect()->route('admin.dashboard')->with('error', 'Akun Anda tidak terhubung ke Klasis manapun.');
            }
            $klasisOptionsQuery->whereKey(Wilayah::klasisId());
        }

        $klasisOptions = $klasisOptionsQuery->pluck('nama_klasis', 'id');
        return view('admin.jemaat.create', compact('klasisOptions'));
    }

    public function store(Request $request)
    {
        $validatedData = $request->validate([
            'nama_jemaat' => 'required|string|max:255',
            'kode_jemaat' => 'nullable|string|max:50|unique:jemaat,kode_jemaat',
            'tanggal_berdiri' => 'nullable|date',
            'telepon_kantor' => 'nullable|string|max:50',
            'email_jemaat' => 'nullable|email|max:255|unique:jemaat,email_jemaat',
            'klasis_id' => 'required|exists:klasis,id',
            'alamat_gereja' => 'nullable|string',
            'koordinat_gps' => ['nullable', 'string', 'max:100', self::aturanTitik()],
            'titik_perkiraan' => 'nullable|boolean',
            'status_jemaat' => 'required|in:Mandiri,Bakal Jemaat,Pos Pelayanan',
            'jenis_jemaat' => 'required|in:Umum,Kategorial',
            'jumlah_kk' => 'nullable|integer|min:0',
            'jumlah_total_jiwa' => 'nullable|integer|min:0',
            'foto_gereja_path' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        if (empty($validatedData['kode_jemaat'])) {
            $validatedData['kode_jemaat'] = 'J-' . date('Y') . '-' . strtoupper(\Illuminate\Support\Str::random(4));
        }

        if (! Wilayah::bolehKlasis($validatedData['klasis_id'])) {
            return back()->withInput()->with('error', 'Anda tidak diizinkan menambah Jemaat untuk Klasis lain.');
        }

        if ($request->hasFile('foto_gereja_path')) {
            $validatedData['foto_gereja_path'] = $request->file('foto_gereja_path')->store('jemaat_photos', 'public');
        }

        Jemaat::create($this->dataTitik($validatedData));

        return redirect()->route('admin.jemaat.index')->with('success', 'Data Jemaat berhasil ditambahkan.');
    }

    public function show(Jemaat $jemaat)
    {
        Wilayah::pastikanJemaat($jemaat->id);

        $jemaat->load(['klasis', 'anggotaJemaat', 'pendetaDitempatkan', ...(\App\Models\Pegawai::adaKolomIbadah() ? ['pendetaBeribadah'] : [])]);

        // Hitungan resmi: hanya anggota Aktif berkategori "Anggota" (lihat App\Support\Hitungan).
        $hitungan = \App\Support\Hitungan::jemaat($jemaat->id);
        $realJiwaLaki = $hitungan->laki;
        $realJiwaPerempuan = $hitungan->perempuan;
        $realTotalJiwa = $hitungan->jiwa;
        $realTotalKk = $hitungan->kk;

        $resmi = \App\Support\Hitungan::resmi($jemaat, $hitungan);
        $jemaat->real_total_jiwa = $resmi->jiwa;
        $jemaat->real_total_kk = $resmi->kk;

        $kkSektor = \App\Support\Hitungan::kkPerSektor($jemaat->id);

        return view('admin.jemaat.show', compact('jemaat', 'realJiwaLaki', 'realJiwaPerempuan', 'hitungan', 'kkSektor'));
    }

    public function edit(Jemaat $jemaat)
    {
        Wilayah::pastikanJemaat($jemaat->id);

        // Hanya tingkat sinode yang dapat memindahkan jemaat ke klasis lain.
        $klasisOptions = Wilayah::isSinode()
            ? Klasis::orderBy('nama_klasis')->pluck('nama_klasis', 'id')
            : Klasis::whereKey($jemaat->klasis_id)->pluck('nama_klasis', 'id');

        return view('admin.jemaat.edit', compact('jemaat', 'klasisOptions'));
    }

    public function update(Request $request, Jemaat $jemaat)
    {
        Wilayah::pastikanJemaat($jemaat->id);
        if (! Wilayah::isSinode()) {
            // Klasis & kode jemaat dikunci untuk pengguna klasis/jemaat.
            $request->merge(['klasis_id' => $jemaat->klasis_id, 'kode_jemaat' => $jemaat->kode_jemaat]);
        }

        $validatedData = $request->validate([
            'nama_jemaat' => 'required|string|max:255',
            'kode_jemaat' => 'nullable|string|max:50|unique:jemaat,kode_jemaat,' . $jemaat->id,
            'tanggal_berdiri' => 'nullable|date',
            'telepon_kantor' => 'nullable|string|max:50',
            'email_jemaat' => 'nullable|email|max:255|unique:jemaat,email_jemaat,' . $jemaat->id,
            'klasis_id' => 'required|exists:klasis,id',
            'alamat_gereja' => 'nullable|string',
            'koordinat_gps' => ['nullable', 'string', 'max:100', self::aturanTitik()],
            'titik_perkiraan' => 'nullable|boolean',
            'status_jemaat' => 'required|in:Mandiri,Bakal Jemaat,Pos Pelayanan',
            'jenis_jemaat' => 'required|in:Umum,Kategorial',
            'jumlah_kk' => 'nullable|integer|min:0',
            'jumlah_total_jiwa' => 'nullable|integer|min:0',
            'foto_gereja_path' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);
        [$validatedData, $bentrok] = \App\Support\SuntingBersama::saring($jemaat, $this->dataTitik($validatedData), $request->input('_awal'));
        if ($bentrok) {
            return redirect()->route('admin.jemaat.edit', $jemaat)->withInput($request->except('_awal', 'foto_gereja_path'))
                ->with('error', 'Belum disimpan. Selama formulir ini terbuka, pengguna lain sudah mengubah: '.implode(', ', array_map(fn ($k) => str_replace('_', ' ', $k), $bentrok)).'. Periksa, lalu simpan lagi bila isian Anda yang benar.');
        }

        if ($request->hasFile('foto_gereja_path')) {
            if ($jemaat->foto_gereja_path && Storage::disk('public')->exists($jemaat->foto_gereja_path)) {
                Storage::disk('public')->delete($jemaat->foto_gereja_path);
            }
            $validatedData['foto_gereja_path'] = $request->file('foto_gereja_path')->store('jemaat_photos', 'public');
        }

        $jemaat->update($validatedData);

        return redirect()->route('admin.jemaat.index')->with('success', 'Data Jemaat berhasil diperbarui.'.\App\Support\PindahKlasis::ambilCatatan());
    }

    private static function aturanTitik(): \Closure
    {
        return fn ($kolom, $nilai, $gagal) => PetaWilayah::titik($nilai) ? null : $gagal('Titik lokasi ditulis sebagai lintang, bujur. Contoh: -2.9262, 132.2929');
    }

    /** Titik peta disimpan seragam "lintang, bujur"; penanda perkiraan hanya bila kolomnya sudah ada. */
    private function dataTitik(array $data): array
    {
        if (! empty($data['koordinat_gps'])) {
            $data['koordinat_gps'] = implode(', ', PetaWilayah::titik($data['koordinat_gps']));
        }
        if (! PetaWilayah::adaKolomPerkiraan('jemaat')) {
            unset($data['titik_perkiraan']);
        } elseif (array_key_exists('titik_perkiraan', $data)) {
            $data['titik_perkiraan'] = ! empty($data['koordinat_gps']) && $data['titik_perkiraan'];
        }

        return $data;
    }

    public function destroy(Jemaat $jemaat)
    {
         if ($jemaat->anggotaJemaat()->exists()) {
             return back()->with('error', 'Jemaat ini masih memiliki data anggota. Pindahkan/hapus anggotanya terlebih dahulu.');
         }

         if ($jemaat->foto_gereja_path && Storage::disk('public')->exists($jemaat->foto_gereja_path)) {
             Storage::disk('public')->delete($jemaat->foto_gereja_path);
         }
         
         $jemaat->delete();
         return redirect()->route('admin.jemaat.index')->with('success', 'Data Jemaat berhasil dihapus.');
    }

    public function showImportForm()
    {
         return view('admin.jemaat.import');
    }

    public function import(Request $request)
    {
        $request->validate(['import_file' => 'required|file|mimes:xlsx,xls,csv|max:10240']);

        try {
            // Pengguna di bawah sinode selalu mengimpor ke klasisnya sendiri.
            $klasisId = Wilayah::level() === 'sinode' ? null : Wilayah::klasisId();
            if (Wilayah::level() !== 'sinode' && ! $klasisId) {
                return back()->with('error', 'Akun Anda belum terhubung ke klasis.');
            }

            $import = new JemaatImport($klasisId);
            \App\Support\Aktivitas::impor('Jemaat', null, $import, fn () => Excel::import($import, $request->file('import_file')));

            $pesan = "Impor selesai: {$import->baru} jemaat baru, {$import->diperbarui} diperbarui.";
            if ($import->dilewati) {
                return redirect()->route('admin.jemaat.index')->with('warning', $pesan.' '.count($import->dilewati).' baris dilewati: '.implode(' ', array_slice($import->dilewati, 0, 5)));
            }

            return redirect()->route('admin.jemaat.index')->with('success', $pesan);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Impor jemaat gagal: '.$e->getMessage());

            return back()->with('error', 'Impor gagal diproses. Pastikan berkas memakai templat impor jemaat.');
        }
    }

    public function export(Request $request)
    {
        if ($request->query('template') === 'yes') {
            return Excel::download(new \App\Exports\TemplatJemaatExport(), 'templat_impor_jemaat.xlsx');
        }
        $klasisId = Wilayah::level() === 'sinode' ? ($request->integer('klasis_id') ?: null) : null;

        return Excel::download(new JemaatExport($klasisId), 'data_jemaat_'.date('Ymd_His').'.xlsx');
    }
    // FITUR CETAK PROFIL JEMAAT
    public function cetakPdf(Jemaat $jemaat)
    {
        Wilayah::pastikanJemaat($jemaat->id);

        $jemaat->load(['klasis', 'pendetaDitempatkan', ...(\App\Models\Pegawai::adaKolomIbadah() ? ['pendetaBeribadah'] : [])]);

        // Hitungan resmi: hanya anggota Aktif berkategori "Anggota" (lihat App\Support\Hitungan).
        $hitungan = \App\Support\Hitungan::jemaat($jemaat->id);
        $realJiwaLaki = $hitungan->laki;
        $realJiwaPerempuan = $hitungan->perempuan;
        $realTotalJiwa = $hitungan->jiwa;
        $realTotalKk = $hitungan->kk;

        $resmi = \App\Support\Hitungan::resmi($jemaat, $hitungan);
        $jemaat->real_total_jiwa = $resmi->jiwa;
        $jemaat->real_total_kk = $resmi->kk;

        $setting = \App\Models\Setting::first(); 

        $pdf = Pdf::loadView('admin.jemaat.pdf', compact('jemaat', 'realJiwaLaki', 'realJiwaPerempuan', 'setting'))
                  ->setPaper(\App\Support\Kertas::F4, 'portrait'); 

        return $pdf->stream('Profil_Jemaat_' . \Illuminate\Support\Str::slug($jemaat->nama_jemaat) . '.pdf');
    }
}