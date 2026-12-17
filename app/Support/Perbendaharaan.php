<?php

namespace App\Support;

use App\Models\AnggaranInduk;
use App\Models\Jemaat;
use App\Models\Klasis;
use App\Models\MataAnggaran;
use App\Models\TransaksiInduk;
use App\Models\TutupBuku;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Perhitungan perbendaharaan kantor Sinode / Klasis menurut PP No. 5 Tata Gereja GPI Papua:
 *  - Laporan Realisasi Anggaran bersusun Bagian -> Pos -> Ayat/Pasal (format laporan MPK)
 *  - Sisa lebih tahun lalu dihitung otomatis dari Buku Kas (tidak dicatat dua kali)
 *  - Perhitungan dana titipan (urusan kas & perhitungan) yang wajib disetor
 *  - Peringatan belanja melampaui / di luar anggaran (Pasal 3 ayat 3–4)
 */
class Perbendaharaan
{
    private static array $kolom = [];

    public static function ada(string $tabel, string $kolom): bool
    {
        return self::$kolom["$tabel.$kolom"] ??= Schema::hasColumn($tabel, $kolom);
    }

    public static function lupakan(): void
    {
        self::$kolom = [];
        MataAnggaran::lupakan();
        \App\Models\PengesahanApb::lupakan();
    }

    /** Batasi query pada satu buku (tanpa memeriksa pengguna; hak akses diperiksa di controller). */
    public static function lingkup($query, array $buku)
    {
        return $query->where('klasis_id', $buku['klasis_id'] ?? null)->whereNull('jemaat_id');
    }

    /** Saldo bersih (penerimaan - pengeluaran) seluruh transaksi buku sebelum tanggal tertentu. */
    public static function saldoSebelum(array $buku, Carbon $tanggal): float
    {
        return (float) static::lingkup(TransaksiInduk::query(), $buku)
            ->join('mata_anggaran as ma', 'ma.id', '=', 'transaksi_induk.mata_anggaran_id')
            ->whereDate('transaksi_induk.tanggal_transaksi', '<', $tanggal->toDateString())
            ->selectRaw("COALESCE(SUM(CASE WHEN ma.jenis = 'Pendapatan' THEN transaksi_induk.nominal ELSE -transaksi_induk.nominal END), 0) as saldo")
            ->value('saldo');
    }

    /** Buku sudah punya transaksi pada tahun-tahun sebelumnya (sisa lebih tahun lalu dihitung otomatis). */
    public static function adaRiwayat(array $buku, int $tahun): bool
    {
        return static::lingkup(TransaksiInduk::query(), $buku)
            ->whereDate('tanggal_transaksi', '<', Carbon::create($tahun, 1, 1)->toDateString())
            ->exists();
    }

    /** Kode akun bersifat sisa lebih tahun lalu (SILPA), bila ada. */
    public static function akunSilpa(): ?MataAnggaran
    {
        if (! MataAnggaran::adaKolomSifat()) {
            return null;
        }

        return MataAnggaran::where('sifat', 'silpa')->orderBy('is_active', 'desc')->orderBy('kode')->first();
    }

    /**
     * Laporan Realisasi Anggaran satu buku, tahun $tahun s.d. akhir bulan $sampai.
     *
     * @return array{baris: Collection, susunan: array, rekap: array, total: array, titipan: Collection, peringatan: array, akhir: Carbon, saldo_bku: float}
     */
    public static function lra(array $buku, int $tahun, int $sampai = 12, bool $rinci = true): array
    {
        $awal = Carbon::create($tahun, 1, 1)->startOfDay();
        $akhir = Carbon::create($tahun, max(1, min(12, $sampai)), 1)->endOfMonth()->startOfDay();
        $adaPm = static::ada('anggaran_induk', 'pro_memori');

        $anggaran = static::lingkup(AnggaranInduk::query(), $buku)->where('tahun_anggaran', $tahun)->get()->keyBy('mata_anggaran_id');
        $trx = fn () => static::lingkup(TransaksiInduk::query(), $buku)
            ->whereDate('tanggal_transaksi', '>=', $awal->toDateString())
            ->whereDate('tanggal_transaksi', '<=', $akhir->toDateString());
        $realisasi = $trx()->groupBy('mata_anggaran_id')->selectRaw('mata_anggaran_id, SUM(nominal) as total')->pluck('total', 'mata_anggaran_id');

        $ids = $anggaran->keys()->merge($realisasi->keys())->unique();
        $akun = MataAnggaran::withTrashed()->whereIn('id', $ids)->get()->keyBy('id');

        $adaRiwayat = static::adaRiwayat($buku, $tahun);
        $carry = $adaRiwayat ? static::saldoSebelum($buku, $awal) : 0.0;
        $silpa = $adaRiwayat ? static::akunSilpa() : null;
        $peringatan = [];

        $baris = collect();
        foreach ($ids as $id) {
            $ma = $akun[$id] ?? null;
            if (! $ma) {
                continue;
            }
            $a = $anggaran[$id] ?? null;
            $real = (float) ($realisasi[$id] ?? 0);
            $otomatis = false;
            if ($silpa && (int) $ma->id === (int) $silpa->id) {
                if ($real > 0) {
                    $peringatan[] = 'Sisa lebih tahun lalu sudah dihitung otomatis dari Buku Kas (Rp '.number_format($carry, 0, ',', '.').'), tetapi juga dicatat manual sebesar Rp '
                        .number_format($real, 0, ',', '.').'. Batalkan transaksi manualnya agar tidak terhitung dua kali.';
                }
                $real += $carry;
                $otomatis = true;
            }
            $baris->push(static::baris($ma, $a, $real, $adaPm, $otomatis));
        }

        // Sisa lebih tahun lalu tetap tampil walau tidak dianggarkan, supaya Pendapatan - Belanja = saldo kas.
        if ($adaRiwayat && abs($carry) >= 1 && ! $baris->contains('otomatis', true)) {
            $ma = $silpa ?? new MataAnggaran(['kode' => '', 'nama_mata_anggaran' => 'Sisa Lebih Perhitungan Anggaran Tahun Lalu', 'jenis' => 'Pendapatan', 'sifat' => 'silpa']);
            $baris->push(static::baris($ma, null, $carry, $adaPm, true));
        }

        if ($rinci) {
            static::isiRincian($baris, $trx);
        }

        $baris = $baris->sortBy('kode', SORT_NATURAL)->values();
        $namaJudul = MataAnggaran::namaJudul();

        $susunan = [];
        $rekap = [];
        $total = [];
        foreach (['Pendapatan', 'Belanja'] as $jenis) {
            $milik = $baris->where('jenis', $jenis);
            $susunan[$jenis] = static::susun($milik, $namaJudul);
            $rekap[$jenis] = collect($susunan[$jenis])->map(fn ($b) => ['kode' => $b['kode'], 'nama' => $b['nama'], 'target' => $b['target'], 'realisasi' => $b['realisasi']])->values()->all();
            $total[$jenis] = ['target' => $milik->sum('target'), 'realisasi' => $milik->sum('realisasi')];
        }
        $total['saldo'] = $total['Pendapatan']['realisasi'] - $total['Belanja']['realisasi'];

        $saldoBku = static::saldoSebelum($buku, $akhir->copy()->addDay());
        if (abs($saldoBku - $total['saldo']) >= 1 && ! $peringatan) {
            $peringatan[] = 'Saldo laporan (Rp '.number_format($total['saldo'], 0, ',', '.').') berbeda dengan saldo Buku Kas (Rp '.number_format($saldoBku, 0, ',', '.').'). Periksa transaksi sisa lebih tahun lalu.';
        }

        return [
            'baris' => $baris,
            'susunan' => $susunan,
            'rekap' => $rekap,
            'total' => $total,
            'titipan' => static::titipan($baris),
            'peringatan' => $peringatan,
            'akhir' => $akhir,
            'saldo_bku' => $saldoBku,
        ];
    }

    private static function baris(MataAnggaran $ma, ?AnggaranInduk $a, float $real, bool $adaPm, bool $otomatis = false): object
    {
        $target = (float) ($a->jumlah_target ?? 0);
        $pm = $adaPm && $a && $a->pro_memori;

        return (object) [
            'id' => $ma->id,
            'kode' => (string) $ma->kode,
            'nama' => $ma->nama_mata_anggaran,
            'jenis' => $ma->jenis,
            'sifat' => $ma->sifat ?? null,
            'sebutan' => $ma->jenis === 'Belanja' ? 'Pasal' : 'Ayat',
            'target' => $target,
            'pm' => $pm,
            'realisasi' => $real,
            'persen' => $target > 0 ? $real / $target * 100 : null,
            'catatan' => $a->catatan ?? null,
            'di_luar' => ! $a && ! $otomatis,
            'otomatis' => $otomatis,
            'melampaui' => $ma->jenis === 'Belanja' && $target > 0 && $real > $target + 0.5,
            'rincian' => [],
        ];
    }

    /** Rincian penerimaan per jemaat/klasis asal (jumlah & banyaknya bulan), seperti kolom penjelasan laporan MPK. */
    private static function isiRincian(Collection $baris, \Closure $trx): void
    {
        $kolomJ = static::ada('transaksi_induk', 'jemaat_asal_id');
        $kolomK = static::ada('transaksi_induk', 'klasis_asal_id');
        if (! $kolomJ && ! $kolomK) {
            return;
        }

        $q = $trx()->where(fn ($w) => $w->when($kolomJ, fn ($x) => $x->orWhereNotNull('jemaat_asal_id'))->when($kolomK, fn ($x) => $x->orWhereNotNull('klasis_asal_id')))
            ->groupBy('mata_anggaran_id')
            ->selectRaw('mata_anggaran_id, SUM(nominal) as total, COUNT(DISTINCT DATE_FORMAT(tanggal_transaksi, "%Y-%m")) as bulan');
        if ($kolomJ) {
            $q->addSelect('jemaat_asal_id')->groupBy('jemaat_asal_id');
        }
        if ($kolomK) {
            $q->addSelect('klasis_asal_id')->groupBy('klasis_asal_id');
        }
        $data = $q->get();
        if ($data->isEmpty()) {
            return;
        }

        $namaJ = $kolomJ ? Jemaat::whereIn('id', $data->pluck('jemaat_asal_id')->filter())->pluck('nama_jemaat', 'id') : collect();
        $namaK = $kolomK ? Klasis::whereIn('id', $data->pluck('klasis_asal_id')->filter())->pluck('nama_klasis', 'id') : collect();
        $perAkun = $data->groupBy('mata_anggaran_id');

        foreach ($baris as $b) {
            $b->rincian = collect($perAkun[$b->id] ?? [])->map(fn ($r) => [
                'nama' => $r->jemaat_asal_id ?? null ? ($namaJ[$r->jemaat_asal_id] ?? 'Jemaat #'.$r->jemaat_asal_id)
                    : ('Klasis '.preg_replace('/^Klasis\s+/i', '', $namaK[$r->klasis_asal_id ?? 0] ?? '#'.($r->klasis_asal_id ?? ''))),
                'jumlah' => (float) $r->total,
                'bulan' => (int) $r->bulan,
            ])->sortBy('nama', SORT_NATURAL | SORT_FLAG_CASE)->values()->all();
        }
    }

    /** Susun baris menjadi Bagian -> Pos -> baris, lengkap dengan subtotal. */
    private static function susun(Collection $baris, array $namaJudul): array
    {
        $hasil = [];
        foreach ($baris as $b) {
            $kb = $b->kode !== '' ? MataAnggaran::kodeBagian($b->kode) : '';
            $kp = $b->kode !== '' ? MataAnggaran::kodePos($b->kode) : null;
            $hasil[$kb] ??= ['kode' => $kb, 'nama' => $namaJudul[$kb] ?? ($kb === '' ? 'Saldo Awal' : null), 'judul' => isset($namaJudul[$kb]), 'target' => 0.0, 'realisasi' => 0.0, 'pos' => [], 'baris' => []];
            $hasil[$kb]['target'] += $b->target;
            $hasil[$kb]['realisasi'] += $b->realisasi;

            if ($kp) {
                $hasil[$kb]['pos'][$kp] ??= ['kode' => $kp, 'nama' => $namaJudul[$kp] ?? null, 'judul' => isset($namaJudul[$kp]), 'target' => 0.0, 'realisasi' => 0.0, 'baris' => []];
                $hasil[$kb]['pos'][$kp]['target'] += $b->target;
                $hasil[$kb]['pos'][$kp]['realisasi'] += $b->realisasi;
                $hasil[$kb]['pos'][$kp]['baris'][] = $b;
            } else {
                $hasil[$kb]['baris'][] = $b;
            }
        }
        uksort($hasil, 'strnatcmp');
        foreach ($hasil as &$bg) {
            uksort($bg['pos'], 'strnatcmp');
        }

        return $hasil;
    }

    /** Dana titipan: diterima (pendapatan bersifat titipan) dibanding disetor (belanja bersifat titipan), dipasangkan menurut nama. */
    private static function titipan(Collection $baris): Collection
    {
        $kunci = fn ($nama) => preg_replace('/[^a-z0-9]/', '', strtolower($nama));

        return $baris->where('sifat', 'titipan')
            ->groupBy(fn ($b) => $kunci($b->nama))
            ->map(function ($grup) {
                $terima = $grup->where('jenis', 'Pendapatan')->sum('realisasi');
                $setor = $grup->where('jenis', 'Belanja')->sum('realisasi');

                return ['nama' => $grup->first()->nama, 'terima' => $terima, 'setor' => $setor, 'sisa' => $terima - $setor];
            })
            ->filter(fn ($t) => $t['terima'] != 0 || $t['setor'] != 0)
            ->sortBy('nama')->values();
    }

    /** Target & realisasi per kode akun untuk petunjuk di formulir transaksi. @return array<int, array{t: float, r: float, pm: bool}> */
    public static function petunjukPos(array $buku, int $tahun): array
    {
        $adaPm = static::ada('anggaran_induk', 'pro_memori');
        $real = static::lingkup(TransaksiInduk::query(), $buku)->whereYear('tanggal_transaksi', $tahun)
            ->groupBy('mata_anggaran_id')->selectRaw('mata_anggaran_id, SUM(nominal) as total')->pluck('total', 'mata_anggaran_id');

        $hasil = [];
        foreach (static::lingkup(AnggaranInduk::query(), $buku)->where('tahun_anggaran', $tahun)->get() as $a) {
            $hasil[$a->mata_anggaran_id] = ['t' => (float) $a->jumlah_target, 'r' => (float) ($real[$a->mata_anggaran_id] ?? 0), 'pm' => $adaPm && $a->pro_memori];
        }
        foreach ($real as $id => $r) {
            $hasil[$id] ??= ['t' => 0.0, 'r' => (float) $r, 'pm' => false, 'luar' => true];
        }

        return $hasil;
    }

    /** Peringatan setelah mencatat belanja (Pasal 3 ayat 3–4): di luar anggaran atau melampaui anggaran. */
    public static function peringatanBelanja(TransaksiInduk $t): ?string
    {
        $ma = $t->mataAnggaran()->withTrashed()->first();
        if (! $ma || $ma->jenis !== 'Belanja') {
            return null;
        }

        $tahun = (int) $t->tanggal_transaksi->format('Y');
        $buku = ['klasis_id' => $t->klasis_id, 'jemaat_id' => $t->jemaat_id];
        $a = static::lingkup(AnggaranInduk::query(), $buku)->where('tahun_anggaran', $tahun)->where('mata_anggaran_id', $ma->id)->first();
        $label = 'Pasal '.$ma->kode.' '.$ma->nama_mata_anggaran;

        if (! $a) {
            return "{$label} belum dianggarkan dalam APB {$tahun}. Belanja di luar anggaran harus dituangkan dalam perubahan anggaran (PP No. 5 Pasal 3 ayat 4).";
        }
        if (static::ada('anggaran_induk', 'pro_memori') && $a->pro_memori) {
            return null;
        }

        $real = (float) static::lingkup(TransaksiInduk::query(), $buku)->whereYear('tanggal_transaksi', $tahun)->where('mata_anggaran_id', $ma->id)->sum('nominal');
        if ($a->jumlah_target > 0 && $real > (float) $a->jumlah_target + 0.5) {
            $rp = fn ($n) => 'Rp '.number_format($n, 0, ',', '.');

            return "Realisasi {$label} kini {$rp($real)}, melampaui anggaran {$rp($a->jumlah_target)} (lebih {$rp($real - $a->jumlah_target)}). "
                .'Anggaran belanja adalah batas maksimal (PP No. 5 Pasal 3 ayat 3); tuangkan dalam perubahan anggaran.';
        }

        return null;
    }

    /** Tanggal terakhir yang ditutup untuk banyak buku sekaligus. @return array<string, ?Carbon> */
    public static function ditutupSampai(array $kodeBuku): array
    {
        if (! $kodeBuku) {
            return [];
        }
        $idTerakhir = TutupBuku::whereIn('buku', $kodeBuku)->groupBy('buku')->selectRaw('MAX(id) as id')->pluck('id');
        $nilai = TutupBuku::whereIn('id', $idTerakhir)->pluck('sampai_tanggal', 'buku');

        return collect($kodeBuku)->mapWithKeys(fn ($k) => [$k => isset($nilai[$k]) ? Carbon::parse($nilai[$k])->startOfDay() : null])->all();
    }

    /**
     * Status laporan bulanan (PP No. 5 Pasal 5 + Penjelasan: paling lambat tanggal 10 bulan berikutnya).
     * 'tepat' = bulan lalu sudah ditutup; 'menunggu' = belum, masih dalam batas; 'terlambat' = lewat tanggal 10.
     */
    public static function statusLaporan(?Carbon $sampai): string
    {
        $wajib = now()->startOfMonth()->subDay()->startOfDay();
        if ($sampai && $sampai->gte($wajib)) {
            return 'tepat';
        }

        return now()->day <= (int) config('perbendaharaan.batas_laporan', 10) ? 'menunggu' : 'terlambat';
    }

    /** Pasang templat kode akun baku. Hanya menambah; kode yang ada & belum dipakai diselaraskan namanya. */
    public static function pasangTemplat(): array
    {
        $hasil = ['baru' => 0, 'diselaraskan' => 0, 'bentrok' => []];
        $adaSifat = MataAnggaran::adaKolomSifat();

        DB::transaction(function () use (&$hasil, $adaSifat) {
            foreach (config('perbendaharaan.templat', []) as [$kode, $nama, $sifat]) {
                $data = ['nama_mata_anggaran' => $nama, 'jenis' => str_starts_with($kode, '2') ? 'Belanja' : 'Pendapatan', 'is_active' => true];
                if ($adaSifat) {
                    $data['sifat'] = $sifat;
                }
                $ada = MataAnggaran::withTrashed()->where('kode', $kode)->first();
                if (! $ada) {
                    MataAnggaran::create($data + ['kode' => $kode]);
                    $hasil['baru']++;

                    continue;
                }
                if (strcasecmp(trim($ada->nama_mata_anggaran), $nama) === 0 && $ada->jenis === $data['jenis']) {
                    if ($ada->trashed()) {
                        $ada->restore();
                    }
                    if ($adaSifat && $sifat && ! $ada->sifat) {
                        $ada->update(['sifat' => $sifat]);
                    }

                    continue;
                }
                $dipakai = AnggaranInduk::withTrashed()->where('mata_anggaran_id', $ada->id)->exists()
                    || TransaksiInduk::withTrashed()->where('mata_anggaran_id', $ada->id)->exists();
                if ($dipakai) {
                    $hasil['bentrok'][] = $kode.' ('.$ada->nama_mata_anggaran.')';

                    continue;
                }
                if ($ada->trashed()) {
                    $ada->restore();
                }
                $ada->update($data);
                $hasil['diselaraskan']++;
            }
        });
        MataAnggaran::lupakan();

        return $hasil;
    }
}
