<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pegawai;
use App\Models\RiwayatSk;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class RiwayatSkController extends Controller
{
    private function aturan(): array
    {
        return [
            'nomor_sk' => 'required|string|max:100',
            'jenis_sk' => 'required|string|max:100',
            'tanggal_sk' => 'required|date',
            'tmt_sk' => 'required|date',
            'golongan_baru' => 'nullable|string|max:50',
            'jabatan_baru' => 'nullable|string|max:255',
            'gaji_pokok_baru' => 'nullable|numeric|min:0|max:999999999999',
            'pejabat_penanda_tangan' => 'nullable|string|max:255',
            'keterangan' => 'nullable|string|max:2000',
            'file_sk' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
        ];
    }

    public function store(Request $request)
    {
        $data = $request->validate(['pegawai_id' => 'required|exists:pegawai,id'] + $this->aturan());
        unset($data['file_sk']);

        if ($request->hasFile('file_sk')) {
            $data['file_sk'] = $request->file('file_sk')->store('dokumen_pegawai/sk', 'privat');
        }

        $sk = RiwayatSk::create($data);
        $this->sinkronGolonganJabatan($sk->pegawai_id);

        return back()->with('success', 'Riwayat SK/Kepangkatan ditambahkan.');
    }

    public function update(Request $request, RiwayatSk $sk)
    {
        $data = $request->validate($this->aturan());
        unset($data['file_sk']);

        if ($request->hasFile('file_sk')) {
            if ($sk->file_sk) {
                \App\Support\BerkasPrivat::hapus($sk->file_sk);
            }
            $data['file_sk'] = $request->file('file_sk')->store('dokumen_pegawai/sk', 'privat');
        }

        $sk->update($data);
        $this->sinkronGolonganJabatan($sk->pegawai_id);

        return back()->with('success', 'Riwayat SK diperbarui.');
    }

    public function destroy(RiwayatSk $sk)
    {
        if ($sk->file_sk) {
            \App\Support\BerkasPrivat::hapus($sk->file_sk);
        }
        $pegawaiId = $sk->pegawai_id;
        $sk->delete();
        $this->sinkronGolonganJabatan($pegawaiId);

        return back()->with('success', 'Riwayat SK dihapus.');
    }

    /** Golongan & jabatan terakhir pegawai mengikuti SK dengan TMT terbaru yang mengisinya. */
    private function sinkronGolonganJabatan(int $pegawaiId): void
    {
        $pegawai = Pegawai::find($pegawaiId);
        if (! $pegawai) {
            return;
        }

        $terbaru = fn (string $kolom) => RiwayatSk::where('pegawai_id', $pegawaiId)
            ->whereNotNull($kolom)->where($kolom, '!=', '')
            ->orderByDesc('tmt_sk')->orderByDesc('id')
            ->value($kolom);

        $perubahan = array_filter([
            'golongan_terakhir' => $terbaru('golongan_baru'),
            'jabatan_terakhir' => $terbaru('jabatan_baru'),
        ]);
        if ($perubahan) {
            $pegawai->update($perubahan);
        }
    }
}
