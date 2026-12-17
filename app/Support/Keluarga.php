<?php

namespace App\Support;

use App\Models\AnggotaJemaat;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Satu keluarga = anggota satu jemaat dengan No. KK yang sama (atau kode keluarga internal bila No. KK kosong).
 * Dipakai link pembaruan data, verifikasi, dan pindai KK.
 */
class Keluarga
{
    /** Status anggota yang masih dianggap bagian keluarga di rumah. */
    public const STATUS_DI_RUMAH = ['Aktif', 'Tidak Aktif'];

    public const URUTAN = "FIELD(status_dalam_keluarga, 'Kepala Keluarga', 'Istri', 'Anak', 'Famili Lain')";

    public static function anggota(AnggotaJemaat $a): Collection
    {
        $q = AnggotaJemaat::where('jemaat_id', $a->jemaat_id)->whereIn('status_keanggotaan', self::STATUS_DI_RUMAH);
        if ($a->nomor_kk) {
            $q->where('nomor_kk', $a->nomor_kk);
        } elseif ($a->kode_keluarga_internal) {
            $q->where('kode_keluarga_internal', $a->kode_keluarga_internal);
        } else {
            $q->whereKey($a->id);
        }

        $hasil = $q->orderByRaw(self::URUTAN)->orderBy('tanggal_lahir')->get();

        return $hasil->contains('id', $a->id) ? $hasil : $hasil->prepend($a);
    }

    /** Kepala keluarga (atau anggota tertua bila belum ditandai). */
    public static function kepala(Collection $keluarga): ?AnggotaJemaat
    {
        return $keluarga->firstWhere('status_dalam_keluarga', 'Kepala Keluarga') ?? $keluarga->first();
    }

    public static function kodeBaru(): string
    {
        return 'KK-'.now()->format('Ymd').'-'.strtoupper(Str::random(4));
    }

    /** Nomor telepon untuk wa.me (format 62…), null jika tidak ada. */
    public static function nomorWa(?string $telepon): ?string
    {
        $angka = preg_replace('/\D/', '', (string) $telepon);
        if (strlen($angka) < 8) {
            return null;
        }
        if (str_starts_with($angka, '0')) {
            $angka = '62'.substr($angka, 1);
        } elseif (str_starts_with($angka, '8')) {
            $angka = '62'.$angka;
        }

        return $angka;
    }
}
