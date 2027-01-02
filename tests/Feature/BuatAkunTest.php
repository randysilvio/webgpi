<?php

namespace Tests\Feature;

use App\Models\Jemaat;
use App\Models\Klasis;
use App\Models\User;
use App\Support\Wilayah;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class BuatAkunTest extends TestCase
{
    use RefreshDatabase;

    private string $folder;

    protected function setUp(): void
    {
        parent::setUp();
        Wilayah::reset();
        foreach (['Super Admin', 'Admin Sinode', 'Admin Bidang 1', 'Admin Bidang 2', 'Admin Bidang 3', 'Admin Bidang 4', 'Admin Klasis', 'Admin Jemaat'] as $p) {
            Role::findOrCreate($p, 'web');
        }
        $this->folder = sys_get_temp_dir().DIRECTORY_SEPARATOR.'akun-'.uniqid();
    }

    protected function tearDown(): void
    {
        (new Filesystem)->deleteDirectory($this->folder);
        parent::tearDown();
    }

    public function test_akun_kantor_dibuat_sekali_dan_kata_sandi_awal_wajib_diganti(): void
    {
        $k = Klasis::create(['nama_klasis' => 'KLASIS FAKFAK', 'kode_klasis' => 'FFK']);
        $bethel = Jemaat::create(['klasis_id' => $k->id, 'nama_jemaat' => 'JEMAAT BETHEL FAKFAK', 'kode_jemaat' => 'FFK-01']);
        $weri = Jemaat::create(['klasis_id' => $k->id, 'nama_jemaat' => 'JEMAAT EDEN WERI', 'kode_jemaat' => 'FFK-05']);
        $lama = User::factory()->create(['name' => 'Jemaat Bethel Fakfak']);
        $lama->assignRole('Admin Jemaat');
        $sandiLama = $lama->password;
        $jumlah = User::count();

        $this->artisan('akun:buat', ['--lihat' => true])->assertSuccessful();
        $this->artisan('akun:buat', ['--ya' => true])->assertFailed();
        $this->artisan('akun:buat', ['folder' => storage_path('app'), '--ya' => true])->expectsOutputToContain('di dalam folder web')->assertFailed();
        $this->assertSame($jumlah, User::count(), 'belum ada yang dibuat');

        $this->artisan('akun:buat', ['folder' => $this->folder, '--ya' => true])->assertSuccessful();
        // Akun lama jemaat Bethel dihubungkan lagi dengan kata sandi yang sama, bukan dibuatkan yang kedua.
        $this->assertSame([$bethel->id, $k->id, $sandiLama], array_values($lama->fresh()->only(['jemaat_id', 'klasis_id', 'password'])));
        $this->assertSame(1, User::where('jemaat_id', $bethel->id)->count());
        $this->assertSame($jumlah + 7, User::count(), '5 sinode, 1 klasis, 1 jemaat');

        $berkas = glob($this->folder.'/*.xlsx');
        $this->assertCount(1, $berkas);
        $buku = IOFactory::load($berkas[0]);
        $this->assertSame(['SINODE', 'KLASIS FAKFAK'], $buku->getSheetNames());
        $daftar = collect($buku->getSheetByName('KLASIS FAKFAK')->rangeToArray('B5:E6'))->keyBy(2);
        $sandi = $daftar['ffk-05@gpipapua.org'][3];
        $akun = User::where('email', 'ffk-05@gpipapua.org')->sole();
        $this->assertTrue($akun->hasRole('Admin Jemaat') && $akun->jemaat_id === $weri->id && $akun->wajib_ganti_sandi && Hash::check($sandi, $akun->password));
        $this->assertTrue(User::where('email', 'klasis-ffk@gpipapua.org')->sole()->hasRole('Admin Klasis'));
        $this->assertCount(7, collect($buku->getAllSheets())->flatMap(fn ($l) => collect($l->rangeToArray('E5:E'.$l->getHighestRow()))->flatten())->unique(), 'kata sandi berbeda-beda');

        // Dijalankan lagi: tidak ada akun kedua.
        $this->artisan('akun:buat', ['folder' => $this->folder, '--ya' => true])->expectsOutputToContain('Semua sudah punya akun')->assertSuccessful();
        $this->assertSame($jumlah + 7, User::count());

        // Masuk pertama kali: panel tertutup sampai kata sandi diganti dengan yang benar-benar baru.
        $this->post('/login', ['email' => 'ffk-05@gpipapua.org', 'password' => $sandi])->assertRedirect();
        $this->get(route('admin.dashboard'))->assertRedirect(route('profile.edit'));
        $this->get(route('admin.anggota-jemaat.index'))->assertRedirect(route('profile.edit'));
        $this->post(route('admin.anggota-jemaat.store'), [], ['X-Luring' => 'antre', 'X-Kiriman' => 'uji-sandi-awal-1'])->assertStatus(422)->assertJsonPath('ok', false);
        $this->get(route('profile.edit'))->assertOk()->assertSee('masih memakai kata sandi awal');
        $this->put(route('password.update'), ['current_password' => $sandi, 'password' => $sandi, 'password_confirmation' => $sandi])->assertSessionHasErrorsIn('updatePassword', 'password');
        $this->put(route('password.update'), ['current_password' => $sandi, 'password' => 'RumahBaru2027', 'password_confirmation' => 'RumahBaru2027'])->assertRedirect(route('admin.dashboard'));
        $this->assertFalse($akun->fresh()->wajib_ganti_sandi);
        $this->get(route('admin.dashboard'))->assertOk();
    }

    public function test_hanya_satu_klasis_dan_masuk_sebagai_tidak_dihalangi(): void
    {
        foreach (['FFK' => 'KLASIS FAKFAK', 'KMN' => 'KLASIS KAIMANA'] as $kode => $nama) {
            $k = Klasis::create(['nama_klasis' => $nama, 'kode_klasis' => $kode]);
            Jemaat::create(['klasis_id' => $k->id, 'nama_jemaat' => "JEMAAT $kode", 'kode_jemaat' => "$kode-01"]);
        }
        $this->artisan('akun:buat', ['folder' => $this->folder, '--klasis' => 'kmn', '--ya' => true])->assertSuccessful();
        $this->assertEqualsCanonicalizing(['klasis-kmn@gpipapua.org', 'kmn-01@gpipapua.org'], User::where('email', 'like', '%@gpipapua.org')->where('wajib_ganti_sandi', true)->pluck('email')->all());

        $super = User::factory()->create();
        $super->assignRole('Super Admin');
        $this->actingAs($super)->get(route('admin.users.index'))->assertOk()->assertSee('Kata sandi awal belum diganti');
        $this->post(route('admin.users.impersonate', User::where('email', 'kmn-01@gpipapua.org')->value('id')))->assertRedirect(route('admin.dashboard'));
        $this->get(route('admin.dashboard'))->assertOk();
    }
}
