<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Klasis;
use App\Models\Pegawai; 
use App\Models\Jemaat;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\KlasisExport;
use App\Imports\KlasisImport;
use Maatwebsite\Excel\Validators\ValidationException;
use App\Support\PetaWilayah;

class KlasisController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth']);
        $this->middleware(\App\Support\Akses::role('klasis_lihat'))->only(['index', 'show']);
        $this->middleware('role:Super Admin|Admin Bidang 3')->except(['index', 'show']);
    }

    public function index(Request $request)
    {
        $query = Klasis::withCount('jemaat'); 

        if ($request->filled('search')) {
            $search = '%' . $request->search . '%';
            $query->where(function($q) use ($search) {
                $q->where('nama_klasis', 'like', $search)
                  ->orWhere('kode_klasis', 'like', $search)
                  ->orWhere('pusat_klasis', 'like', $search);
            });
        }

        // Statistik (Safe Mode)
        $statsQuery = Klasis::query();
        $stats = $statsQuery->reorder()->selectRaw('
            count(*) as total_klasis,
            (select count(*) from jemaat) as total_jemaat,
            (select count(*) from jemaat where status_jemaat = "Mandiri") as total_jemaat_mandiri,
            (select count(*) from jemaat where status_jemaat != "Mandiri") as total_jemaat_pos
        ')->first();

        $klasisData = $query->orderBy('kode_klasis', 'asc')->paginate(15)->withQueryString();

        return view('admin.klasis.index', compact('klasisData', 'stats', 'request'));
    }

    public function create()
    {
        $pendetaOptions = Pegawai::pendeta()->orderBy('nama_lengkap')->pluck('nama_lengkap', 'id');
        $petaLain = PetaWilayah::data(Klasis::orderBy('kode_klasis')->get());
        return view('admin.klasis.create', compact('pendetaOptions', 'petaLain'));
    }

    public function store(Request $request)
    {
        $this->rapikanKoordinat($request);
        // Validasi LENGKAP untuk semua kolom database termasuk Peta
        $validatedData = $request->validate([
            'nama_klasis' => 'required|string|max:255',
            'kode_klasis' => 'required|string|max:50|unique:klasis,kode_klasis',
            'pusat_klasis' => 'nullable|string|max:100',
            'alamat_kantor' => 'nullable|string',
            'koordinat_gps' => 'nullable|string|max:100',
            
            // --- UPDATE MINOR: VALIDASI DATA PETA ---
            'kabupaten_kota' => 'nullable|string', // Cadangan pewarnaan bila belum diarsir
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'titik_perkiraan' => 'nullable|boolean',
            'warna_peta' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'arsiran_peta' => 'nullable|string|max:4000000',
            // ----------------------------------------

            'wilayah_pelayanan' => 'nullable|string',
            'tanggal_pembentukan' => 'nullable|date',
            'nomor_sk_pembentukan' => 'nullable|string|max:100',
            'klasis_induk' => 'nullable|string|max:100', 
            'sejarah_singkat' => 'nullable|string',
            'email_klasis' => 'nullable|email|max:255',
            'telepon_kantor' => 'nullable|string|max:50',
            'website_klasis' => 'nullable|url',
            'foto_kantor_path' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        if ($request->hasFile('foto_kantor_path')) {
            $validatedData['foto_kantor_path'] = $request->file('foto_kantor_path')->store('klasis_photos', 'public');
        }

        Klasis::create($this->dataPeta($validatedData));

        return redirect()->route('admin.klasis.index')->with('success', 'Data Klasis berhasil ditambahkan.');
    }

    public function show(Klasis $klasis)
    {
        $klasis->load(['jemaat', 'ketuaMp']);
        return view('admin.klasis.show', compact('klasis'));
    }

    public function edit(Klasis $klasis)
    {
        $pendetaOptions = Pegawai::pendeta()->orderBy('nama_lengkap')->pluck('nama_lengkap', 'id');
        $petaLain = PetaWilayah::data(Klasis::whereKeyNot($klasis->id)->orderBy('kode_klasis')->get());
        return view('admin.klasis.edit', compact('klasis', 'pendetaOptions', 'petaLain'));
    }

    public function update(Request $request, Klasis $klasis)
    {
        $this->rapikanKoordinat($request);
        // Validasi LENGKAP termasuk Peta
        $validatedData = $request->validate([
            'nama_klasis' => 'required|string|max:255',
            'kode_klasis' => 'required|string|max:50|unique:klasis,kode_klasis,' . $klasis->id,
            'pusat_klasis' => 'nullable|string|max:100',
            'alamat_kantor' => 'nullable|string',
            'koordinat_gps' => 'nullable|string|max:100',
            
            // --- UPDATE MINOR: VALIDASI DATA PETA ---
            'kabupaten_kota' => 'nullable|string',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'titik_perkiraan' => 'nullable|boolean',
            'warna_peta' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'arsiran_peta' => 'nullable|string|max:4000000',
            // ----------------------------------------

            'wilayah_pelayanan' => 'nullable|string',
            'tanggal_pembentukan' => 'nullable|date',
            'nomor_sk_pembentukan' => 'nullable|string|max:100',
            'klasis_induk' => 'nullable|string|max:100',
            'sejarah_singkat' => 'nullable|string',
            'email_klasis' => 'nullable|email|max:255',
            'telepon_kantor' => 'nullable|string|max:50',
            'website_klasis' => 'nullable|url',
            'foto_kantor_path' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        if ($request->hasFile('foto_kantor_path')) {
            if ($klasis->foto_kantor_path && Storage::disk('public')->exists($klasis->foto_kantor_path)) {
                Storage::disk('public')->delete($klasis->foto_kantor_path);
            }
            $validatedData['foto_kantor_path'] = $request->file('foto_kantor_path')->store('klasis_photos', 'public');
        }

        $klasis->update($this->dataPeta($validatedData));

        return redirect()->route('admin.klasis.index')->with('success', 'Data Klasis berhasil diperbarui.');
    }

    /** Koordinat dengan koma desimal ("-2,93") diterima sebagai titik. */
    private function rapikanKoordinat(Request $request): void
    {
        foreach (['latitude', 'longitude'] as $kolom) {
            if (is_string($request->input($kolom))) {
                $request->merge([$kolom => str_replace(',', '.', trim($request->input($kolom)))]);
            }
        }
    }

    /** Arsiran peta dibersihkan dulu; kolomnya hanya diisi bila migrasi sudah jalan. */
    private function dataPeta(array $data): array
    {
        if (PetaWilayah::adaKolomArsiran() && array_key_exists('arsiran_peta', $data)) {
            $data['arsiran_peta'] = PetaWilayah::bersihkan($data['arsiran_peta']);
        } else {
            unset($data['arsiran_peta']);
        }
        if (! PetaWilayah::adaKolomPerkiraan('klasis')) {
            unset($data['titik_perkiraan']);
        } elseif (array_key_exists('titik_perkiraan', $data)) {
            $data['titik_perkiraan'] = (bool) $data['titik_perkiraan'];
        }
        if (array_key_exists('warna_peta', $data) && ! $data['warna_peta']) {
            unset($data['warna_peta']);
        }

        return $data;
    }

    public function destroy(Klasis $klasis)
    {
        if ($klasis->jemaat()->count() > 0) {
            return back()->with('error', 'Gagal hapus: Klasis ini masih memiliki Jemaat.');
        }
        
        if ($klasis->foto_kantor_path && Storage::disk('public')->exists($klasis->foto_kantor_path)) {
            Storage::disk('public')->delete($klasis->foto_kantor_path);
        }
        
        $klasis->delete();
        return redirect()->route('admin.klasis.index')->with('success', 'Data Klasis berhasil dihapus.');
    }
    
    // --- IMPORT / EXPORT ---
    public function showImportForm() { return view('admin.klasis.import'); }
    
    public function import(Request $request) {
        $request->validate(['import_file' => 'required|file|mimes:xlsx,xls,csv|max:10240']);
        try {
            $import = new KlasisImport();
            \App\Support\Aktivitas::impor('Klasis', null, $import, fn () => Excel::import($import, $request->file('import_file')));
            $pesan = "Impor selesai: {$import->baru} klasis baru, {$import->diperbarui} diperbarui.";
            if ($import->dilewati) {
                return redirect()->route('admin.klasis.index')->with('warning', $pesan.' '.implode(' ', array_slice($import->dilewati, 0, 5)));
            }

            return redirect()->route('admin.klasis.index')->with('success', $pesan);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Impor klasis gagal: '.$e->getMessage());

            return back()->with('error', 'Impor gagal diproses. Pastikan berkas memakai templat impor klasis.');
        }
    }

    public function export(Request $request) {
        if ($request->query('template') === 'yes') {
            return Excel::download(new KlasisExport(true), 'templat_impor_klasis.xlsx');
        }

        return Excel::download(new KlasisExport, 'data_klasis_' . date('Ymd_His') . '.xlsx');
    }
}