<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RiwayatPendidikan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class RiwayatPendidikanController extends Controller
{
    private function aturan(): array
    {
        return [
            'jenjang' => 'required|string|max:20',
            'nama_institusi' => 'required|string|max:255',
            'jurusan' => 'nullable|string|max:255',
            'tahun_lulus' => 'required|integer|min:1950|max:'.(date('Y') + 1),
            'gelar_akademis' => 'nullable|string|max:50',
            'nomor_ijazah' => 'nullable|string|max:100',
            'file_ijazah' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
        ];
    }

    public function store(Request $request)
    {
        $data = $request->validate(['pegawai_id' => 'required|exists:pegawai,id'] + $this->aturan());
        unset($data['file_ijazah']);

        if ($request->hasFile('file_ijazah')) {
            $data['file_ijazah'] = $request->file('file_ijazah')->store('dokumen_pegawai/ijazah', 'privat');
        }

        RiwayatPendidikan::create($data);

        return back()->with('success', 'Riwayat pendidikan ditambahkan.');
    }

    public function update(Request $request, RiwayatPendidikan $pendidikan)
    {
        $data = $request->validate($this->aturan());
        unset($data['file_ijazah']);

        if ($request->hasFile('file_ijazah')) {
            if ($pendidikan->file_ijazah) {
                \App\Support\BerkasPrivat::hapus($pendidikan->file_ijazah);
            }
            $data['file_ijazah'] = $request->file('file_ijazah')->store('dokumen_pegawai/ijazah', 'privat');
        }

        $pendidikan->update($data);

        return back()->with('success', 'Riwayat pendidikan diperbarui.');
    }

    public function destroy(RiwayatPendidikan $pendidikan)
    {
        if ($pendidikan->file_ijazah) {
            \App\Support\BerkasPrivat::hapus($pendidikan->file_ijazah);
        }
        $pendidikan->delete();

        return back()->with('success', 'Riwayat pendidikan dihapus.');
    }
}
