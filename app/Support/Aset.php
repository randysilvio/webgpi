<?php

namespace App\Support;

/** Alamat berkas hasil bangun di public/aset, dengan penanda versi agar peramban memuat yang terbaru. */
class Aset
{
    public static function url(string $berkas): string
    {
        $jalur = public_path('aset/'.$berkas);

        return asset('aset/'.$berkas).(is_file($jalur) ? '?v='.substr(md5_file($jalur), 0, 10) : '');
    }
}
