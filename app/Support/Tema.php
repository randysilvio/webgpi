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
    /** Daftar tema. Warna: utama (tombol/tautan), tua (hover), lembut (aksen muda). */
    public const DAFTAR = [
        'natal' => ['nama' => 'Adven & Natal', 'utama' => '#b3121f', 'tua' => '#7f0d16', 'lembut' => '#cfe8d5', 'pita' => '#14532d', 'efek' => 'bintang'],
        'pekabaran_injil' => ['nama' => 'Hari Pekabaran Injil di Tanah Papua', 'utama' => '#1d4ed8', 'tua' => '#1e3a8a', 'lembut' => '#dbeafe', 'pita' => '#1e3a8a', 'efek' => 'cahaya'],
        'jumat_agung' => ['nama' => 'Jumat Agung', 'utama' => '#5b2a6e', 'tua' => '#3b1a48', 'lembut' => '#e9d8f0', 'pita' => '#2a1433', 'efek' => null],
        'paskah' => ['nama' => 'Paskah', 'utama' => '#b7791f', 'tua' => '#8a5a12', 'lembut' => '#fdf3d7', 'pita' => '#7c5a10', 'efek' => 'kelopak'],
        'kenaikan' => ['nama' => 'Kenaikan Tuhan Yesus', 'utama' => '#0e7490', 'tua' => '#155e75', 'lembut' => '#d6f1f7', 'pita' => '#155e75', 'efek' => 'cahaya'],
        'pentakosta' => ['nama' => 'Pentakosta', 'utama' => '#c2410c', 'tua' => '#9a3412', 'lembut' => '#ffe4cc', 'pita' => '#9a3412', 'efek' => 'api'],
        'kemerdekaan' => ['nama' => 'HUT Kemerdekaan RI', 'utama' => '#d0021b', 'tua' => '#9b0014', 'lembut' => '#fde2e4', 'pita' => '#b00016', 'efek' => 'konfeti'],
        'reformasi' => ['nama' => 'Hari Reformasi Gereja', 'utama' => '#9f1239', 'tua' => '#701a2e', 'lembut' => '#fbe2e8', 'pita' => '#4c0519', 'efek' => null],
        'khusus' => ['nama' => 'Tema khusus', 'utama' => '#c8102e', 'tua' => '#900c22', 'lembut' => '#f6bfce', 'pita' => '#14306e', 'efek' => 'konfeti'],
    ];

    public const EFEK = ['bintang' => 'Bintang jatuh', 'kelopak' => 'Kelopak bunga', 'api' => 'Bara api', 'konfeti' => 'Konfeti', 'cahaya' => 'Kilau cahaya'];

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
            'efek' => true, 'pita' => true, 'ucapan' => [],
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

        $tema = self::DAFTAR[$kunci];
        if ($kunci === 'khusus') {
            $warna = preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($set['khusus']['warna'] ?? '')) ? $set['khusus']['warna'] : $tema['utama'];
            $tema = array_merge($tema, ['nama' => $set['khusus']['nama'] ?: $tema['nama'], 'utama' => $warna, 'tua' => static::gelapkan($warna, .3), 'lembut' => static::terangkan($warna, .82), 'pita' => static::gelapkan($warna, .45)]);
            $efek = $set['khusus']['efek'] ?? null;
            $tema['efek'] = isset(self::EFEK[$efek]) ? $efek : null;
        }

        $ucapan = trim((string) ($set['ucapan'][$kunci] ?? '')) ?: static::ucapanBawaan($kunci, $tgl);

        return $tema + [
            'kunci' => $kunci,
            'ucapan' => $ucapan,
            'tampil_pita' => (bool) $set['pita'] && $ucapan !== '',
            'tampil_efek' => (bool) $set['efek'] && $tema['efek'],
        ];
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

    /**
     * Apakah gambar popup punya latar transparan (PNG dengan alfa/tRNS, WebP beralfa)?
     * Dibaca dari kepala berkas, jadi gambar lama pun terdeteksi tanpa kolom tambahan.
     */
    public static function transparan(?string $path): bool
    {
        if (! $path) {
            return false;
        }
        $berkas = \Illuminate\Support\Facades\Storage::disk('public')->path($path);
        if (! is_file($berkas) || ! ($f = @fopen($berkas, 'rb'))) {
            return false;
        }
        $kepala = fread($f, 4096);
        fclose($f);

        if (str_starts_with($kepala, "\x89PNG")) {
            $jenisWarna = ord($kepala[25] ?? "\0");
            $idat = strpos($kepala, 'IDAT');

            return in_array($jenisWarna, [4, 6], true) || (($t = strpos($kepala, 'tRNS')) !== false && ($idat === false || $t < $idat));
        }
        if (str_starts_with($kepala, 'RIFF') && substr($kepala, 8, 4) === 'WEBP') {
            $potong = substr($kepala, 12, 4);

            return ($potong === 'VP8X' && (ord($kepala[20] ?? "\0") & 0x10)) || $potong === 'VP8L';
        }

        return false;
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
