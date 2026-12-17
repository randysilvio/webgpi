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
