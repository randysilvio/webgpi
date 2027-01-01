<?php

namespace App\Support;

use App\Models\Jemaat;
use App\Models\MutasiPendeta;
use App\Models\Pegawai;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

/**
 * Sirkulasi kepegawaian menurut Peraturan Pokok No. 4 Tata Gereja GPI Papua:
 *  - Pasal 10: mutasi reguler setiap 2–4 tahun kerja; mutasi khusus sewaktu-waktu dengan alasan.
 *  - Pasal 11: pensiun pada usia 60 tahun (tidak dimutasi lagi menjelang pensiun — praktik ASN 1 tahun).
 *  - Pasal 7 : calon pegawai masa percobaan 2–3 tahun.
 *  - Pasal 9 : Daftar Urut Golongan (senioritas golongan, jabatan, pendidikan, masa kerja, usia).
 * Semua dihitung langsung dari data pegawai dan riwayat mutasi; tidak ada data yang perlu diisi dua kali.
 */
class Sirkulasi
{
    /** Kode status → [label, warna badge, saran tindakan]. Urutan = prioritas tampilan. */
    public const STATUS = [
        'pensiun'         => ['Mencapai usia pensiun', 'rose', 'Proses Emeritus/Pensiun (Pasal 11 ayat 1b).'],
        'lewat'           => ['Lewat 4 tahun di penempatan', 'rose', 'Prioritas mutasi reguler (Pasal 10 ayat 3).'],
        'lewat_percobaan' => ['Lewat masa percobaan 3 tahun', 'rose', 'Putuskan pengangkatan atau pemberhentian calon pegawai (Pasal 7–8).'],
        'jatuh_tempo'     => ['Masuk masa mutasi reguler', 'amber', 'Dapat dimutasi reguler (2–4 tahun kerja).'],
        'siap_diangkat'   => ['Dapat diangkat pegawai organik', 'amber', 'Masa percobaan ≥ 2 tahun terpenuhi (Pasal 7 ayat 3).'],
        'pra_pensiun'     => ['Persiapan pensiun', 'sky', 'Tidak dimutasi reguler; siapkan SK Emeritus/Pensiun.'],
        'tanpa_data'      => ['Tanggal penempatan belum diisi', 'slate', 'Isi TMT pegawai atau catat mutasi penempatan.'],
        'belum'           => ['Belum 2 tahun', 'emerald', 'Mutasi reguler belum boleh; hanya mutasi khusus dengan alasan.'],
        'percobaan'       => ['Masa percobaan', 'emerald', 'Calon pegawai; belum 2 tahun.'],
        'tidak_dirotasi'  => ['Tidak bertugas aktif', 'slate', 'Sedang tugas belajar/cuti; tidak masuk rotasi.'],
        'non_organik'     => ['Non-organik', 'slate', 'Pegawai honorer/kontrak ditempatkan kantor setempat; tidak masuk rotasi sinode.'],
    ];

    private static ?bool $siap = null;

    /** Tabel usulan & kolom alasan sudah ada (php artisan migrate sudah dijalankan)? */
    public static function siap(): bool
    {
        return static::$siap ??= Schema::hasTable('usulan_mutasi') && Schema::hasColumn('mutasi_pendeta', 'alasan_khusus');
    }

    public static function lupakan(): void
    {
        static::$siap = null;
    }

    public static function aturan(string $kunci, $bawaan = null)
    {
        return config('kepegawaian.'.$kunci, $bawaan);
    }

    /** Tanggal mulai di penempatan sekarang: TMT mutasi terakhir yang menempatkan, atau TMT pegawai. */
    public static function sejak(Pegawai $p, ?Collection $mutasi = null): ?Carbon
    {
        $mutasi ??= $p->relationLoaded('mutasiHistory') ? $p->mutasiHistory : $p->mutasiHistory()->get();
        $terakhir = $mutasi
            ->reject(fn (MutasiPendeta $m) => $m->keluarLayanan() || $m->menunggu)
            ->sortByDesc(fn ($m) => ($m->tanggal_efektif ?? $m->tanggal_sk)?->timestamp ?? 0)
            ->first();

        $tgl = $terakhir ? ($terakhir->tanggal_efektif ?? $terakhir->tanggal_sk) : $p->tmt_pegawai;

        return $tgl ? Carbon::parse($tgl)->startOfDay() : null;
    }

    /**
     * Analisis satu pegawai.
     *
     * @return object{kode:string,label:string,warna:string,saran:string,sejak:?Carbon,bulan:?int,usia:?int,tanggal_pensiun:?Carbon,bulan_ke_pensiun:?int,rotasi:bool}
     */
    public static function analisa(Pegawai $p, ?Carbon $hari = null): object
    {
        $hari ??= now()->startOfDay();
        $sejak = static::sejak($p);
        $bulan = $sejak ? (int) $sejak->diffInMonths($hari) : null;
        $usia = $p->tanggal_lahir ? (int) $p->tanggal_lahir->diffInYears($hari) : null;
        $tglPensiun = $p->tanggal_lahir ? Pegawai::hitungTanggalPensiun($p->tanggal_lahir, (string) $p->jenis_pegawai) : ($p->tanggal_pensiun ? Carbon::parse($p->tanggal_pensiun) : null);
        $keP = $tglPensiun ? ($tglPensiun->lessThanOrEqualTo($hari) ? 0 : (int) $hari->diffInMonths($tglPensiun) + 1) : null;

        $min = 12 * (int) static::aturan('mutasi_reguler.min_tahun', 2);
        $maks = 12 * (int) static::aturan('mutasi_reguler.maks_tahun', 4);

        $kode = match (true) {
            $p->status_aktif !== 'Aktif' => 'tidak_dirotasi',
            $tglPensiun && $keP === 0 => 'pensiun',
            $p->status_kepegawaian === 'Calon' => static::kodePercobaan($p, $hari),
            $p->status_kepegawaian !== 'Organik' => 'non_organik',
            $keP !== null && $keP <= (int) static::aturan('persiapan_pensiun_bulan', 12) => 'pra_pensiun',
            $bulan === null => 'tanpa_data',
            $bulan > $maks => 'lewat',
            $bulan >= $min => 'jatuh_tempo',
            default => 'belum',
        };
        [$label, $warna, $saran] = static::STATUS[$kode];
        if ($kode === 'tidak_dirotasi') {
            $label = $p->status_aktif;
        }

        return (object) [
            'kode' => $kode, 'label' => $label, 'warna' => $warna, 'saran' => $saran,
            'sejak' => $sejak, 'bulan' => $bulan, 'usia' => $usia, 'tanggal_pensiun' => $tglPensiun, 'bulan_ke_pensiun' => $keP,
            // Boleh diusulkan mutasi reguler? (mutasi khusus selalu boleh selama pegawai aktif dan belum pensiun)
            'reguler' => in_array($kode, ['jatuh_tempo', 'lewat'], true),
            'boleh_mutasi' => ! in_array($kode, ['tidak_dirotasi', 'pensiun'], true),
        ];
    }

    private static function kodePercobaan(Pegawai $p, Carbon $hari): string
    {
        if (! $p->tmt_pegawai) {
            return 'tanpa_data';
        }
        $bulan = (int) Carbon::parse($p->tmt_pegawai)->diffInMonths($hari);

        return match (true) {
            $bulan > 12 * (int) static::aturan('masa_percobaan.maks_tahun', 3) => 'lewat_percobaan',
            $bulan >= 12 * (int) static::aturan('masa_percobaan.min_tahun', 2) => 'siap_diangkat',
            default => 'percobaan',
        };
    }

    /** Kelas badge tema untuk warna status. */
    public static function badge(string $warna): string
    {
        return ['rose' => 'badge-bahaya', 'amber' => 'badge-peringatan', 'emerald' => 'badge-sukses', 'sky' => 'badge-brand'][$warna] ?? 'badge-netral';
    }

    /** Teks masa: "3 th 2 bl". */
    public static function masa(?int $bulan): string
    {
        if ($bulan === null) {
            return '-';
        }
        $th = intdiv($bulan, 12);
        $bl = $bulan % 12;

        return trim(($th ? $th.' th ' : '').($bl || ! $th ? $bl.' bl' : ''));
    }

    /** Pegawai yang terlihat oleh pengguna (wilayah), dengan relasi yang diperlukan. */
    public static function pegawaiWilayah()
    {
        $q = Pegawai::with(['klasis:id,nama_klasis', 'jemaat:id,nama_jemaat', 'mutasiHistory'])
            ->whereNotIn('status_aktif', Pegawai::STATUS_NONAKTIF);

        return Wilayah::scopeKolom($q);
    }

    /** Daftar pegawai + analisis, diurutkan menurut prioritas tindakan lalu masa tugas terlama. */
    public static function daftar(array $filter = []): Collection
    {
        $q = static::pegawaiWilayah();
        if (! empty($filter['klasis_id'])) {
            $q->where('klasis_id', $filter['klasis_id']);
        }
        if (! empty($filter['jenis'])) {
            $q->where('jenis_pegawai', $filter['jenis']);
        }
        if (! empty($filter['q'])) {
            $q->where(fn ($w) => $w->where('nama_lengkap', 'like', '%'.$filter['q'].'%')->orWhere('nipg', 'like', '%'.$filter['q'].'%'));
        }

        $urut = array_flip(array_keys(static::STATUS));
        $hasil = $q->get()->map(fn (Pegawai $p) => (object) ['pegawai' => $p, 'a' => static::analisa($p)]);
        if (! empty($filter['status'])) {
            $hasil = $hasil->filter(fn ($r) => $r->a->kode === $filter['status']);
        } elseif (empty($filter['semua'])) {
            $hasil = $hasil->reject(fn ($r) => $r->a->kode === 'non_organik');
        }

        return $hasil->sort(function ($x, $y) use ($urut) {
            return [$urut[$x->a->kode], -($x->a->bulan ?? -1), $x->pegawai->nama_lengkap]
                <=> [$urut[$y->a->kode], -($y->a->bulan ?? -1), $y->pegawai->nama_lengkap];
        })->values();
    }

    /** Jemaat tanpa pendeta aktif (kebutuhan formasi, Pasal 6–7), dalam wilayah pengguna. */
    public static function jemaatTanpaPendeta(): Collection
    {
        $q = Jemaat::with('klasis:id,nama_klasis')
            ->whereNotIn('id', Pegawai::where('jenis_pegawai', 'Pendeta')->where('status_aktif', 'Aktif')->whereNotNull('jemaat_id')->select('jemaat_id'));
        $kolom = ['id', 'nama_jemaat', 'klasis_id'];
        if (Schema::hasColumn('jemaat', 'status_jemaat')) {
            // Jemaat mandiri didahulukan; bakal jemaat/pos pelayanan dapat dilayani pendeta terdekat.
            $kolom[] = 'status_jemaat';
            $q->orderByRaw("CASE WHEN status_jemaat = 'Mandiri' THEN 0 ELSE 1 END");
        }

        return Wilayah::scopeKolom($q, 'id', 'klasis_id')->orderBy('klasis_id')->orderBy('nama_jemaat')->get($kolom);
    }

    // ---------------- Daftar Urut Golongan (Pasal 9) ----------------

    /** "IV/a" → 41, "III/d" → 34; tak dikenal → 0. */
    public static function nilaiGolongan(?string $gol): int
    {
        if (! $gol || ! preg_match('/^\s*(IV|III|II|I)\s*[\/\-. ]?\s*([a-e])?/i', $gol, $m)) {
            return 0;
        }
        $romawi = ['I' => 1, 'II' => 2, 'III' => 3, 'IV' => 4][strtoupper($m[1])];

        return $romawi * 10 + (isset($m[2]) && $m[2] !== '' ? ord(strtolower($m[2])) - 96 : 0);
    }

    public static function nilaiPendidikan(?string $jenjang): int
    {
        $j = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $jenjang));

        return match (true) {
            str_starts_with($j, 'S3') || str_contains($j, 'DOKTOR') => 7,
            str_starts_with($j, 'S2') || str_contains($j, 'MAGISTER') => 6,
            str_starts_with($j, 'S1') || str_starts_with($j, 'D4') || str_contains($j, 'SARJANA') => 5,
            str_starts_with($j, 'D3') => 4,
            str_starts_with($j, 'D2') || str_starts_with($j, 'D1') => 3,
            in_array($j, ['SMA', 'SMK', 'SLTA', 'MA'], true) => 2,
            $j !== '' => 1,
            default => 0,
        };
    }

    /**
     * Daftar Urut Golongan pegawai organik aktif: golongan tertinggi, lalu lama dalam golongan,
     * pendidikan, masa kerja, dan usia (Penjelasan Pasal 9 ayat 6).
     */
    public static function dug(array $filter = []): Collection
    {
        $q = Pegawai::with(['klasis:id,nama_klasis', 'jemaat:id,nama_jemaat', 'riwayatSk', 'pendidikan'])
            ->where('status_aktif', 'Aktif')->where('status_kepegawaian', 'Organik');
        Wilayah::scopeKolom($q);
        if (! empty($filter['jenis'])) {
            $q->where('jenis_pegawai', $filter['jenis']);
        }
        $hari = now()->startOfDay();
        $tahunNaik = (int) static::aturan('kenaikan_golongan_tahun', 4);

        return $q->get()->map(function (Pegawai $p) use ($hari, $tahunNaik) {
            $skGol = $p->riwayatSk->filter(fn ($s) => $s->golongan_baru && static::nilaiGolongan($s->golongan_baru) === static::nilaiGolongan($p->golongan_terakhir))
                ->sortBy('tmt_sk')->first();
            $tmtGol = $skGol?->tmt_sk;
            $pend = $p->pendidikan->sortByDesc(fn ($x) => static::nilaiPendidikan($x->jenjang))->first();
            $bulanGol = $tmtGol ? (int) Carbon::parse($tmtGol)->diffInMonths($hari) : null;
            $usia = $p->tanggal_lahir ? (int) $p->tanggal_lahir->diffInYears($hari) : null;
            $usiaPensiun = $usia !== null && $usia >= Pegawai::usiaPensiun((string) $p->jenis_pegawai);

            return (object) [
                'pegawai' => $p,
                'nilai_gol' => static::nilaiGolongan($p->golongan_terakhir),
                'tmt_gol' => $tmtGol,
                'bulan_gol' => $bulanGol,
                // Usia pensiun: kenaikan golongan diproses bersama pensiun (Pasal 5 ayat 7), bukan kenaikan reguler.
                'naik' => ! $usiaPensiun && $bulanGol !== null && $bulanGol >= 12 * $tahunNaik && static::nilaiGolongan($p->golongan_terakhir) < 45,
                'pensiun' => $usiaPensiun,
                'pendidikan' => $pend?->jenjang,
                'nilai_pend' => static::nilaiPendidikan($pend?->jenjang),
                'masa_kerja' => $p->tmt_pegawai ? (int) Carbon::parse($p->tmt_pegawai)->diffInMonths($hari) : null,
                'usia' => $usia,
            ];
        })->sort(function ($a, $b) {
            return [-$a->nilai_gol, $a->tmt_gol ? $a->tmt_gol->timestamp : PHP_INT_MAX, -$a->nilai_pend, -($a->masa_kerja ?? -1), -($a->usia ?? -1), $a->pegawai->nama_lengkap]
                <=> [-$b->nilai_gol, $b->tmt_gol ? $b->tmt_gol->timestamp : PHP_INT_MAX, -$b->nilai_pend, -($b->masa_kerja ?? -1), -($b->usia ?? -1), $b->pegawai->nama_lengkap];
        })->values();
    }
}
