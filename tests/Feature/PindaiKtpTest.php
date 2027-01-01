<?php

namespace Tests\Feature;

use App\Models\AnggotaJemaat;
use App\Models\Jemaat;
use App\Models\TautanKeluarga;
use App\Models\User;
use App\Support\Kop;
use App\Support\Sensus;
use App\Support\Wilayah;
use Database\Seeders\DataContohSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class PindaiKtpTest extends TestCase
{
    use RefreshDatabase;

    private Jemaat $jemaat;

    private AnggotaJemaat $kepala;

    private AnggotaJemaat $istri;

    private User $admin;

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
        $dasar = ['jemaat_id' => $this->jemaat->id, 'status_keanggotaan' => 'Aktif', 'nomor_kk' => '9203011504180002', 'sektor_pelayanan' => 'Sektor Uji', 'alamat_lengkap' => 'Alamat lama'];
        $this->kepala = AnggotaJemaat::create($dasar + ['nama_lengkap' => 'Yohanes Kambu', 'status_dalam_keluarga' => 'Kepala Keluarga', 'jenis_kelamin' => 'Laki-laki', 'tanggal_lahir' => '1978-03-12']);
        $this->istri = AnggotaJemaat::create($dasar + ['nama_lengkap' => 'Maria Magdalena Kambu', 'status_dalam_keluarga' => 'Istri', 'jenis_kelamin' => 'Perempuan', 'tanggal_lahir' => '1985-07-05', 'pekerjaan_utama' => 'Guru']);

        $this->admin = User::create(['name' => 'Admin Jemaat Uji', 'email' => 'aj-'.Str::random(6).'@contoh.test', 'password' => bcrypt('rahasia123'),
            'jemaat_id' => $this->jemaat->id, 'klasis_id' => $this->jemaat->klasis_id]);
        $this->admin->assignRole('Admin Jemaat');
    }

    public function test_menu_tindakan_di_biodata_mengikuti_hak_akun(): void
    {
        $url = route('admin.anggota-jemaat.show', $this->kepala->id);
        $atestasi = route('admin.atestasi.create', ['anggota' => $this->kepala->id]);

        $this->actingAs($this->admin)->get($url)->assertOk()
            ->assertSeeInOrder(['Modifikasi', 'Tindakan lain', 'Cetak KK', 'Pindai KTP', 'Link pembaruan data'])
            ->assertSee($atestasi, false);

        // Akun yang hanya melihat: satu tombol cetak saja, tanpa menu.
        $pendeta = User::create(['name' => 'Pendeta Uji', 'email' => 'pdt-'.Str::random(6).'@contoh.test', 'password' => bcrypt('rahasia123'),
            'jemaat_id' => $this->jemaat->id, 'klasis_id' => $this->jemaat->klasis_id]);
        $pendeta->assignRole('Pendeta');
        $this->actingAs($pendeta)->get($url)->assertOk()->assertSee('Cetak KK')
            ->assertDontSee('Tindakan lain')->assertDontSee('Modifikasi')->assertDontSee($atestasi, false);

        // Sudah pindah: data masih bisa dibetulkan dan dicetak, tindakan lain tidak ada.
        $this->kepala->update(['status_keanggotaan' => 'Pindah']);
        $this->actingAs($this->admin)->get($url)->assertOk()->assertSee('Modifikasi')->assertSee('Cetak KK')->assertDontSee('Tindakan lain');
    }

    public function test_mencocokkan_pemilik_ktp(): void
    {
        $cocok = fn (array $q) => $this->actingAs($this->admin)->getJson(route('admin.sensus.ktp.cocok', $q + ['jemaat_id' => $this->jemaat->id]));

        // Nama hasil OCR tanpa spasi + tanggal lahir tetap cocok.
        $cocok(['nik' => '9203014507850003', 'nama' => 'Mariamagdalena Kambu', 'tanggal_lahir' => '1985-07-05'])->assertOk()
            ->assertJsonPath('anggota.id', $this->istri->id)->assertJsonPath('kemungkinan', false)
            ->assertJsonPath('anggota.keluarga.0.nama', 'Yohanes Kambu');

        // Nama sama, tanggal lahir lain: hanya disarankan.
        $cocok(['nama' => 'Yohanes Kambu', 'tanggal_lahir' => '1979-01-01'])->assertJsonPath('anggota.id', $this->kepala->id)->assertJsonPath('kemungkinan', true);

        // NIK terdaftar di jemaat lain → atestasi.
        $lain = Jemaat::whereKeyNot($this->jemaat->id)->firstOrFail();
        AnggotaJemaat::create(['nama_lengkap' => 'Orang Lain', 'nik' => '9203010101900001', 'jemaat_id' => $lain->id, 'status_keanggotaan' => 'Aktif']);
        $cocok(['nik' => '9203010101900001', 'nama' => 'Orang Lain'])->assertJsonPath('anggota', null)->assertJsonPath('lain', 'Orang Lain di '.$lain->nama_jemaat);

        $cocok(['nik' => '9203019999990001', 'nama' => 'Belum Ada'])->assertJsonPath('anggota', null)->assertJsonPath('lain', null);

        $this->actingAs($this->admin)->getJson(route('admin.sensus.ktp.cari', ['jemaat_id' => $this->jemaat->id, 'q' => 'kambu']))
            ->assertOk()->assertJsonPath('0.teks', 'Yohanes Kambu');
    }

    public function test_perbarui_anggota_dan_data_keluarga(): void
    {
        $this->actingAs($this->admin)->post(route('admin.sensus.ktp.simpan'), [
            'jemaat_id' => $this->jemaat->id,
            'anggota_id' => $this->istri->id,
            'kolom' => ['nik', 'golongan_darah'],             // pekerjaan dari KTP tidak dicentang
            'nilai' => ['nik' => '9203014507850003', 'golongan_darah' => 'O', 'pekerjaan_utama' => 'MENGURUS RUMAH TANGGA', 'status_pernikahan' => 'KAWIN'],
            'alamat_lengkap' => 'Jl. Imam Bonjol No. 12, Wagom, Fakfak',
            'terapkan_alamat' => 'keluarga',
            'sektor_pelayanan' => 'Sektor 3',
        ])->assertRedirect(route('admin.sensus.ktp', ['keluarga' => $this->istri->id]))->assertSessionHas('success');

        $istri = $this->istri->fresh();
        $this->assertSame('9203014507850003', $istri->nik);
        $this->assertSame('O', $istri->golongan_darah);
        $this->assertSame('Guru', $istri->pekerjaan_utama, 'Kolom yang tidak dicentang tidak diubah');
        $this->assertSame('Jl. Imam Bonjol No. 12, Wagom, Fakfak', $this->kepala->fresh()->alamat_lengkap, 'Alamat berlaku untuk seluruh keluarga');
        $this->assertSame('Sektor 3', $this->kepala->fresh()->sektor_pelayanan);

        // Halaman lanjutan menampilkan keluarga, NIK istri sudah lengkap.
        $this->actingAs($this->admin)->get(route('admin.sensus.ktp', ['keluarga' => $istri->id]))->assertOk()
            ->assertSee('pindai-kk.js')->assertSee('Yohanes Kambu');
        $this->actingAs($this->admin)->get(route('admin.anggota-jemaat.show', $istri->id))->assertOk()->assertSee(route('admin.sensus.ktp', ['anggota' => $istri->id]));
    }

    public function test_warga_baru_masuk_keluarga_atau_keluarga_baru(): void
    {
        $kirim = fn (array $isi) => $this->actingAs($this->admin)->post(route('admin.sensus.ktp.simpan'), $isi + ['jemaat_id' => $this->jemaat->id]);

        // Anak dewasa dimasukkan ke keluarga Yohanes: ikut No. KK, alamat, sektor.
        $kirim(['nilai' => ['nama_lengkap' => 'YAKOB KAMBU', 'nik' => '9203011005030001', 'tempat_lahir' => 'FAKFAK'],
            'tujuan' => 'keluarga', 'keluarga_id' => $this->istri->id, 'status_dalam_keluarga' => 'Anak', 'terapkan_alamat' => ''])->assertSessionHas('success');
        $yakob = AnggotaJemaat::where('nik', '9203011005030001')->firstOrFail();
        $this->assertSame('Yakob Kambu', $yakob->nama_lengkap);
        $this->assertSame('Anak', $yakob->status_dalam_keluarga);
        $this->assertSame('9203011504180002', $yakob->nomor_kk);
        $this->assertSame('Alamat lama', $yakob->alamat_lengkap);
        $this->assertSame('2003-05-10', substr((string) $yakob->tanggal_lahir, 0, 10), 'Tanggal lahir dari NIK');

        // NIK ganda ditolak.
        $kirim(['nilai' => ['nama_lengkap' => 'Orang Lain', 'nik' => '9203011005030001'], 'tujuan' => 'baru'])->assertSessionHas('error');
        $this->assertSame(1, AnggotaJemaat::where('nik', '9203011005030001')->count());

        // Keluarga baru; No. KK milik keluarga lain tidak dipakai (diberi peringatan).
        $kirim(['nilai' => ['nama_lengkap' => 'Petrus Hindom', 'nik' => '9203012001900002'], 'tujuan' => 'baru',
            'nomor_kk' => '9203011504180002', 'alamat_lengkap' => 'Pasar Tambaruni', 'terapkan_alamat' => 'keluarga'])->assertSessionHas('warning');
        $petrus = AnggotaJemaat::where('nik', '9203012001900002')->firstOrFail();
        $this->assertSame('Kepala Keluarga', $petrus->status_dalam_keluarga);
        $this->assertNull($petrus->nomor_kk);
        $this->assertNotNull($petrus->kode_keluarga_internal);
        $this->assertSame('Pasar Tambaruni', $petrus->alamat_lengkap);

        // Pendeta (hanya membaca data anggota) tidak boleh menyimpan.
        $pendeta = User::create(['name' => 'Pdt Uji', 'email' => 'pdt-'.Str::random(6).'@contoh.test', 'password' => bcrypt('rahasia123'), 'jemaat_id' => $this->jemaat->id]);
        $pendeta->assignRole('Pendeta');
        $this->actingAs($pendeta)->post(route('admin.sensus.ktp.simpan'), ['jemaat_id' => $this->jemaat->id, 'nilai' => ['nama_lengkap' => 'X'], 'tujuan' => 'baru'])->assertForbidden();
    }

    public function test_ktp_tidak_membuat_orang_dobel(): void
    {
        $kirim = fn (array $isi) => $this->actingAs($this->admin)->post(route('admin.sensus.ktp.simpan'), $isi + ['jemaat_id' => $this->jemaat->id, 'tujuan' => 'baru']);
        $jumlah = fn () => AnggotaJemaat::where('jemaat_id', $this->jemaat->id)->count();
        $awal = $jumlah();

        // Disimpan sebagai orang baru (mis. tanpa sinyal) padahal sudah terdaftar: dilengkapi.
        $kirim(['nilai' => ['nama_lengkap' => 'MARIA  MAGDALENA KAMBU', 'nik' => '9203014507850003', 'pekerjaan_utama' => 'PETANI']])->assertSessionHas('success');
        $this->assertSame($awal, $jumlah());
        $this->assertSame(['9203014507850003', 'Guru', 'Istri'], array_values($this->istri->fresh()->only(['nik', 'pekerjaan_utama', 'status_dalam_keluarga'])));

        // Nama sama, tanggal lahir lain: harus dipastikan petugas.
        $lain = ['nilai' => ['nama_lengkap' => 'Yohanes Kambu', 'tanggal_lahir' => '2005-01-01']];
        $kirim($lain)->assertSessionHas('error');
        $this->assertSame($awal, $jumlah());
        $kirim($lain + ['bukan_sama' => 1])->assertSessionHas('success');
        $this->assertSame($awal + 1, $jumlah());

        // Dua orang senama: keduanya ditawarkan.
        $this->getJson(route('admin.sensus.ktp.cocok', ['jemaat_id' => $this->jemaat->id, 'nama' => 'Yohanes Kambu']))->assertJsonPath('kemungkinan', true)->assertJsonCount(2, 'calon');
    }

    public function test_ktp_ibu_jadi_kepala_dan_perantau_tidak_dihitung(): void
    {
        $kirim = fn (array $isi) => $this->actingAs($this->admin)->post(route('admin.sensus.ktp.simpan'), $isi + ['jemaat_id' => $this->jemaat->id]);
        $baru = ['tujuan' => 'keluarga', 'keluarga_id' => $this->istri->id, 'status_dalam_keluarga' => 'Kepala Keluarga'];

        // Ayah masih aktif: kepala keluarga tidak diganti.
        $kirim($baru + ['nilai' => ['nama_lengkap' => 'Nenek Kambu', 'nik' => '9203014101500001']])->assertSessionHas('warning');
        $this->assertSame('Istri', AnggotaJemaat::where('nama_lengkap', 'Nenek Kambu')->value('status_dalam_keluarga'));

        // Ayah merantau: tercatat Tidak Aktif dan ada peringatan, lalu anggota lain dapat menjadi kepala.
        $kirim(['anggota_id' => $this->kepala->id, 'keadaan' => 'merantau', 'tempat_rantau' => 'Sorong'])->assertSessionHas('warning');
        $this->assertSame('Merantau: Sorong', $this->kepala->fresh()->keterangan_status);
        $kirim($baru + ['nilai' => ['nama_lengkap' => 'Ibu Baru', 'nik' => '9203014101700001'], 'keadaan' => 'tinggal'])->assertSessionMissing('warning');
        $this->assertSame('Kepala Keluarga', AnggotaJemaat::where('nama_lengkap', 'Ibu Baru')->value('status_dalam_keluarga'));
        $this->assertSame('Famili Lain', $this->kepala->fresh()->status_dalam_keluarga);

        // Satu orang di sektor lain: keluarganya tidak ikut berubah, juga saat KTP berikutnya disimpan.
        $kirim(['anggota_id' => $this->istri->id, 'keadaan' => 'sektor_lain', 'sektor_lain' => 'Sektor 9', 'sektor_pelayanan' => 'Sektor Uji']);
        $this->assertSame('Sektor 9', $this->istri->fresh()->sektor_pelayanan);
        $kirim(['anggota_id' => $this->kepala->id, 'sektor_pelayanan' => 'Sektor 4']);
        $this->assertSame('Sektor 4', $this->kepala->fresh()->sektor_pelayanan);
        $this->assertSame('Sektor 9', $this->istri->fresh()->sektor_pelayanan);
    }
}
