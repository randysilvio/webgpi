<?php

namespace App\Support;

use App\Models\AnggotaJemaat;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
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

    /** Kepala keluarga: yang aktif lebih dulu, lalu yang ditandai kepala, lalu anggota pertama. */
    public static function kepala(Collection $keluarga): ?AnggotaJemaat
    {
        return static::kepalaAktif($keluarga) ?? $keluarga->firstWhere('status_dalam_keluarga', 'Kepala Keluarga') ?? $keluarga->first();
    }

    public static function kepalaAktif(Collection $keluarga): ?AnggotaJemaat
    {
        return $keluarga->first(fn ($a) => $a->status_dalam_keluarga === 'Kepala Keluarga' && $a->status_keanggotaan === 'Aktif');
    }

    /**
     * Jadikan seseorang kepala keluarga (mis. ibu setelah ayah meninggal). Satu keluarga satu kepala:
     * kepala lama yang masih tercatat serumah berubah menjadi $peranLama. Mengembalikan kepala lama itu.
     */
    public static function jadikanKepala(AnggotaJemaat $baru, string $peranLama = 'Famili Lain'): Collection
    {
        return DB::transaction(function () use ($baru, $peranLama) {
            $serumah = static::anggota($baru);
            $lama = $serumah->filter(fn ($a) => $a->id !== $baru->id && $a->status_dalam_keluarga === 'Kepala Keluarga')->values();
            $lama->each(fn ($a) => $a->update(['status_dalam_keluarga' => $peranLama]));
            if ($baru->status_dalam_keluarga !== 'Kepala Keluarga') {
                $baru->update(['status_dalam_keluarga' => 'Kepala Keluarga']);
            }
            // Nama kepala yang sudah tertulis di data keluarga ikut diganti.
            foreach ($serumah as $a) {
                if ($a->nama_kepala_keluarga && $a->nama_kepala_keluarga !== $baru->nama_lengkap) {
                    $a->update(['nama_kepala_keluarga' => $baru->nama_lengkap]);
                }
            }

            return $lama;
        });
    }

    /** Calon kepala keluarga: istri yang aktif, bila tidak ada anggota aktif yang tertua. */
    public static function calonKepala(Collection $keluarga): ?AnggotaJemaat
    {
        $aktif = $keluarga->where('status_keanggotaan', 'Aktif');

        return $aktif->firstWhere('status_dalam_keluarga', 'Istri')
            ?? $aktif->sortBy(fn ($a) => $a->tanggal_lahir ? substr((string) $a->tanggal_lahir, 0, 10) : '9999')->first();
    }

    /** Pesan bila masih ada anggota aktif tetapi tidak ada kepala keluarga aktif (KK-nya tidak terhitung). */
    public static function perluKepala(AnggotaJemaat $a): ?string
    {
        $keluarga = static::anggota($a);
        if (static::kepalaAktif($keluarga) || ! ($calon = static::calonKepala($keluarga))) {
            return null;
        }

        return "Keluarga ini belum punya kepala keluarga yang aktif, sehingga KK-nya tidak terhitung. Jadikan {$calon->nama_lengkap} kepala keluarga lewat halaman Sensus atau tombol \"Tindakan lain\" di biodatanya.";
    }

    /**
     * Keluarga satu jemaat yang anggotanya masih aktif tetapi tanpa kepala keluarga aktif
     * (ayah meninggal, pindah, merantau, atau beda agama).
     * Hasil: [ (object) ['anggota' => Collection aktif, 'calon' => , 'lama' => ?kepala lama] ]
     */
    public static function tanpaKepala(int $jemaatId): Collection
    {
        $kunci = fn ($a) => $a->nomor_kk ?: $a->kode_keluarga_internal;
        $semua = AnggotaJemaat::where('jemaat_id', $jemaatId)
            ->where(fn ($q) => $q->where('nomor_kk', '<>', '')->orWhere('kode_keluarga_internal', '<>', ''))
            ->orderByRaw(self::URUTAN)->orderBy('tanggal_lahir')
            ->get(['id', 'nama_lengkap', 'jemaat_id', 'nomor_kk', 'kode_keluarga_internal', 'status_dalam_keluarga', 'status_keanggotaan', 'tanggal_lahir', 'sektor_pelayanan'])
            ->groupBy($kunci);

        return $semua->filter(fn ($k) => $k->contains('status_keanggotaan', 'Aktif') && ! static::kepalaAktif($k))
            ->map(fn ($k) => (object) [
                'anggota' => $k->where('status_keanggotaan', 'Aktif')->values(),
                'calon' => static::calonKepala($k),
                'lama' => $k->firstWhere('status_dalam_keluarga', 'Kepala Keluarga'),
            ])->values();
    }

    /** Pilihan keadaan seseorang saat pindai KK/KTP. */
    public const KEADAAN = [
        'tinggal' => 'Tinggal di sini',
        'sektor_lain' => 'Tinggal di sektor/unit lain',
        'merantau' => 'Merantau (kuliah/kerja)',
        'beda_agama' => 'Beda agama',
    ];

    /** Kolom status dari keadaan: perantau dan beda agama tercatat Tidak Aktif sehingga tidak dihitung. */
    public static function statusDari(?string $keadaan, ?string $tempat = null): array
    {
        $alasan = ['merantau' => 'Merantau', 'beda_agama' => 'Beda agama'][$keadaan] ?? null;
        $isi = ['status_keanggotaan' => $alasan ? 'Tidak Aktif' : 'Aktif'];
        if (Sensus::adaKolomAlasan()) {
            $isi['alasan_tidak_aktif'] = $alasan;
            $isi['tempat_rantau'] = $keadaan === 'merantau' ? (mb_substr(trim((string) $tempat), 0, 100) ?: null) : null;
        }

        return $isi;
    }

    /** Anggota yang sektor/unitnya memang dicatat berbeda dari keluarganya (tidak ikut berubah bersama KK). */
    public static function sektorSendiri(AnggotaJemaat $a, ?AnggotaJemaat $acuan): bool
    {
        if (! $acuan || $a->id === $acuan->id || ! $a->sektor_pelayanan || ! $acuan->sektor_pelayanan) {
            return false;
        }

        return $a->sektor_pelayanan !== $acuan->sektor_pelayanan
            || ($a->unit_pelayanan && $acuan->unit_pelayanan && $a->unit_pelayanan !== $acuan->unit_pelayanan);
    }

    /** Isian sektor & unit; unit lama dikosongkan bila sektornya berganti tanpa unit baru. */
    public static function isiSektor(?string $sektor, ?string $unit, ?AnggotaJemaat $lama = null): array
    {
        $sektor = trim((string) $sektor);
        $unit = trim((string) $unit);
        $isi = [];
        if ($sektor !== '') {
            $isi['sektor_pelayanan'] = $sektor;
            if ($unit === '' && $lama && $lama->sektor_pelayanan !== $sektor) {
                $isi['unit_pelayanan'] = null;
            }
        }
        if ($unit !== '') {
            $isi['unit_pelayanan'] = $unit;
        }

        return $isi;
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
