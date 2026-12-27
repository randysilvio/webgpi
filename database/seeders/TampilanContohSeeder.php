<?php

namespace Database\Seeders;

use App\Models\AnggotaJemaat;
use App\Models\Jemaat;
use App\Models\JenisWadahKategorial;
use App\Models\Klasis;
use App\Models\Pegawai;
use App\Models\Post;
use App\Models\StrukturOrganisasi;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Data contoh (fiktif) untuk melihat tampilan di komputer lokal: tambahan klasis dan jemaat, keluarga jemaat,
 * berita, susunan pengurus, dan satu akun untuk setiap peran. Melengkapi DataContohSeeder.
 *
 *   Memuat    : php artisan db:seed --class=TampilanContohSeeder
 *   Menghapus : php artisan db:seed --class=HapusContohSeeder
 *
 * Aman dijalankan ulang. Ditolak di luar lingkungan lokal karena kata sandi akunnya diketahui umum.
 */
class TampilanContohSeeder extends Seeder
{
    public const SANDI = 'contoh12345';

    public const DOMAIN = '@contoh.test';

    public const BERITA = 'contoh-';

    public const CATATAN = 'Data contoh (fiktif) untuk uji coba.';

    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            $this->command?->error('Data contoh hanya boleh dimuat di lingkungan lokal.');

            return;
        }

        $this->call(DataContohSeeder::class);

        DB::transaction(function () {
            mt_srand(2026);   // hasil acak selalu sama
            $jemaat = $this->wilayah();
            $this->keluarga($jemaat);
            $this->pengurus();
            $this->akun();
            $this->berita();
        });

        foreach (['statistik', 'wadah', 'wilayah'] as $k) {
            Cache::forget('beranda.'.$k);
        }
        $this->command?->info('Data tampilan contoh dimuat. Akun: '.User::where('email', 'like', '%'.self::DOMAIN)->count().', kata sandi: '.self::SANDI);
    }

    /** @return array<int, Jemaat> jemaat baru */
    private function wilayah(): array
    {
        // Letak kantor klasis contoh, supaya namanya tampil di peta pelayanan.
        Klasis::where('kode_klasis', 'CTH-JPR')->update(['latitude' => '-2.5690', 'longitude' => '140.5120']);
        Klasis::where('kode_klasis', 'CTH-MRK')->update(['latitude' => '-8.4930', 'longitude' => '140.4010']);

        $baru = [];
        foreach ([
            ['CTH-FFK', 'Klasis Fakfak (Contoh)', 'Fakfak', 'Kabupaten Fakfak', '-2.9250', '132.2980', '#1f6841', [
                ['Jemaat Bethel Fakfak (Contoh)', 'Jl. Izaak Telussa, Fakfak', 'Mandiri', 9],
                ['Jemaat Sion Wagom (Contoh)', 'Jl. Imam Bonjol, Wagom', 'Mandiri', 7],
                ['Jemaat Pniel Kokas (Contoh)', 'Kampung Kokas', 'Bakal Jemaat', 4],
            ]],
            ['CTH-KMN', 'Klasis Kaimana (Contoh)', 'Kaimana', 'Kabupaten Kaimana', '-3.6600', '133.7740', '#5e2a8c', [
                ['Jemaat Getsemani Kaimana (Contoh)', 'Jl. Utarom, Kaimana', 'Mandiri', 7],
                ['Jemaat Eben Haezer Tanggaromi (Contoh)', 'Kampung Tanggaromi', 'Pos Pelayanan', 3],
            ]],
            ['CTH-SRG', 'Klasis Sorong (Contoh)', 'Sorong', 'Kota Sorong', '-0.8760', '131.2560', '#a98410', [
                ['Jemaat Maranatha Sorong (Contoh)', 'Jl. Basuki Rahmat, Sorong', 'Mandiri', 8],
                ['Jemaat Filadelfia Aimas (Contoh)', 'Jl. Klamono, Aimas', 'Mandiri', 5],
            ]],
        ] as [$kode, $nama, $pusat, $kab, $lat, $lng, $warna, $daftar]) {
            $k = Klasis::updateOrCreate(['kode_klasis' => $kode], [
                'nama_klasis' => $nama, 'pusat_klasis' => $pusat, 'kabupaten_kota' => $kab, 'latitude' => $lat, 'longitude' => $lng,
                'warna_peta' => $warna, 'alamat_kantor' => 'Kantor klasis, '.$pusat, 'tanggal_pembentukan' => '1986-08-17',
            ]);
            foreach ($daftar as $i => [$n, $alamat, $status, $kk]) {
                $j = Jemaat::updateOrCreate(['kode_jemaat' => $kode.'-0'.($i + 1)], [
                    'nama_jemaat' => $n, 'klasis_id' => $k->id, 'alamat_gereja' => $alamat, 'status_jemaat' => $status,
                    'jenis_jemaat' => 'Umum', 'tanggal_berdiri' => (1968 + $i * 9).'-05-12',
                ]);
                $j->setAttribute('jumlah_contoh', $kk);
                $baru[] = $j;
            }
        }

        return $baru;
    }

    private function keluarga(array $daftarJemaat): void
    {
        $marga = ['Hegemur', 'Tanggahma', 'Weripang', 'Kabes', 'Hindom', 'Iha', 'Ginuni', 'Rumagesan', 'Patiran', 'Namudat', 'Tigtigweria', 'Hombore', 'Murmana', 'Nega', 'Furay', 'Ombaier', 'Sabuku', 'Refideso', 'Watora', 'Karubuy', 'Kalami', 'Malibela', 'Osok', 'Klasibin', 'Sesa', 'Howay', 'Fatem', 'Yumame', 'Safkaur', 'Bleskadit'];
        $pria = ['Yohanes', 'Matius', 'Lukas', 'Stefanus', 'Filipus', 'Andreas', 'Tomas', 'Yosafat', 'Gideon', 'Elia', 'Zakaria', 'Mikael', 'Abraham', 'Ishak', 'Benyamin', 'Silas', 'Obaja', 'Nehemia'];
        $wanita = ['Hana', 'Miryam', 'Yohana', 'Priskila', 'Naomi', 'Tabita', 'Lea', 'Rebeka', 'Susana', 'Magdalena', 'Dorkas', 'Eunike', 'Yemima', 'Salome', 'Febe', 'Orpa', 'Hulda', 'Damaris'];
        $acak = fn (array $a) => $a[mt_rand(0, count($a) - 1)];
        $kerja = ['Nelayan', 'Petani', 'PNS', 'Guru', 'Pedagang', 'Wiraswasta', 'Karyawan Swasta', 'Perawat', 'Honorer', 'TNI', 'Polri'];

        $no = 1000;
        $kk = 100;
        foreach ($daftarJemaat as $j) {
            for ($i = 0; $i < $j->jumlah_contoh; $i++) {
                $kk++;
                $m = $marga[($kk - 101) % count($marga)];
                $umur = mt_rand(29, 68);
                $rumah = [
                    'kondisi_rumah' => $acak(['Permanen', 'Permanen', 'Semi-Permanen', 'Darurat/Kayu']),
                    'rentang_pengeluaran' => $acak(['< 1 Juta', '1 - 3 Juta', '1 - 3 Juta', '3 - 5 Juta', '> 5 Juta']),
                    'sumber_air_minum' => $acak(['PDAM', 'Sumur', 'Air hujan']),
                    'sumber_penerangan' => $acak(['PLN', 'PLN', 'Tenaga surya']),
                    'alamat_lengkap' => $j->alamat_gereja.' No. '.mt_rand(2, 80),
                    'sektor_pelayanan' => 'Sektor '.(1 + $i % 3),
                ];
                $orang = [[$acak($pria).' '.$m, 'Laki-laki', $umur, 'Kepala Keluarga'], [$acak($wanita).' '.$m, 'Perempuan', max(24, $umur - mt_rand(0, 6)), 'Istri']];
                for ($a = 0, $n = mt_rand(1, 4); $a < $n; $a++) {
                    $u = $umur - mt_rand(23, 27) - $a * 3;
                    if ($u >= 0) {
                        $l = mt_rand(0, 1) === 1;
                        // Nama depan tidak berulang dalam satu keluarga.
                        $dipakai = array_map(fn ($o) => explode(' ', $o[0])[0], $orang);
                        $orang[] = [$acak(array_values(array_diff($l ? $pria : $wanita, $dipakai))).' '.$m, $l ? 'Laki-laki' : 'Perempuan', $u, 'Anak'];
                    }
                }
                foreach ($orang as [$nama, $jk, $u, $peran]) {
                    $no++;
                    $lahir = now()->startOfYear()->subYears($u)->addDays(mt_rand(0, 330));
                    $dewasa = $u >= 19;
                    AnggotaJemaat::updateOrCreate(['nik' => 'CTH'.str_pad((string) $no, 13, '0', STR_PAD_LEFT)], $rumah + [
                        'nama_lengkap' => $nama, 'jenis_kelamin' => $jk, 'tanggal_lahir' => $lahir->toDateString(),
                        'tempat_lahir' => $acak(['Fakfak', 'Kaimana', 'Sorong', 'Kokas']), 'jemaat_id' => $j->id,
                        'nomor_kk' => 'CTH'.str_pad((string) $kk, 13, '0', STR_PAD_LEFT), 'kode_keluarga_internal' => 'CTH-KK-'.$kk,
                        'status_dalam_keluarga' => $peran, 'status_keluarga' => $peran, 'nama_kepala_keluarga' => $orang[0][0],
                        'status_pernikahan' => $peran === 'Anak' ? 'Belum Menikah' : 'Menikah',
                        'golongan_darah' => $acak(['A', 'B', 'AB', 'O', 'O']),
                        'pendidikan_terakhir' => $dewasa ? $acak(['SMP', 'SMA', 'SMA', 'D3', 'S1', 'S1', 'S2']) : ($u >= 13 ? 'SMP' : ($u >= 7 ? 'SD' : null)),
                        'pekerjaan_utama' => $dewasa ? ($peran === 'Istri' ? $acak(['Ibu Rumah Tangga', 'Guru', 'Pedagang', 'PNS', 'Perawat']) : $acak($kerja)) : ($u >= 6 ? 'Pelajar' : null),
                        'tanggal_baptis' => $lahir->copy()->addYear()->isPast() ? $lahir->copy()->addYear()->toDateString() : null,
                        'tempat_baptis' => $lahir->copy()->addYear()->isPast() ? $j->nama_jemaat : null,
                        'tanggal_sidi' => $u >= 18 ? $lahir->copy()->addYears(17)->toDateString() : null,
                        'tempat_sidi' => $u >= 18 ? $j->nama_jemaat : null,
                        'tanggal_masuk_jemaat' => $lahir->copy()->max('2008-01-01')->toDateString(),
                        'status_keanggotaan' => 'Aktif', 'kategori_keanggotaan' => 'Anggota', 'catatan' => self::CATATAN,
                    ]);
                }
            }
        }
    }

    private function pengurus(): void
    {
        $susun = function (string $lingkup, string $badan, ?int $klasis, array $nama) {
            // Susunan yang sudah diisi sendiri tidak disentuh.
            $q = StrukturOrganisasi::lingkup($lingkup, $klasis)->where('badan', $badan);
            if ($q->exists()) {
                return;
            }
            foreach (StrukturOrganisasi::SUSUNAN_BAKU[$lingkup] as $i => [$jabatan, $bidang]) {
                if (! isset($nama[$i])) {
                    break;
                }
                StrukturOrganisasi::create([
                    'lingkup' => $lingkup, 'klasis_id' => $klasis, 'badan' => $badan, 'jabatan' => $jabatan, 'bidang' => $bidang,
                    'urutan' => ($i + 1) * 10, 'nama_manual' => $nama[$i].' (Contoh)', 'periode_mulai' => 2025, 'periode_selesai' => 2030, 'aktif' => true,
                ]);
            }
        };
        $susun('sinode', 'MPS', null, ['Pdt. Yosafat Hegemur, M.Th', 'Pdt. Naomi Kabes, M.Th', 'Pnt. Gideon Hindom, S.E', 'Pdt. Silas Iha, S.Th', 'Pdt. Eunike Namudat, M.Si', 'Pnt. Tomas Patiran, S.Kom', 'Pnt. Dorkas Weripang']);
        foreach ([
            'CTH-JPR' => ['Pdt. Yohanis Wonda, S.Th', null, null, 'Pnt. Markus Yoku'], 'CTH-MRK' => ['Pdt. Ruth Gebze, M.Th', null, null, 'Pnt. Barnabas Mahuze'],
            'CTH-FFK' => ['Pdt. Lukas Tanggahma, S.Th', null, null, 'Pnt. Febe Hombore'], 'CTH-KMN' => ['Pdt. Andreas Furay, S.Th', null, null, 'Pnt. Hana Nega'],
            'CTH-SRG' => ['Pdt. Priskila Osok, M.Th', null, null, 'Pnt. Elia Malibela'],
        ] as $kode => [$ketua, , , $sekretaris]) {
            $id = Klasis::where('kode_klasis', $kode)->value('id');
            if (StrukturOrganisasi::lingkup('klasis', $id)->exists()) {
                continue;
            }
            foreach ([['Ketua', $ketua, 10], ['Sekretaris', $sekretaris, 40]] as [$jabatan, $nama, $urutan]) {
                StrukturOrganisasi::create(['lingkup' => 'klasis', 'klasis_id' => $id, 'badan' => 'MPK', 'jabatan' => $jabatan, 'urutan' => $urutan,
                    'nama_manual' => $nama.' (Contoh)', 'periode_mulai' => 2025, 'periode_selesai' => 2030, 'aktif' => true]);
            }
        }
    }

    private function akun(): void
    {
        $klasis = Klasis::where('kode_klasis', 'CTH-FFK')->value('id');
        $jemaat = Jemaat::where('kode_jemaat', 'CTH-FFK-01')->value('id');
        $wadah = JenisWadahKategorial::orderBy('urutan')->skip(1)->value('id') ?? JenisWadahKategorial::value('id');
        $pendeta = Pegawai::where('nipg', 'CTH-PDT-001')->first();
        $pegawai = Pegawai::updateOrCreate(['nipg' => 'CTH-PGW-001'], [
            'nama_lengkap' => 'Salome Karubuy', 'gelar_belakang' => 'A.Md', 'tanggal_lahir' => '1991-03-08', 'jenis_kelamin' => 'P',
            'jenis_pegawai' => 'Pegawai Kantor', 'status_kepegawaian' => 'Organik', 'status_aktif' => 'Aktif', 'klasis_id' => $klasis,
        ]);

        // [peran, alamat, klasis, jemaat, wadah, pegawai]
        foreach ([
            ['Super Admin', 'superadmin'], ['Admin Sinode', 'sinode'],
            ['Admin Bidang 1', 'bidang1'], ['Admin Bidang 2', 'bidang2'], ['Admin Bidang 3', 'bidang3'], ['Admin Bidang 4', 'bidang4'],
            ['Admin Klasis', 'klasis', $klasis], ['Admin Jemaat', 'jemaat', $klasis, $jemaat],
            ['Pendeta', 'pendeta', $pendeta?->klasis_id, $pendeta?->jemaat_id, null, $pendeta?->id],
            ['Pegawai', 'pegawai', $klasis, null, null, $pegawai->id],
            ['Pengurus Wadah Sinode', 'wadah.sinode', null, null, $wadah],
            ['Pengurus Wadah Klasis', 'wadah.klasis', $klasis, null, $wadah],
            ['Pengurus Wadah Jemaat', 'wadah.jemaat', $klasis, $jemaat, $wadah],
        ] as $a) {
            [$peran, $alamat, $k, $j, $w, $p] = array_pad($a, 6, null);
            $u = User::updateOrCreate(['email' => $alamat.self::DOMAIN], [
                'name' => $peran.' (Contoh)', 'password' => self::SANDI, 'klasis_id' => $k, 'jemaat_id' => $j, 'jenis_wadah_id' => $w, 'pegawai_id' => $p,
            ]);
            $u->forceFill(['email_verified_at' => now()])->save();
            $u->syncRoles([$peran]);
        }
    }

    private function berita(): void
    {
        $disk = Storage::disk('public');
        $foto = function (string $asal, string $nama) use ($disk) {
            // Disalin, supaya menghapus berita contoh tidak menghapus foto aslinya.
            $tujuan = 'posts/'.self::BERITA.$nama.'.jpg';
            if (! $disk->exists($tujuan) && $disk->exists($asal)) {
                $disk->copy($asal, $tujuan);
            }

            return $disk->exists($tujuan) ? $tujuan : null;
        };
        $kantor = $foto('illustrations/BNlpNpVkQobjEoOC5XuqP14oKqszlNn0Dkctiff8.jpg', 'kantor');
        $obor = $foto('jemaat_photos/TAwlSaSUPMsrFZ9NItCJ78gzNHlZQoIKJ2hDnH84.jpg', 'obor');
        $rapat = $foto('posts/SSU3sP2WjsuKIfX9w66XPxNwzoOMAeOxhSA6GiuT.jpg', 'peserta');
        $bersama = $foto('posts/k3pQv30MqMUHjeyoy847qyftgVKnRsSzP4JjE2Yc.jpg', 'bersama');
        $tugu = $foto('klasis_photos/FQ5HK2qigKOz5nhuAsTBZqabr60Z4xG5lHITVyLh.jpg', 'tugu');

        $penulis = User::where('email', 'bidang4'.self::DOMAIN)->value('id');
        foreach ([
            ['pawai-obor', 'Pawai obor menyambut Natal di Fakfak', $obor, 1, 'Anak-anak, pemuda, dan orang tua berjalan bersama membawa obor bambu mengelilingi kota sebelum ibadah malam. Lagu-lagu Natal dinyanyikan sepanjang jalan.', 'Panitia menyiapkan air minum dan pos kesehatan di tiga titik. Ibadah kemudian dilanjutkan di gedung gereja dengan penyalaan lilin.'],
            ['rapat-program', 'Pelayan dari lima klasis menyusun program pelayanan 2027', $rapat, 4, 'Para pelayan berkumpul di kantor sinode untuk menyusun program pelayanan satu tahun ke depan. Pembahasan mencakup pembinaan keluarga, pendidikan, dan penatalayanan keuangan.', 'Hasil rapat dibawa ke persidangan klasis masing-masing untuk ditetapkan.'],
            ['pelatihan-bendahara', 'Bendahara jemaat belajar menyusun laporan triwulan', $bersama, 9, 'Pelatihan dua hari ini membahas pencatatan penerimaan, belanja, dan penyusunan laporan triwulan. Setiap peserta berlatih dengan data jemaatnya sendiri.', 'Pendampingan dilanjutkan oleh kantor klasis selama tiga bulan.'],
            ['pendataan', 'Pendataan keluarga jemaat dimulai dari Klasis Fakfak', null, 14, 'Tim pendataan mengunjungi rumah-rumah untuk memperbarui data keluarga. Warga cukup menyiapkan kartu keluarga dan surat baptis.', 'Data dipakai untuk merencanakan pelayanan, bukan untuk kepentingan lain.'],
            ['kerja-bakti', 'Kerja bakti di halaman kantor sinode', $kantor, 21, 'Pegawai dan warga membersihkan halaman serta menanam pohon peneduh. Kegiatan ditutup dengan doa dan makan bersama.', 'Kerja bakti berikutnya direncanakan pada bulan depan.'],
            ['doa-kota', 'Ibadah doa bersama untuk kota dan negeri', $tugu, 30, 'Warga jemaat berkumpul di tepi pantai untuk berdoa bagi kota, pemerintah, dan sesama. Paduan suara dari tiga jemaat turut melayani.', 'Persembahan yang terkumpul disalurkan untuk keluarga yang membutuhkan.'],
            ['katekisasi', 'Katekisasi sidi angkatan baru dibuka', null, 38, 'Pendaftaran katekisasi dibuka untuk remaja berusia 16 tahun ke atas. Kelas berlangsung setiap Sabtu sore di gedung gereja masing-masing.', 'Informasi lebih lanjut dapat ditanyakan kepada majelis jemaat.'],
        ] as [$slug, $judul, $gambar, $hari, $a, $b]) {
            Post::updateOrCreate(['slug' => self::BERITA.$slug], [
                'title' => $judul, 'image_path' => $gambar, 'status' => 'published', 'published_at' => now()->subDays($hari), 'author_id' => $penulis,
                'content' => "{$a}\n\n{$b}\n\nBerita contoh untuk melihat tampilan, bukan kejadian sebenarnya.",
            ]);
        }
        Post::updateOrCreate(['slug' => self::BERITA.'menunggu'], [
            'title' => 'Jemaat Wagom merenovasi ruang sekolah minggu', 'status' => 'pending', 'author_id' => User::where('email', 'jemaat'.self::DOMAIN)->value('id'),
            'jemaat_id' => Jemaat::where('kode_jemaat', 'CTH-FFK-02')->value('id'), 'klasis_id' => Klasis::where('kode_klasis', 'CTH-FFK')->value('id'),
            'content' => 'Berita contoh yang menunggu persetujuan redaksi.',
        ]);
    }
}
