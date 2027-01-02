<?php

namespace App\Support;

use App\Models;
use App\Models\LogAktivitas;
use App\Models\User;
use Illuminate\Auth\Events\Login;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;

/**
 * Log aktivitas: akun mana melakukan apa dan kapan (halaman Super Admin).
 *
 *  - Tambah/ubah/hapus dicatat sendiri dari event model untuk model di DAFTAR. Yang dicatat hanya kiriman
 *    formulir: draf yang dibuat sistem saat halaman dibuka bukan pekerjaan pengguna.
 *  - Hanya nama kolom yang disimpan, bukan isinya. Isi lama dan baru anggota jemaat ada di RiwayatAnggota.
 *  - Impor dan pekerjaan otomatis dicatat satu baris ringkasan (impor(), otomatis()), bukan per orang.
 *  - Model baru yang diisi pengguna perlu ditambahkan ke DAFTAR. Update massal lewat query builder tidak tercatat.
 */
class Aktivitas
{
    /** Catatan yang lebih lama dihapus sendiri. */
    public const SIMPAN_BULAN = 12;

    /** aksi => [label, kelas lencana] */
    public const AKSI = [
        'masuk' => ['Masuk', 'badge-netral'],
        'menyamar' => ['Memakai akun lain', 'badge-peringatan'],
        'tambah' => ['Menambah', 'badge-sukses'],
        'ubah' => ['Mengubah', 'badge-brand'],
        'hapus' => ['Menghapus', 'badge-bahaya'],
        'impor' => ['Impor', 'badge-sukses'],
        'otomatis' => ['Otomatis', 'badge-netral'],
    ];

    /** model => [bagian, atribut atau relasi yang menjadi nama datanya ...] */
    private const DAFTAR = [
        Models\AnggotaJemaat::class => ['Anggota Jemaat', 'nama_lengkap'],
        Models\UsulanPerubahan::class => ['Pembaruan Data Keluarga', 'kepala.nama_lengkap'],
        Models\Atestasi::class => ['Atestasi', 'nomor_surat'],
        Models\SektorUnit::class => ['Sektor & Unit', 'nama', 'jemaat.nama_jemaat'],
        Models\Jemaat::class => ['Jemaat', 'nama_jemaat'],
        Models\Klasis::class => ['Klasis', 'nama_klasis'],
        Models\StrukturOrganisasi::class => ['Struktur Organisasi', 'jabatan', 'nama'],

        Models\SakramenBaptis::class => ['Baptisan', 'anggotaJemaat.nama_lengkap'],
        Models\SakramenSidi::class => ['Sidi', 'anggotaJemaat.nama_lengkap'],
        Models\SakramenNikah::class => ['Pernikahan', 'suami.nama_lengkap', 'istri.nama_lengkap'],
        Models\PejabatGerejawi::class => ['Pejabat Gerejawi', 'jabatan', 'anggotaJemaat.nama_lengkap'],
        Models\PemilihanMajelis::class => ['Pemilihan Majelis', 'jemaat.nama_jemaat', 'tahun'],
        Models\PemilihanCalon::class => ['Calon Majelis', 'jabatan', 'nama'],
        Models\RisalahSidang::class => ['Sidang & Keputusan', 'judul_sidang'],
        Models\BukuSidang::class => ['Buku Rakersis', 'klasis.nama_klasis', 'tahun'],
        Models\BukuSidangBagian::class => ['Bagian Buku Rakersis', 'judul'],
        Models\JurnalPelayanan::class => ['Jurnal Pastoral', 'tanggal_kegiatan'],
        // Perkara disiplin rahasia: nama dan rinciannya tidak ikut ke log.
        Models\DisiplinGereja::class => ['Disiplin Gereja'],
        Models\MateriKhotbah::class => ['Katalog Tata Ibadah', 'judul_dokumen'],
        Models\TransaksiMateri::class => ['Permohonan Unduhan', 'nomor_registrasi'],

        Models\WadahKategorialPengurus::class => ['Pengurus Wadah', 'jabatan', 'anggotaJemaat.nama_lengkap'],
        Models\WadahKategorialProgramKerja::class => ['Program Kerja Wadah', 'nama_program'],
        Models\WadahKategorialKegiatan::class => ['Kegiatan Wadah', 'nama_kegiatan'],
        Models\WadahKategorialAnggaran::class => ['Anggaran Wadah', 'nama_pos_anggaran'],
        Models\WadahKategorialTransaksi::class => ['Kas Wadah', 'uraian'],
        Models\JenisWadahKategorial::class => ['Jenis Wadah', 'nama_wadah'],

        Models\TransaksiJemaat::class => ['Kas Jemaat', 'uraian', 'jemaat.nama_jemaat'],
        Models\ApbJemaat::class => ['APB Jemaat', 'jemaat.nama_jemaat', 'tahun'],
        Models\TransaksiInduk::class => ['Buku Kas Sinode/Klasis', 'nomor_bukti', 'keterangan'],
        Models\AnggaranInduk::class => ['Rencana Anggaran', 'mataAnggaran.nama_mata_anggaran', 'tahun_anggaran'],
        Models\PengesahanApb::class => ['Pengesahan APB', 'klasis.nama_klasis', 'tahun'],
        Models\TutupBuku::class => ['Tutup Buku', 'buku', 'aksi', 'sampai_tanggal'],
        Models\MataAnggaran::class => ['Kode Akun', 'kode', 'nama_mata_anggaran'],
        Models\PemeriksaanBpp::class => ['Pemeriksaan BPP', 'nama_wilayah'],
        Models\TemuanBpp::class => ['Temuan BPP', 'pemeriksaan.nama_wilayah'],
        Models\AsetGereja::class => ['Aset & Inventaris', 'kode_aset', 'nama_aset'],

        Models\Pegawai::class => ['Pegawai & Pendeta', 'nama_lengkap'],
        Models\KeluargaPegawai::class => ['Keluarga Pegawai', 'nama_lengkap', 'pegawai.nama_lengkap'],
        Models\RiwayatPendidikan::class => ['Pendidikan Pegawai', 'pegawai.nama_lengkap', 'jenjang'],
        Models\RiwayatSk::class => ['SK Pegawai', 'pegawai.nama_lengkap', 'nomor_sk'],
        Models\UsulanMutasi::class => ['Usulan Mutasi', 'pegawai.nama_lengkap'],
        Models\MutasiPendeta::class => ['Mutasi', 'pegawai.nama_lengkap', 'nomor_sk'],

        Models\SuratMasuk::class => ['Surat Masuk', 'no_surat', 'perihal'],
        Models\SuratKeluar::class => ['Surat Keluar', 'no_surat', 'perihal'],
        Models\LaporanTriwulan::class => ['Laporan Triwulan', 'jemaat.nama_jemaat', 'klasis.nama_klasis', 'nama_periode'],
        Models\Visitasi::class => ['Visitasi', 'sasaran', 'tanggal'],

        Models\Post::class => ['Berita', 'title'],
        Models\PopupAd::class => ['Popup', 'judul'],
        Models\Service::class => ['Layanan', 'title'],
        Models\Message::class => ['Pesan Masuk', 'subject'],
        Models\Setting::class => ['Pengaturan'],
        User::class => ['Pengguna', 'name'],
    ];

    /** Kolom yang diisi sistem, bukan isian pengguna. */
    private const ABAIKAN = ['created_at', 'updated_at', 'remember_token', 'wajib_ganti_sandi', 'riwayat', 'dampak', 'statistik', 'jumlah_realisasi', 'kategori_diubah_oleh', 'kategori_diubah_pada'];

    /** Nama kolom yang tidak terbaca baik bila hanya garis bawahnya dibuang. */
    private const LABEL = [
        'password' => 'Kata sandi', 'name' => 'Nama', 'deleted_at' => 'Dipulihkan', 'jemaat_ibadah_id' => 'Tempat beribadah', 'jenis_wadah_id' => 'Jenis wadah',
        'foto_diri' => 'Foto', 'no_hp' => 'No. HP', 'nik_ktp' => 'NIK', 'nipg' => 'NIPG', 'koordinat_gps' => 'Letak di peta', 'arsiran_peta' => 'Wilayah di peta',
        'title' => 'Judul', 'content' => 'Isi', 'image_path' => 'Gambar', 'published_at' => 'Tanggal tayang', 'is_active' => 'Aktif', 'is_read' => 'Sudah dibaca',
    ];

    private static ?bool $tersedia = null;

    private static int $diam = 0;

    public static function tersedia(): bool
    {
        return self::$tersedia ??= Schema::hasTable('log_aktivitas');
    }

    public static function lupakan(): void
    {
        self::$tersedia = null;
    }

    /** Dipanggil sekali dari EventServiceProvider. */
    public static function pasang(): void
    {
        foreach (['created' => 'tambah', 'updated' => 'ubah', 'deleted' => 'hapus'] as $kejadian => $aksi) {
            Event::listen("eloquent.$kejadian: App\\Models\\*", fn (string $nama, array $isi) => self::dariModel($aksi, $isi[0]));
        }
        Event::listen(Login::class, function (Login $e) {
            self::catat('masuk', null, null, null, $e->user);
            self::bersihkan();
        });
    }

    /** Semua bagian yang dapat disaring di halaman log. */
    public static function bagian(): array
    {
        return array_column(self::DAFTAR, 0);
    }

    /** @param  User|string|null  $akun  pelaku; kosong = akun yang sedang masuk, atau terminal server */
    public static function catat(string $aksi, ?string $bagian = null, ?string $keterangan = null, ?string $kolom = null, User|string|null $akun = null): void
    {
        if (self::$diam || ! self::tersedia()) {
            return;
        }
        $akun ??= Auth::user() ?? 'Terminal server';
        $pengguna = $akun instanceof User ? $akun : null;
        try {
            LogAktivitas::create([
                'user_id' => $pengguna?->getKey(),
                'nama_akun' => mb_substr($pengguna ? (string) $pengguna->name : $akun, 0, 150),
                'penyamar_id' => $pengguna && request()->hasSession() ? session('impersonate_by') : null,
                'aksi' => $aksi,
                'bagian' => $bagian,
                'keterangan' => $keterangan === null ? null : mb_strimwidth($keterangan, 0, 250, '…'),
                'kolom' => $kolom,
            ]);
        } catch (\Throwable $e) {
            report($e); // log tidak boleh menggagalkan pekerjaan pengguna
        }
    }

    /** Jalankan tanpa mencatat satu per satu. */
    public static function diam(callable $kerja): mixed
    {
        self::$diam++;
        try {
            return $kerja();
        } finally {
            self::$diam--;
        }
    }

    /** Pekerjaan yang dijalankan sistem sendiri, bukan oleh akun yang sedang membuka panel. */
    public static function otomatis(string $bagian, string $keterangan): void
    {
        self::catat('otomatis', $bagian, $keterangan, null, 'Sistem');
    }

    /** Impor Excel: satu baris ringkasan, juga bila gagal (sebagian barisnya bisa sudah tersimpan). */
    public static function impor(string $bagian, ?string $nama, object $impor, callable $kerja): mixed
    {
        $awal = $nama ? "$nama: " : '';
        try {
            $hasil = self::diam($kerja);
        } catch (\Throwable $e) {
            self::catat('impor', $bagian, $awal.'gagal diproses');
            throw $e;
        }
        self::catat('impor', $bagian, $awal."{$impor->baru} baru, {$impor->diperbarui} sudah terdaftar");

        return $hasil;
    }

    /** Peran akun disimpan di tabel lain sehingga tidak terlihat dari event model. */
    public static function peran(User $akun, array $lama, array $baru): void
    {
        sort($lama);
        sort($baru);
        if ($lama !== $baru) {
            self::catat('ubah', 'Pengguna', $akun->name.': peran '.(implode(', ', $lama) ?: 'kosong').' menjadi '.(implode(', ', $baru) ?: 'kosong'), 'Peran');
        }
    }

    private static function dariModel(string $aksi, Model $m): void
    {
        if (self::$diam || ! isset(self::DAFTAR[$m::class]) || request()->isMethodSafe() || ! Auth::check()) {
            return;
        }
        $kolom = null;
        if ($aksi === 'ubah') {
            $nama = array_filter(array_diff(array_keys($m->getChanges()), self::ABAIKAN), fn ($k) => self::rata($m->getRawOriginal($k)) !== self::rata($m->getAttributes()[$k] ?? null));
            if (! $nama) {
                return;
            }
            $kolom = implode(', ', array_unique(array_map(self::label(...), $nama)));
        }
        $atribut = self::DAFTAR[$m::class];
        $bagian = array_shift($atribut);
        if ($m instanceof Models\DisiplinGereja) {
            $kolom = null;
        }
        try {
            // Relasi yang sudah termuat bisa masih menunjuk orang sebelum diubah.
            $segar = (clone $m)->setRelations([]);
            $sebutan = implode(' · ', array_filter(array_map(function (string $a) use ($segar) {
                $n = data_get($segar, $a);

                return trim($n instanceof \DateTimeInterface ? $n->format('d-m-Y') : (string) $n);
            }, $atribut)));
        } catch (\Throwable $e) {
            report($e);
            $sebutan = '';
        }
        self::catat($aksi, $bagian, $sebutan !== '' ? $sebutan : ($m instanceof Models\Setting ? null : 'No. '.$m->getKey()), $kolom);
    }

    /** Bentuk seragam untuk membandingkan: true = 1, 5000 = 5000.00, tanggal dengan atau tanpa jam 00:00:00, kosong = null. */
    private static function rata(mixed $nilai): string
    {
        if ($nilai instanceof \DateTimeInterface) {
            $nilai = $nilai->format('Y-m-d H:i:s');
        }
        $teks = is_bool($nilai) ? (string) (int) $nilai : (string) $nilai;
        if (preg_match('/^-?\d+\.\d+$/', $teks)) {
            $teks = rtrim(rtrim($teks, '0'), '.');
        }

        return preg_replace('/^(\d{4}-\d\d-\d\d) 00:00:00$/', '$1', $teks);
    }

    private static function label(string $kolom): string
    {
        return self::LABEL[$kolom] ?? Models\RiwayatAnggota::LABEL[$kolom] ?? ucfirst(str_replace('_', ' ', preg_replace('/_(id|path)$/', '', $kolom)));
    }

    /** Server tidak memakai penjadwal: catatan lama dihapus sekali sehari saat ada yang masuk. */
    private static function bersihkan(): void
    {
        try {
            if (self::tersedia() && Cache::add('log-aktivitas-bersih', 1, now()->addDay())) {
                LogAktivitas::where('created_at', '<', now()->subMonths(self::SIMPAN_BULAN))->delete();
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
