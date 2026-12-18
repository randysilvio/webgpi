<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Auth;

/**
 * Matriks hak akses per modul (berdasarkan pembagian bidang Sinode GPI Papua).
 * Dipakai bersama oleh routes/web.php (middleware role:...) dan menu sidebar,
 * sehingga apa yang terlihat di menu selalu sama dengan apa yang diizinkan server.
 *
 *  Bidang 1 : Pelayanan & Pendidikan (sakramen, tata gereja, liturgi, jurnal)
 *  Bidang 2 : Keuangan & Pembangunan (perbendaharaan, aset)
 *  Bidang 3 : Organisasi (kepegawaian, mutasi, data wilayah)
 *  Bidang 4 : Kominfo (website, pengumuman, pesan, pengaturan)
 *
 * MODUL  = siapa yang boleh MEMBUKA modul (melihat).
 * KELOLA = siapa yang boleh MENGUBAH data modul. Satu modul satu pemilik di tingkat
 *          sinode, ditambah kantor klasis/jemaat untuk wilayahnya sendiri. Peran lain
 *          yang tercantum di MODUL hanya membaca (pengawasan), sehingga tidak ada dua
 *          bidang yang mengubah data yang sama.
 */
class Akses
{
    public const PENGURUS_WADAH = ['Pengurus Wadah Sinode', 'Pengurus Wadah Klasis', 'Pengurus Wadah Jemaat'];

    public const SEMUA_ADMIN = ['Super Admin', 'Admin Sinode', 'Admin Bidang 1', 'Admin Bidang 2', 'Admin Bidang 3', 'Admin Bidang 4', 'Admin Klasis', 'Admin Jemaat'];

    public const MODUL = [
        // Pelayanan
        'sakramen'          => ['Super Admin', 'Admin Sinode', 'Admin Bidang 1', 'Admin Klasis', 'Admin Jemaat', 'Pendeta'],
        // Pendeta membaca pejabat & risalah jemaatnya (Tata Gereja: pendeta ketua majelis jemaat).
        'tata_gereja'       => ['Super Admin', 'Admin Sinode', 'Admin Bidang 1', 'Admin Klasis', 'Admin Jemaat', 'Pendeta'],
        // Buku hasil sidang/rapat kerja klasis: disusun sekretariat klasis, diawasi sinode, dibaca jemaat.
        'buku_sidang'       => ['Super Admin', 'Admin Sinode', 'Admin Bidang 1', 'Admin Bidang 2', 'Admin Bidang 3', 'Admin Klasis', 'Admin Jemaat'],
        // Struktur organisasi MPS/MPK/Majelis: semua kantor membaca, pemilik lingkup mengubah (dibatasi di controller).
        'struktur'          => ['Super Admin', 'Admin Sinode', 'Admin Bidang 1', 'Admin Bidang 2', 'Admin Bidang 3', 'Admin Bidang 4', 'Admin Klasis', 'Admin Jemaat', 'Pendeta'],
        'jurnal'            => ['Super Admin', 'Admin Bidang 1', 'Admin Klasis', 'Pendeta'],
        'bursa'             => ['Super Admin', 'Admin Bidang 1', 'Pendeta'],
        // Disiplin gereja (PK 1): Pendeta = Ketua Majelis Jemaat, Admin Klasis = MPK, sinode = MPS.
        // Admin Jemaat tidak membuka modul ini demi kerahasiaan penggembalaan.
        // Pemilihan Penatua & Diaken (PK 5): Majelis Jemaat menjalankan, MPK mengesahkan DPT, sinode memantau.
        'pemilihan'         => ['Super Admin', 'Admin Sinode', 'Admin Bidang 1', 'Admin Klasis', 'Admin Jemaat', 'Pendeta'],
        // Laporan triwulan & visitasi (PP 1 Pasal 8; PP Klasis): jemaat -> MPK -> MPS.
        'triwulan'          => ['Super Admin', 'Admin Sinode', 'Admin Bidang 1', 'Admin Klasis', 'Admin Jemaat', 'Pendeta'],
        'visitasi'          => ['Super Admin', 'Admin Sinode', 'Admin Bidang 1', 'Admin Klasis', 'Admin Jemaat', 'Pendeta'],
        'disiplin'          => ['Super Admin', 'Admin Sinode', 'Admin Bidang 1', 'Admin Bidang 3', 'Admin Klasis', 'Pendeta'],

        // Keuangan
        'keuangan_induk'    => ['Super Admin', 'Admin Sinode', 'Admin Bidang 2', 'Admin Klasis'],
        'keuangan_jemaat'   => ['Super Admin', 'Admin Sinode', 'Admin Bidang 2', 'Admin Klasis', 'Admin Jemaat'],
        'mata_anggaran'     => ['Super Admin', 'Admin Sinode', 'Admin Bidang 2'],
        'keuangan_pantau'   => ['Super Admin', 'Admin Sinode', 'Admin Bidang 2', 'Admin Klasis'],
        // Pemeriksaan BPP (PK 3): diminta pimpinan, dicatat kantor yang meminta.
        'bpp'               => ['Super Admin', 'Admin Sinode', 'Admin Bidang 2', 'Admin Klasis', 'Admin Jemaat', 'Pendeta'],
        'aset'              => ['Super Admin', 'Admin Sinode', 'Admin Bidang 2', 'Admin Klasis', 'Admin Jemaat'],

        // Organisasi
        'pegawai_lihat'     => ['Super Admin', 'Admin Sinode', 'Admin Bidang 3', 'Admin Klasis', 'Admin Jemaat'],
        'pegawai_kelola'    => ['Super Admin', 'Admin Bidang 3'],
        // Usulan mutasi: MPK mengusulkan (PP No. 2), MPS/Bidang 3 menetapkan (PP No. 3, pegawai_kelola).
        'mutasi_usul'       => ['Super Admin', 'Admin Bidang 3', 'Admin Klasis'],
        'klasis_kelola'     => ['Super Admin', 'Admin Bidang 3'],
        'klasis_lihat'      => ['Super Admin', 'Admin Sinode', 'Admin Bidang 1', 'Admin Bidang 2', 'Admin Bidang 3', 'Admin Bidang 4', 'Admin Klasis'],
        'jemaat_lihat'      => self::SEMUA_ADMIN,
        'jemaat_tambah'     => ['Super Admin', 'Admin Bidang 3', 'Admin Klasis'],
        'jemaat_ubah'       => ['Super Admin', 'Admin Bidang 3', 'Admin Klasis', 'Admin Jemaat'],
        'jemaat_hapus'      => ['Super Admin', 'Admin Bidang 3'],
        'anggota'           => ['Super Admin', 'Admin Sinode', 'Admin Bidang 1', 'Admin Bidang 3', 'Admin Klasis', 'Admin Jemaat', 'Pendeta'],
        // Sensus & verifikasi data warga: berjenjang jemaat -> klasis -> sinode.
        'sensus'            => ['Super Admin', 'Admin Sinode', 'Admin Bidang 1', 'Admin Bidang 3', 'Admin Klasis', 'Admin Jemaat', 'Pendeta'],
        // Wadah: Bidang 1 + kantor klasis/jemaat mengelola; Bidang 2 mengawasi kas wadah; pendeta melihat jemaatnya.
        // Pengurus wadah (PP No. 6) per jenjang mengelola unitnya sendiri untuk satu jenis wadah (dibatasi App\Support\Wadah).
        'wadah'             => ['Super Admin', 'Admin Sinode', 'Admin Bidang 1', 'Admin Bidang 2', 'Admin Bidang 3', 'Admin Klasis', 'Admin Jemaat', 'Pendeta', ...self::PENGURUS_WADAH],
        'wadah_master'      => ['Super Admin', 'Admin Bidang 1'],

        // Kominfo & umum
        'web'               => ['Super Admin', 'Admin Bidang 4'],
        'berita'            => ['Super Admin', 'Admin Sinode', 'Admin Bidang 1', 'Admin Bidang 2', 'Admin Bidang 3', 'Admin Bidang 4', 'Admin Klasis', 'Admin Jemaat', 'Pendeta'],
        'surat'             => self::SEMUA_ADMIN,
        'laporan'           => self::SEMUA_ADMIN,
        'pengguna'          => ['Super Admin'],
    ];

    public const KELOLA = [
        'sakramen'        => ['Super Admin', 'Admin Bidang 1', 'Admin Klasis', 'Admin Jemaat'],
        'tata_gereja'     => ['Super Admin', 'Admin Bidang 1', 'Admin Klasis', 'Admin Jemaat'],
        'buku_sidang'     => ['Super Admin', 'Admin Klasis'],
        'struktur'        => ['Super Admin', 'Admin Bidang 3', 'Admin Klasis', 'Admin Jemaat'],
        'jurnal'          => ['Pendeta'],
        'pemilihan'       => ['Super Admin', 'Admin Klasis', 'Admin Jemaat', 'Pendeta'],
        'wadah'           => ['Super Admin', 'Admin Bidang 1', 'Admin Klasis', 'Admin Jemaat', ...self::PENGURUS_WADAH],
        'keuangan_induk'  => ['Super Admin', 'Admin Bidang 2', 'Admin Klasis'],
        'keuangan_jemaat' => ['Admin Jemaat'],
        'mata_anggaran'   => ['Super Admin', 'Admin Bidang 2'],
        'aset'            => ['Super Admin', 'Admin Bidang 2', 'Admin Klasis', 'Admin Jemaat'],
        'anggota'         => ['Super Admin', 'Admin Klasis', 'Admin Jemaat'],
        'sensus'          => ['Super Admin', 'Admin Sinode', 'Admin Klasis', 'Admin Jemaat'],
    ];

    /** Nama pemilik modul untuk pesan "mode baca". */
    public const PEMILIK = [
        'sakramen'        => 'Bidang 1 serta kantor klasis/jemaat',
        'tata_gereja'     => 'Bidang 1 serta kantor klasis/jemaat',
        'buku_sidang'     => 'sekretariat klasis',
        'struktur'        => 'Bidang 3 (sinode) serta kantor klasis/jemaat',
        'jurnal'          => 'pendeta yang bersangkutan',
        'pemilihan'       => 'Majelis Jemaat (pengesahan DPT oleh MPK)',
        'wadah'           => 'Bidang 1, kantor klasis/jemaat, serta pengurus wadah untuk unitnya',
        'keuangan_induk'  => 'Bidang 2 dan bendahara klasis',
        'keuangan_jemaat' => 'Admin Jemaat',
        'mata_anggaran'   => 'Bidang 2',
        'aset'            => 'Bidang 2 serta kantor klasis/jemaat',
        'anggota'         => 'kantor klasis/jemaat',
        'sensus'          => 'kantor jemaat, klasis, dan sinode',
    ];

    /**
     * Middleware untuk route modul: peran yang boleh membuka, lalu batas perubahan.
     *
     * @return array<int, string>
     */
    public static function role(string $modul): array
    {
        return ['role:'.implode('|', self::MODUL[$modul]), 'ubah:'.$modul];
    }

    /** Boleh mengubah data modul? (Modul tanpa daftar KELOLA: semua yang boleh membuka.) */
    public static function bolehUbah(string $modul, ?User $user = null): bool
    {
        $user ??= Auth::user();

        return $user !== null && $user->hasAnyRole(self::KELOLA[$modul] ?? self::MODUL[$modul]);
    }

    public static function boleh(string $modul, ?User $user = null): bool
    {
        $user ??= Auth::user();

        return $user !== null && $user->hasAnyRole(self::MODUL[$modul]);
    }
}
