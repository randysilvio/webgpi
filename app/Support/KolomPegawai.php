<?php

namespace App\Support;

use App\Models\Pegawai;

/** Kolom templat dan impor pegawai. Satu sumber untuk lembar Data, Keluarga, dan Petunjuk. */
class KolomPegawai
{
    /** kunci => [judul, keterangan, wajib] */
    public const DATA = [
        'nipg'                         => ['NIPG', 'Maksimal 20 karakter. Bila kosong, diberi nomor sementara BELUM-0001 dan seterusnya sampai diisi petugas.', false],
        'gelar_depan'                  => ['Gelar Depan', 'Misalnya Pdt.', false],
        'nama_lengkap'                 => ['Nama Lengkap', 'Wajib, tanpa gelar.', true],
        'gelar_belakang'               => ['Gelar Belakang', 'Misalnya S.Th', false],
        'jenis_pegawai'                => ['Jenis Pegawai', '', true],
        'status_kepegawaian'           => ['Status Kepegawaian', '', true],
        'status_aktif'                 => ['Status Aktif', 'Kosong = Aktif.', false],
        'kode_jemaat'                  => ['Kode Jemaat', 'Jemaat tempat tugas menurut SK, misalnya FFK-05. Lebih diutamakan daripada nama. Kosongkan bila hanya beribadah di sana.', false],
        'nama_klasis'                  => ['Nama Klasis', 'Kosong untuk kantor sinode.', false],
        'nama_jemaat'                  => ['Nama Jemaat', 'Kosong bila bertugas di kantor klasis atau sinode.', false],
        'kode_jemaat_ibadah'           => ['Kode Jemaat Ibadah', 'Jemaat tempat beribadah saja, bukan tempat tugas. Ketua Majelis Jemaat ditetapkan di menu Struktur Organisasi.', false],
        'nama_jemaat_ibadah'           => ['Nama Jemaat Ibadah', 'Keterangan untuk dibaca; yang dipakai adalah kodenya.', false],
        'jenis_kelamin'                => ['Jenis Kelamin', 'L / P', true],
        'tempat_lahir'                 => ['Tempat Lahir', '', false],
        'tanggal_lahir'                => ['Tanggal Lahir', 'TTTT-BB-HH', true],
        'status_pernikahan'            => ['Status Pernikahan', '', false],
        'golongan_darah'               => ['Golongan Darah', '', false],
        'nik_ktp'                      => ['NIK KTP', '16 digit', false],
        'alamat_domisili'              => ['Alamat Domisili', '', false],
        'no_hp'                        => ['No HP', '', false],
        'email'                        => ['Email', 'Impor tidak membuat akun login.', false],
        'golongan_terakhir'            => ['Golongan Terakhir', '', false],
        'jabatan_terakhir'             => ['Jabatan Terakhir', '', false],
        'tmt_pegawai'                  => ['TMT Pegawai', 'TTTT-BB-HH', false],
        'tanggal_tahbisan'             => ['Tanggal Tahbisan', 'TTTT-BB-HH, khusus pendeta', false],
        'tempat_tahbisan'              => ['Tempat Tahbisan', 'Khusus pendeta', false],
        'nomor_sk_kependetaan'         => ['Nomor SK Kependetaan', 'Khusus pendeta', false],
        'pendidikan_teologi_terakhir'  => ['Pendidikan Teologi Terakhir', '', false],
        'institusi_pendidikan_teologi' => ['Institusi Pendidikan Teologi', '', false],
        'npwp'                         => ['NPWP', '', false],
        'no_bpjs_kesehatan'            => ['No BPJS Kesehatan', '', false],
        'no_bpjs_ketenagakerjaan'      => ['No BPJS Ketenagakerjaan', '', false],
        'catatan_khusus'               => ['Catatan Khusus', '', false],
    ];

    public const KELUARGA = [
        'nama_pegawai'          => ['Nama Pegawai', 'Sama dengan Nama Lengkap di lembar Data.', true],
        'tanggal_lahir_pegawai' => ['Tanggal Lahir Pegawai', 'Sama dengan lembar Data.', true],
        'nama_lengkap'          => ['Nama Lengkap', 'Nama anggota keluarga.', true],
        'hubungan'              => ['Hubungan', 'Suami / Istri / Anak', true],
        'jenis_kelamin'         => ['Jenis Kelamin', 'L / P', false],
        'tempat_lahir'          => ['Tempat Lahir', '', false],
        'tanggal_lahir'         => ['Tanggal Lahir', 'TTTT-BB-HH', false],
        'pendidikan_terakhir'   => ['Pendidikan Terakhir', '', false],
        'pekerjaan'             => ['Pekerjaan', '', false],
    ];

    public const TANGGAL = ['tanggal_lahir', 'tmt_pegawai', 'tanggal_tahbisan'];

    /** Isian baku kolom pilihan. */
    public static function pilihan(string $kunci): array
    {
        return match ($kunci) {
            'jenis_pegawai' => array_keys(Pegawai::JENIS_PEGAWAI),
            'status_kepegawaian' => array_keys(Pegawai::STATUS_KEPEGAWAIAN),
            'status_aktif' => array_keys(Pegawai::STATUS_AKTIF),
            default => [],
        };
    }

    public static function keterangan(string $kunci): string
    {
        return trim(implode(' / ', self::pilihan($kunci)).'. '.self::DATA[$kunci][1], '. ');
    }
}
