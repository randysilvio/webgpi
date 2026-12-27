<?php

namespace Tests\Feature;

use App\Models\Jemaat;
use App\Models\Klasis;
use App\Models\Pegawai;
use App\Models\Setting;
use App\Models\SuratMasuk;
use App\Models\User;
use App\Support\Csv;
use App\Support\Wilayah;
use Database\Seeders\DataContohSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Celah keamanan yang sudah ditutup tidak boleh terbuka lagi. */
class KeamananTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(DataContohSeeder::class);
        Wilayah::reset();
    }

    private function pengguna(string $peran, array $isi = []): User
    {
        $u = User::create($isi + ['name' => $peran.' Uji', 'email' => Str::slug($peran).'-'.Str::random(6).'@contoh.test', 'password' => bcrypt('rahasia123')]);
        $u->assignRole($peran);
        Wilayah::reset();

        return $u;
    }

    public function test_lampiran_surat_hanya_untuk_yang_berwenang(): void
    {
        Storage::fake('public');
        Storage::fake('privat');
        $jemaat = Jemaat::firstOrFail();
        $klasisLain = Klasis::where('id', '!=', $jemaat->klasis_id)->first() ?? Klasis::create(['nama_klasis' => 'Klasis Lain Uji', 'kode_klasis' => 'KLU']);
        $isi = ['no_surat' => '1/U', 'tanggal_surat' => now(), 'tanggal_terima' => now(), 'asal_surat' => 'Uji', 'perihal' => 'Uji', 'klasis_id' => $jemaat->klasis_id];
        SuratMasuk::create($isi + ['no_agenda' => 'UJI-1', 'file_path' => 'surat_masuk/baru.pdf']);
        SuratMasuk::create($isi + ['no_agenda' => 'UJI-2', 'file_path' => 'surat_masuk/lama.pdf']);
        Storage::disk('privat')->put('surat_masuk/baru.pdf', 'isi');
        Storage::disk('public')->put('surat_masuk/lama.pdf', 'isi'); // berkas dari sebelum dipindahkan
        Storage::disk('privat')->put('surat_masuk/tanpa-rekaman.pdf', 'isi');

        $this->get('/storage/surat_masuk/baru.pdf')->assertRedirect(route('login'));

        $this->actingAs($this->pengguna('Admin Klasis', ['klasis_id' => $jemaat->klasis_id]));
        $this->get('/storage/surat_masuk/baru.pdf')->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->get('/storage/surat_masuk/lama.pdf')->assertOk();
        $this->get('/storage/surat_masuk/tanpa-rekaman.pdf')->assertForbidden();
        $this->get('/storage/surat_masuk/..%2F..%2F..%2F.env')->assertStatus(403);

        $this->actingAs($this->pengguna('Admin Klasis', ['klasis_id' => $klasisLain->id]));
        $this->get('/storage/surat_masuk/baru.pdf')->assertForbidden();
        $this->actingAs($this->pengguna('Pegawai'));
        $this->get('/storage/surat_masuk/baru.pdf')->assertForbidden();
    }

    public function test_bidang_3_tidak_dapat_mengganti_email_akun_kantor(): void
    {
        $super = $this->pengguna('Super Admin');
        $pegawai = Pegawai::firstOrFail();
        $pegawai->forceFill(['user_id' => $super->id])->saveQuietly();
        $super->forceFill(['pegawai_id' => $pegawai->id])->saveQuietly();
        $lama = $super->email;

        $this->actingAs($this->pengguna('Admin Bidang 3'))->put(route('admin.kepegawaian.pegawai.update', $pegawai), [
            'nama_lengkap' => $pegawai->nama_lengkap, 'nipg' => $pegawai->nipg,
            'jenis_pegawai' => $pegawai->jenis_pegawai, 'status_kepegawaian' => $pegawai->status_kepegawaian,
            'tanggal_lahir' => '1980-01-01', 'jenis_kelamin' => 'L', 'tanggal_tahbisan' => '2010-01-01', 'tempat_tahbisan' => 'Uji',
            'email' => 'pengambil-alih@contoh.test',
        ])->assertSessionHasErrors('email');
        $this->assertSame($lama, $super->fresh()->email);
    }

    public function test_masuk_sebagai_pengguna_lain_hanya_lewat_post(): void
    {
        $super = $this->pengguna('Super Admin');
        $sasaran = $this->pengguna('Admin Sinode');

        $this->actingAs($super)->get('/admin/users/'.$sasaran->id.'/impersonate')->assertStatus(405);
        $this->post(route('admin.users.impersonate', $sasaran->id))->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($sasaran);
        $this->get(route('admin.dashboard'))->assertOk();
        $this->post(route('admin.users.stop_impersonate'))->assertRedirect();
        $this->assertAuthenticatedAs($super);
        $this->get(route('admin.dashboard'))->assertOk();

        $this->actingAs($sasaran)->post(route('admin.users.impersonate', $super->id))->assertForbidden();
    }

    public function test_header_keamanan_terpasang(): void
    {
        $r = $this->get('/')->assertOk()->assertHeader('X-Frame-Options', 'SAMEORIGIN')->assertHeader('X-Content-Type-Options', 'nosniff');
        $csp = $r->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("object-src 'none'", $csp);
        $this->assertStringContainsString("form-action 'self'", $csp);
        $this->assertStringNotContainsString('jsdelivr', $csp);
        $this->get('/login')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    public function test_lupa_kata_sandi_tidak_membocorkan_daftar_akun(): void
    {
        Notification::fake();
        $ada = $this->pengguna('Admin Sinode')->email;
        $pesan = [];
        foreach ([$ada, $ada, 'tidak-ada@contoh.test'] as $email) {
            $this->post('/forgot-password', ['email' => $email])->assertSessionHasNoErrors();
            $pesan[] = session('status');
        }
        $this->assertCount(1, array_unique($pesan));
    }

    public function test_masukan_berbahaya_ditahan(): void
    {
        $this->postJson('/login', ['email' => 'a@b.c', 'password' => 'x'])->assertStatus(415);
        $this->post('/forgot-password', ['email' => "a@b.c\r\nBcc: x@y.z"])->assertStatus(400);
        $this->get('/berita?page=1e999999')->assertStatus(400);
        $this->get('/berita?page=1')->assertOk();
    }

    public function test_percobaan_kata_sandi_dibatasi(): void
    {
        $u = $this->pengguna('Admin Sinode');
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $u->email, 'password' => 'salah']);
        }
        $this->post('/login', ['email' => $u->email, 'password' => 'rahasia123']);
        $this->assertGuest();
        $this->travel(301)->seconds();
        $this->post('/login', ['email' => $u->email, 'password' => 'rahasia123']);
        $this->assertAuthenticatedAs($u);
    }

    public function test_ganti_kata_sandi_mengeluarkan_perangkat_lain(): void
    {
        $u = $this->pengguna('Admin Sinode');
        $this->actingAs($u)->get(route('admin.dashboard'))->assertOk();

        // Kata sandi diganti dari perangkat lain.
        $u->forceFill(['password' => bcrypt('sandi-baru-123')])->save();
        $this->app['auth']->forgetGuards();
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
    }

    public function test_pengaturan_hanya_menerima_kolom_resmi(): void
    {
        $asal = Setting::utama()->module_access;
        $this->actingAs($this->pengguna('Super Admin'))->put(route('admin.settings.update'), [
            'site_name' => 'Uji', 'module_access' => ['x' => 'y'], 'logo_path' => '../../.env',
        ])->assertSessionHasNoErrors();
        $s = Setting::utama()->fresh();
        $this->assertSame('Uji', $s->site_name);
        $this->assertEquals($asal, $s->module_access);
        $this->assertNotSame('../../.env', $s->logo_path);
    }

    public function test_rumus_dalam_csv_dilumpuhkan(): void
    {
        $this->assertSame(["'=HYPERLINK(1)", "'@SUM(1)", "'+cmd|x", '-1.500', '+62 812-3', 'Budi', 5, null],
            Csv::baris(['=HYPERLINK(1)', '@SUM(1)', '+cmd|x', '-1.500', '+62 812-3', 'Budi', 5, null]));
    }
}
