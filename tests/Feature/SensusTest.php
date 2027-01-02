<?php

namespace Tests\Feature;

use App\Models\AnggotaJemaat;
use App\Models\Jemaat;
use App\Models\TautanKeluarga;
use App\Models\UsulanPerubahan;
use App\Models\User;
use App\Support\Kop;
use App\Support\Nik;
use App\Support\Sensus;
use App\Support\Wilayah;
use Database\Seeders\DataContohSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class SensusTest extends TestCase
{
    use RefreshDatabase;

    private Jemaat $jemaat;

    private AnggotaJemaat $kepala;

    private AnggotaJemaat $istri;

    protected function setUp(): void
    {
        parent::setUp();
        Kop::lupakan();
        TautanKeluarga::lupakan();
        Sensus::lupakan();
        Wilayah::reset();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(DataContohSeeder::class);

        $this->jemaat = Jemaat::firstOrFail();
        $dasar = ['jemaat_id' => $this->jemaat->id, 'status_keanggotaan' => 'Aktif', 'nomor_kk' => '9203011504180002', 'sektor_pelayanan' => 'Sektor Uji'];
        $this->kepala = AnggotaJemaat::create($dasar + ['nama_lengkap' => 'Yohanes Uji', 'status_dalam_keluarga' => 'Kepala Keluarga', 'jenis_kelamin' => 'Laki-laki', 'tanggal_lahir' => '1978-03-12', 'telepon' => '081234567890']);
        $this->istri = AnggotaJemaat::create($dasar + ['nama_lengkap' => 'Maria Uji', 'status_dalam_keluarga' => 'Istri', 'jenis_kelamin' => 'Perempuan', 'tanggal_lahir' => '1982-07-15']);
    }

    private function pengguna(string $peran, array $atribut = []): User
    {
        $user = User::create(array_merge([
            'name' => $peran.' Uji', 'email' => Str::slug($peran).'-'.Str::random(6).'@contoh.test', 'password' => bcrypt('rahasia123'),
        ], $atribut));
        $user->assignRole($peran);

        return $user;
    }

    private function adminJemaat(): User
    {
        return $this->pengguna('Admin Jemaat', ['jemaat_id' => $this->jemaat->id, 'klasis_id' => $this->jemaat->klasis_id]);
    }

    public function test_pemeriksaan_nik(): void
    {
        $this->assertSame(['tanggal_lahir' => '1982-07-15', 'jenis_kelamin' => 'Perempuan', 'kode_wilayah' => '920301'], Nik::urai('9203015507820003'));
        $this->assertSame([], Nik::masalah('9203015507820003', '1982-07-15', 'Perempuan'));
        $this->assertCount(1, Nik::masalah('9203015507820003', '1982-07-15', 'Laki-laki'));
        $this->assertCount(1, Nik::masalah('9203015507820003', '1983-07-15', 'Perempuan'));
        $this->assertSame(['NIK harus 16 angka.'], Nik::masalah('92030155078200'));

        $this->istri->update(['nik' => '9203011507820003']); // tanpa +40 untuk perempuan
        $this->actingAs($this->adminJemaat())->get(route('admin.anggota-jemaat.index', ['perlu' => 'nik_salah']))
            ->assertOk()->assertSee('Maria Uji')->assertDontSee('Yohanes Uji');
    }

    public function test_alur_link_warga_sampai_disetujui(): void
    {
        $admin = $this->adminJemaat();
        $this->actingAs($admin)->post(route('admin.sensus.tautan', $this->istri))->assertSessionHas('tautan');
        $tautan = TautanKeluarga::firstOrFail();
        $this->assertSame($this->kepala->id, $tautan->anggota_jemaat_id, 'Link selalu atas nama kepala keluarga');
        $this->assertStringContainsString('wa.me/6281234567890', session('tautan')['wa']);

        auth()->logout();
        $this->get(route('perbarui-data.show', $tautan->token))->assertOk()->assertSee('Maria Uji')->assertSee('Yohanes Uji');

        $this->post(route('perbarui-data.store', $tautan->token), [
            'anggota' => [
                $this->kepala->id => ['pekerjaan_utama' => 'Guru', 'nama_lengkap' => 'Yohanes Uji', 'jenis_kelamin' => 'Laki-laki', 'nik' => ''],
                $this->istri->id => ['nama_lengkap' => 'Maria Uji'],
            ],
            'baru' => [['nama_lengkap' => 'Bayi Uji', 'jenis_kelamin' => 'Perempuan', 'tanggal_lahir' => '2026-05-01', 'status_dalam_keluarga' => 'Anak']],
            'keluarga' => ['alamat_lengkap' => 'Jl. Imam Bonjol 12'],
        ])->assertOk()->assertSee('2 perubahan');
        $this->get(route('pelindungan-data'))->assertOk()->assertSee('Memperbaiki data');

        $this->assertNull($this->kepala->fresh()->pekerjaan_utama, 'Data resmi belum berubah sebelum diverifikasi');
        $this->assertSame(2, UsulanPerubahan::menunggu()->count());

        // Warga memperbaiki kirimannya sebelum diverifikasi: usulan diganti, tidak bertambah.
        $this->post(route('perbarui-data.store', $tautan->token), [
            'anggota' => [$this->kepala->id => ['pekerjaan_utama' => 'Guru SD']],
        ])->assertOk();
        $usulanKepala = UsulanPerubahan::menunggu()->where('anggota_jemaat_id', $this->kepala->id)->firstOrFail();
        $this->assertSame('Guru SD', $usulanKepala->data['ubah']['pekerjaan_utama']);

        $this->actingAs($admin)->get(route('admin.sensus.antrean'))->assertOk()->assertSee('Guru SD')->assertSee('Bayi Uji');
        // Petugas mengoreksi nilai sebelum menyetujui.
        $this->post(route('admin.sensus.usulan.setujui', $usulanKepala), ['kolom' => ['pekerjaan_utama', '__'], 'nilai' => ['pekerjaan_utama' => 'Guru Sekolah Dasar']])
            ->assertSessionHasNoErrors();
        $this->assertSame('Guru Sekolah Dasar', $this->kepala->fresh()->pekerjaan_utama);
        $this->assertNotNull($this->kepala->fresh()->terakhir_diverifikasi);

        $bayi = UsulanPerubahan::menunggu()->whereNull('anggota_jemaat_id')->firstOrFail();
        $this->post(route('admin.sensus.usulan.setujui', $bayi))->assertSessionHasNoErrors();
        $anak = AnggotaJemaat::where('nama_lengkap', 'Bayi Uji')->firstOrFail();
        $this->assertSame('9203011504180002', $anak->nomor_kk);
        $this->assertSame('Sektor Uji', $anak->sektor_pelayanan);
        $this->assertSame('Anak', $anak->status_dalam_keluarga);
    }

    public function test_data_sudah_benar_langsung_terverifikasi_dan_link_kedaluwarsa(): void
    {
        $tautan = TautanKeluarga::untuk($this->kepala, null);
        $this->post(route('perbarui-data.store', $tautan->token))->assertOk()->assertSee('benar');
        $this->assertSame(now()->toDateString(), substr((string) $this->istri->fresh()->terakhir_diverifikasi, 0, 10));
        $this->assertSame(0, UsulanPerubahan::count());

        $tautan->update(['kedaluwarsa_pada' => now()->subDay()]);
        $this->get(route('perbarui-data.show', $tautan->token))->assertStatus(410);
    }

    public function test_verifikasi_berjenjang_sinode_boleh_menyetujui_tetapi_tidak_mengubah_anggota_langsung(): void
    {
        $tautan = TautanKeluarga::untuk($this->kepala, null);
        $this->post(route('perbarui-data.store', $tautan->token), ['anggota' => [$this->istri->id => ['pekerjaan_utama' => 'Bidan']]]);
        $usulan = UsulanPerubahan::firstOrFail();

        $sinode = $this->pengguna('Admin Sinode');
        $this->actingAs($sinode)->get(route('admin.sensus.antrean'))->assertOk()->assertSee('Bidan');
        $this->put(route('admin.anggota-jemaat.update', $this->istri), ['nama_lengkap' => 'X', 'jemaat_id' => $this->jemaat->id, 'status_keanggotaan' => 'Aktif'])->assertForbidden();
        $this->post(route('admin.sensus.usulan.setujui', $usulan))->assertSessionHasNoErrors();
        $this->assertSame('Bidan', $this->istri->fresh()->pekerjaan_utama);

        // Pendeta hanya melihat.
        $pendeta = $this->pengguna('Pendeta', ['jemaat_id' => $this->jemaat->id]);
        $this->actingAs($pendeta)->get(route('admin.sensus.index'))->assertOk();
        $this->post(route('admin.sensus.tandai', $this->kepala))->assertForbidden();
    }

    public function test_simpan_hasil_pindai_kk_tanpa_menggandakan(): void
    {
        $admin = $this->adminJemaat();
        $kirim = fn ($anggota) => $this->actingAs($admin)->post(route('admin.sensus.pindai.simpan'), [
            'jemaat_id' => $this->jemaat->id, 'nomor_kk' => '9203011111110009', 'alamat_lengkap' => 'Wagom, Fakfak', 'sektor_pelayanan' => 'Sektor 2',
            'anggota' => $anggota,
        ]);

        $kirim([
            ['nama_lengkap' => 'PETRUS BARU', 'nik' => '9203011203780009', 'status_dalam_keluarga' => 'KEPALA KELUARGA', 'status_pernikahan' => 'KAWIN TERCATAT', 'pendidikan_terakhir' => 'SLTA/SEDERAJAT'],
            ['nama_lengkap' => 'Ruth Baru', 'nik' => '9203015507820009', 'status_dalam_keluarga' => 'Istri'],
        ])->assertSessionHasNoErrors()->assertSessionHas('success');

        $petrus = AnggotaJemaat::where('nik', '9203011203780009')->firstOrFail();
        $this->assertSame('Petrus Baru', $petrus->nama_lengkap);
        $this->assertSame('1978-03-12', substr((string) $petrus->tanggal_lahir, 0, 10), 'Tanggal lahir diambil dari NIK');
        $this->assertSame('Laki-laki', $petrus->jenis_kelamin);
        $this->assertSame('Menikah', $petrus->status_pernikahan);
        $this->assertSame('SMA/Sederajat', $petrus->pendidikan_terakhir);
        $ruth = AnggotaJemaat::where('nik', '9203015507820009')->firstOrFail();
        $this->assertSame('Perempuan', $ruth->jenis_kelamin);
        $this->assertSame($petrus->kode_keluarga_internal, $ruth->kode_keluarga_internal);

        // Pindai ulang: diperbarui, bukan digandakan.
        $kirim([['nama_lengkap' => 'Petrus Baru', 'nik' => '9203011203780009', 'pekerjaan_utama' => 'Nelayan']])->assertSessionHas('success');
        $this->assertSame(1, AnggotaJemaat::where('nik', '9203011203780009')->count());
        $this->assertSame('Nelayan', $petrus->fresh()->pekerjaan_utama);

        // NIK yang terdaftar di jemaat lain tidak dipindahkan diam-diam.
        $lain = Jemaat::whereKeyNot($this->jemaat->id)->firstOrFail();
        AnggotaJemaat::create(['nama_lengkap' => 'Orang Lain', 'nik' => '9203010101900001', 'jemaat_id' => $lain->id, 'status_keanggotaan' => 'Aktif']);
        $kirim([['nama_lengkap' => 'Orang Lain', 'nik' => '9203010101900001']])->assertSessionHas('warning');
        $this->assertSame($lain->id, (int) AnggotaJemaat::where('nik', '9203010101900001')->value('jemaat_id'));

        $this->get(route('admin.sensus.index'))->assertOk()->assertSee('Petrus Baru');
        $this->get(route('admin.sensus.pindai'))->assertOk()->assertSee('pindai-kk.js');
    }

    public function test_pindai_kk_mengenali_keluarga_data_lama_tanpa_nomor_kk(): void
    {
        $admin = $this->adminJemaat();
        $lama = ['jemaat_id' => $this->jemaat->id, 'status_keanggotaan' => 'Aktif', 'kode_keluarga_internal' => 'LAMA-77', 'sektor_pelayanan' => 'Sektor 2'];
        $ayah = AnggotaJemaat::create($lama + ['nama_lengkap' => 'Yosep Lama', 'status_dalam_keluarga' => 'Kepala Keluarga', 'tanggal_lahir' => '1975-02-03']);
        $ibu = AnggotaJemaat::create($lama + ['nama_lengkap' => 'Ana-Maria Lama', 'status_dalam_keluarga' => 'Istri']);
        $anak = AnggotaJemaat::create($lama + ['nama_lengkap' => 'Yosefina Lama', 'status_dalam_keluarga' => 'Anak', 'tanggal_lahir' => '2003-04-05']);
        $kakek = AnggotaJemaat::create($lama + ['nama_lengkap' => 'Kakek Lama', 'status_dalam_keluarga' => 'Famili Lain']);
        $senama = AnggotaJemaat::create(['jemaat_id' => $this->jemaat->id, 'status_keanggotaan' => 'Aktif', 'nama_lengkap' => 'Petrus Senama', 'tanggal_lahir' => '1960-01-01']);
        $jumlah = fn () => AnggotaJemaat::where('jemaat_id', $this->jemaat->id)->count();
        $awal = $jumlah();
        $isi = ['jemaat_id' => $this->jemaat->id, 'nomor_kk' => '9203011111110077', 'sektor_pelayanan' => 'Sektor 2', 'anggota' => [
            ['nama_lengkap' => 'YOSEP LAMA', 'nik' => '9203010302750077', 'status_dalam_keluarga' => 'Kepala Keluarga'],
            ['nama_lengkap' => 'ANA MARIA  LAMA', 'tanggal_lahir' => '1979-09-09', 'status_dalam_keluarga' => 'Istri'],
            ['nama_lengkap' => 'YOSEPINA LAMA', 'tanggal_lahir' => '2003-04-05', 'status_dalam_keluarga' => 'Anak'],
            ['nama_lengkap' => 'PETRUS SENAMA', 'tanggal_lahir' => '2010-10-10', 'status_dalam_keluarga' => 'Anak'],
        ]];

        $cek = $this->actingAs($admin)->post(route('admin.sensus.pindai.cocok'), $isi, ['Accept' => 'application/json'])->assertOk();
        $cek->assertJsonPath('baris.0.ada.id', $ayah->id)->assertJsonPath('baris.1.ada.id', $ibu->id)
            ->assertJsonPath('baris.2.ada', null)->assertJsonPath('baris.2.calon.0.id', $anak->id)->assertJsonPath('baris.3.calon.0.id', $senama->id)
            ->assertJsonPath('keluarga.teks', 'Yosep Lama');

        // Yang meragukan belum dipilih: tidak ada yang tersimpan.
        $this->post(route('admin.sensus.pindai.simpan'), $isi)->assertSessionHas('error');
        $this->assertSame($awal, $jumlah());
        $this->assertNull($ayah->fresh()->nomor_kk);

        $isi['anggota'][2]['pilihan'] = (string) $anak->id;
        $isi['anggota'][2]['ganti'] = ['nama_lengkap']; // ejaan di KK yang benar
        $isi['anggota'][3]['pilihan'] = 'baru';
        $this->post(route('admin.sensus.pindai.simpan'), $isi)->assertSessionHas('success')->assertSessionHas('warning');
        $this->assertSame($awal + 1, $jumlah(), 'Hanya Petrus yang baru');
        $this->assertCount(5, \App\Support\Keluarga::anggota($ayah->fresh()), 'Keluarga lama tidak terpecah');
        $this->assertSame('9203011111110077', $kakek->fresh()->nomor_kk);
        $this->assertSame('1960-01-01', substr((string) $senama->fresh()->tanggal_lahir, 0, 10));

        // Pindai ulang tanpa pilihan: semuanya dikenali.
        $this->post(route('admin.sensus.pindai.simpan'), ['anggota' => array_map(fn ($a) => array_diff_key($a, ['pilihan' => 1]), $isi['anggota'])] + $isi)->assertSessionHas('success');
        $this->assertSame($awal + 1, $jumlah());

        // Anak membuat KK sendiri: keluarga asal tidak ikut terbawa.
        $this->post(route('admin.sensus.pindai.simpan'), ['nomor_kk' => '9203011111110088', 'anggota' => [
            ['nama_lengkap' => 'Yosepina Lama', 'tanggal_lahir' => '2003-04-05', 'status_dalam_keluarga' => 'Kepala Keluarga']]] + $isi)->assertSessionHas('success');
        $this->assertSame('9203011111110088', $anak->fresh()->nomor_kk);
        $this->assertSame('9203011111110077', $ayah->fresh()->nomor_kk);
        $this->assertSame('Kepala Keluarga', $ayah->fresh()->status_dalam_keluarga);
        $this->assertNotSame($ayah->fresh()->kode_keluarga_internal, $anak->fresh()->kode_keluarga_internal);
        $this->assertSame($awal + 1, $jumlah());
    }

    public function test_pindai_kk_melengkapi_keluarga_yang_baru_tercatat_satu_orang(): void
    {
        $admin = $this->adminJemaat();
        $serumah = fn ($a) => \App\Support\Keluarga::anggota($a->fresh())->pluck('nama_lengkap')->sort()->values()->all();
        $kirim = fn (array $isi) => $this->actingAs($admin)->post(route('admin.sensus.pindai.simpan'), $isi + ['jemaat_id' => $this->jemaat->id]);
        // Keluarga A: satu orang, tanpa No. KK dan tanpa kode keluarga; ibunya tertulis beda dari KK.
        $a = AnggotaJemaat::create(['jemaat_id' => $this->jemaat->id, 'status_keanggotaan' => 'Aktif', 'nama_lengkap' => 'Mama Sela', 'status_dalam_keluarga' => 'Kepala Keluarga', 'sektor_pelayanan' => 'Sektor 7']);
        $jumlah = AnggotaJemaat::count();

        $this->actingAs($admin)->get(route('admin.sensus.pindai', ['keluarga' => $a->id]))->assertOk()->assertSee('Mama Sela')->assertSee('name="keluarga_id"', false);
        $this->get(route('admin.anggota-jemaat.show', $a))->assertOk()->assertSee('Lengkapi keluarga (pindai KK)')->assertSee('Tambah anggota (pindai KTP)');

        // Hanya dua anak yang dipindai: keduanya masuk keluarga A, Mama Sela ikut mendapat No. KK.
        $anak = [['nama_lengkap' => 'Doni Sela', 'tanggal_lahir' => '2010-01-01', 'status_dalam_keluarga' => 'Anak'], ['nama_lengkap' => 'Rina Sela', 'tanggal_lahir' => '2012-01-01', 'status_dalam_keluarga' => 'Anak']];
        $kirim(['keluarga_id' => $a->id, 'nomor_kk' => '9203011111110101', 'sektor_pelayanan' => 'Sektor 7', 'anggota' => $anak])->assertSessionHas('success');
        $this->assertSame(['Doni Sela', 'Mama Sela', 'Rina Sela'], $serumah($a));
        $this->assertSame(['9203011111110101', 'Kepala Keluarga'], array_values($a->fresh()->only(['nomor_kk', 'status_dalam_keluarga'])));

        // KK lengkap dan diperbarui nomornya: suami ditambah, yang lain diperbarui.
        $kk = [['nama_lengkap' => 'MAMA SELA', 'tanggal_lahir' => '1985-05-05', 'status_dalam_keluarga' => 'Istri'], ['nama_lengkap' => 'Bapa Sela', 'tanggal_lahir' => '1980-05-05', 'status_dalam_keluarga' => 'Kepala Keluarga'], ...$anak];
        $kodeA = $a->fresh()->kode_keluarga_internal;
        $kirim(['keluarga_id' => $a->id, 'nomor_kk' => '9203011111110102', 'anggota' => $kk])->assertSessionHas('success');
        $this->assertSame($kodeA, $a->fresh()->kode_keluarga_internal, 'No. KK jemaat melekat pada keluarganya');
        $this->assertSame(['Bapa Sela', 'Doni Sela', 'Mama Sela', 'Rina Sela'], $serumah($a));
        $this->assertSame($jumlah + 3, AnggotaJemaat::count());
        $this->assertSame(1, \App\Support\Keluarga::anggota($a->fresh())->where('status_dalam_keluarga', 'Kepala Keluarga')->count());

        $this->assertSame(1, \App\Support\Keluarga::anggota($a->fresh())->pluck('kode_keluarga_internal')->unique()->count());
        // No. KK tidak terbaca: tetap masuk keluarga A.
        $kirim(['keluarga_id' => $a->id, 'anggota' => [['nama_lengkap' => 'Bayi Sela', 'tanggal_lahir' => '2026-01-01', 'status_dalam_keluarga' => 'Anak']]])->assertSessionHas('success');
        $this->assertCount(5, $serumah($a));

        // No. KK milik keluarga lain ditolak, tidak ada yang berubah.
        $b = AnggotaJemaat::create(['jemaat_id' => $this->jemaat->id, 'status_keanggotaan' => 'Aktif', 'nama_lengkap' => 'Keluarga Be', 'status_dalam_keluarga' => 'Kepala Keluarga', 'nomor_kk' => '9203011111110103']);
        $kirim(['keluarga_id' => $a->id, 'nomor_kk' => '9203011111110103', 'anggota' => $anak])->assertSessionHas('error');
        $this->assertCount(5, $serumah($a));
        $this->assertSame(['Keluarga Be'], $serumah($b));

        // Keluarga jemaat lain tidak dapat dituju.
        $lain = AnggotaJemaat::create(['jemaat_id' => Jemaat::whereKeyNot($this->jemaat->id)->firstOrFail()->id, 'status_keanggotaan' => 'Aktif', 'nama_lengkap' => 'Orang Jauh']);
        $kirim(['keluarga_id' => $lain->id, 'anggota' => $anak])->assertSessionHas('error');
        $this->get(route('admin.sensus.pindai', ['keluarga' => $lain->id]))->assertForbidden();

        // Satu orang yang tercatat dikenali tanpa memilih keluarga, asal nama dan tanggal lahirnya sama.
        $c = AnggotaJemaat::create(['jemaat_id' => $this->jemaat->id, 'status_keanggotaan' => 'Aktif', 'nama_lengkap' => 'Bapa Ce', 'tanggal_lahir' => '1970-07-07', 'status_dalam_keluarga' => 'Kepala Keluarga']);
        $kirim(['nomor_kk' => '9203011111110104', 'anggota' => [['nama_lengkap' => 'Bapa Ce', 'tanggal_lahir' => '1970-07-07', 'status_dalam_keluarga' => 'Kepala Keluarga'], ['nama_lengkap' => 'Mama Ce', 'status_dalam_keluarga' => 'Istri']]])->assertSessionHas('success');
        $this->assertSame(['Bapa Ce', 'Mama Ce'], $serumah($c));
    }

    public function test_pindai_kk_mencatat_perantau_dan_beda_agama_tanpa_menghitungnya(): void
    {
        $admin = $this->adminJemaat();
        $kirim = fn (array $anggota, string $sektor = 'Sektor 2') => $this->actingAs($admin)->post(route('admin.sensus.pindai.simpan'), [
            'jemaat_id' => $this->jemaat->id, 'nomor_kk' => '9203011111110019', 'sektor_pelayanan' => $sektor, 'unit_pelayanan' => 'Unit 3', 'anggota' => $anggota,
        ]);
        $ambil = fn (string $nik) => AnggotaJemaat::where('nik', $nik)->firstOrFail();
        $sebelum = \App\Support\Hitungan::jemaat($this->jemaat->id);

        $ayah = ['nama_lengkap' => 'Ahmad Uji', 'nik' => '9203011203780019', 'status_dalam_keluarga' => 'Kepala Keluarga', 'keadaan' => 'beda_agama'];
        $ibu = ['nama_lengkap' => 'Ruth Uji', 'nik' => '9203015507820019', 'status_dalam_keluarga' => 'Kepala Keluarga', 'keadaan' => 'tinggal'];
        $anak = ['nama_lengkap' => 'Yakob Uji', 'nik' => '9203011005030019', 'status_dalam_keluarga' => 'Anak', 'keadaan' => 'merantau', 'tempat_rantau' => 'Makassar'];
        $adik = ['nama_lengkap' => 'Lea Uji', 'nik' => '9203015005060019', 'status_dalam_keluarga' => 'Anak', 'keadaan' => 'sektor_lain', 'sektor_pelayanan' => 'Sektor 5', 'unit_pelayanan' => 'Unit 9'];
        $kirim([$ayah, $ibu, $anak, $adik])->assertSessionHasNoErrors()->assertSessionHas('success');

        $this->assertSame(['Tidak Aktif', 'Beda agama', 'Famili Lain'], array_values($ambil($ayah['nik'])->only(['status_keanggotaan', 'alasan_tidak_aktif', 'status_dalam_keluarga'])));
        $this->assertSame('Merantau: Makassar', $ambil($anak['nik'])->keterangan_status);
        $this->assertSame('Kepala Keluarga', $ambil($ibu['nik'])->status_dalam_keluarga);
        $this->assertSame(['Sektor 5', 'Unit 9'], array_values($ambil($adik['nik'])->only(['sektor_pelayanan', 'unit_pelayanan'])));
        $sesudah = \App\Support\Hitungan::jemaat($this->jemaat->id);
        $this->assertSame([2, 1], [$sesudah->jiwa - $sebelum->jiwa, $sesudah->kk - $sebelum->kk], 'Hanya ibu dan adik dihitung, KK tetap satu');

        // Pindai ulang KK lama (ayah kepala, ibu istri): status, kepala keluarga, dan sektor sendiri tidak dibalik.
        $kirim([['keadaan' => 'tinggal'] + $ayah, ['status_dalam_keluarga' => 'Istri'] + $ibu, ['keadaan' => 'tinggal'] + $adik], 'Sektor 3')->assertSessionHas('success');
        $kirim([$ayah, ['status_dalam_keluarga' => 'Istri'] + $ibu, ['keadaan' => 'tinggal'] + $anak, ['keadaan' => 'tinggal'] + $adik], 'Sektor 3')->assertSessionHas('success')->assertSessionHas('warning');
        $this->assertSame('Kepala Keluarga', $ambil($ibu['nik'])->status_dalam_keluarga);
        $this->assertSame('Sektor 3', $ambil($ibu['nik'])->sektor_pelayanan);
        $this->assertSame('Sektor 5', $ambil($adik['nik'])->sektor_pelayanan);
        $this->assertSame('Tidak Aktif', $ambil($anak['nik'])->status_keanggotaan, 'Perantau tidak aktif kembali diam-diam');

        // Dua kepala keluarga yang sama-sama tinggal di sini ditolak.
        $kirim([$ibu, ['nama_lengkap' => 'Dua Kepala', 'status_dalam_keluarga' => 'Kepala Keluarga']])->assertSessionHas('error');
        $this->assertFalse(AnggotaJemaat::where('nama_lengkap', 'Dua Kepala')->exists());

        // Kembali dari rantau: alasan hilang dengan sendirinya.
        $ambil($anak['nik'])->update(['status_keanggotaan' => 'Aktif']);
        $this->assertNull($ambil($anak['nik'])->keterangan_status);
        $this->actingAs($admin)->get(route('admin.anggota-jemaat.show', $ambil($ayah['nik'])))->assertOk()->assertSee('Beda agama');
    }

    public function test_ibu_menjadi_kepala_keluarga_setelah_ayah_tiada(): void
    {
        $admin = $this->adminJemaat();
        $dasar = ['jemaat_id' => $this->jemaat->id, 'nomor_kk' => '9203011111110029', 'status_keanggotaan' => 'Aktif'];
        $ayah = AnggotaJemaat::create($dasar + ['nama_lengkap' => 'Ayah Contoh', 'status_dalam_keluarga' => 'Kepala Keluarga', 'nama_kepala_keluarga' => 'Ayah Contoh']);
        $ibu = AnggotaJemaat::create($dasar + ['nama_lengkap' => 'Ibu Contoh', 'status_dalam_keluarga' => 'Istri', 'nama_kepala_keluarga' => 'Ayah Contoh']);
        $jadikan = fn () => $this->actingAs($admin)->post(route('admin.sensus.kepala'), ['anggota_id' => $ibu->id]);

        $jadikan()->assertSessionHas('error');
        $this->assertSame('Istri', $ibu->fresh()->status_dalam_keluarga, 'Ayah masih aktif');

        $ayah->update(['status_keanggotaan' => 'Meninggal', 'tanggal_meninggal' => now()->toDateString()]);
        $kk = \App\Support\Hitungan::jemaat($this->jemaat->id)->kk;
        $this->get(route('admin.sensus.index'))->assertOk()->assertSee('Keluarga tanpa kepala keluarga aktif')->assertSee('Ibu Contoh');
        $this->get(route('admin.anggota-jemaat.show', $ibu))->assertOk()->assertSee('Jadikan kepala keluarga');

        $jadikan()->assertSessionHas('success');
        $this->assertSame(['Kepala Keluarga', 'Ibu Contoh'], array_values($ibu->fresh()->only(['status_dalam_keluarga', 'nama_kepala_keluarga'])));
        $this->assertSame($kk + 1, \App\Support\Hitungan::jemaat($this->jemaat->id)->kk);
        $this->assertSame($ibu->id, $ibu->fresh()->kepalaKeluarga->id);
        $this->get(route('admin.sensus.index'))->assertDontSee('Keluarga tanpa kepala keluarga aktif')->assertSee('Ibu Contoh');

        $pendeta = $this->pengguna('Pendeta', ['jemaat_id' => $this->jemaat->id]);
        $this->actingAs($pendeta)->post(route('admin.sensus.kepala'), ['anggota_id' => $ibu->id])->assertForbidden();
    }

    public function test_layar_pindai_menawarkan_sektor_sebelum_foto(): void
    {
        $sektor = \App\Models\SektorUnit::create(['jemaat_id' => $this->jemaat->id, 'jenis' => 'sektor', 'nama' => 'Sektor Baku']);
        \App\Models\SektorUnit::create(['jemaat_id' => $this->jemaat->id, 'jenis' => 'unit', 'nama' => 'Unit Baku', 'induk_id' => $sektor->id]);
        $this->assertContains(['nama' => 'Sektor Baku', 'unit' => ['Unit Baku']], \App\Models\SektorUnit::peta($this->jemaat->id));
        $this->actingAs($this->adminJemaat());
        foreach (['admin.sensus.pindai', 'admin.sensus.ktp'] as $r) {
            $this->get(route($r))->assertOk()->assertSeeInOrder(['Sektor Baku', 'Ambil foto', 'Merantau (kuliah/kerja)']);
        }
    }

    public function test_struktur_cari_warga_jemaat(): void
    {
        $this->actingAs($this->adminJemaat())
            ->getJson(route('admin.struktur.cari-warga', ['lingkup' => 'jemaat', 'jemaat_id' => $this->jemaat->id, 'q' => 'Maria U']))
            ->assertOk()->assertJsonFragment(['id' => $this->istri->id]);
    }

    public function test_masukan_yang_diutak_atik_tidak_membuat_halaman_galat(): void
    {
        $admin = $this->adminJemaat();
        $this->kepala->forceFill(['tanggal_lahir' => '1980-02-03', 'tanggal_sidi' => '1998-04-05'])->save();
        $this->actingAs($admin)->get(route('admin.tata-gereja.pejabat.create'))->assertOk()->assertSee(\Illuminate\Support\Carbon::parse('1980-02-03')->age.' tahun');
        foreach (['admin.kepegawaian.pegawai.index', 'admin.perbendaharaan.transaksi.index', 'admin.anggota-jemaat.index', 'admin.struktur.cari-warga'] as $nama) {
            $status = $this->get(route($nama, ['search' => ['a'], 'q' => ['a'], 'status' => ['a'], 'bulan' => '2026-13', 'tahun' => '-1']))->getStatusCode();
            $this->assertLessThan(500, $status, $nama);
        }

        $this->post(route('admin.sensus.tautan', $this->istri));
        $token = TautanKeluarga::firstOrFail()->token;
        auth()->logout();
        $this->post(route('perbarui-data.store', $token), [
            'anggota' => [$this->kepala->id => ['pekerjaan_utama' => ['x'], 'keterangan' => ['x'], 'nama_ayah' => 'Petrus Uji'], 999999 => 'x'],
            'baru' => [['nama_lengkap' => 'Bayi Uji', 'tempat_lahir' => ['x']], 'x'],
        ])->assertOk();
        $this->assertSame(['nama_ayah'], array_keys(UsulanPerubahan::whereNotNull('anggota_jemaat_id')->sole()->data['ubah']));
    }
}
