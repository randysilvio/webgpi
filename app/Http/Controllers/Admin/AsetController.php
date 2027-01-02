<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AsetGereja;
use App\Models\Klasis;
use App\Models\Jemaat;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use App\Support\Wilayah;

class AsetController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Menampilkan daftar inventaris aset dengan filter dan statistik.
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        
        // 1. Query Dasar
        $query = AsetGereja::with(['klasis', 'jemaat']);

        // 2. Scoping Data Wilayah
        Wilayah::scopeKolom($query);

        // 3. Filter (Kategori, Kondisi, Pencarian)
        if ($request->filled('kategori')) {
            $query->where('kategori', $request->kategori);
        }
        if ($request->filled('kondisi')) {
            $query->where('kondisi', $request->kondisi);
        }
        if ($request->filled('search')) {
            $query->where(function($q) use ($request) {
                $q->where('nama_aset', 'like', '%' . $request->search . '%')
                  ->orWhere('kode_aset', 'like', '%' . $request->search . '%');
            });
        }

        // --- 4. HITUNG STATISTIK (SINKRON DENGAN BLADE INDEX BARU) ---
        $statsQuery = clone $query;
        $stats = $statsQuery->reorder()->selectRaw('
            count(*) as total_item,
            sum(nilai_perolehan) as total_nilai,
            sum(case when kondisi = "Baik" then 1 else 0 end) as total_baik,
            sum(case when kondisi != "Baik" then 1 else 0 end) as total_rusak
        ')->first();

        // Mapping variabel statistik ke UI Blade
        $totalAset = $stats->total_item ?? 0;
        $totalNilaiAset = $stats->total_nilai ?? 0;
        $asetBaik = $stats->total_baik ?? 0;
        $asetRusak = $stats->total_rusak ?? 0;

        // 5. Ambil Data Tabel (Sorting diterapkan di sini)
        $asets = $query->latest('tanggal_perolehan')->paginate(15)->withQueryString();

        // Sesuaikan path view dengan struktur folder Anda (admin.aset.index atau admin.perbendaharaan.aset.index)
        return view('admin.aset.index', compact('asets', 'totalAset', 'totalNilaiAset', 'asetBaik', 'asetRusak'));
    }

    /**
     * FITUR BARU: Cetak Laporan Seluruh Aset (Sesuai Filter)
     */
    public function cetakSemua(Request $request)
    {
        $user = Auth::user();
        $query = AsetGereja::with(['klasis', 'jemaat']);

        // Keamanan Wilayah
        Wilayah::scopeKolom($query);

        // Terapkan Filter yang sama seperti Index
        if ($request->filled('kategori')) $query->where('kategori', $request->kategori);
        if ($request->filled('kondisi')) $query->where('kondisi', $request->kondisi);
        if ($request->filled('search')) {
            $query->where(function($q) use ($request) {
                $q->where('nama_aset', 'like', '%' . $request->search . '%')
                  ->orWhere('kode_aset', 'like', '%' . $request->search . '%');
            });
        }

        $asets = $query->orderBy('kategori')->latest('tanggal_perolehan')->get();
        $setting = Setting::utama();

        // Gunakan view cetak yang Anda lampirkan (aset.blade.php)
        // Jika nama filenya "cetak_semua.blade.php", ubah parameter di bawah
        return view('admin.aset.cetak_semua', compact('asets', 'setting')); 
    }

    /**
     * FITUR BARU: Cetak Label / Bukti Aset Spesifik
     */
    public function cetakLabel(AsetGereja $aset)
    {
        $user = Auth::user();
        
        Wilayah::pastikanRekaman($aset);

        $setting = Setting::utama();
        
        return view('admin.aset.cetak_label', compact('aset', 'setting'));
    }

    /**
     * Form tambah aset baru.
     */
    public function create()
    {
        abort_if(Wilayah::level() === 'none', 403, Wilayah::PESAN_TOLAK);

        return view('admin.aset.create');
    }

    /**
     * Menyimpan data aset baru.
     */
    public function store(Request $request)
    {
        $user = Auth::user();

        abort_if(Wilayah::level() === 'none', 403, Wilayah::PESAN_TOLAK);

        $data = $this->validasi($request);
        // Aset selalu dicatat atas nama kantor pencatat (Sinode / Klasis / Jemaat).
        $data = array_merge($data, Wilayah::wilayahPencatat());

        if ($request->hasFile('file_dokumen')) {
            $data['file_dokumen_path'] = $request->file('file_dokumen')->store('dokumen_aset', 'privat');
        }

        if ($request->hasFile('foto_aset')) {
            $data['foto_aset_path'] = $request->file('foto_aset')->store('foto_aset', 'privat');
        }

        // Kode berurutan per kantor; dikunci agar dua petugas tidak mendapat nomor yang sama.
        \Illuminate\Support\Facades\Cache::lock('kode-aset', 10)->block(8, function () use (&$data) {
            $data['kode_aset'] = ($data['kode_aset'] ?? null) ?: AsetGereja::kodeBaru($data['klasis_id'] ?? null, $data['jemaat_id'] ?? null);
            AsetGereja::create($data);
        });

        return redirect()->route('admin.perbendaharaan.aset.index')->with('success', 'Aset dicatat dengan kode '.$data['kode_aset'].'.');
    }

    /**
     * Menampilkan detail aset.
     */
    public function show(AsetGereja $aset)
    {
        Wilayah::pastikanRekaman($aset);
        $bisaUbah = Wilayah::milikKantor($aset->klasis_id, $aset->jemaat_id);

        return view('admin.aset.show', compact('aset', 'bisaUbah'));
    }

    /**
     * Form edit aset.
     */
    public function edit(AsetGereja $aset)
    {
        $this->pastikanMilik($aset);

        return view('admin.aset.edit', compact('aset'));
    }

    /**
     * Memperbarui data aset.
     */
    public function update(Request $request, AsetGereja $aset)
    {
        $this->pastikanMilik($aset);

        // Wilayah pemilik aset tidak dapat diubah lewat form.
        $data = $this->validasi($request, $aset);

        // Update File Dokumen
        if ($request->hasFile('file_dokumen')) {
            if ($aset->file_dokumen_path) \App\Support\BerkasPrivat::hapus($aset->file_dokumen_path);
            $data['file_dokumen_path'] = $request->file('file_dokumen')->store('dokumen_aset', 'privat');
        }

        // Update Foto
        if ($request->hasFile('foto_aset')) {
            if ($aset->foto_aset_path) \App\Support\BerkasPrivat::hapus($aset->foto_aset_path);
            $data['foto_aset_path'] = $request->file('foto_aset')->store('foto_aset', 'privat');
        }

        $aset->update($data);

        return redirect()->route('admin.perbendaharaan.aset.show', $aset->id)->with('success', 'Data aset diperbarui.');
    }

    /**
     * Menghapus aset (Soft Delete).
     */
    public function destroy(AsetGereja $aset)
    {
        $this->pastikanMilik($aset);

        // Opsi: Jika ingin langsung menghapus file dari storage (Hard Delete)
        // if ($aset->foto_aset_path) \App\Support\BerkasPrivat::hapus($aset->foto_aset_path);
        // if ($aset->file_dokumen_path) \App\Support\BerkasPrivat::hapus($aset->file_dokumen_path);
        
        $aset->delete();
        return redirect()->route('admin.perbendaharaan.aset.index')->with('success', 'Data aset berhasil dihapus.');
    }

    private function pastikanMilik(AsetGereja $aset): void
    {
        Wilayah::pastikanRekaman($aset);
        abort_unless(
            Wilayah::milikKantor($aset->klasis_id, $aset->jemaat_id),
            403,
            'Aset ini dicatat oleh kantor lain. Anda hanya dapat melihatnya.'
        );
    }

    private function validasi(Request $request, ?AsetGereja $aset = null): array
    {
        $data = $request->validate([
            'nama_aset' => 'required|string|max:255',
            'kode_aset' => ['nullable', 'string', 'max:50', \Illuminate\Validation\Rule::unique('aset_gereja', 'kode_aset')->ignore($aset?->id)],
            'kategori' => 'required|in:Tanah,Gedung,Kendaraan,Peralatan Elektronik,Meubelair,Alat Musik,Lainnya',
            'kondisi' => 'required|in:Baik,Rusak Ringan,Rusak Berat',
            'tanggal_perolehan' => 'nullable|date|before_or_equal:today',
            'nilai_perolehan' => 'nullable|numeric|min:0|max:999999999999',
            'sumber_perolehan' => 'nullable|string|max:255',
            'status_kepemilikan' => 'nullable|in:Milik Sendiri,Sewa,Pinjam Pakai',
            'lokasi_fisik' => 'nullable|string|max:255',
            'nomor_dokumen' => 'nullable|string|max:255',
            'catatan' => 'nullable|string|max:2000',
            'file_dokumen' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'foto_aset' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);
        unset($data['file_dokumen'], $data['foto_aset']);
        $data['nilai_perolehan'] = $data['nilai_perolehan'] ?? 0;
        $data['status_kepemilikan'] = $data['status_kepemilikan'] ?? 'Milik Sendiri';

        return $data;
    }
}
