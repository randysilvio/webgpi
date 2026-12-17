<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AnggaranInduk;
use App\Models\MataAnggaran;
use App\Models\TransaksiInduk;
use App\Models\Setting;
use App\Models\WadahKategorialAnggaran;
use App\Models\Jemaat;
use App\Models\Klasis;
use App\Models\PengesahanApb;
use App\Support\BukuKas;
use App\Support\Perbendaharaan;
use App\Support\Periode;
use App\Support\Wilayah;
use Carbon\Carbon;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Laporan keuangan kantor Sinode / Klasis. Setiap laporan membaca SATU buku
 * (tidak lagi mencampur angka sinode, klasis dan jemaat dalam satu total).
 */
class LaporanController extends Controller
{
    /**
     * Laporan Realisasi Anggaran Pendapatan dan Belanja (format laporan MPK):
     * Bagian -> Pos -> Ayat/Pasal, target, realisasi s.d. bulan, penjelasan, persentase, rekapitulasi.
     * PP No. 5 Pasal 4 ayat 5 (materi perhitungan) dan Pasal 5 (laporan bulanan).
     */
    public function realisasi(Request $request)
    {
        $buku = BukuKas::dariRequest($request);
        $tahun = max(2000, min(now()->year + 1, (int) $request->get('tahun', now()->year)));
        $bawaan = $tahun < now()->year ? 12 : ($tahun > now()->year ? 1 : max(1, now()->month));
        $sampai = max(1, min(12, (int) $request->get('sampai', $bawaan)));
        $rinci = $request->get('rinci', '1') === '1';

        $lra = Perbendaharaan::lra($buku, $tahun, $sampai, $rinci);
        $namaBuku = BukuKas::nama($buku);
        $klasisBuku = ! empty($buku['klasis_id']) ? Klasis::find($buku['klasis_id']) : null;
        $pengesahan = PengesahanApb::untuk($buku['klasis_id'], $tahun);

        if ($request->get('export') === 'excel') {
            return $this->unduhExcel($lra, $namaBuku, $klasisBuku, $tahun, $sampai);
        }

        return view('admin.perbendaharaan.laporan.realisasi', compact('lra', 'tahun', 'sampai', 'rinci', 'namaBuku', 'buku', 'klasisBuku', 'pengesahan'));
    }

    /**
     * Pemantauan laporan bulanan (PP No. 5 Pasal 5: setiap bulan, paling lambat tanggal 10 bulan berikutnya).
     * "Dilaporkan" = bulan lalu sudah ditutup bukunya oleh bendahara.
     */
    public function pemantauan(Request $request)
    {
        $level = Wilayah::level();
        abort_unless(in_array($level, ['sinode', 'klasis'], true), 403, 'Halaman ini untuk kantor Sinode dan Klasis.');

        $klasisId = $level === 'klasis' ? Wilayah::klasisId() : ($request->filled('klasis_id') ? (int) $request->klasis_id : null);
        $baris = collect();

        if ($level === 'sinode' && ! $klasisId) {
            $baris->push(['nama' => 'Kantor Sinode', 'buku' => Periode::bukuInduk(null), 'jenis' => 'induk', 'klasis_id' => null, 'tautan' => route('admin.perbendaharaan.transaksi.index')]);
            foreach (Klasis::orderBy('nama_klasis')->get(['id', 'nama_klasis']) as $k) {
                $baris->push(['nama' => 'Klasis '.preg_replace('/^Klasis\s+/i', '', $k->nama_klasis), 'buku' => Periode::bukuInduk($k->id), 'jenis' => 'induk', 'klasis_id' => $k->id,
                    'tautan' => route('admin.perbendaharaan.transaksi.index', ['klasis_id' => $k->id]), 'rinci' => route('admin.perbendaharaan.laporan.pemantauan', ['klasis_id' => $k->id])]);
            }
        } else {
            $k = Klasis::find($klasisId);
            abort_unless($k, 404);
            $baris->push(['nama' => 'Klasis '.preg_replace('/^Klasis\s+/i', '', $k->nama_klasis).' (MPK)', 'buku' => Periode::bukuInduk($k->id), 'jenis' => 'induk', 'klasis_id' => $k->id,
                'tautan' => route('admin.perbendaharaan.transaksi.index', $level === 'sinode' ? ['klasis_id' => $k->id] : [])]);
            foreach (Jemaat::where('klasis_id', $k->id)->orderBy('nama_jemaat')->get(['id', 'nama_jemaat']) as $j) {
                $baris->push(['nama' => $j->nama_jemaat, 'buku' => Periode::bukuJemaat($j->id), 'jenis' => 'jemaat', 'jemaat_id' => $j->id,
                    'tautan' => route('admin.keuangan-jemaat.index', ['jemaat_id' => $j->id])]);
            }
        }

        $sampai = Perbendaharaan::ditutupSampai($baris->pluck('buku')->all());

        // Transaksi terakhir per buku (untuk melihat buku yang aktif dicatat).
        $terakhirInduk = TransaksiInduk::whereNull('jemaat_id')->groupBy('klasis_id')->selectRaw('klasis_id, MAX(tanggal_transaksi) as t')->pluck('t', 'klasis_id');
        $terakhirJemaat = \App\Models\TransaksiJemaat::whereIn('jemaat_id', $baris->pluck('jemaat_id')->filter())->groupBy('jemaat_id')->selectRaw('jemaat_id, MAX(tanggal) as t')->pluck('t', 'jemaat_id');
        $tahun = now()->year;
        $apb = PengesahanApb::tersedia() ? PengesahanApb::where('tahun', $tahun)->get()->keyBy(fn ($p) => (string) ($p->klasis_id ?? 'sinode')) : collect();

        $baris = $baris->map(function ($b) use ($sampai, $terakhirInduk, $terakhirJemaat, $apb) {
            $b['sampai'] = $sampai[$b['buku']] ?? null;
            $b['terakhir'] = $b['jenis'] === 'jemaat' ? ($terakhirJemaat[$b['jemaat_id']] ?? null) : ($terakhirInduk[$b['klasis_id'] ?? ''] ?? null);
            // Buku yang belum pernah dipakai tidak dianggap terlambat (mungkin belum memakai aplikasi).
            $b['status'] = $b['terakhir'] || $b['sampai'] ? Perbendaharaan::statusLaporan($b['sampai']) : 'kosong';
            if ($b['jenis'] === 'induk') {
                $b['apb'] = $apb[(string) ($b['klasis_id'] ?? 'sinode')] ?? null;
            }

            return $b;
        });

        $bulanWajib = now()->startOfMonth()->subMonth();
        $ringkas = $baris->countBy('status');

        return view('admin.perbendaharaan.laporan.pemantauan', compact('baris', 'bulanWajib', 'ringkas', 'level', 'klasisId', 'tahun'));
    }

    /** Unduh LRA sebagai Excel agar dapat dilampirkan/diolah bendahara. */
    private function unduhExcel(array $lra, string $namaBuku, ?Klasis $klasis, int $tahun, int $sampai)
    {
        $wb = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $ws = $wb->getActiveSheet()->setTitle('Realisasi');
        $badan = \App\Support\Kop::ttd(null, $klasis)['badan'];
        $periode = 'Januari – '.Carbon::create($tahun, $sampai, 1)->translatedFormat('F').' '.$tahun;
        $ws->fromArray([['REALISASI ANGGARAN PENDAPATAN DAN BELANJA'], [strtoupper($badan)], [strtoupper($periode)], []], null, 'A1');
        $r = 5;
        foreach (['Pendapatan' => 'I. PENDAPATAN', 'Belanja' => 'II. BELANJA'] as $jenis => $judul) {
            $ws->setCellValue("A{$r}", $judul);
            $ws->getStyle("A{$r}")->getFont()->setBold(true);
            $r++;
            $ws->fromArray([[$jenis === 'Pendapatan' ? 'AYAT' : 'PASAL', 'URAIAN', 'TARGET', 'REALISASI', '%', 'PENJELASAN']], null, "A{$r}");
            $ws->getStyle("A{$r}:F{$r}")->getFont()->setBold(true);
            $r++;
            foreach ($lra['susunan'][$jenis] as $bagian) {
                if ($bagian['judul']) {
                    $ws->fromArray([['BAGIAN '.$bagian['kode'], strtoupper((string) $bagian['nama']), $bagian['target'], $bagian['realisasi'], $bagian['target'] > 0 ? round($bagian['realisasi'] / $bagian['target'] * 100, 1) : null]], null, "A{$r}");
                    $ws->getStyle("A{$r}:E{$r}")->getFont()->setBold(true);
                    $r++;
                }
                $isi = collect($bagian['baris'])->map(fn ($b) => [null, $b]);
                foreach ($bagian['pos'] as $pos) {
                    $isi->push([$pos, null]);
                    foreach ($pos['baris'] as $b) {
                        $isi->push([null, $b]);
                    }
                }
                foreach ($isi as [$pos, $b]) {
                    if ($pos) {
                        $ws->fromArray([['POS '.$pos['kode'], strtoupper((string) $pos['nama']), $pos['target'], $pos['realisasi'], $pos['target'] > 0 ? round($pos['realisasi'] / $pos['target'] * 100, 1) : null]], null, "A{$r}");
                        $ws->getStyle("A{$r}:E{$r}")->getFont()->setBold(true);
                    } else {
                        $penjelasan = trim(($b->catatan ? $b->catatan."\n" : '').collect($b->rincian)->map(fn ($x) => $x['nama'].': '.number_format($x['jumlah'], 0, ',', '.').($x['bulan'] > 1 ? ' ('.$x['bulan'].' bulan)' : ''))->implode("\n"));
                        $ws->fromArray([[$b->kode, $b->nama, $b->pm ? 'PM' : $b->target, $b->realisasi, $b->persen !== null ? round($b->persen, 1) : null, $penjelasan]], null, "A{$r}");
                        $ws->getStyle("A{$r}")->getNumberFormat()->setFormatCode('@');
                    }
                    $r++;
                }
            }
            $ws->fromArray([[null, 'JUMLAH '.strtoupper($jenis), $lra['total'][$jenis]['target'], $lra['total'][$jenis]['realisasi']]], null, "A{$r}");
            $ws->getStyle("A{$r}:D{$r}")->getFont()->setBold(true);
            $r += 2;
        }
        $ws->fromArray([[null, 'Saldo per '.$lra['akhir']->translatedFormat('d F Y'), null, $lra['total']['saldo']]], null, "A{$r}");
        $ws->getStyle("A{$r}:D{$r}")->getFont()->setBold(true);
        $ws->getStyle("C5:D{$r}")->getNumberFormat()->setFormatCode('#,##0');
        $ws->getStyle("F1:F{$r}")->getAlignment()->setWrapText(true);
        foreach (['A' => 16, 'B' => 48, 'C' => 16, 'D' => 16, 'E' => 8, 'F' => 60] as $kol => $lebar) {
            $ws->getColumnDimension($kol)->setWidth($lebar);
        }

        $nama = 'Realisasi_'.preg_replace('/[^A-Za-z0-9]+/', '_', $namaBuku).'_'.$tahun.'_sd_'.str_pad((string) $sampai, 2, '0', STR_PAD_LEFT).'.xlsx';

        return response()->streamDownload(function () use ($wb) {
            (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($wb))->save('php://output');
        }, $nama, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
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
