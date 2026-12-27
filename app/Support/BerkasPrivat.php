<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

/**
 * Lampiran yang tidak boleh dibuka umum (SK, ijazah, surat, bukti transaksi, risalah, dokumen aset).
 * Berkas disimpan di disk "privat", di luar folder web. Alamatnya tetap /storage/<folder>/<berkas>,
 * tetapi dilayani BerkasPrivatController yang memeriksa login, peran, dan wilayah.
 * Berkas lama yang masih di disk "public" tetap dikenali sampai dipindahkan oleh migrasi.
 */
class BerkasPrivat
{
    public const DISK = 'privat';

    public const FOLDER = [
        'dokumen_pegawai', 'surat_masuk', 'surat_keluar', 'bukti_transaksi', 'bukti_transfer_liturgi',
        'risalah_sidang', 'dokumen_aset', 'foto_aset', 'wadah/kegiatan',
    ];

    /** Pola alamat untuk rute. */
    public static function pola(): string
    {
        return '(?:'.implode('|', self::FOLDER).')/[A-Za-z0-9_./-]+';
    }

    /** Nama disk tempat berkas berada, atau null bila tidak ada. */
    public static function disk(?string $jalur): ?string
    {
        if (! $jalur || str_contains($jalur, '..')) {
            return null;
        }
        foreach ([self::DISK, 'public'] as $disk) {
            if (Storage::disk($disk)->exists($jalur)) {
                return $disk;
            }
        }

        return null;
    }

    public static function hapus(?string $jalur): void
    {
        if ($disk = static::disk($jalur)) {
            Storage::disk($disk)->delete($jalur);
        }
    }
}
