<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Jemaat;
use App\Models\JenisWadahKategorial;
use App\Models\Klasis;
use App\Models\Setting;
use App\Models\WadahKategorialAnggaran;
use App\Models\WadahKategorialPengurus;
use App\Models\WadahKategorialTransaksi;
use App\Support\Wadah;
use App\Support\Wilayah;
use Illuminate\Http\Request;

/**
 * Laporan keuangan (pertanggungjawaban) satu wadah di satu unit untuk satu tahun:
 * pos penerimaan & pengeluaran (target vs realisasi), saldo awal, arus kas bulanan, saldo akhir.
 */
class WadahLaporanController extends Controller
{
    public function index(Request $request)
    {
        return view('admin.wadah.laporan.index', $this->data($request) + $this->pilihan($request));
    }

    public function cetak(Request $request)
    {
        $data = $this->data($request);
        abort_unless($data['wadah'], 404);

        // Penandatangan: pengurus aktif wadah pada tingkat yang sama.
        $pengurus = WadahKategorialPengurus::with('anggotaJemaat')->where('jenis_wadah_id', $data['wadah']->id)->where('is_active', true)
            ->where('tingkat', $data['tingkat'])
            ->where('klasis_id', $data['tingkat'] === 'klasis' ? $data['klasisId'] : null)
            ->where('jemaat_id', $data['tingkat'] === 'jemaat' ? $data['jemaatId'] : null)->latest('id')->get()
            ->unique(fn ($p) => WadahKategorialPengurus::jabatanInti($p->jabatan))
            ->mapWithKeys(fn ($p) => [(string) WadahKategorialPengurus::jabatanInti($p->jabatan) => $p->anggotaJemaat?->nama_lengkap]);

        return view('admin.wadah.laporan.cetak', $data + compact('pengurus') + ['setting' => Setting::first()]);
    }

    private function data(Request $request): array
    {
        $daftarWadah = Wadah::daftarJenis();
        $wadah = $daftarWadah->firstWhere('id', (int) $request->jenis_wadah_id) ?? $daftarWadah->first();
        $tahun = (int) ($request->tahun ?: now()->year);
        [$klasisId, $jemaatId] = Wadah::wilayahDariRequest($request);
        $tingkat = $jemaatId ? 'jemaat' : ($klasisId ? 'klasis' : 'sinode');

        $kosong = ['wadah' => $wadah, 'tahun' => $tahun, 'tingkat' => $tingkat, 'klasisId' => $klasisId, 'jemaatId' => $jemaatId,
            'unit' => $tingkat === 'sinode' ? 'Sinode' : Wadah::namaWilayah($klasisId, $jemaatId),
            'penerimaan' => collect(), 'pengeluaran' => collect(), 'saldoAwal' => 0, 'bulanan' => [], 'kodeBuku' => null];
        if (! $wadah) {
            return $kosong;
        }

        $unit = fn ($q) => $q->where('jenis_wadah_id', $wadah->id)->where('tingkat', $tingkat)
            ->where('klasis_id', $tingkat === 'sinode' ? null : $klasisId)
            ->where('jemaat_id', $tingkat === 'jemaat' ? $jemaatId : null);

        $pos = $unit(WadahKategorialAnggaran::query())->where('tahun_anggaran', $tahun)
            ->orderBy('jenis_anggaran')->orderBy('nama_pos_anggaran')->get();

        // Saldo awal: seluruh realisasi tahun-tahun sebelumnya pada unit & wadah yang sama.
        $sebelum = $unit(WadahKategorialAnggaran::query())->where('tahun_anggaran', '<', $tahun)
            ->selectRaw("SUM(CASE WHEN jenis_anggaran = 'penerimaan' THEN jumlah_realisasi ELSE -jumlah_realisasi END) AS saldo")
            ->value('saldo');

        $bulanan = WadahKategorialTransaksi::query()
            ->whereIn('anggaran_id', $pos->pluck('id'))
            ->selectRaw("MONTH(tanggal_transaksi) AS bulan,
                SUM(CASE WHEN jenis_transaksi = 'masuk' THEN jumlah ELSE 0 END) AS masuk,
                SUM(CASE WHEN jenis_transaksi = 'keluar' THEN jumlah ELSE 0 END) AS keluar")
            ->groupByRaw('MONTH(tanggal_transaksi)')->orderBy('bulan')->get()->keyBy('bulan');

        return array_merge($kosong, [
            'penerimaan' => $pos->where('jenis_anggaran', 'penerimaan')->values(),
            'pengeluaran' => $pos->where('jenis_anggaran', 'pengeluaran')->values(),
            'saldoAwal' => (float) $sebelum,
            'bulanan' => $bulanan,
            'kodeBuku' => Wadah::kodeBuku($wadah->id, $tingkat, $klasisId, $jemaatId),
        ]);
    }

    private function pilihan(Request $request): array
    {
        $klasisList = collect();
        $jemaatList = collect();
        if (Wilayah::isSinode()) {
            $klasisList = Klasis::orderBy('nama_klasis')->get(['id', 'nama_klasis']);
            if ($request->klasis_id) {
                $jemaatList = Jemaat::where('klasis_id', $request->klasis_id)->orderBy('nama_jemaat')->get(['id', 'nama_jemaat']);
            }
        } elseif (Wilayah::level() === 'klasis') {
            $jemaatList = Jemaat::where('klasis_id', Wilayah::klasisId())->orderBy('nama_jemaat')->get(['id', 'nama_jemaat']);
        }

        return [
            'daftarWadah' => Wadah::daftarJenis(),
            'klasisList' => $klasisList,
            'jemaatList' => $jemaatList,
        ];
    }
}
