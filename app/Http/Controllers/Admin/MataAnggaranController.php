<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MataAnggaran;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MataAnggaranController extends Controller
{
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

        $mataAnggarans = $query->orderBy('kode')->paginate(20)->withQueryString();

        return view('admin.perbendaharaan.mata_anggaran.index', compact('mataAnggarans'));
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
            'kode' => 'required|string|unique:mata_anggaran,kode|max:20',
            'nama_mata_anggaran' => 'required|string|max:255',
            'jenis' => 'required|in:Pendapatan,Belanja',
            'kelompok' => 'nullable|string|max:100',
            'deskripsi' => 'nullable|string',
        ]);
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
            'kode' => ['required', 'string', 'max:20', Rule::unique('mata_anggaran')->ignore($mataAnggaran->id)],
            'nama_mata_anggaran' => 'required|string|max:255',
            'jenis' => 'required|in:Pendapatan,Belanja',
            'kelompok' => 'nullable|string|max:100',
            'deskripsi' => 'nullable|string',
        ]);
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