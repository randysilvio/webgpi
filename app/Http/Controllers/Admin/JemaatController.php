<?php

namespace App\Http\Controllers\Admin;

use App\Support\Akses;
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

        // Cari Grand Total Jiwa Real (Fallback ke manual jika 0)
        $totalJiwaQuery = \App\Models\AnggotaJemaat::query()->dihitung();
        Wilayah::scopeKolom($totalJiwaQuery, 'jemaat_id', null);
        if ($request->filled('klasis_id')) {
            $totalJiwaQuery->whereHas('jemaat', fn($q) => $q->where('klasis_id', $request->klasis_id));
        }
        
        $realJiwaCount = $totalJiwaQuery->count();
        if ($realJiwaCount > 0) {
            $stats->total_jiwa = $realJiwaCount;
        } else {
            $statsManual = clone $query;
            $stats->total_jiwa = $statsManual->sum('jumlah_total_jiwa');
        }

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
            'klasis_id' => 'required|exists:klasis,id',
            'alamat_gereja' => 'nullable|string',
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

        Jemaat::create($validatedData);

        return redirect()->route('admin.jemaat.index')->with('success', 'Data Jemaat berhasil ditambahkan.');
    }

    public function show(Jemaat $jemaat)
    {
        Wilayah::pastikanJemaat($jemaat->id);

        $jemaat->load(['klasis', 'anggotaJemaat', 'pendetaDitempatkan']); 

        // Hitungan resmi: hanya anggota Aktif berkategori "Anggota" (lihat App\Support\Hitungan).
        $hitungan = \App\Support\Hitungan::jemaat($jemaat->id);
        $realJiwaLaki = $hitungan->laki;
        $realJiwaPerempuan = $hitungan->perempuan;
        $realTotalJiwa = $hitungan->jiwa;
        $realTotalKk = $hitungan->kk;

        $jemaat->real_total_jiwa = $realTotalJiwa > 0 ? $realTotalJiwa : ($jemaat->jumlah_total_jiwa ?? 0);
        $jemaat->real_total_kk = $realTotalKk > 0 ? $realTotalKk : ($jemaat->jumlah_kk ?? 0);

        return view('admin.jemaat.show', compact('jemaat', 'realJiwaLaki', 'realJiwaPerempuan', 'hitungan'));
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
            'klasis_id' => 'required|exists:klasis,id',
            'alamat_gereja' => 'nullable|string',
            'status_jemaat' => 'required|in:Mandiri,Bakal Jemaat,Pos Pelayanan',
            'jenis_jemaat' => 'required|in:Umum,Kategorial',
            'jumlah_kk' => 'nullable|integer|min:0',
            'jumlah_total_jiwa' => 'nullable|integer|min:0',
            'foto_gereja_path' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        if ($request->hasFile('foto_gereja_path')) {
            if ($jemaat->foto_gereja_path && Storage::disk('public')->exists($jemaat->foto_gereja_path)) {
                Storage::disk('public')->delete($jemaat->foto_gereja_path);
            }
            $validatedData['foto_gereja_path'] = $request->file('foto_gereja_path')->store('jemaat_photos', 'public');
        }

        $jemaat->update($validatedData);

        return redirect()->route('admin.jemaat.index')->with('success', 'Data Jemaat berhasil diperbarui.');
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
        $request->validate(['import_file' => 'required|file|mimes:xlsx,xls,csv']);

        try {
            $klasisId = Wilayah::level() === 'klasis' ? Wilayah::klasisId() : null;

            $import = new JemaatImport($klasisId); 
            Excel::import($import, $request->file('import_file'));

            $failures = $import->failures();
            if ($failures->isNotEmpty()) {
                $count = $failures->count();
                return redirect()->route('admin.jemaat.index')->with('warning', "Import selesai namun {$count} data gagal diproses (Cek format Klasis Lama).");
            }

            return redirect()->route('admin.jemaat.index')->with('success', 'Data Jemaat berhasil diimpor & Kode baru telah dibuat.');

        } catch (ValidationException $e) {
             return back()->with('error', 'Format file tidak sesuai. Periksa kolom pada templat impor.');
        } catch (\Exception $e) {
             \Illuminate\Support\Facades\Log::error('Impor jemaat gagal: ' . $e->getMessage());
             return back()->with('error', 'Impor gagal diproses. Periksa kembali isi berkas.');
        }
    }
    
    public function export(Request $request)
    {
        $klasisId = Wilayah::level() === 'klasis' ? Wilayah::klasisId() : null;
        return Excel::download(new JemaatExport($klasisId), 'data_jemaat_' . date('Ymd_His') . '.xlsx');
    }

    // FITUR CETAK PROFIL JEMAAT
    public function cetakPdf(Jemaat $jemaat)
    {
        Wilayah::pastikanJemaat($jemaat->id);

        $jemaat->load(['klasis', 'pendetaDitempatkan']);

        // Hitungan resmi: hanya anggota Aktif berkategori "Anggota" (lihat App\Support\Hitungan).
        $hitungan = \App\Support\Hitungan::jemaat($jemaat->id);
        $realJiwaLaki = $hitungan->laki;
        $realJiwaPerempuan = $hitungan->perempuan;
        $realTotalJiwa = $hitungan->jiwa;
        $realTotalKk = $hitungan->kk;

        $jemaat->real_total_jiwa = $realTotalJiwa > 0 ? $realTotalJiwa : ($jemaat->jumlah_total_jiwa ?? 0);
        $jemaat->real_total_kk = $realTotalKk > 0 ? $realTotalKk : ($jemaat->jumlah_kk ?? 0);

        $setting = \App\Models\Setting::first(); 

        $pdf = Pdf::loadView('admin.jemaat.pdf', compact('jemaat', 'realJiwaLaki', 'realJiwaPerempuan', 'setting'))
                  ->setPaper('a4', 'portrait'); 

        return $pdf->stream('Profil_Jemaat_' . \Illuminate\Support\Str::slug($jemaat->nama_jemaat) . '.pdf');
    }
}