<?php

namespace App\Support;

use App\Models\PopupAd;
use App\Models\Setting;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

/**
 * Tema musiman situs publik (Panel Tampilan) dan pengaturan popup pengumuman.
 *
 * Mode: otomatis (mengikuti kalender gerejawi), manual (satu tema, boleh dijadwalkan), atau mati.
 * Tema hanya mengubah warna aksen, pita ucapan, dan hiasan ringan; isi situs tidak berubah.
 */
class Tema
{
    /**
     * Daftar tema. Palet dibuat kalem dan senada dengan warna stola situs (merah, biru tua, tinta):
     * utama (tombol/tautan), tua (hover), lembut (aksen muda), pita (latar pita ucapan), aksen (warna hiasan).
     */
    public const DAFTAR = [
        'natal' => ['nama' => 'Adven & Natal', 'utama' => '#a3172b', 'tua' => '#74101f', 'lembut' => '#f3e3e5', 'pita' => '#1d4434', 'aksen' => '#d9b45a', 'efek' => 'bintang'],
        'pekabaran_injil' => ['nama' => 'Hari Pekabaran Injil di Tanah Papua', 'utama' => '#1f4690', 'tua' => '#14306e', 'lembut' => '#e1e8f5', 'pita' => '#14306e', 'aksen' => '#e8c773', 'efek' => 'cahaya'],
        'jumat_agung' => ['nama' => 'Jumat Agung', 'utama' => '#5a3368', 'tua' => '#3d2147', 'lembut' => '#ece3ef', 'pita' => '#2b1832', 'aksen' => '#b9a3c4', 'efek' => null],
        'paskah' => ['nama' => 'Paskah', 'utama' => '#9c7320', 'tua' => '#735416', 'lembut' => '#f7efdc', 'pita' => '#6b4f14', 'aksen' => '#f1dca0', 'efek' => 'kelopak'],
        'kenaikan' => ['nama' => 'Kenaikan Tuhan Yesus', 'utama' => '#17647a', 'tua' => '#104b5c', 'lembut' => '#e0eef2', 'pita' => '#104b5c', 'aksen' => '#cfe6ee', 'efek' => 'cahaya'],
        'pentakosta' => ['nama' => 'Pentakosta', 'utama' => '#b04a1c', 'tua' => '#863613', 'lembut' => '#f7e6dc', 'pita' => '#7a3012', 'aksen' => '#f2a65a', 'efek' => 'api'],
        'kemerdekaan' => ['nama' => 'HUT Kemerdekaan RI', 'utama' => '#c8102e', 'tua' => '#900c22', 'lembut' => '#fbe7ea', 'pita' => '#9b0d24', 'aksen' => '#e6c36a', 'efek' => 'konfeti'],
        'reformasi' => ['nama' => 'Hari Reformasi Gereja', 'utama' => '#8c1d33', 'tua' => '#661424', 'lembut' => '#f4e2e6', 'pita' => '#3f0b16', 'aksen' => '#d6b46a', 'efek' => null],
        'khusus' => ['nama' => 'Tema khusus', 'utama' => '#c8102e', 'tua' => '#900c22', 'lembut' => '#f6bfce', 'pita' => '#14306e', 'aksen' => '#e0be6a', 'efek' => 'konfeti'],
    ];

    /** Hiasan bergerak (kunci lama dipertahankan agar pengaturan tersimpan tetap berlaku). */
    public const EFEK = ['bintang' => 'Kilau bintang', 'cahaya' => 'Bokeh cahaya', 'kelopak' => 'Kelopak melayang', 'api' => 'Bara lembut', 'konfeti' => 'Serbuk emas'];

    /** Batas logo tematik (mis. logo HUT) yang tampil di samping logo situs. */
    public const LOGO_MAKS_KB = 1024;

    private static ?array $cache = null;

    public static function tersedia(): bool
    {
        static $ada = null;
        try {
            return $ada ??= Schema::hasColumn('settings', 'tampilan');
        } catch (\Throwable $e) {
            return false;
        }
    }

    /** Pengaturan tersimpan, digabung dengan bawaan. */
    public static function pengaturan(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }
        $bawaan = [
            'mode' => 'otomatis', 'tema' => 'natal', 'mulai' => null, 'selesai' => null,
            'efek' => true, 'pita' => true, 'ucapan' => [], 'warna' => [], 'logo' => [],
            'khusus' => ['nama' => 'Tema khusus', 'warna' => '#c8102e', 'efek' => 'konfeti'],
            'popup_jumlah' => 'semua', // semua | 3
            'popup_jeda' => 6,
        ];
        $tersimpan = [];
        if (self::tersedia()) {
            try {
                $tersimpan = Setting::query()->orderBy('id')->first()?->tampilan ?: [];
            } catch (\Throwable $e) {
                $tersimpan = [];
            }
        }

        return self::$cache = array_replace_recursive($bawaan, is_array($tersimpan) ? $tersimpan : []);
    }

    public static function lupakan(): void
    {
        self::$cache = null;
    }

    /** Tanggal Paskah (algoritma Gregorian anonim). */
    public static function paskah(int $tahun): Carbon
    {
        $a = $tahun % 19; $b = intdiv($tahun, 100); $c = $tahun % 100;
        $d = intdiv($b, 4); $e = $b % 4; $f = intdiv($b + 8, 25); $g = intdiv($b - $f + 1, 3);
        $h = (19 * $a + $b - $d - $g + 15) % 30; $i = intdiv($c, 4); $k = $c % 4;
        $l = (32 + 2 * $e + 2 * $i - $h - $k) % 7; $m = intdiv($a + 11 * $h + 22 * $l, 451);
        $bulan = intdiv($h + $l - 7 * $m + 114, 31); $hari = (($h + $l - 7 * $m + 114) % 31) + 1;

        return Carbon::create($tahun, $bulan, $hari)->startOfDay();
    }

    /** Warna liturgis dan maknanya (Tata Gereja GPI Papua, Pasal 12), menurut urutan pada stola. */
    public const LITURGIS = [
        'hijau' => ['Hijau', '#0b7a3e', 'rasa syukur dan puji-pujian'],
        'merah' => ['Merah', '#c8102e', 'keperwiraan, keberanian, kesatria, dan kepahlawanan'],
        'putih' => ['Putih', '#ffffff', 'kemurnian, kesucian, kekudusan, kedamaian, dan kesederhanaan'],
        'hitam' => ['Hitam', '#15171c', 'dukacita dan kematian'],
        'ungu' => ['Ungu', '#5e2a8c', 'penyesalan dan pertobatan'],
        'merah_muda' => ['Merah muda', '#f4a9c0', 'pengharapan dan kesukaan'],
    ];

    /**
     * Warna liturgis dan nama masa yang berlaku menurut Tata Gereja GPI Papua, Pasal 12.
     * Warna hari Minggu berlaku sampai Sabtu; hari raya di tengah minggu hanya pada harinya.
     * Minggu Sengsara dihitung tujuh minggu sebelum Paskah (I = 49 hari sebelumnya, V = 21 hari).
     *
     * @return array{0: string, 1: string}
     */
    public static function masaGerejawi(?Carbon $tgl = null): array
    {
        $t = ($tgl ?? now())->copy()->startOfDay();
        $minggu = $t->copy()->subDays($t->dayOfWeek);
        $p = static::paskah($t->year);
        $adven = Carbon::create($t->year, 12, 24)->startOfDay();
        $adven->subDays($adven->dayOfWeek + 21);   // Minggu Adven I
        $epifani = Carbon::create($t->year, 1, 6)->startOfDay();
        $epifani->addDays((7 - $epifani->dayOfWeek) % 7);   // Minggu Epifania pertama
        $hari = fn (int $n) => $p->copy()->addDays($n);

        return match (true) {
            // Hari raya pada tanggalnya
            $t->equalTo($hari(-2)) => ['hitam', 'Jumat Agung'],
            $t->equalTo($hari(39)) => ['putih', 'Kenaikan Tuhan Yesus'],
            $t->format('m-d') === '02-05' => ['merah', 'Hari Masuknya Injil di Papua'],
            $t->format('m-d') === '05-25' => ['merah', 'HUT GPI Papua dan HUT PGI'],   // GPI Papua berdiri 25 Mei 1985
            // Masa gerejawi
            $t->format('m-d') >= '12-24', $minggu->lessThanOrEqualTo($epifani) => ['putih', 'Natal dan Epifania'],
            $minggu->equalTo($adven->copy()->addDays(14)) => ['merah_muda', 'Minggu Advent III'],
            $minggu->equalTo($hari(-21)) => ['merah_muda', 'Minggu Sengsara V'],
            $minggu->greaterThanOrEqualTo($adven) => ['ungu', 'Minggu-minggu Advent'],
            $minggu->lessThan($hari(-49)) => ['hijau', 'Minggu-minggu sesudah Epifania'],
            $minggu->lessThan($p) => ['ungu', 'Minggu-minggu Sengsara'],
            $minggu->equalTo($p) => ['putih', 'Paskah'],
            $minggu->lessThan($hari(49)) => ['hijau', 'Minggu-minggu sesudah Paskah'],
            $minggu->equalTo($hari(49)) => ['merah', 'Pentakosta'],
            default => ['hijau', 'Minggu-minggu Trinitas'],
        };
    }

    public static function warnaLiturgis(?Carbon $tgl = null): string
    {
        return static::masaGerejawi($tgl)[0];
    }

    /**
     * Satu tahun gerejawi (Advent I sampai sebelum Advent I berikutnya) sebagai deretan masa yang berurutan.
     *
     * @return array<int, array{warna: string, nama: string, mulai: Carbon, selesai: Carbon, hari: int, kini: bool}>
     */
    public static function tahunGerejawi(?Carbon $tgl = null): array
    {
        $kini = ($tgl ?? now())->copy()->startOfDay();
        $adven = function (int $tahun) {
            $n = Carbon::create($tahun, 12, 24)->startOfDay();

            return $n->subDays($n->dayOfWeek + 21);
        };
        $mulai = $kini->lessThan($adven($kini->year)) ? $adven($kini->year - 1) : $adven($kini->year);
        $akhir = $adven($mulai->year + 1);

        $masa = [];
        for ($t = $mulai->copy(); $t->lessThan($akhir); $t->addDay()) {
            [$warna, $nama] = static::masaGerejawi($t);
            $n = count($masa) - 1;
            if ($n < 0 || $masa[$n]['nama'] !== $nama) {
                $masa[] = ['warna' => $warna, 'nama' => $nama, 'mulai' => $t->copy(), 'selesai' => $t->copy(), 'hari' => 0, 'kini' => false];
                $n++;
            }
            $masa[$n]['selesai'] = $t->copy();
            $masa[$n]['hari']++;
            $masa[$n]['kini'] = $masa[$n]['kini'] || $t->equalTo($kini);
        }

        return $masa;
    }

    /** Tema menurut kalender gerejawi untuk tanggal tertentu (mode otomatis). */
    public static function menurutKalender(?Carbon $tgl = null): ?string
    {
        $t = ($tgl ?? now())->copy()->startOfDay();
        $y = $t->year;
        $p = static::paskah($y);
        $antara = fn (Carbon $a, Carbon $b) => $t->betweenIncluded($a, $b);

        return match (true) {
            $t->month === 12 || ($t->month === 1 && $t->day <= 6) => 'natal',
            $antara(Carbon::create($y, 2, 1), Carbon::create($y, 2, 5)) => 'pekabaran_injil',
            $antara($p->copy()->subDays(3), $p->copy()->subDay()) => 'jumat_agung',
            $antara($p, $p->copy()->addDays(7)) => 'paskah',
            $antara($p->copy()->addDays(38), $p->copy()->addDays(40)) => 'kenaikan',
            $antara($p->copy()->addDays(48), $p->copy()->addDays(50)) => 'pentakosta',
            $antara(Carbon::create($y, 8, 10), Carbon::create($y, 8, 20)) => 'kemerdekaan',
            $antara(Carbon::create($y, 10, 25), Carbon::create($y, 10, 31)) => 'reformasi',
            default => null,
        };
    }

    /** Jadwal tema otomatis dalam satu tahun (untuk ditampilkan di panel). */
    public static function kalender(int $tahun): array
    {
        $p = static::paskah($tahun);

        return [
            ['kunci' => 'pekabaran_injil', 'mulai' => Carbon::create($tahun, 2, 1), 'selesai' => Carbon::create($tahun, 2, 5)],
            ['kunci' => 'jumat_agung', 'mulai' => $p->copy()->subDays(3), 'selesai' => $p->copy()->subDay()],
            ['kunci' => 'paskah', 'mulai' => $p->copy(), 'selesai' => $p->copy()->addDays(7)],
            ['kunci' => 'kenaikan', 'mulai' => $p->copy()->addDays(38), 'selesai' => $p->copy()->addDays(40)],
            ['kunci' => 'pentakosta', 'mulai' => $p->copy()->addDays(48), 'selesai' => $p->copy()->addDays(50)],
            ['kunci' => 'kemerdekaan', 'mulai' => Carbon::create($tahun, 8, 10), 'selesai' => Carbon::create($tahun, 8, 20)],
            ['kunci' => 'reformasi', 'mulai' => Carbon::create($tahun, 10, 25), 'selesai' => Carbon::create($tahun, 10, 31)],
            ['kunci' => 'natal', 'mulai' => Carbon::create($tahun, 12, 1), 'selesai' => Carbon::create($tahun + 1, 1, 6)],
        ];
    }

    /** Ucapan bawaan, menyesuaikan tanggal (mis. Natal → Tahun Baru setelah 31 Desember). */
    public static function ucapanBawaan(string $kunci, ?Carbon $tgl = null): string
    {
        $t = $tgl ?? now();

        return match ($kunci) {
            'natal' => $t->month === 1 ? 'Selamat Tahun Baru '.$t->year
                : ($t->day >= 25 ? 'Selamat Hari Natal '.$t->year.' dan Tahun Baru '.($t->year + 1) : 'Selamat Menyambut Natal '.$t->year),
            'pekabaran_injil' => 'Selamat Hari Pekabaran Injil di Tanah Papua ke-'.($t->year - 1855),
            'jumat_agung' => 'Selamat Memperingati Jumat Agung',
            'paskah' => 'Selamat Paskah '.$t->year.' — Kristus Telah Bangkit',
            'kenaikan' => 'Selamat Memperingati Kenaikan Tuhan Yesus Kristus',
            'pentakosta' => 'Selamat Hari Pentakosta',
            'kemerdekaan' => 'Dirgahayu Republik Indonesia ke-'.($t->year - 1945),
            'reformasi' => 'Selamat Hari Reformasi Gereja',
            default => '',
        };
    }

    /**
     * Tema yang sedang berlaku untuk situs publik, atau null.
     * $pratinjau: kunci tema untuk dilihat admin tanpa menyimpan.
     */
    public static function aktif(?Carbon $tgl = null, ?string $pratinjau = null): ?array
    {
        $tgl ??= now();
        $set = static::pengaturan();
        $kunci = null;

        if ($pratinjau && isset(self::DAFTAR[$pratinjau])) {
            $kunci = $pratinjau;
        } elseif ($set['mode'] === 'manual' && isset(self::DAFTAR[$set['tema']])) {
            $mulai = $set['mulai'] ? Carbon::parse($set['mulai'])->startOfDay() : null;
            $selesai = $set['selesai'] ? Carbon::parse($set['selesai'])->endOfDay() : null;
            $dalamJadwal = (! $mulai || $tgl->gte($mulai)) && (! $selesai || $tgl->lte($selesai));
            // Di luar jadwal: kembali mengikuti kalender gerejawi.
            $kunci = $dalamJadwal ? $set['tema'] : static::menurutKalender($tgl);
        } elseif ($set['mode'] === 'otomatis') {
            $kunci = static::menurutKalender($tgl);
        }

        if (! $kunci) {
            return null;
        }

        $tema = static::warnaTema($kunci);
        if ($kunci === 'khusus') {
            $tema['nama'] = $set['khusus']['nama'] ?: $tema['nama'];
            $efek = $set['khusus']['efek'] ?? null;
            $tema['efek'] = isset(self::EFEK[$efek]) ? $efek : null;
        }
        $tema['logo'] = static::logoUrl($kunci);

        $ucapan = trim((string) ($set['ucapan'][$kunci] ?? '')) ?: static::ucapanBawaan($kunci, $tgl);

        return $tema + [
            'kunci' => $kunci,
            'ucapan' => $ucapan,
            'tampil_pita' => (bool) $set['pita'] && $ucapan !== '',
            'tampil_efek' => (bool) $set['efek'] && $tema['efek'],
        ];
    }

    /**
     * Data tema dengan warna custom dari Panel Tampilan (bila ada).
     * Warna utama custom menurunkan warna hover & aksen muda; pita boleh diatur sendiri.
     */
    public static function warnaTema(string $kunci): array
    {
        $tema = self::DAFTAR[$kunci];
        $set = static::pengaturan();
        $hex = fn ($v) => is_string($v) && preg_match('/^#[0-9a-fA-F]{6}$/', $v) ? strtolower($v) : null;

        $utama = $hex($set['warna'][$kunci]['utama'] ?? null);
        $pita = $hex($set['warna'][$kunci]['pita'] ?? null);
        if ($kunci === 'khusus') {
            // Tema khusus: warna dipilih di kotak tema khusus (kompatibel dengan pengaturan lama).
            $utama ??= $hex($set['khusus']['warna'] ?? null);
            $pita ??= $utama ? static::gelapkan($utama, .45) : null;
        }
        if ($utama) {
            $tema = array_merge($tema, ['utama' => $utama, 'tua' => static::gelapkan($utama, .3), 'lembut' => static::terangkan($utama, .88)]);
        }
        if ($pita) {
            $tema['pita'] = $pita;
        }
        $tema['custom'] = (bool) ($hex($set['warna'][$kunci]['utama'] ?? null) || $hex($set['warna'][$kunci]['pita'] ?? null));

        return $tema;
    }

    /** URL logo tematik sebuah tema, atau null. */
    public static function logoUrl(string $kunci): ?string
    {
        $path = static::pengaturan()['logo'][$kunci] ?? null;
        try {
            return is_string($path) && $path !== '' && \Illuminate\Support\Facades\Storage::disk('public')->exists($path)
                ? \Illuminate\Support\Facades\Storage::url($path) : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /** Popup yang sedang tayang di tempat tertentu (publik | admin), sesuai pengaturan jumlah. */
    public static function popup(string $tempat): Collection
    {
        try {
            $q = PopupAd::where('is_active', true)
                ->whereDate('mulai_tanggal', '<=', now())
                ->whereDate('selesai_tanggal', '>=', now())
                ->orderByDesc('mulai_tanggal')->orderByDesc('id');
            if (Schema::hasColumn('popup_ads', 'tampil_di')) {
                $q->whereIn('tampil_di', ['semua', $tempat]);
            }
            if ((string) static::pengaturan()['popup_jumlah'] === '3') {
                $q->limit(3);
            }

            return $q->get();
        } catch (\Throwable $e) {
            return collect(); // tabel belum dimigrasi
        }
    }

    /** Apakah tepi gambar popup bening (dibaca dari piksel; lihat App\Support\Gambar). */
    public static function transparan(?string $path): bool
    {
        return Gambar::transparan($path);
    }

    private static function gelapkan(string $hex, float $n): string
    {
        return static::campur($hex, '#000000', $n);
    }

    private static function terangkan(string $hex, float $n): string
    {
        return static::campur($hex, '#ffffff', $n);
    }

    private static function campur(string $a, string $b, float $n): string
    {
        $x = sscanf($a, '#%02x%02x%02x');
        $y = sscanf($b, '#%02x%02x%02x');

        return sprintf('#%02x%02x%02x', ...array_map(fn ($i) => (int) round($x[$i] + ($y[$i] - $x[$i]) * $n), [0, 1, 2]));
    }
}
