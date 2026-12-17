<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * Info aplikasi Android/Windows: berkas unduhan, ukuran, dan versi yang sedang dipakai pengguna.
 * Aplikasi membuka /login?aplikasi=android-1.0.0 (atau windows-1.0.0); penanda itu disimpan di cookie
 * oleh middleware CatatAplikasi, lalu dipakai untuk memberi tahu bila ada versi lebih baru.
 */
class Aplikasi
{
    public const COOKIE = 'aplikasi_sim';
    public const PLATFORM = ['android' => 'apk', 'windows' => 'exe'];
    /** Cookie mode tampilan: "inti" (aplikasi Android: hanya pendataan) atau "lengkap". */
    public const COOKIE_MODE = 'mode_aplikasi';

    /**
     * Menu aplikasi Android (mode inti): hanya pekerjaan pendataan dan berita. Hak akses sama persis dengan versi web:
     * 'akses' = boleh membuka modul (Akses::MODUL), 'ubah' = hanya bila boleh mengubah (Akses::KELOLA). Halaman lain tetap bisa dibuka lewat
     * "Versi lengkap", jadi tidak ada fitur yang hilang; hanya tidak dibawa di menu.
     */
    public const MENU_INTI = [
        ['label' => 'Beranda', 'ikon' => 'house', 'route' => 'admin.aplikasi', 'aktif' => 'admin.aplikasi'],
        ['label' => 'Sensus & Link Keluarga', 'ikon' => 'clipboard-check', 'route' => 'admin.sensus.index', 'aktif' => 'admin.sensus.index', 'akses' => 'sensus'],
        ['label' => 'Pindai KK', 'ikon' => 'scan-line', 'route' => 'admin.sensus.pindai', 'aktif' => 'admin.sensus.pindai*', 'akses' => 'sensus', 'ubah' => 'anggota'],
        ['label' => 'Pindai KTP', 'ikon' => 'id-card', 'route' => 'admin.sensus.ktp', 'aktif' => 'admin.sensus.ktp*', 'akses' => 'sensus', 'ubah' => 'anggota'],
        ['label' => 'Antrean Verifikasi', 'ikon' => 'inbox', 'route' => 'admin.sensus.antrean', 'aktif' => 'admin.sensus.antrean', 'akses' => 'sensus', 'ubah' => 'sensus', 'lencana' => 'sensus'],
        ['label' => 'Anggota Jemaat', 'ikon' => 'users', 'route' => 'admin.anggota-jemaat.index', 'aktif' => 'admin.anggota-jemaat.*', 'akses' => 'anggota'],
        ['label' => 'Berita', 'ikon' => 'newspaper', 'route' => 'admin.posts.index', 'aktif' => 'admin.posts.*', 'akses' => 'berita', 'lencana' => 'berita'],
    ];

    public static function versi(): string
    {
        return (string) config('aplikasi.versi');
    }

    public static function namaBerkas(string $platform): string
    {
        return 'SIM-GPI-Papua-'.static::versi().'.'.static::PLATFORM[$platform];
    }

    public static function path(string $platform): string
    {
        return public_path(config('aplikasi.folder_unduh').'/'.static::namaBerkas($platform));
    }

    public static function url(string $platform): string
    {
        return asset(config('aplikasi.folder_unduh').'/'.static::namaBerkas($platform));
    }

    /** @return array<string, array{nama:string, url:string, ukuran:string, ada:bool}> */
    public static function berkas(): array
    {
        $hasil = [];
        foreach (array_keys(static::PLATFORM) as $p) {
            $path = static::path($p);
            $ada = is_file($path);
            $hasil[$p] = [
                'nama' => static::namaBerkas($p),
                'url' => static::url($p),
                'ukuran' => $ada ? number_format(filesize($path) / 1048576, 1, ',', '.').' MB' : '-',
                'ada' => $ada,
            ];
        }

        return $hasil;
    }

    /** Penanda "android-1.0.0" yang sah → [platform, versi]; selain itu null. */
    public static function urai(?string $penanda): ?array
    {
        if (! $penanda || ! preg_match('/^(android|windows)-(\d{1,3}(?:\.\d{1,3}){1,3})$/', $penanda, $m)) {
            return null;
        }

        return [$m[1], $m[2]];
    }

    /** Aplikasi yang sedang dipakai (dari cookie), atau null bila lewat peramban biasa. */
    public static function dipakai(?Request $request = null): ?array
    {
        $request ??= request();

        return static::urai($request->query('aplikasi')) ?? static::urai($request->cookie(static::COOKIE));
    }

    /** Sedang dalam mode inti (aplikasi Android)? Dipicu ?aplikasi=android-…, diingat lewat cookie. */
    public static function modeInti(?Request $request = null): bool
    {
        $request ??= request();
        $penanda = static::urai($request->query('aplikasi'));
        if ($penanda) {
            return $penanda[0] === 'android';
        }

        return $request->cookie(static::COOKIE_MODE) === 'inti';
    }

    /** Menu mode inti yang boleh dibuka pengguna saat ini. */
    public static function menuInti(): array
    {
        return array_values(array_filter(static::MENU_INTI, function ($item) {
            return \Illuminate\Support\Facades\Route::has($item['route'])
                && (! isset($item['akses']) || Akses::boleh($item['akses']))
                && (! isset($item['ubah']) || Akses::bolehUbah($item['ubah']));
        }));
    }

    /** Versi yang lebih baru tersedia untuk aplikasi yang sedang dipakai? → [platform, versiLama] */
    public static function perluPembaruan(?Request $request = null): ?array
    {
        $pakai = static::dipakai($request);
        if (! $pakai || ! version_compare($pakai[1], static::versi(), '<') || ! is_file(static::path($pakai[0]))) {
            return null;
        }

        return $pakai;
    }
}
