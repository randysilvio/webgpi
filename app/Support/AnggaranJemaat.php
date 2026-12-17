<?php

namespace App\Support;

use App\Models\ApbJemaat;
use App\Models\TransaksiJemaat;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Perhitungan APB Jemaat (PP No. 5 Tata Gereja GPI Papua):
 *  - Pasal 2 ayat 6 : selama APBJ belum dapat dilaksanakan, berlaku APBJ tahun lalu.
 *  - Pasal 3 ayat 3 : target pendapatan = batas minimal; anggaran belanja = batas maksimal.
 *  - Pasal 4        : perhitungan anggaran memuat anggaran, realisasi, selisih, dan penjelasannya;
 *                     perhitungan tahun berjalan disampaikan bersama rancangan APBJ tahun berikut.
 * Realisasi diambil dari Buku Kas Jemaat menurut kode ayat/pasal setiap transaksi.
 */
class AnggaranJemaat
{
    public const JENIS = ['Pendapatan' => 'Pemasukan', 'Belanja' => 'Pengeluaran'];

    /** APBJ yang berlaku untuk tahun $tahun beserta penjelasannya. @return array{apb: ?ApbJemaat, catatan: ?string, sementara: bool} */
    public static function berlaku(int $jemaatId, int $tahun): array
    {
        if (! ApbJemaat::tersedia()) {
            return ['apb' => null, 'catatan' => null, 'sementara' => false];
        }

        $ini = ApbJemaat::untuk($jemaatId, $tahun);
        if ($ini->bolehDilaksanakan()) {
            return ['apb' => $ini, 'catatan' => null, 'sementara' => false];
        }

        $lalu = ApbJemaat::untuk($jemaatId, $tahun - 1);
        if ($lalu->exists && $lalu->pos()->exists()) {
            $sebab = $ini->exists ? 'APBJ '.$tahun.' belum disahkan MPK' : 'APBJ '.$tahun.' belum disusun';

            return ['apb' => $lalu, 'sementara' => true, 'catatan' => $sebab.'; selama itu berlaku APBJ '.($tahun - 1).' (PP No. 5 Pasal 2 ayat 6).'];
        }

        if ($ini->exists) {
            return ['apb' => $ini, 'sementara' => false, 'catatan' => 'APBJ '.$tahun.' belum disahkan MPK. Angka anggaran di bawah ini masih rancangan.'];
        }

        return ['apb' => null, 'catatan' => null, 'sementara' => false];
    }

    /** Realisasi per [jenis][kode] dari Buku Kas Jemaat, tahun $tahun s.d. akhir bulan $sampai. */
    public static function realisasi(int $jemaatId, int $tahun, int $sampai = 12): array
    {
        $akhir = Carbon::create($tahun, max(1, min(12, $sampai)), 1)->endOfMonth()->toDateString();
        $baris = TransaksiJemaat::where('jemaat_id', $jemaatId)
            ->whereDate('tanggal', '>=', $tahun.'-01-01')->whereDate('tanggal', '<=', $akhir)
            ->selectRaw("jenis_transaksi, TRIM(COALESCE(kode_ayat, '')) as kode, SUM(nominal) as total, COUNT(*) as banyak")
            ->groupBy('jenis_transaksi', 'kode')->get();

        $hasil = ['Pendapatan' => [], 'Belanja' => []];
        foreach ($baris as $b) {
            $jenis = $b->jenis_transaksi === 'Pemasukan' ? 'Pendapatan' : 'Belanja';
            $kunci = static::kunci($b->kode);
            $hasil[$jenis][$kunci] = ['kode' => $b->kode, 'total' => ($hasil[$jenis][$kunci]['total'] ?? 0) + (float) $b->total, 'banyak' => ($hasil[$jenis][$kunci]['banyak'] ?? 0) + (int) $b->banyak];
        }

        return $hasil;
    }

    /** Kode dibandingkan tanpa beda huruf besar/kecil & spasi. */
    public static function kunci(?string $kode): string
    {
        return strtolower(preg_replace('/\s+/', '', (string) $kode));
    }

    /** Saldo kas jemaat (seluruh kategori) sebelum tanggal tertentu. */
    public static function saldoSebelum(int $jemaatId, string $tanggal): float
    {
        return (float) TransaksiJemaat::where('jemaat_id', $jemaatId)->whereDate('tanggal', '<', $tanggal)
            ->selectRaw("COALESCE(SUM(CASE WHEN jenis_transaksi = 'Pemasukan' THEN nominal ELSE -nominal END), 0) as s")->value('s');
    }

    /**
     * Perhitungan anggaran (realisasi dibanding anggaran) satu tahun.
     *
     * @return array{apb: ?ApbJemaat, catatan: ?string, sementara: bool, baris: array, luar: array, total: array, saldo_awal: float, saldo_akhir: float, peringatan: array, akhir: Carbon}
     */
    public static function perhitungan(int $jemaatId, int $tahun, int $sampai = 12, ?ApbJemaat $apb = null): array
    {
        $info = $apb ? ['apb' => $apb, 'catatan' => null, 'sementara' => false] : static::berlaku($jemaatId, $tahun);
        $apb = $info['apb'];
        $real = static::realisasi($jemaatId, $tahun, $sampai);
        $akhir = Carbon::create($tahun, max(1, min(12, $sampai)), 1)->endOfMonth();
        $pos = $apb ? $apb->pos : collect();

        $baris = ['Pendapatan' => [], 'Belanja' => []];
        $dipakai = ['Pendapatan' => [], 'Belanja' => []];
        foreach ($pos as $p) {
            $jenis = $p->jenis === 'Belanja' ? 'Belanja' : 'Pendapatan';
            $k = static::kunci($p->kode);
            $r = (float) ($real[$jenis][$k]['total'] ?? 0);
            $dipakai[$jenis][$k] = true;
            $selisih = $r - (float) $p->jumlah;
            $baris[$jenis][] = (object) [
                'kode' => $p->kode,
                'uraian' => $p->uraian,
                'anggaran' => (float) $p->jumlah,
                'realisasi' => $r,
                'selisih' => $selisih,
                'persen' => $p->jumlah > 0 ? $r / $p->jumlah * 100 : null,
                'keterangan' => $p->keterangan,
                // Pasal 3 ayat 3: belanja tidak boleh melampaui anggaran.
                'melampaui' => $jenis === 'Belanja' && $p->jumlah > 0 && $r > $p->jumlah + 0.5,
                'tanpa_anggaran' => $jenis === 'Belanja' && $p->jumlah <= 0 && $r > 0,
            ];
        }

        // Transaksi yang kodenya tidak ada dalam APBJ (atau tanpa kode).
        $luar = ['Pendapatan' => [], 'Belanja' => []];
        foreach ($real as $jenis => $daftar) {
            foreach ($daftar as $k => $r) {
                if (! isset($dipakai[$jenis][$k])) {
                    $luar[$jenis][] = (object) ['kode' => $r['kode'], 'realisasi' => (float) $r['total'], 'banyak' => $r['banyak']];
                }
            }
            usort($luar[$jenis], fn ($a, $b) => strnatcmp($a->kode, $b->kode));
        }

        $total = [];
        foreach (['Pendapatan', 'Belanja'] as $jenis) {
            $total[$jenis] = [
                'anggaran' => collect($baris[$jenis])->sum('anggaran'),
                'realisasi' => collect($baris[$jenis])->sum('realisasi') + collect($luar[$jenis])->sum('realisasi'),
                'luar' => collect($luar[$jenis])->sum('realisasi'),
            ];
        }

        $saldoAwal = static::saldoSebelum($jemaatId, $tahun.'-01-01');
        $saldoAkhir = $saldoAwal + $total['Pendapatan']['realisasi'] - $total['Belanja']['realisasi'];

        $peringatan = [];
        foreach ($baris['Belanja'] as $b) {
            if ($b->melampaui) {
                $peringatan[] = 'Pasal '.$b->kode.' '.$b->uraian.' melampaui anggaran sebesar Rp '.number_format($b->selisih, 0, ',', '.').'.';
            }
        }
        $luarBelanja = collect($luar['Belanja'])->filter(fn ($l) => $l->kode !== '');
        if ($luarBelanja->isNotEmpty()) {
            $peringatan[] = 'Ada belanja dengan kode yang tidak terdapat dalam APBJ ('.$luarBelanja->pluck('kode')->implode(', ').').';
        }
        if ($apb && $peringatan) {
            $peringatan[] = 'Belanja di luar atau melampaui anggaran harus dituangkan dalam perubahan anggaran yang ditetapkan dan disahkan dengan cara yang sama (PP No. 5 Pasal 3 ayat 4–5).';
        }

        return $info + compact('baris', 'luar', 'total', 'peringatan', 'akhir') + ['saldo_awal' => $saldoAwal, 'saldo_akhir' => $saldoAkhir];
    }

    /** Pilihan kode untuk formulir Buku Kas. @return Collection<int, array{jenis: string, kode: string, uraian: string}> */
    public static function pilihanKode(int $jemaatId, int $tahun): Collection
    {
        $apb = static::berlaku($jemaatId, $tahun)['apb'];

        return $apb ? $apb->pos->map(fn ($p) => ['jenis' => static::JENIS[$p->jenis] ?? 'Pemasukan', 'kode' => $p->kode, 'uraian' => $p->uraian])->values() : collect();
    }

    /** Peringatan setelah mencatat pengeluaran (Pasal 3 ayat 3–4). */
    public static function peringatanBelanja(TransaksiJemaat $t): ?string
    {
        if ($t->jenis_transaksi !== 'Pengeluaran' || ! ApbJemaat::tersedia()) {
            return null;
        }
        $tahun = (int) $t->tanggal->format('Y');
        $apb = static::berlaku((int) $t->jemaat_id, $tahun)['apb'];
        if (! $apb) {
            return null;
        }
        $kode = trim((string) $t->kode_ayat);
        if ($kode === '') {
            return 'Pengeluaran ini belum diberi kode pasal APBJ, sehingga tidak terhitung sebagai realisasi pos mana pun.';
        }
        $pos = $apb->pos->first(fn ($p) => $p->jenis === 'Belanja' && static::kunci($p->kode) === static::kunci($kode));
        if (! $pos) {
            return "Pasal {$kode} tidak terdapat dalam APBJ {$apb->tahun}. Belanja di luar anggaran harus dituangkan dalam perubahan anggaran (PP No. 5 Pasal 3 ayat 4).";
        }
        $real = (float) (static::realisasi((int) $t->jemaat_id, $tahun)['Belanja'][static::kunci($kode)]['total'] ?? 0);
        if ($pos->jumlah > 0 && $real > $pos->jumlah + 0.5) {
            $rp = fn ($n) => 'Rp '.number_format($n, 0, ',', '.');

            return "Realisasi Pasal {$pos->kode} {$pos->uraian} kini {$rp($real)}, melampaui anggaran {$rp($pos->jumlah)}. "
                .'Anggaran belanja adalah batas maksimal (PP No. 5 Pasal 3 ayat 3); tuangkan dalam perubahan anggaran.';
        }

        return null;
    }

    /** Baris awal formulir rancangan: APBJ yang sudah ada, APBJ tahun lalu, atau contoh pos. */
    public static function barisAwal(ApbJemaat $apb, ApbJemaat $lalu): array
    {
        if ($apb->exists && $apb->pos->isNotEmpty()) {
            return $apb->pos->map(fn ($p) => ['jenis' => $p->jenis, 'kode' => $p->kode, 'uraian' => $p->uraian, 'jumlah' => (float) $p->jumlah, 'keterangan' => (string) $p->keterangan])->all();
        }
        if ($lalu->exists && $lalu->pos->isNotEmpty()) {
            return $lalu->pos->map(fn ($p) => ['jenis' => $p->jenis, 'kode' => $p->kode, 'uraian' => $p->uraian, 'jumlah' => (float) $p->jumlah, 'keterangan' => ''])->all();
        }

        return collect(config('perbendaharaan.templat_jemaat', []))
            ->map(fn ($t) => ['jenis' => $t[0], 'kode' => $t[1], 'uraian' => $t[2], 'jumlah' => 0, 'keterangan' => ''])->all();
    }
}
