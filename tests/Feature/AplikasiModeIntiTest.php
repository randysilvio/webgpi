<?php

namespace Tests\Feature;

use App\Models\AnggotaJemaat;
use App\Models\Jemaat;
use App\Models\TautanKeluarga;
use App\Models\User;
use App\Support\Aplikasi;
use App\Support\Kop;
use App\Support\Sensus;
use App\Support\Wilayah;
use Database\Seeders\DataContohSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Aplikasi Android: mode inti (menu pendataan + berita), mengikuti hak akses, dan antrean luring. */
class AplikasiModeIntiTest extends TestCase
{
    use RefreshDatabase;

    private Jemaat $jemaat;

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
    }

    private function pengguna(string $peran): User
    {
        $u = User::create(['name' => $peran.' Uji', 'email' => Str::slug($peran).'-'.Str::random(6).'@contoh.test', 'password' => bcrypt('rahasia123'),
            'jemaat_id' => $this->jemaat->id, 'klasis_id' => $this->jemaat->klasis_id]);
        $u->assignRole($peran);
        Wilayah::reset();

        return $u;
    }

    public function test_aplikasi_android_masuk_mode_inti_dan_menu_ringkas(): void
    {
        $admin = $this->pengguna('Admin Jemaat');

        // Alamat pembuka APK menyalakan mode inti.
        $this->actingAs($admin)->get('/admin/aplikasi?aplikasi=android-1.1.0')->assertOk()
            ->assertCookie(Aplikasi::COOKIE_MODE, 'inti')
            ->assertSee('Selamat melayani')
            ->assertSee(route('admin.sensus.pindai'))
            ->assertSee(route('admin.sensus.ktp'))
            ->assertSee(route('admin.sensus.antrean'))
            ->assertSee(route('admin.posts.index'))
            ->assertSee(route('admin.anggota-jemaat.create'))
            // Menu lengkap tidak dibawa.
            ->assertDontSee(route('admin.keuangan-jemaat.index'))
            ->assertDontSee(route('admin.wadah.ringkasan'));

        // Beranda biasa diarahkan ke beranda aplikasi selama mode inti.
        $this->actingAs($admin)->withCookie(Aplikasi::COOKIE_MODE, 'inti')->get('/admin/dashboard')->assertRedirect(route('admin.aplikasi'));

        // Pindah ke versi lengkap: cookie berganti dan dashboard terbuka lagi.
        $this->actingAs($admin)->get(route('admin.aplikasi.mode', 'lengkap'))->assertRedirect(route('admin.dashboard'))
            ->assertCookie(Aplikasi::COOKIE_MODE, 'lengkap');
        $this->actingAs($admin)->withCookie(Aplikasi::COOKIE_MODE, 'lengkap')->get('/admin/dashboard')->assertOk();

        // Aplikasi Windows tetap versi lengkap.
        $this->actingAs($admin)->withCookie(Aplikasi::COOKIE_MODE, 'lengkap')->get('/admin/dashboard?aplikasi=windows-1.1.0')->assertOk();
    }

    public function test_menu_inti_mengikuti_hak_akses(): void
    {
        $label = fn (User $u) => collect((function () use ($u) { $this->actingAs($u); Wilayah::reset();

            return Aplikasi::menuInti(); })())->pluck('label')->all();

        // Kantor jemaat: semua pekerjaan pendataan + berita.
        $this->assertSame(['Beranda', 'Sensus & Link Keluarga', 'Pindai KK', 'Pindai KTP', 'Antrean Verifikasi', 'Anggota Jemaat', 'Berita'],
            $label($this->pengguna('Admin Jemaat')));

        // Pendeta: hanya membaca sensus/anggota (tanpa pindai & persetujuan), tetap boleh berita.
        $this->assertSame(['Beranda', 'Sensus & Link Keluarga', 'Anggota Jemaat', 'Berita'], $label($this->pengguna('Pendeta')));

        // Admin Bidang 4 (Kominfo): tidak punya data jemaat, hanya berita.
        $this->assertSame(['Beranda', 'Berita'], $label($this->pengguna('Admin Bidang 4')));

        // Pendeta membuka beranda aplikasi: tidak ada tombol pindai/tambah anggota.
        $pdt = $this->pengguna('Pendeta');
        $this->actingAs($pdt)->withCookie(Aplikasi::COOKIE_MODE, 'inti')->get('/admin/aplikasi')->assertOk()
            ->assertDontSee(route('admin.sensus.pindai'))
            ->assertDontSee(route('admin.anggota-jemaat.create'))
            ->assertSee(route('admin.posts.index'));
    }

    public function test_kiriman_antrean_luring_dijawab_json(): void
    {
        $admin = $this->pengguna('Admin Jemaat');
        $kepala = AnggotaJemaat::create(['nama_lengkap' => 'Kepala Uji', 'jemaat_id' => $this->jemaat->id, 'status_keanggotaan' => 'Aktif', 'status_dalam_keluarga' => 'Kepala Keluarga']);

        $this->actingAs($admin)->getJson(route('admin.aplikasi.token'))->assertOk()->assertJsonStructure(['token']);

        // Kiriman antrean berhasil → JSON ok, pesan sukses tidak ikut muncul di halaman berikutnya.
        $this->actingAs($admin)->withHeaders(['X-Luring' => 'antre', 'Accept' => 'application/json'])
            ->post(route('admin.sensus.tandai', $kepala->id))
            ->assertOk()->assertJsonPath('ok', true)->assertJsonPath('sesi', false);
        $this->assertNotNull($kepala->fresh()->terakhir_diverifikasi);
        $this->actingAs($admin)->get(route('admin.sensus.index'))->assertDontSee('ditandai sudah diverifikasi');

        // Ditolak server (NIK tidak sah) → 422 dengan alasan, tidak dianggap terkirim.
        $this->actingAs($admin)->withHeaders(['X-Luring' => 'antre', 'Accept' => 'application/json'])
            ->post(route('admin.sensus.ktp.simpan'), ['jemaat_id' => $this->jemaat->id, 'tujuan' => 'baru', 'nilai' => ['nik' => '123', 'nama_lengkap' => 'Orang Baru']])
            ->assertStatus(422);

        // Kiriman langsung ("kirim") → JSON berisi alamat tujuan; pesan sukses tetap untuk halaman itu.
        $this->actingAs($admin)->from(route('admin.sensus.index'))->withHeaders(['X-Luring' => 'kirim'])
            ->post(route('admin.sensus.tandai', $kepala->id))
            ->assertOk()->assertJsonPath('ok', true)->assertJsonPath('arah', route('admin.sensus.index'));
        $this->actingAs($admin)->get(route('admin.sensus.index'))->assertSee('ditandai sudah diverifikasi');

        // Tanpa header: perilaku biasa (redirect).
        $this->flushHeaders();
        $this->actingAs($admin)->post(route('admin.sensus.tandai', $kepala->id))->assertRedirect();
    }
}
