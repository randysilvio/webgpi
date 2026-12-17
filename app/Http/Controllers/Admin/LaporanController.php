<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AnggaranInduk;
use App\Models\MataAnggaran;
use App\Models\TransaksiInduk;
use App\Models\Setting;
use App\Models\WadahKategorialAnggaran;
use App\Support\BukuKas;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Laporan keuangan kantor Sinode / Klasis. Setiap laporan membaca SATU buku
 * (tidak lagi mencampur angka sinode, klasis dan jemaat dalam satu total).
 */
class LaporanController extends Controller
{
    /** Laporan Realisasi Anggaran (LRA) induk. */
    public function realisasi(Request $request)
    {
        $buku = BukuKas::dariRequest($request);
        $tahun = (int) $request->get('tahun', now()->year);
        $setting = Setting::first();

        $anggarans = $this->posInduk($buku, $tahun);

        $laporan = [
            'Pendapatan' => $anggarans->where('mataAnggaran.jenis', 'Pendapatan'),
            'Belanja'    => $anggarans->where('mataAnggaran.jenis', 'Belanja'),
        ];
        $namaBuku = BukuKas::nama($buku);

        return view('admin.perbendaharaan.laporan.realisasi', compact('laporan', 'tahun', 'setting', 'namaBuku', 'buku'));
    }

    /** Konsolidasi keuangan induk + anggaran kategorial pada buku yang sama. */
    public function gabungan(Request $request)
    {
        $buku = BukuKas::dariRequest($request);
        $tahun = (int) $request->get('tahun', now()->year);
        $setting = Setting::first();

        $induk = $this->posInduk($buku, $tahun);
        $wadah = BukuKas::scope(WadahKategorialAnggaran::with('jenisWadah'), $buku)->where('tahun_anggaran', $tahun)->get();

        $data = [
            'induk_masuk'  => $induk->filter(fn ($i) => optional($i->mataAnggaran)->jenis === 'Pendapatan'),
            'induk_keluar' => $induk->filter(fn ($i) => optional($i->mataAnggaran)->jenis === 'Belanja'),
            'wadah_masuk'  => $wadah->where('jenis_anggaran', 'penerimaan'),
            'wadah_keluar' => $wadah->where('jenis_anggaran', 'pengeluaran'),
        ];

        $totals = [
            'induk_masuk'  => $data['induk_masuk']->sum('jumlah_realisasi'),
            'induk_keluar' => $data['induk_keluar']->sum('jumlah_realisasi'),
            'wadah_masuk'  => $data['wadah_masuk']->sum('jumlah_realisasi'),
            'wadah_keluar' => $data['wadah_keluar']->sum('jumlah_realisasi'),
        ];
        $totals['saldo_bersih'] = ($totals['induk_masuk'] + $totals['wadah_masuk']) - ($totals['induk_keluar'] + $totals['wadah_keluar']);
        $namaBuku = BukuKas::nama($buku);

        if ($request->get('export') === 'pdf') {
            return Pdf::loadView('admin.perbendaharaan.laporan.pdf_gabungan', compact('data', 'totals', 'tahun', 'setting', 'namaBuku', 'buku'))
                ->setPaper(\App\Support\Kertas::F4, 'portrait')
                ->stream('Laporan_Keuangan_'.str_replace(' ', '_', $namaBuku).'_'.$tahun.'.pdf');
        }

        return view('admin.perbendaharaan.laporan.gabungan', compact('data', 'totals', 'tahun', 'setting', 'namaBuku', 'buku'));
    }

    /**
     * Pos anggaran induk lengkap dengan realisasi yang dihitung langsung dari transaksi.
     * Transaksi pada mata anggaran yang tidak dianggarkan tetap muncul (target 0),
     * sehingga tidak ada penerimaan/pengeluaran yang luput dari laporan.
     */
    private function posInduk(array $buku, int $tahun): Collection
    {
        $anggaran = BukuKas::scope(AnggaranInduk::with('mataAnggaran'), $buku)
            ->where('tahun_anggaran', $tahun)
            ->get()
            ->keyBy('mata_anggaran_id');

        $realisasi = BukuKas::scope(TransaksiInduk::query(), $buku)
            ->whereYear('tanggal_transaksi', $tahun)
            ->groupBy('mata_anggaran_id')
            ->selectRaw('mata_anggaran_id, SUM(nominal) as total')
            ->pluck('total', 'mata_anggaran_id');

        $tanpaPos = $realisasi->keys()->diff($anggaran->keys());
        $akun = MataAnggaran::withTrashed()->whereIn('id', $tanpaPos)->get()->keyBy('id');

        foreach ($tanpaPos as $id) {
            $pos = new AnggaranInduk(['mata_anggaran_id' => $id, 'tahun_anggaran' => $tahun, 'jumlah_target' => 0]);
            $pos->setRelation('mataAnggaran', $akun[$id] ?? null);
            $pos->di_luar_anggaran = true;
            $anggaran[$id] = $pos;
        }

        return $anggaran
            ->each(fn ($pos) => $pos->jumlah_realisasi = (float) ($realisasi[$pos->mata_anggaran_id] ?? 0))
            ->filter(fn ($pos) => $pos->mataAnggaran)
            ->sortBy(fn ($pos) => $pos->mataAnggaran->kode)
            ->values();
    }
}
