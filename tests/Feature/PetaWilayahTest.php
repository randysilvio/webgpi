<?php

namespace Tests\Feature;

use App\Models\Klasis;
use App\Models\User;
use App\Support\PetaWilayah;
use App\Support\Wilayah;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Peta wilayah pelayanan: titik kantor, arsiran kabupaten/gambar sendiri, dan cetak F4. */
class PetaWilayahTest extends TestCase
{
    use RefreshDatabase;

    private function pengguna(string $role, array $attr = []): User
    {
        $u = User::create($attr + ['name' => $role, 'email' => Str::slug($role).'-'.Str::random(4).'@contoh.test', 'password' => bcrypt('rahasia123')]);
        $u->assignRole($role);

        return $u;
    }

    private function arsiran(): string
    {
        return json_encode(['type' => 'FeatureCollection', 'features' => [
            ['type' => 'Feature', 'properties' => ['kabupaten' => 'Fakfak', 'iseng' => '<script>'], 'geometry' => ['type' => 'Polygon', 'coordinates' => [[[132.1234567, -2.9], [132.5, -2.9], [132.5, -3.2], [132.1234567, -2.9]]]]],
            ['type' => 'Feature', 'properties' => [], 'geometry' => ['type' => 'Point', 'coordinates' => [132, -3]]],
            ['type' => 'Feature', 'properties' => [], 'geometry' => ['type' => 'Polygon', 'coordinates' => [[[999, 0], [1, 1]]]]],
        ]]);
    }

    public function test_bersihkan_hanya_menyimpan_bidang_sah(): void
    {
        $hasil = json_decode(PetaWilayah::bersihkan($this->arsiran()), true);
        $this->assertCount(1, $hasil['features'], 'Titik dan poligon rusak dibuang');
        $this->assertSame(['kabupaten' => 'Fakfak'], $hasil['features'][0]['properties']);
        $this->assertSame(132.12346, $hasil['features'][0]['geometry']['coordinates'][0][0][0]);
        $this->assertNull(PetaWilayah::bersihkan('bukan json'));
        $this->assertNull(PetaWilayah::bersihkan(json_encode(['type' => 'FeatureCollection', 'features' => []])));
    }

    public function test_klasis_tanpa_pilihan_warna_mendapat_warna_berbeda(): void
    {
        foreach (range(1, 8) as $i) {
            Klasis::create(['nama_klasis' => 'Klasis '.$i, 'kode_klasis' => 'W0'.$i] + ($i === 3 ? ['warna_peta' => '#1d4e89'] : []));
        }

        $semua = collect(PetaWilayah::data(Klasis::orderBy('nama_klasis')->get()))->pluck('warna', 'id');
        $this->assertCount(8, $semua->unique(), 'Tiap klasis punya warna sendiri');
        $this->assertNotContains(PetaWilayah::WARNA_BAWAAN, $semua->all());

        $ketiga = Klasis::where('kode_klasis', 'W03')->first();
        $this->assertSame('#1D4E89', $semua[$ketiga->id], 'Warna pilihan pengguna dipertahankan');

        // Warna sama saat satu klasis dilihat sendiri, dan data tidak diubah.
        $kelima = Klasis::where('kode_klasis', 'W05')->first();
        $this->assertSame($semua[$kelima->id], PetaWilayah::data(collect([$kelima]))[0]['warna']);
        $this->assertSame(PetaWilayah::WARNA_BAWAAN, $kelima->warna_peta);
    }

    public function test_tandai_wilayah_dan_cetak(): void
    {
        Wilayah::reset();
        $this->seed(RolesAndPermissionsSeeder::class);
        $fakfak = Klasis::create(['nama_klasis' => 'Klasis Fakfak', 'kode_klasis' => 'K01', 'pusat_klasis' => 'Fakfak']);
        $kaimana = Klasis::create(['nama_klasis' => 'Klasis Kaimana', 'kode_klasis' => 'K02', 'latitude' => '-3.66', 'longitude' => '133.77', 'warna_peta' => '#14532D']);
        $admin = $this->pengguna('Super Admin');

        // Form ubah klasis memuat penanda peta.
        $this->actingAs($admin)->get(route('admin.klasis.edit', $fakfak))->assertOk()
            ->assertSee('Pilih kabupaten')->assertSee('Arsir sendiri')->assertSee('petaKlasis(', false)->assertSee('Klasis Kaimana');

        // Simpan: koordinat koma desimal diterima, arsiran dibersihkan.
        $this->put(route('admin.klasis.update', $fakfak), [
            'nama_klasis' => 'Klasis Fakfak', 'kode_klasis' => 'K01', 'pusat_klasis' => 'Fakfak',
            'latitude' => '-2,93', 'longitude' => '132,30', 'warna_peta' => '#7A1F2B', 'arsiran_peta' => $this->arsiran(),
        ])->assertSessionHasNoErrors();
        $fakfak->refresh();
        $this->assertSame('-2.93', $fakfak->latitude);
        $this->assertSame('#7A1F2B', $fakfak->warna_peta);
        $this->assertCount(1, json_decode($fakfak->arsiran_peta, true)['features']);

        // Koordinat di luar jangkauan ditolak.
        $this->put(route('admin.klasis.update', $fakfak), ['nama_klasis' => 'Klasis Fakfak', 'kode_klasis' => 'K01', 'latitude' => '200'])
            ->assertSessionHasErrors('latitude');

        // Peta layar: kedua klasis tampil dengan arsiran dan tautan atur wilayah.
        $this->get(route('admin.dashboard.peta_widget'))->assertOk()
            ->assertSee('Klasis Fakfak')->assertSee('Klasis Kaimana')->assertSee('"atur":"', false)->assertSee('"kabupaten":"Fakfak"', false);

        // Cetak: F4 mendatar, kop resmi, daftar klasis.
        $this->get(route('admin.dashboard.peta_widget', ['print' => 1]))->assertOk()
            ->assertSee('size: 33cm 21.59cm', false)->assertSee('margin: 3cm 3cm 3cm 4cm', false)
            ->assertSee('Majelis Pekerja Sinode')->assertSee('Peta Wilayah Pelayanan')->assertSee('Klasis Kaimana');

        // Pilihan latar hanya ada di layar, tidak di cetakan.
        $this->get(route('admin.dashboard.peta_widget', ['print' => 1]))->assertSee('Jumlah (2 klasis)')->assertDontSee('data-latar="satelit"', false);
        $this->get(route('admin.dashboard.peta_widget'))->assertSee('data-latar="satelit"', false)->assertSee('data-latar="jalan"', false)
            ->assertSee('Contains modified Copernicus Sentinel data 2025');

        // Satu klasis saja (halaman detail klasis).
        $this->get(route('admin.klasis.show', $fakfak))->assertOk()->assertSee('peta-widget?klasis='.$fakfak->id, false);
        $this->get(route('admin.dashboard.peta_widget', ['klasis' => $fakfak->id, 'print' => 1]))->assertOk()
            ->assertSee('Majelis Pekerja Klasis Fakfak')->assertDontSee('Klasis Kaimana');

        // Kantor klasis hanya melihat klasisnya sendiri dan tidak bisa mengatur.
        $ak = $this->pengguna('Admin Klasis', ['klasis_id' => $kaimana->id]);
        Wilayah::reset();
        $this->actingAs($ak)->get(route('admin.dashboard.peta_widget'))->assertOk()
            ->assertSee('Klasis Kaimana')->assertDontSee('Klasis Fakfak')->assertDontSee('"atur":"', false);
    }
}
