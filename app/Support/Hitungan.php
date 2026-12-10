<?php

namespace App\Support;

use App\Models\AnggotaJemaat;
use Illuminate\Support\Collection;

/**
 * Hitungan resmi warga jemaat (satu rumus untuk seluruh sistem).
 *
 * DIHITUNG  : status Aktif dan kategori "Anggota" -> dasar statistik dan kewajiban sentralisasi.
 * TERCATAT  : jemaat tamu dan keluarga pendeta berstatus Aktif -> dilayani, tidak dihitung.
 * KK        : anggota dihitung dengan status dalam keluarga "Kepala Keluarga".
 */
class Hitungan
{
    /**
     * Ringkasan per jemaat, dikunci dengan jemaat_id.
     * Kolom: jiwa, kk, laki, perempuan, sidi, tamu, keluarga_pendeta, pendeta (jumlah keluarga pendeta).
     *
     * @param  array<int>|null  $jemaatIds  null = semua jemaat
     */
    public static function perJemaat(?array $jemaatIds = null): Collection
    {
        $q = AnggotaJemaat::query()
            ->where('status_keanggotaan', 'Aktif')
            ->selectRaw("jemaat_id,
                SUM(kategori_keanggotaan = 'Anggota') AS jiwa,
                SUM(kategori_keanggotaan = 'Anggota' AND status_dalam_keluarga = 'Kepala Keluarga') AS kk,
                SUM(kategori_keanggotaan = 'Anggota' AND jenis_kelamin = 'Laki-laki') AS laki,
                SUM(kategori_keanggotaan = 'Anggota' AND jenis_kelamin = 'Perempuan') AS perempuan,
                SUM(kategori_keanggotaan = 'Anggota' AND tanggal_sidi IS NOT NULL) AS sidi,
                SUM(kategori_keanggotaan = 'Jemaat Tamu') AS tamu,
                SUM(kategori_keanggotaan = 'Keluarga Pendeta') AS keluarga_pendeta,
                COUNT(DISTINCT CASE WHEN kategori_keanggotaan = 'Keluarga Pendeta' THEN pegawai_id END) AS pendeta")
            ->groupBy('jemaat_id');

        if ($jemaatIds !== null) {
            $q->whereIn('jemaat_id', $jemaatIds ?: [0]);
        }

        return $q->get()->keyBy('jemaat_id')->map(fn ($r) => (object) [
            'jiwa' => (int) $r->jiwa, 'kk' => (int) $r->kk, 'laki' => (int) $r->laki, 'perempuan' => (int) $r->perempuan,
            'sidi' => (int) $r->sidi, 'tamu' => (int) $r->tamu, 'keluarga_pendeta' => (int) $r->keluarga_pendeta, 'pendeta' => (int) $r->pendeta,
        ]);
    }

    /** Ringkasan satu jemaat (nol semua bila belum ada data). */
    public static function jemaat(int $jemaatId): object
    {
        return static::perJemaat([$jemaatId])->get($jemaatId) ?? static::kosong();
    }

    public static function kosong(): object
    {
        return (object) ['jiwa' => 0, 'kk' => 0, 'laki' => 0, 'perempuan' => 0, 'sidi' => 0, 'tamu' => 0, 'keluarga_pendeta' => 0, 'pendeta' => 0];
    }
}
