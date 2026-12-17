<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MataAnggaran;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MataAnggaranController extends Controller
{
    /** Kode bertingkat angka dipisah titik, mis. 1.1.3.033 atau 2.1.1.003.06 */
    private const POLA_KODE = '/^\d+(\.\d+)*$/';

    private const PESAN = ['kode.regex' => 'Kode berupa angka bertingkat dipisah titik, mis. 1.1.3.033.'];

    /** Pasang templat kode akun baku (hanya menambah, tidak menimpa kode yang sudah dipakai). */
    public function templat()
    {
        $h = \App\Support\Perbendaharaan::pasangTemplat();
        $pesan = "Templat kode akun baku dipasang: {$h['baru']} kode baru".($h['diselaraskan'] ? ", {$h['diselaraskan']} kode diselaraskan namanya" : '').'.';
        $redirect = redirect()->route('admin.perbendaharaan.mata-anggaran.index')->with('success', $pesan);

        return $h['bentrok']
            ? $redirect->with('warning', 'Kode berikut sudah dipakai untuk akun lain sehingga tidak diubah: '.implode('; ', $h['bentrok']).'. Sesuaikan manual bila perlu.')
            : $redirect;
    }

    /** Jenis wajib sesuai digit pertama (1 = Pendapatan, 2 = Belanja) bila mengikuti pola APB. */
    private function rapikan(array $data): array
    {
        $awal = substr($data['kode'], 0, 1);
        if ($awal === '1' || $awal === '2') {
            $data['jenis'] = $awal === '1' ? 'Pendapatan' : 'Belanja';
        }
        if (! MataAnggaran::adaKolomSifat()) {
            unset($data['sifat']);
        }

        return $data;
    }

    /**
     * Menampilkan daftar Mata Anggaran (COA).
     */
    public function index(Request $request)
    {
        $query = MataAnggaran::query();

        // Filter Pencarian
        if ($request->filled('search')) {
            $query->where(fn ($q) => $q->where('nama_mata_anggaran', 'like', '%' . $request->search . '%')
                  ->orWhere('kode', 'like', '%' . $request->search . '%'));
        }

        // Filter Jenis
        if ($request->filled('jenis')) {
            $query->where('jenis', $request->jenis);
        }

        // Urut alami (1.1.2 sebelum 1.1.10) dan tampil bersusun; jumlah akun kecil, jadi tanpa halaman.
        $mataAnggarans = $query->get()->sortBy('kode', SORT_NATURAL)->values();
        $judul = MataAnggaran::kodeJudul();
        $jumlahTemplat = count(config('perbendaharaan.templat', []));

        return view('admin.perbendaharaan.mata_anggaran.index', compact('mataAnggarans', 'judul', 'jumlahTemplat'));
    }

    /**
     * Form tambah mata anggaran baru.
     */
    public function create()
    {
        return view('admin.perbendaharaan.mata_anggaran.create');
    }

    /**
     * Menyimpan mata anggaran baru.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'kode' => ['required', 'string', 'max:20', 'regex:'.self::POLA_KODE, 'unique:mata_anggaran,kode'],
            'nama_mata_anggaran' => 'required|string|max:255',
            'jenis' => 'required|in:Pendapatan,Belanja',
            'kelompok' => 'nullable|string|max:100',
            'sifat' => 'nullable|in:'.implode(',', array_keys(MataAnggaran::SIFAT)),
            'deskripsi' => 'nullable|string',
        ], self::PESAN);
        $data = $this->rapikan($data);
        $data['is_active'] = true;

        MataAnggaran::create($data);

        return redirect()->route('admin.perbendaharaan.mata-anggaran.index')
                         ->with('success', 'Mata Anggaran baru berhasil ditambahkan.');
    }

    /**
     * Form edit mata anggaran.
     */
    public function edit(MataAnggaran $mataAnggaran)
    {
        return view('admin.perbendaharaan.mata_anggaran.edit', compact('mataAnggaran'));
    }

    /**
     * Memperbarui data mata anggaran.
     */
    public function update(Request $request, MataAnggaran $mataAnggaran)
    {
        $data = $request->validate([
            'kode' => ['required', 'string', 'max:20', 'regex:'.self::POLA_KODE, Rule::unique('mata_anggaran')->ignore($mataAnggaran->id)],
            'nama_mata_anggaran' => 'required|string|max:255',
            'jenis' => 'required|in:Pendapatan,Belanja',
            'kelompok' => 'nullable|string|max:100',
            'sifat' => 'nullable|in:'.implode(',', array_keys(MataAnggaran::SIFAT)),
            'deskripsi' => 'nullable|string',
        ], self::PESAN);
        $data = $this->rapikan($data);
        $data['is_active'] = $request->boolean('is_active'); // checkbox tidak dicentang = nonaktif

        $mataAnggaran->update($data);

        return redirect()->route('admin.perbendaharaan.mata-anggaran.index')
                         ->with('success', 'Mata Anggaran berhasil diperbarui.');
    }

    /**
     * Menghapus mata anggaran (Soft Delete).
     */
    public function destroy(MataAnggaran $mataAnggaran)
    {
        $dipakai = $mataAnggaran->anggaranInduk()->exists()
            || \App\Models\TransaksiInduk::where('mata_anggaran_id', $mataAnggaran->id)->exists();

        if ($dipakai) {
            $mataAnggaran->update(['is_active' => false]);
            return redirect()->route('admin.perbendaharaan.mata-anggaran.index')
                             ->with('warning', 'Kode akun ini sudah dipakai di anggaran/transaksi, jadi hanya dinonaktifkan (tidak muncul lagi di formulir baru).');
        }

        $mataAnggaran->delete();

        return redirect()->route('admin.perbendaharaan.mata-anggaran.index')
                         ->with('success', 'Mata Anggaran telah dinonaktifkan.');
    }
}