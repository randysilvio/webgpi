<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Storage;

/**
 * Foto pada bagian-bagian halaman depan yang bisa diganti di Panel Tampilan (tab Foto Beranda).
 * Tersimpan di kolom settings.tampilan['beranda']; tanpa unggahan dipakai foto bawaan di public/aset/foto.
 * Foto bagian "Tentang" diatur di Pengaturan Situs (about_image_path), bukan di sini.
 */
class FotoBeranda
{
    public const MAKS_KB = 2048;

    /** kunci => [nama bagian, foto bawaan] */
    public const DAFTAR = [
        'visi' => ['Visi dan misi', 'kantor.jpg'],
        'layanan_1' => ['Pelayanan, panel pertama', 'persekutuan.jpg'],
        'layanan_2' => ['Pelayanan, panel kedua', 'kesaksian.jpg'],
        'layanan_3' => ['Pelayanan, panel ketiga', 'pelayanan-kasih.jpg'],
        'kontak' => ['Hubungi kantor sinode', 'kantor.jpg'],
    ];

    /** Path unggahan yang berkasnya masih ada, atau null bila memakai foto bawaan. */
    public static function unggahan(string $kunci, ?Setting $setting): ?string
    {
        $path = $setting?->tampilan['beranda'][$kunci] ?? null;

        return is_string($path) && $path !== '' && Storage::disk('public')->exists($path) ? $path : null;
    }

    public static function url(string $kunci, ?Setting $setting): ?string
    {
        if ($path = static::unggahan($kunci, $setting)) {
            return Storage::url($path);
        }

        return isset(self::DAFTAR[$kunci]) ? asset('aset/foto/'.self::DAFTAR[$kunci][1]) : null;
    }
}
