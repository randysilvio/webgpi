<?php

namespace Tests\Feature;

use App\Models\Jemaat;
use App\Models\Klasis;
use App\Models\User;
use App\Support\Akses;
use App\Support\Menu;
use App\Support\Panduan;
use App\Support\Wilayah;
use Database\Seeders\JenisWadahKategorialSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Menu per peran: tugasnya di depan, data yang hanya dibaca di "Lihat Data", dan tidak ada menu yang ditolak. */
class MenuPeranTest extends TestCase
{
    use RefreshDatabase;

    private function rute(array $menu, ?callable $saring = null): array
    {
        return collect($menu)->filter($saring ?? fn () => true)->flatMap(fn ($g) => Menu::halaman($g['item']))->pluck('route')->all();
    }

    public function test_susunan_tidak_menghilangkan_dan_tidak_menambah_halaman(): void
    {
        foreach (array_keys(Panduan::PERAN) as $peran) {
            $menu = Menu::susun([$peran]);
            $boleh = collect(Menu::grup())->flatMap(fn ($g) => $g['item'])->filter(fn ($i) => Panduan::boleh($peran, $i['akses'] ?? null))->pluck('route')->sort()->values()->all();
            $tampil = collect($this->rute($menu))->sort()->values()->all();
            $this->assertSame($boleh, $tampil, $peran);

            foreach ($menu as $g) {
                $this->assertTrue($g['judul'] === null || $g['judul'] === Menu::LIHAT || count($g['item']) > 1, "$peran: kelompok {$g['asal']} berisi satu menu");
                foreach ($g['judul'] === Menu::LIHAT ? Menu::halaman($g['item']) : [] as $i) {
                    $this->assertFalse(Panduan::kelola($peran, $i['akses']), "$peran mengelola {$i['label']}, jadi bukan Lihat Data");
                }
            }
            $this->assertLessThanOrEqual(11, count(array_filter($menu, fn ($g) => $g['judul'])), $peran);
        }

        $utama = fn (string $p) => collect(Menu::susun([$p]))->pluck('asal')->filter()->first();
        $this->assertSame(['Pelayanan', 'Keuangan', 'Kepegawaian', 'Website', 'Portal Pendeta'], array_map($utama, ['Admin Bidang 1', 'Admin Bidang 2', 'Admin Bidang 3', 'Admin Bidang 4', 'Pendeta']));
        $this->assertContains('admin.anggaran-jemaat.index', $this->rute(Menu::susun(['Admin Klasis']), fn ($g) => $g['judul'] === 'Keuangan'), 'klasis mengesahkan APB jemaat');
    }

    public function test_setiap_menu_dapat_dibuka_perannya(): void
    {
        $this->seed([RolesAndPermissionsSeeder::class, JenisWadahKategorialSeeder::class]);
        $klasis = Klasis::create(['nama_klasis' => 'KLASIS FAKFAK', 'kode_klasis' => 'FFK']);
        $jemaat = Jemaat::create(['nama_jemaat' => 'JEMAAT EDEN', 'klasis_id' => $klasis->id, 'kode_jemaat' => 'FFK-04']);

        foreach (array_keys(Panduan::PERAN) as $peran) {
            $diJemaat = in_array($peran, ['Admin Jemaat', 'Pendeta', 'Pengurus Wadah Jemaat'], true);
            $u = User::create(['name' => $peran, 'email' => Str::random(8).'@contoh.test', 'password' => bcrypt('rahasia123')]);
            $u->forceFill(['klasis_id' => $diJemaat || str_contains($peran, 'Klasis') ? $klasis->id : null, 'jemaat_id' => $diJemaat ? $jemaat->id : null]
                + (in_array($peran, Akses::PENGURUS_WADAH, true) ? ['jenis_wadah_id' => DB::table('jenis_wadah_kategorial')->value('id')] : []))->save();
            $u->assignRole($peran);
            $this->flushSession();
            Wilayah::reset();
            $this->actingAs($u);

            foreach ($this->rute(Menu::untukPengguna()) as $rute) {
                $r = $this->get(route($rute));
                // Pengurus wadah diarahkan dari Beranda ke Ringkasan Wadah.
                $this->assertContains($r->status(), $rute === 'admin.dashboard' ? [200, 302] : [200], "$peran membuka $rute");
            }
        }
    }

    public function test_tab_halaman_sekeluarga(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $u = User::create(['name' => 'Sinode', 'email' => 'sinode@contoh.test', 'password' => bcrypt('rahasia123')]);
        $u->assignRole('Admin Sinode');

        $html = $this->actingAs($u)->get(route('admin.sakramen.sidi.index'))->assertOk()
            ->assertSee('Halaman terkait')->assertSee('Baptis, Sidi &amp; Nikah', false)->assertSee(route('admin.sakramen.nikah.index'))->getContent();
        $this->assertMatchesRegularExpression('#class="tab-menu.*?href="'.preg_quote(route('admin.sakramen.sidi.index'), '#').'" +aria-current="page"#s', $html);
        $this->get(route('admin.visitasi.index'))->assertOk()->assertDontSee('Halaman terkait');
    }
}
