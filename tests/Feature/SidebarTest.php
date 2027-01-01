<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Menu;
use App\Support\Tema;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Sidebar panel admin: kelompok yang dipakai terbuka, yang lain tertutup, dan warna stolanya warna liturgis. */
class SidebarTest extends TestCase
{
    use RefreshDatabase;

    public function test_sidebar(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $u = User::create(['name' => 'Admin', 'email' => Str::random(8).'@contoh.test', 'password' => bcrypt('rahasia123')]);
        $u->assignRole('Super Admin');

        $html = $this->actingAs($u)->get(route('admin.users.index'))->assertOk()->getContent();
        $dom = new \DOMDocument;
        @$dom->loadHTML('<?xml encoding="UTF-8">'.$html);
        $x = new \DOMXPath($dom);

        $kelompok = $x->query('//nav[@id="sidebar-nav"]/button');
        $this->assertSame(collect(Menu::untukPengguna())->whereNotNull('judul')->count(), $kelompok->length);
        foreach ($kelompok as $k) {
            $terbuka = $k->getAttribute('data-kelompok') === 'Sistem';
            $this->assertSame($terbuka ? 'true' : 'false', $k->getAttribute('aria-expanded'), $k->getAttribute('data-kelompok'));
            $this->assertSame(! $terbuka, $x->query('//*[@id="'.$k->getAttribute('aria-controls').'"]')->item(0)->hasAttribute('hidden'));
        }
        $aktif = $x->query('//nav[@id="sidebar-nav"]//a[@aria-current="page"]');
        $this->assertSame(1, $aktif->length);
        $this->assertSame(route('admin.users.index'), $aktif->item(0)->getAttribute('href'));
        $this->assertStringContainsString('background: '.Tema::LITURGIS[Tema::warnaLiturgis()][1], $html);

        // Setiap ikon menu harus ikut terbangun di ikon.js (npm run aset).
        $ikon = file_get_contents(public_path('aset/js/ikon.js'));
        foreach (Menu::grup() as $g) {
            foreach (array_filter([$g['ikon'] ?? null, ...array_column($g['item'], 'ikon')]) as $n) {
                $this->assertMatchesRegularExpression('/[{,]'.Str::studly($n).':/', $ikon, $n);
            }
        }
    }
}
