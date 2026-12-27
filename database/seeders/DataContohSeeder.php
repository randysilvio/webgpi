<?php

namespace Database\Seeders;

use App\Models\AnggotaJemaat;
use App\Models\Jemaat;
use App\Models\Klasis;
use App\Models\Pegawai;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Data contoh (fiktif) untuk uji coba lokal: 2 klasis, 3 jemaat, 10 KK.
 * Tidak dipanggil oleh DatabaseSeeder. Jalankan manual:
 *   php artisan db:seed --class=DataContohSeeder
 * Aman dijalankan ulang (data contoh lama dengan nama yang sama diperbarui, bukan digandakan).
 *
 * Termasuk 1 KK jemaat tamu dan 1 KK keluarga pendeta (tercatat, tidak dihitung)
 * serta sebaran usia untuk semua wadah kategorial.
 */
class DataContohSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            $this->command?->error('Data contoh hanya boleh dimuat di lingkungan lokal.');

            return;
        }

        DB::transaction(function () {
            $kJpr = Klasis::updateOrCreate(['kode_klasis' => 'CTH-JPR'], [
                'nama_klasis' => 'Klasis Jayapura (Contoh)', 'pusat_klasis' => 'Sentani', 'kabupaten_kota' => 'Kabupaten Jayapura',
                'alamat_kantor' => 'Jl. Raya Sentani No. 10', 'warna_peta' => '#23479a', 'tanggal_pembentukan' => '1985-03-12',
            ]);
            $kMrk = Klasis::updateOrCreate(['kode_klasis' => 'CTH-MRK'], [
                'nama_klasis' => 'Klasis Merauke (Contoh)', 'pusat_klasis' => 'Merauke', 'kabupaten_kota' => 'Kabupaten Merauke',
                'alamat_kantor' => 'Jl. Raya Mandala No. 5', 'warna_peta' => '#c8102e', 'tanggal_pembentukan' => '1990-07-01',
            ]);

            $jemaat = fn (Klasis $k, string $kode, string $nama, string $alamat) => Jemaat::updateOrCreate(['kode_jemaat' => $kode], [
                'nama_jemaat' => $nama, 'klasis_id' => $k->id, 'alamat_gereja' => $alamat,
                'status_jemaat' => 'Mandiri', 'jenis_jemaat' => 'Umum', 'tanggal_berdiri' => '1975-01-01',
            ]);
            $jSentani = $jemaat($kJpr, 'CTH-JPR-01', 'Jemaat Bethel Sentani (Contoh)', 'Jl. Kemiri, Sentani');
            $jAbepura = $jemaat($kJpr, 'CTH-JPR-02', 'Jemaat Imanuel Abepura (Contoh)', 'Jl. Abepura Raya, Kota Jayapura');
            $jMerauke = $jemaat($kMrk, 'CTH-MRK-01', 'Jemaat Efata Merauke (Contoh)', 'Jl. Ermasu, Merauke');

            $pdtSentani = Pegawai::updateOrCreate(['nipg' => 'CTH-PDT-001'], [
                'nama_lengkap' => 'Yohanis Wonda', 'gelar_depan' => 'Pdt.', 'gelar_belakang' => 'S.Th', 'tanggal_lahir' => '1979-04-18',
                'jenis_kelamin' => 'L', 'jenis_pegawai' => 'Pendeta', 'status_kepegawaian' => 'Organik', 'status_aktif' => 'Aktif',
                'klasis_id' => $kJpr->id, 'jemaat_id' => $jSentani->id, 'tanggal_tahbisan' => '2006-10-15',
            ]);
            Pegawai::updateOrCreate(['nipg' => 'CTH-PDT-002'], [
                'nama_lengkap' => 'Ruth Gebze', 'gelar_depan' => 'Pdt.', 'gelar_belakang' => 'M.Th', 'tanggal_lahir' => '1983-09-02',
                'jenis_kelamin' => 'P', 'jenis_pegawai' => 'Pendeta', 'status_kepegawaian' => 'Organik', 'status_aktif' => 'Aktif',
                'klasis_id' => $kMrk->id, 'jemaat_id' => $jMerauke->id, 'tanggal_tahbisan' => '2010-05-20',
            ]);

            // [nama, L/P, tanggal lahir, status dalam keluarga, baptis?, sidi?, tambahan]
            $kk = [
                [$jSentani, '9103010101800001', 'Sektor 1', 'Jl. Kemiri Blok A No. 3', [
                    ['Markus Yoku', 'L', '1972-02-14', 'Kepala Keluarga', true, true, ['pekerjaan_utama' => 'PNS', 'telepon' => '081200000101']],
                    ['Maria Yoku', 'P', '1976-06-30', 'Istri', true, true, ['pekerjaan_utama' => 'Guru']],
                    ['Natan Yoku', 'L', '2001-11-05', 'Anak', true, true, ['pekerjaan_utama' => 'Mahasiswa']],
                    ['Debora Yoku', 'P', '2012-03-21', 'Anak', true, false, []],
                ]],
                [$jSentani, '9103010101800002', 'Sektor 1', 'Jl. Kemiri Blok B No. 7', [
                    ['Hendrik Ohee', 'L', '1958-08-17', 'Kepala Keluarga', true, true, ['pekerjaan_utama' => 'Pensiunan']],
                    ['Sara Ohee', 'P', '1961-01-09', 'Istri', true, true, []],
                    ['Agustina Ohee', 'P', '1995-12-01', 'Anak', true, true, ['status_pernikahan' => 'Belum Menikah']],
                ]],
                [$jSentani, '9103010101800003', 'Sektor 2', 'Kompleks Pastori Bethel', [
                    // Keluarga pendeta: tercatat, dilayani, tidak dihitung.
                    ['Yohanis Wonda', 'L', '1979-04-18', 'Kepala Keluarga', true, true, ['kategori_keanggotaan' => 'Keluarga Pendeta', 'pegawai_id' => 'PDT']],
                    ['Lea Wonda', 'P', '1982-10-11', 'Istri', true, true, ['kategori_keanggotaan' => 'Keluarga Pendeta', 'pegawai_id' => 'PDT']],
                    ['Samuel Wonda', 'L', '2009-07-25', 'Anak', true, false, ['kategori_keanggotaan' => 'Keluarga Pendeta', 'pegawai_id' => 'PDT']],
                    ['Ester Wonda', 'P', '2015-02-03', 'Anak', true, false, ['kategori_keanggotaan' => 'Keluarga Pendeta', 'pegawai_id' => 'PDT']],
                ]],
                [$jSentani, '9103010101800004', 'Sektor 2', 'Jl. Pos 7 No. 12', [
                    ['Daniel Kaigere', 'L', '1988-05-19', 'Kepala Keluarga', true, true, ['pekerjaan_utama' => 'Nelayan']],
                    ['Rahel Kaigere', 'P', '1990-09-27', 'Istri', true, true, []],
                    ['Yakob Kaigere', 'L', '2019-01-15', 'Anak', true, false, []],
                ]],
                [$jAbepura, '9171030202800005', 'Sektor 1', 'Perumnas III Waena Blok C', [
                    ['Petrus Mandowen', 'L', '1966-03-03', 'Kepala Keluarga', true, true, ['pekerjaan_utama' => 'Wiraswasta']],
                    ['Lidia Mandowen', 'P', '1969-12-12', 'Istri', true, true, []],
                    ['Kornelius Mandowen', 'L', '1998-04-08', 'Anak', true, true, ['status_pernikahan' => 'Belum Menikah']],
                    ['Oma Ruth Rumbiak', 'P', '1944-06-06', 'Famili Lain', true, true, ['status_pernikahan' => 'Cerai Mati']],
                ]],
                [$jAbepura, '9171030202800006', 'Sektor 2', 'Kampkey Abepura No. 4', [
                    // Jemaat tamu: mahasiswa dari gereja lain.
                    ['Frans Dimara', 'L', '1993-08-30', 'Kepala Keluarga', true, true, ['kategori_keanggotaan' => 'Jemaat Tamu', 'keterangan_kategori' => 'GKI di Tanah Papua, Jemaat Biak']],
                    ['Yuliana Dimara', 'P', '1996-02-17', 'Istri', true, true, ['kategori_keanggotaan' => 'Jemaat Tamu', 'keterangan_kategori' => 'GKI di Tanah Papua, Jemaat Biak']],
                ]],
                [$jAbepura, '9171030202800007', 'Sektor 2', 'Jl. Kotaraja Dalam No. 21', [
                    ['Albert Sanggenafa', 'L', '1980-10-10', 'Kepala Keluarga', true, true, ['pekerjaan_utama' => 'Karyawan Swasta']],
                    ['Marta Sanggenafa', 'P', '1984-05-05', 'Istri', true, true, []],
                    ['Gloria Sanggenafa', 'P', '2007-09-09', 'Anak', true, true, []],
                    ['Timotius Sanggenafa', 'L', '2011-12-24', 'Anak', true, false, []],
                ]],
                [$jMerauke, '9101040303800008', 'Sektor 1', 'Jl. Ermasu Gang Damai', [
                    ['Paulus Kaize', 'L', '1955-01-20', 'Kepala Keluarga', true, true, ['pekerjaan_utama' => 'Petani']],
                    ['Elisabeth Kaize', 'P', '1957-04-14', 'Istri', true, true, [], 'Meninggal'],
                    ['Simon Kaize', 'L', '1985-07-07', 'Anak', true, true, []],
                ]],
                [$jMerauke, '9101040303800009', 'Sektor 1', 'Jl. Biak No. 9', [
                    ['Barnabas Mahuze', 'L', '1977-11-11', 'Kepala Keluarga', true, true, ['pekerjaan_utama' => 'TNI']],
                    ['Ribka Mahuze', 'P', '1979-08-08', 'Istri', true, true, []],
                    ['Imanuel Mahuze', 'L', '2004-02-29', 'Anak', true, true, ['status_pernikahan' => 'Belum Menikah']],
                    ['Kezia Mahuze', 'P', '2017-06-18', 'Anak', true, false, []],
                ]],
                [$jMerauke, '9101040303800010', 'Sektor 2', 'Kelapa Lima No. 30', [
                    ['Natalia Basik-Basik', 'P', '1970-12-25', 'Kepala Keluarga', true, true, ['pekerjaan_utama' => 'Pedagang', 'status_pernikahan' => 'Cerai Mati']],
                    ['Yosua Basik-Basik', 'L', '2000-03-15', 'Anak', true, true, ['status_pernikahan' => 'Belum Menikah']],
                ]],
            ];

            $no = 0;
            foreach ($kk as $i => [$j, $nomorKk, $sektor, $alamat, $anggota]) {
                $kode = 'CTH-KK-'.str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT);
                $kepala = $anggota[0][0];
                foreach ($anggota as $baris) {
                    [$nama, $jk, $lahir, $peran, $baptis, $sidi, $x] = $baris;
                    $status = $baris[7] ?? 'Aktif';
                    $no++;
                    if (($x['pegawai_id'] ?? null) === 'PDT') {
                        $x['pegawai_id'] = $pdtSentani->id;
                    }
                    $dewasa = now()->diffInYears($lahir) >= 18;

                    AnggotaJemaat::updateOrCreate(['nik' => 'CTH'.str_pad((string) $no, 13, '0', STR_PAD_LEFT)], array_merge([
                        'nama_lengkap' => $nama,
                        'jenis_kelamin' => $jk === 'L' ? 'Laki-laki' : 'Perempuan',
                        'tempat_lahir' => $j->id === $jMerauke->id ? 'Merauke' : 'Jayapura',
                        'tanggal_lahir' => $lahir,
                        'jemaat_id' => $j->id,
                        'nomor_kk' => $nomorKk,
                        'kode_keluarga_internal' => $kode,
                        'status_dalam_keluarga' => $peran,
                        'status_keluarga' => $peran,
                        'nama_kepala_keluarga' => $kepala,
                        'sektor_pelayanan' => $sektor,
                        'alamat_lengkap' => $alamat,
                        'status_pernikahan' => in_array($peran, ['Kepala Keluarga', 'Istri'], true) ? 'Menikah' : ($dewasa ? 'Belum Menikah' : 'Belum Menikah'),
                        'tanggal_baptis' => $baptis ? date('Y-m-d', strtotime($lahir.' +1 year')) : null,
                        'tempat_baptis' => $baptis ? $j->nama_jemaat : null,
                        'tanggal_sidi' => $sidi ? date('Y-m-d', strtotime($lahir.' +17 years')) : null,
                        'tempat_sidi' => $sidi ? $j->nama_jemaat : null,
                        'status_keanggotaan' => $status,
                        'kategori_keanggotaan' => 'Anggota',
                        'tanggal_masuk_jemaat' => '2015-01-01',
                        'catatan' => 'Data contoh (fiktif) untuk uji coba.',
                    ], $x));
                }
            }
        });

        $this->command?->info('Data contoh: 2 klasis, 3 jemaat, 10 KK dimuat.');
    }
}
