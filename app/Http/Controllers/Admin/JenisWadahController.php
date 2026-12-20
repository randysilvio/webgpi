<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JenisWadahKategorial;
use App\Models\User;
use App\Models\WadahKategorialAnggaran;
use App\Models\WadahKategorialKegiatan;
use App\Models\WadahKategorialPengurus;
use App\Models\WadahKategorialProgramKerja;
use App\Support\Wadah;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Master jenis wadah kategorial (tingkat sinode; dikelola Bidang 1).
 * Rentang usia & jenis kelamin di sini menentukan siapa anggota tiap wadah.
 * Wadah yang sudah dipakai tidak dihapus (relasinya cascade), cukup dinonaktifkan.
 */
class JenisWadahController extends Controller
{
    public function index()
    {
        $daftar = JenisWadahKategorial::orderBy('urutan')->orderBy('nama_wadah')->get();
        $daftar->each(function ($w) {
            $w->jumlah_anggota = Wadah::anggota($w, null, null, true)->count();
            $w->terpakai = $this->terpakai($w);
        });

        return view('admin.wadah.jenis.index', compact('daftar'));
    }

    public function store(Request $request)
    {
        JenisWadahKategorial::create($this->validasi($request));

        return back()->with('success', 'Jenis wadah ditambahkan.');
    }

    public function update(Request $request, JenisWadahKategorial $jenis)
    {
        $jenis->update($this->validasi($request, $jenis->id));

        return back()->with('success', "Jenis wadah {$jenis->nama_wadah} diperbarui.");
    }

    public function destroy(JenisWadahKategorial $jenis)
    {
        if ($this->terpakai($jenis)) {
            return back()->with('error', "{$jenis->nama_wadah} sudah dipakai (pengurus/program/anggaran/kegiatan). Nonaktifkan saja agar riwayatnya tetap utuh.");
        }

        $jenis->delete();

        return back()->with('success', 'Jenis wadah dihapus.');
    }

    private function validasi(Request $request, ?int $abaikanId = null): array
    {
        $data = $request->validate([
            'nama_wadah' => ['required', 'string', 'max:50', Rule::unique('jenis_wadah_kategorial', 'nama_wadah')->ignore($abaikanId)],
            'nama_lengkap' => 'nullable|string|max:150',
            'rentang_usia_min' => 'required|integer|min:0|max:150',
            'rentang_usia_max' => 'required|integer|gte:rentang_usia_min|max:150',
            'jenis_kelamin' => 'nullable|in:Laki-laki,Perempuan',
            'urutan' => 'nullable|integer|min:0|max:999',
            'deskripsi' => 'nullable|string|max:1000',
        ]);
        $data['nama_wadah'] = strtoupper(trim($data['nama_wadah']));
        $data['urutan'] = (int) ($data['urutan'] ?? 0);
        $data['aktif'] = $request->boolean('aktif');

        return $data;
    }

    private function terpakai(JenisWadahKategorial $w): bool
    {
        return WadahKategorialPengurus::where('jenis_wadah_id', $w->id)->exists()
            || WadahKategorialProgramKerja::where('jenis_wadah_id', $w->id)->exists()
            || WadahKategorialAnggaran::where('jenis_wadah_id', $w->id)->exists()
            || WadahKategorialKegiatan::where('jenis_wadah_id', $w->id)->exists()
            || User::where('jenis_wadah_id', $w->id)->exists();
    }
}
