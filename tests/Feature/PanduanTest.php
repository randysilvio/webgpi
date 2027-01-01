<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Akses;
use App\Support\Menu;
use App\Support\Panduan;
use App\Support\Wilayah;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Buku panduan pengguna per peran: isi mengikuti hak akses, dapat dibaca dan diunduh sebagai PDF. */
class PanduanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        Wilayah::reset();
    }

    private function pengguna(string $peran): User
    {
        $u = User::create(['name' => $peran, 'email' => Str::slug($peran).'-'.Str::random(4).'@contoh.test', 'password' => bcrypt('rahasia123')]);
        $u->assignRole($peran);

        return $u;
    }

    public function test_isi_panduan_mengikuti_hak_akses(): void
    {
        foreach (Menu::grup() as $g) {
            foreach ($g['item'] as $m) {
                $this->assertArrayHasKey($m['route'], Panduan::MENU, 'Menu tanpa petunjuk: '.$m['route']);
            }
        }

        $label = fn (string $peran) => collect(Panduan::untuk($peran)['bagian'])->flatMap(fn ($b) => collect($b['item'])->pluck('mode', 'label'));

        $jemaat = $label('Admin Jemaat');
        $this->assertSame('Kelola', $jemaat['Kas Jemaat']);
        $this->assertArrayNotHasKey('Pengguna', $jemaat->all());

        $sinode = $label('Admin Sinode');
        $this->assertSame('Baca', $sinode['Baptisan']);

        $wadah = $label('Pengurus Wadah Jemaat');
        $this->assertSame('Kelola', $wadah['Program Kerja']);
        $this->assertArrayNotHasKey('Anggota Jemaat', $wadah->all());
        $this->assertArrayNotHasKey('Jenis Wadah', $wadah->all());

        // Setiap peran di matriks akses punya panduan.
        $semuaPeran = collect(Akses::MODUL)->flatten()->unique()->all();
        foreach ($semuaPeran as $peran) {
            $this->assertArrayHasKey($peran, Panduan::PERAN, 'Peran tanpa panduan: '.$peran);
        }
    }

    public function test_halaman_dan_unduhan_pdf(): void
    {
        $u = $this->pengguna('Admin Klasis');
        $this->actingAs($u)->get(route('admin.panduan.index'))->assertOk()
            ->assertSee('Panduan untuk akun Anda')->assertSee('Pengurus Wadah Jemaat');
        $this->get(route('admin.panduan.lihat', 'admin-klasis'))->assertOk()->assertSee('Sidang &amp; Keputusan', false);
        $this->get(route('admin.panduan.lihat', 'peran-tidak-ada'))->assertNotFound();

        $pdf = $this->get(route('admin.panduan.unduh', 'pengurus-wadah-klasis'));
        $pdf->assertOk();
        $this->assertSame('application/pdf', $pdf->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF', $pdf->getContent());
        $this->assertStringContainsString('Panduan-pengurus-wadah-klasis.pdf', (string) $pdf->headers->get('content-disposition'));
    }

    public function test_panduan_mengikuti_jenjang_akun(): void
    {
        $lihat = fn (string $slug) => $this->get(route('admin.panduan.lihat', $slug));

        $this->actingAs($this->pengguna('Admin Bidang 3'))->get(route('admin.panduan.index'))->assertSee('Jenjang Sinode')->assertSee('Jenjang Jemaat');
        $lihat('admin-jemaat')->assertOk();

        $this->actingAs($this->pengguna('Admin Klasis'))->get(route('admin.panduan.index'))->assertDontSee('Jenjang Sinode')->assertSee('Jenjang Klasis')->assertSee('Jenjang Jemaat');
        $lihat('admin-jemaat')->assertOk();
        $lihat('super-admin')->assertForbidden();
        $this->get(route('admin.panduan.unduh', 'admin-sinode'))->assertForbidden();

        $this->actingAs($this->pengguna('Pendeta'))->get(route('admin.panduan.index'))->assertDontSee('Jenjang Sinode')->assertDontSee('Jenjang Klasis')->assertSee('Jenjang Jemaat');
        $lihat('pendeta')->assertOk()->assertSee('Cetak bagan')->assertDontSee('Lengkapi susunan');
        $lihat('admin-klasis')->assertForbidden();
        $lihat('admin-jemaat')->assertOk()->assertSee('Lengkapi susunan');
    }

    public function test_urutan_impor_sesuai_hak_peran(): void
    {
        $this->actingAs($this->pengguna('Super Admin'))->get(route('admin.panduan.index'))->assertOk()
            ->assertSeeInOrder(['Cara dan urutan impor data', 'Cadangkan database', 'Klasis: menu', 'Jemaat: menu', 'Pegawai dan pendeta: menu', 'Anggota jemaat: menu', 'Struktur Organisasi: pilih']);
        $this->get(route('admin.panduan.lihat', 'admin-jemaat'))->assertOk()->assertSee('Anggota jemaat: menu')->assertDontSee('Klasis: menu')->assertDontSee('php artisan');
        $this->get(route('admin.panduan.lihat', 'admin-bidang-3'))->assertOk()->assertSee('Kode Jemaat Ibadah')->assertDontSee('Anggota jemaat: menu');

        $this->actingAs($this->pengguna('Pendeta'))->get(route('admin.panduan.index'))->assertOk()->assertDontSee('urutan impor data');

        // Yang disebut di panduan memang dapat membuka halaman impornya.
        foreach ([['Admin Bidang 3', 'klasis.import-form'], ['Admin Klasis', 'jemaat.import-form'], ['Admin Bidang 3', 'kepegawaian.pegawai.import-form'], ['Admin Klasis', 'anggota-jemaat.import-form'], ['Admin Jemaat', 'anggota-jemaat.import-form']] as [$peran, $rute]) {
            $this->assertTrue(collect(Panduan::IMPOR)->contains(fn ($i) => in_array($peran, $i[0], true)));
            Wilayah::reset();
            $this->actingAs($this->pengguna($peran))->get(route('admin.'.$rute))->assertOk();
        }
    }

    public function test_menu_panduan_tampil_untuk_semua_peran(): void
    {
        $this->actingAs($this->pengguna('Pendeta'))->get(route('admin.panduan.index'))->assertOk();
        $this->assertContains('Buku Panduan', collect(Menu::untukPengguna())->flatMap(fn ($g) => collect($g['item'])->pluck('label'))->all());
    }
}
