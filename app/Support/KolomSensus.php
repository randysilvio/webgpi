<?php

namespace App\Support;

/**
 * Kolom yang boleh diperbarui warga lewat link, dan penerjemah isian Kartu Keluarga (Dukcapil)
 * ke pilihan resmi aplikasi. Dipakai link pembaruan data dan pindai KK.
 */
class KolomSensus
{
    /** kunci => [label, jenis input] */
    public const KOLOM = [
        'nama_lengkap'          => ['Nama lengkap', 'text'],
        'nik'                   => ['NIK', 'nik'],
        'jenis_kelamin'         => ['Jenis kelamin', 'jk'],
        'tempat_lahir'          => ['Tempat lahir', 'text'],
        'tanggal_lahir'         => ['Tanggal lahir', 'date'],
        'status_dalam_keluarga' => ['Hubungan dalam keluarga', 'hubungan'],
        'status_pernikahan'     => ['Status pernikahan', 'nikah'],
        'golongan_darah'        => ['Golongan darah', 'darah'],
        'pendidikan_terakhir'   => ['Pendidikan terakhir', 'pendidikan'],
        'pekerjaan_utama'       => ['Pekerjaan', 'text'],
        'telepon'               => ['No. HP / WhatsApp', 'text'],
        'tanggal_baptis'        => ['Tanggal baptis', 'date'],
        'tempat_baptis'         => ['Tempat baptis', 'text'],
        'tanggal_sidi'          => ['Tanggal sidi', 'date'],
        'tempat_sidi'           => ['Tempat sidi', 'text'],
        'nama_ayah'             => ['Nama ayah', 'text'],
        'nama_ibu'              => ['Nama ibu', 'text'],
    ];

    /** Kolom keluarga (sama untuk semua anggota satu KK). */
    public const KOLOM_KELUARGA = [
        'nomor_kk'       => ['No. Kartu Keluarga', 'nik'],
        'alamat_lengkap' => ['Alamat rumah', 'text'],
    ];

    public const PILIHAN = [
        'jk'         => ['Laki-laki', 'Perempuan'],
        'hubungan'   => ['Kepala Keluarga', 'Istri', 'Anak', 'Famili Lain'],
        'nikah'      => ['Belum Menikah', 'Menikah', 'Cerai Hidup', 'Cerai Mati'],
        'darah'      => ['A', 'B', 'AB', 'O'],
        'pendidikan' => ['Tidak/Belum Sekolah', 'SD/Sederajat', 'SMP/Sederajat', 'SMA/Sederajat', 'Diploma (D1-D3)', 'Sarjana (S1)', 'Magister (S2)', 'Doktor (S3)'],
    ];

    public static function pilihan(string $kolom): array
    {
        $jenis = (self::KOLOM[$kolom] ?? self::KOLOM_KELUARGA[$kolom] ?? [null, null])[1];

        return self::PILIHAN[$jenis] ?? [];
    }

    public static function label(string $kolom): string
    {
        return (self::KOLOM[$kolom] ?? self::KOLOM_KELUARGA[$kolom] ?? [$kolom])[0];
    }

    /**
     * Rapikan satu nilai isian (dari warga atau hasil pindai KK) ke bentuk yang disimpan.
     * Nilai yang tidak dikenali untuk kolom pilihan menjadi null.
     */
    public static function rapikan(string $kolom, $nilai)
    {
        if (! is_scalar($nilai)) {
            return null;
        }
        $teks = trim(preg_replace('/\s+/', ' ', (string) $nilai));
        if ($teks === '' || $teks === '-') {
            return null;
        }
        $besar = strtoupper($teks);

        return match ($kolom) {
            'nik', 'nomor_kk' => Nik::bersihkan($teks),
            'tanggal_lahir', 'tanggal_baptis', 'tanggal_sidi' => KolomAnggota::tanggal($teks),
            'jenis_kelamin' => match (true) {
                str_starts_with($besar, 'P'), str_starts_with($besar, 'W') => 'Perempuan',
                str_starts_with($besar, 'L') => 'Laki-laki',
                default => null,
            },
            'status_dalam_keluarga' => match (true) {
                str_contains($besar, 'KEPALA') => 'Kepala Keluarga',
                str_contains($besar, 'ISTRI'), str_contains($besar, 'ISTERI') => 'Istri',
                $besar === 'ANAK', str_starts_with($besar, 'ANAK') => 'Anak',
                in_array($teks, self::PILIHAN['hubungan'], true) => $teks,
                default => 'Famili Lain',
            },
            'status_pernikahan' => match (true) {
                str_contains($besar, 'BELUM') => 'Belum Menikah',
                str_contains($besar, 'CERAI MATI'), str_contains($besar, 'JANDA'), str_contains($besar, 'DUDA') => 'Cerai Mati',
                str_contains($besar, 'CERAI') => 'Cerai Hidup',
                str_contains($besar, 'KAWIN'), str_contains($besar, 'MENIKAH') => 'Menikah',
                default => null,
            },
            'golongan_darah' => in_array(str_replace(['+', '-', ' '], '', $besar), ['A', 'B', 'AB', 'O'], true) ? str_replace(['+', '-', ' '], '', $besar) : null,
            'pendidikan_terakhir' => static::pendidikan($besar, $teks),
            'nama_lengkap', 'nama_ayah', 'nama_ibu', 'tempat_lahir', 'tempat_baptis', 'tempat_sidi' => mb_convert_case(mb_strtolower($teks), MB_CASE_TITLE),
            default => $teks,
        };
    }

    /** Isi lama dan baru dianggap sama bila hanya berbeda huruf besar/kecil, spasi, atau tanda baca. */
    public static function sama(string $kolom, $lama, $baru): bool
    {
        if (str_starts_with($kolom, 'tanggal_')) {
            return substr((string) $lama, 0, 10) === substr((string) $baru, 0, 10);
        }
        $ringkas = fn ($v) => preg_replace('/[^\p{L}\p{N}]/u', '', mb_strtolower((string) $v));

        return $ringkas($lama) === $ringkas($baru);
    }

    private static function pendidikan(string $besar, string $asli): ?string
    {
        if (in_array($asli, self::PILIHAN['pendidikan'], true)) {
            return $asli;
        }

        return match (true) {
            str_contains($besar, 'STRATA III'), str_contains($besar, 'S3'), str_contains($besar, 'DOKTOR') => 'Doktor (S3)',
            str_contains($besar, 'STRATA II'), str_contains($besar, 'S2'), str_contains($besar, 'MAGISTER') => 'Magister (S2)',
            str_contains($besar, 'DIPLOMA IV'), str_contains($besar, 'STRATA I'), str_contains($besar, 'S1'), str_contains($besar, 'SARJANA') => 'Sarjana (S1)',
            str_contains($besar, 'DIPLOMA'), str_contains($besar, 'AKADEMI') => 'Diploma (D1-D3)',
            str_contains($besar, 'SLTA'), str_contains($besar, 'SMA'), str_contains($besar, 'SMK') => 'SMA/Sederajat',
            str_contains($besar, 'SLTP'), str_contains($besar, 'SMP') => 'SMP/Sederajat',
            str_contains($besar, 'TAMAT SD') && ! str_contains($besar, 'BELUM') => 'SD/Sederajat',
            str_contains($besar, 'BELUM'), str_contains($besar, 'TIDAK') => 'Tidak/Belum Sekolah',
            default => null,
        };
    }
}
