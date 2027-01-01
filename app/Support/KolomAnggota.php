<?php

namespace App\Support;

use Carbon\Carbon;
use PhpOffice\PhpSpreadsheet\Shared\Date as TanggalExcel;

/**
 * Satu daftar kolom untuk templat impor, ekspor, dan impor anggota jemaat.
 * Judul kolom di Excel (mis. "Nama Lengkap") dibaca sebagai kunci (nama_lengkap),
 * sehingga file hasil ekspor dapat langsung diimpor kembali.
 */
class KolomAnggota
{
    /** kunci => [judul, keterangan / nilai yang diterima, wajib?] */
    public const KOLOM = [
        'nama_lengkap'                  => ['Nama Lengkap', 'Wajib. Nama sesuai KTP/akta.', true],
        'nik'                           => ['NIK', '16 digit. Bila diisi, dipakai untuk mencocokkan data lama.', false],
        'nomor_buku_induk'              => ['Nomor Buku Induk', 'Nomor induk jemaat.', false],
        'nomor_kk'                      => ['Nomor KK', 'Nomor Kartu Keluarga (sama untuk satu keluarga).', false],
        'kode_keluarga_internal'        => ['No. KK Jemaat', 'Nomor keluarga di jemaat, mis. FFK-01-KK-0001 (sama untuk satu keluarga). Berbeda dari Nomor KK Dukcapil yang 16 angka.', false],
        'status_dalam_keluarga'         => ['Status Dalam Keluarga', 'Kepala Keluarga / Istri / Anak / Famili Lain', false],
        'nama_kepala_keluarga'          => ['Nama Kepala Keluarga', 'Nama kepala keluarga.', false],
        'jenis_kelamin'                 => ['Jenis Kelamin', 'Laki-laki / Perempuan (boleh L / P)', false],
        'tempat_lahir'                  => ['Tempat Lahir', '', false],
        'tanggal_lahir'                 => ['Tanggal Lahir', 'Format tanggal Excel atau TTTT-BB-HH, mis. 1985-07-21', false],
        'golongan_darah'                => ['Golongan Darah', 'A / B / AB / O', false],
        'status_pernikahan'             => ['Status Pernikahan', 'Belum Menikah / Menikah / Cerai Hidup / Cerai Mati', false],
        'nama_ayah'                     => ['Nama Ayah', '', false],
        'nama_ibu'                      => ['Nama Ibu', '', false],
        'pendidikan_terakhir'           => ['Pendidikan Terakhir', 'mis. SD / SMP / SMA / D3 / S1 / S2', false],
        'pekerjaan_utama'               => ['Pekerjaan Utama', '', false],
        'alamat_lengkap'                => ['Alamat Lengkap', '', false],
        'telepon'                       => ['Telepon', 'Nomor HP/WA', false],
        'email'                         => ['Email', '', false],
        'sektor_pelayanan'              => ['Sektor Pelayanan', 'mis. Sektor 1', false],
        'unit_pelayanan'                => ['Unit Pelayanan', 'mis. Unit 1 (maks. 25 KK per unit)', false],
        'tanggal_baptis'                => ['Tanggal Baptis', 'TTTT-BB-HH', false],
        'tempat_baptis'                 => ['Tempat Baptis', '', false],
        'tanggal_sidi'                  => ['Tanggal Sidi', 'TTTT-BB-HH', false],
        'tempat_sidi'                   => ['Tempat Sidi', '', false],
        'tanggal_masuk_jemaat'          => ['Tanggal Masuk Jemaat', 'TTTT-BB-HH', false],
        'status_keanggotaan'            => ['Status Keanggotaan', 'Aktif / Tidak Aktif / Pindah / Keluar / Meninggal (kosong = Aktif)', false],
        'tanggal_meninggal'             => ['Tanggal Meninggal', 'Diisi bila status Meninggal', false],
        'asal_gereja_sebelumnya'        => ['Asal Gereja Sebelumnya', '', false],
        'nomor_atestasi'                => ['Nomor Atestasi', '', false],
        'kategori_keanggotaan'          => ['Kategori Keanggotaan', 'Anggota / Jemaat Tamu (kosong = Anggota). Keluarga pendeta diatur dari formulir.', false],
        'keterangan_kategori'           => ['Keterangan Kategori', 'Wajib untuk Jemaat Tamu: gereja asal', false],
        'jabatan_pelayan_khusus'        => ['Jabatan Pelayan Khusus', 'mis. Penatua / Diaken / Pengajar', false],
        'wadah_kategorial'              => ['Wadah Kategorial', 'PAR / PP / Perwata / Perpri / Perlansia', false],
        'keterlibatan_lain'             => ['Keterlibatan Lain', '', false],
        'status_pekerjaan_kk'           => ['Status Pekerjaan KK', '', false],
        'sektor_pekerjaan_kk'           => ['Sektor Pekerjaan KK', '', false],
        'status_kepemilikan_rumah'      => ['Status Kepemilikan Rumah', '', false],
        'kondisi_rumah'                 => ['Kondisi Rumah', 'Permanen / Semi-Permanen / Darurat/Kayu', false],
        'sumber_penerangan'             => ['Sumber Penerangan', '', false],
        'sumber_air_minum'              => ['Sumber Air Minum', '', false],
        'perkiraan_pendapatan_keluarga' => ['Perkiraan Pendapatan Keluarga', '', false],
        'rentang_pengeluaran'           => ['Rentang Pengeluaran', '', false],
        'aset_ekonomi'                  => ['Aset Ekonomi', 'Pisahkan dengan koma, mis. Perkebunan, Perikanan', false],
        'punya_smartphone'              => ['Punya Smartphone', 'Ya / Tidak', false],
        'akses_internet'                => ['Akses Internet', 'Ya / Tidak', false],
        'catatan'                       => ['Catatan', '', false],
    ];

    /** Kolom tanggal. */
    public const TANGGAL = ['tanggal_lahir', 'tanggal_baptis', 'tanggal_sidi', 'tanggal_masuk_jemaat', 'tanggal_meninggal'];

    /** Nilai pilihan: kunci => daftar nilai resmi. */
    public const PILIHAN = [
        'status_dalam_keluarga' => ['Kepala Keluarga', 'Istri', 'Anak', 'Famili Lain'],
        'jenis_kelamin'         => ['Laki-laki', 'Perempuan'],
        'status_pernikahan'     => ['Belum Menikah', 'Menikah', 'Cerai Hidup', 'Cerai Mati'],
        'status_keanggotaan'    => ['Aktif', 'Tidak Aktif', 'Pindah', 'Keluar', 'Meninggal'],
        'kategori_keanggotaan'  => ['Anggota', 'Jemaat Tamu'],
    ];

    /** Nama kolom dari templat/ekspor lama (untuk file yang sudah terlanjur diisi). */
    public const ALIAS = [
        'nama_lengkap'          => ['nama_lengkap_wajib', 'nama_keluarga', 'nama'],
        'nomor_buku_induk'      => ['nij', 'no_induk'],
        'kode_keluarga_internal' => ['no_kk_jemaat', 'kode_keluarga'],
        'status_dalam_keluarga' => ['status_keluarga', 'hubungan_keluarga', 'shdk'],
        'tanggal_lahir'         => ['tanggal_lahir_yyyy_mm_dd', 'tanggal_lahir_yyyymmdd', 'tgl_lahir'],
        'jenis_kelamin'         => ['jenis_kelamin_laki_lakiperempuan', 'jenis_kelamin_lakilakiperempuan', 'jk'],
        'status_pernikahan'     => ['status_kawin', 'status_perkawinan'],
        'alamat_lengkap'        => ['alamat'],
        'telepon'               => ['hp', 'no_hp', 'nomor_telepon'],
        'pendidikan_terakhir'   => ['pendidikan'],
        'pekerjaan_utama'       => ['pekerjaan'],
        'tanggal_baptis'        => ['tanggal_baptis_yyyy_mm_dd', 'tanggal_baptis_yyyymmdd'],
        'tanggal_sidi'          => ['tanggal_sidi_yyyy_mm_dd', 'tanggal_sidi_yyyymmdd'],
        'tanggal_masuk_jemaat'  => ['tanggal_masuk_jemaat_yyyy_mm_dd', 'tanggal_masuk_jemaat_yyyymmdd'],
        'status_keanggotaan'    => ['status_keanggotaan_aktiftidak_aktifpindahmeninggal', 'status_keanggotaan_aktif_tidak_aktif_pindah_meninggal'],
        'punya_smartphone'      => ['smartphone'],
        'akses_internet'        => ['internet'],
        'rentang_pengeluaran'   => ['pengeluaran'],
    ];

    public static function judul(): array
    {
        return array_column(self::KOLOM, 0);
    }

    /** Ambil nilai kolom dari baris impor (kunci persis, alias lama, atau judul berawalan kunci). */
    public static function ambil(array $baris, string $kunci)
    {
        if (array_key_exists($kunci, $baris)) {
            return $baris[$kunci];
        }
        foreach (self::ALIAS[$kunci] ?? [] as $alias) {
            if (array_key_exists($alias, $baris)) {
                return $baris[$alias];
            }
        }
        // Judul berketerangan, mis. "Nama Lengkap (Wajib)" -> nama_lengkap_wajib.
        foreach ($baris as $k => $v) {
            if (is_string($k) && str_starts_with($k, $kunci.'_')) {
                return $v;
            }
        }

        return null;
    }

    public static function tanggal($nilai): ?string
    {
        if ($nilai === null || $nilai === '' || in_array((string) $nilai, ['0', '-', '0000-00-00'], true)) {
            return null;
        }
        try {
            if (is_numeric($nilai)) {
                return TanggalExcel::excelToDateTimeObject($nilai)->format('Y-m-d');
            }
            $nilai = trim((string) $nilai);
            foreach (['d/m/Y', 'd-m-Y', 'd.m.Y', 'Y-m-d', 'Y/m/d'] as $format) {
                $d = \DateTime::createFromFormat('!'.$format, $nilai);
                if ($d && $d->format($format) === $nilai) {
                    return $d->format('Y-m-d');
                }
            }

            return Carbon::parse($nilai)->format('Y-m-d');
        } catch (\Throwable $e) {
            return null;
        }
    }

    /** Cocokkan isian bebas ke nilai resmi (tanpa beda huruf besar/kecil), atau null. */
    public static function pilihan(string $kunci, $nilai): ?string
    {
        $teks = strtolower(trim((string) $nilai));
        if ($teks === '') {
            return null;
        }
        if ($kunci === 'jenis_kelamin') {
            if ($teks === 'l' || str_contains($teks, 'laki') || $teks === 'pria') {
                return 'Laki-laki';
            }
            if ($teks === 'p' || str_contains($teks, 'perempuan') || $teks === 'wanita') {
                return 'Perempuan';
            }

            return null;
        }
        $samaan = [
            'kk' => 'Kepala Keluarga', 'kepala' => 'Kepala Keluarga', 'suami' => 'Kepala Keluarga',
            'isteri' => 'Istri', 'anak kandung' => 'Anak', 'famili' => 'Famili Lain', 'lainnya' => 'Famili Lain',
            'kawin' => 'Menikah', 'belum kawin' => 'Belum Menikah', 'lajang' => 'Belum Menikah', 'janda' => 'Cerai Mati', 'duda' => 'Cerai Mati',
            'pasif' => 'Tidak Aktif', 'wafat' => 'Meninggal', 'meninggal dunia' => 'Meninggal', 'tamu' => 'Jemaat Tamu',
        ];
        foreach (self::PILIHAN[$kunci] ?? [] as $resmi) {
            if (strtolower($resmi) === $teks) {
                return $resmi;
            }
        }
        $hasil = $samaan[$teks] ?? null;

        return $hasil && in_array($hasil, self::PILIHAN[$kunci] ?? [], true) ? $hasil : null;
    }

    public static function yaTidak($nilai): ?bool
    {
        $teks = strtolower(trim((string) $nilai));
        if ($teks === '') {
            return null;
        }

        return in_array($teks, ['ya', 'y', '1', 'true', 'ada', 'punya'], true) || (is_numeric($teks) && (int) $teks > 0);
    }

    /** Nilai sebuah kolom anggota untuk diekspor. */
    public static function nilaiEkspor($anggota, string $kunci)
    {
        $v = $anggota->{$kunci} ?? null;
        if (in_array($kunci, self::TANGGAL, true)) {
            return $v ? Carbon::parse($v)->format('Y-m-d') : null;
        }
        if (in_array($kunci, ['punya_smartphone', 'akses_internet'], true)) {
            return $v === null ? null : ($v ? 'Ya' : 'Tidak');
        }

        return $v;
    }
}
