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
