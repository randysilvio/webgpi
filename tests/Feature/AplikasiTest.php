<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Aplikasi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AplikasiTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_unduh_dan_tombol_di_situs(): void
    {
        $versi = config('aplikasi.versi');

        $this->get('/unduh-aplikasi')->assertOk()
            ->assertSee('Aplikasi SIM GPI Papua')
            ->assertSee('SIM-GPI-Papua-'.$versi.'.apk')
            ->assertSee('SIM-GPI-Papua-'.$versi.'.exe');

        $this->get('/struktur-organisasi')->assertOk()->assertSee(route('aplikasi.unduh'));
        $this->get('/login')->assertOk()->assertSee('Unduh aplikasi Android / Windows');
    }

    public function test_versi_json_dan_assetlinks(): void
    {
        $this->getJson('/aplikasi/versi.json')->assertOk()
            ->assertJsonPath('versi', config('aplikasi.versi'))
            ->assertJsonPath('android', Aplikasi::url('android'))
            ->assertJsonPath('windows', Aplikasi::url('windows'));

        $this->getJson('/.well-known/assetlinks.json')->assertOk()
            ->assertJsonPath('0.target.package_name', 'org.gpipapua.sim')
            ->assertJsonPath('0.target.sha256_cert_fingerprints.0', config('aplikasi.sha256_sertifikat'));
    }

    public function test_beranda_dan_setelan_aplikasi_mengikuti_hak_akses(): void
    {
        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
        \App\Support\Wilayah::reset();
        $klasis = \App\Models\Klasis::create(['nama_klasis' => 'Klasis Uji', 'kode_klasis' => 'KU']);
        $jemaat = \App\Models\Jemaat::create(['nama_jemaat' => 'Jemaat Uji', 'kode_jemaat' => 'JU', 'klasis_id' => $klasis->id]);
        $warga = \App\Models\AnggotaJemaat::create(['nama_lengkap' => 'Maria Uji', 'jemaat_id' => $jemaat->id, 'jenis_kelamin' => 'Perempuan',
            'tanggal_lahir' => now()->subYears(30)->toDateString(), 'status_keanggotaan' => 'Aktif', 'telepon' => '0812-3456-7890']);
        $admin = User::factory()->create(['jemaat_id' => $jemaat->id, 'klasis_id' => $klasis->id]);
        $admin->assignRole('Admin Jemaat');

        // Beranda: ulang tahun hari ini dengan tautan ucapan WhatsApp.
        $this->actingAs($admin)->withCookie(Aplikasi::COOKIE, 'android-'.config('aplikasi.versi'))->withCookie(Aplikasi::COOKIE_MODE, 'inti');
        $this->get('/admin/aplikasi')->assertOk()->assertSee('Maria Uji')->assertSee('Hari ini')->assertSee('https://wa.me/6281234567890?text=', false)
            ->assertSee('Tambah Anggota')->assertSee('Akun dan Aplikasi');

        // Biodata: telepon dan WhatsApp langsung; formulir baru punya draf otomatis.
        $this->get('/admin/anggota-jemaat/'.$warga->id)->assertOk()->assertSee('tel:+6281234567890', false)->assertSee('anggota-terakhir:', false);
        $this->get('/admin/anggota-jemaat/create')->assertOk()->assertSee('data-draf="anggota-baru"', false);
        $this->get('/admin/aplikasi/setelan')->assertOk()->assertSee('Ukuran tulisan')->assertSee('Ini versi terbaru')->assertSee('Buka versi lengkap');

        // Akun tanpa tugas pendataan diarahkan ke versi lengkap, tanpa menu pendataan.
        \App\Support\Wilayah::reset();
        $pegawai = User::factory()->create();
        $pegawai->assignRole('Pegawai');
        $this->actingAs($pegawai)->get('/admin/aplikasi')->assertOk()->assertSee('Buka versi lengkap')->assertDontSee('Pindai KK')->assertDontSee('Maria Uji');
    }

    public function test_penanda_aplikasi_dan_pemberitahuan_versi_baru(): void
    {
        $this->assertSame(['android', '1.0.0'], Aplikasi::urai('android-1.0.0'));
        $this->assertNull(Aplikasi::urai('ios-1.0.0'));
        $this->assertNull(Aplikasi::urai('android-<script>'));

        // Dibuka dari aplikasi: cookie tersimpan, tautan unduh di halaman login disembunyikan.
        $this->get('/login?aplikasi=windows-1.0.0')->assertOk()
            ->assertCookie(Aplikasi::COOKIE, 'windows-1.0.0')
            ->assertDontSee('Unduh aplikasi Android / Windows');

        Role::findOrCreate('Super Admin', 'web');
        $user = User::factory()->create();
        $user->assignRole('Super Admin');

        // Versi lama → muncul pemberitahuan di halaman admin.
        $this->actingAs($user)->withCookie(Aplikasi::COOKIE, 'windows-0.9.0')
            ->get('/admin/dashboard')->assertOk()->assertSee('Versi baru aplikasi SIM GPI Papua');

        $this->actingAs($user)->withCookie(Aplikasi::COOKIE, 'windows-'.config('aplikasi.versi'))
            ->get('/admin/dashboard')->assertOk()->assertDontSee('Versi baru aplikasi SIM GPI Papua');
    }
}
