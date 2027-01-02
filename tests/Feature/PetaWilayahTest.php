<?php

namespace Tests\Feature;

use App\Models\Jemaat;
use App\Models\Klasis;
use App\Models\Setting;
use App\Models\User;
use App\Support\PetaWilayah;
use App\Support\Wilayah;
use Database\Seeders\DataPublikSeeder;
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
        $this->get(route('admin.dashboard.peta_widget', ['print' => 1]))->assertSee('Jumlah (2 klasis)')->assertDontSee('data-latar="satelit"', false)->assertDontSee('Tampilkan jemaat')->assertDontSee('letak perkiraan')->assertSee('Nomor klasis di tabel')->assertSee('sekitar-papua.geojson');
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

    public function test_titik_menerima_berbagai_penulisan(): void
    {
        $this->assertSame([-2.93, 132.3], PetaWilayah::titik('-2.93,132.30'));
        $this->assertSame([-2.93, 132.3], PetaWilayah::titik(' -2,93, 132,30 '));
        $this->assertSame([-2.93, 132.3], PetaWilayah::titik('-2,93; 132,30'));
        foreach ([null, '', '-2.93', 'Fakfak, Wagom', '-95, 132', '-2, 200'] as $salah) {
            $this->assertNull(PetaWilayah::titik($salah));
        }
    }

    public function test_pin_jemaat_dan_lingkup_cetak(): void
    {
        Wilayah::reset();
        $this->seed(RolesAndPermissionsSeeder::class);
        $fakfak = Klasis::create(['nama_klasis' => 'KLASIS FAKFAK', 'kode_klasis' => 'FFK', 'latitude' => '-2.93', 'longitude' => '132.3']);
        $kaimana = Klasis::create(['nama_klasis' => 'KLASIS KAIMANA', 'kode_klasis' => 'KMN']);
        $isi = ['status_jemaat' => 'Mandiri', 'jenis_jemaat' => 'Umum'];
        $wagom = Jemaat::create($isi + ['klasis_id' => $fakfak->id, 'kode_jemaat' => 'FFK-04', 'nama_jemaat' => 'JEMAAT EDEN WAGOM', 'koordinat_gps' => '-2.924, 132.294', 'titik_perkiraan' => true]);
        Jemaat::create($isi + ['klasis_id' => $fakfak->id, 'kode_jemaat' => 'FFK-05', 'nama_jemaat' => 'JEMAAT EDEN WERI']);
        Jemaat::create($isi + ['klasis_id' => $kaimana->id, 'kode_jemaat' => 'KMN-01', 'nama_jemaat' => 'JEMAAT BATU PUTIH', 'koordinat_gps' => '-3.62, 133.73']);
        $admin = $this->pengguna('Super Admin');

        $peta = fn (array $q = []) => $this->get(route('admin.dashboard.peta_widget', $q))->assertOk();
        $this->actingAs($admin);
        $pin = $peta(['klasis' => $fakfak->id])->assertSee('Wilayah klasis saja')->assertSee('Di peta Papua utuh')->viewData('petaKlasis')[0]['pin'];
        $this->assertSame([1, 2], array_column($pin, 'no'));
        $this->assertSame([-2.924, 132.294, true], [$pin[0]['lat'], $pin[0]['lng'], $pin[0]['perkiraan']]);
        $this->assertNull($pin[1]['lat']);

        // Cetakan satu klasis: daftar jemaat klasis itu saja, dengan letaknya di Tanah Papua.
        $peta(['klasis' => $fakfak->id, 'print' => 1])->assertSee('EDEN WAGOM')->assertSee('EDEN WERI *')->assertSee('Belum ditandai di peta')
            ->assertSee('Letak di Tanah Papua')->assertSee('const PAPUA_UTUH = false', false)->assertDontSee('BATU PUTIH');
        $peta(['klasis' => $fakfak->id, 'print' => 1, 'lingkup' => 'papua'])->assertSee('const PAPUA_UTUH = true', false)
            ->assertDontSee('id="sisipan"', false)->assertSee('EDEN WAGOM')->assertDontSee('BATU PUTIH');
        // Peta sinode: cetak seluruh Papua atau pilih satu klasis.
        $peta()->assertSee('Seluruh Papua')->assertSee('Satu klasis saja')->assertSee('klasis='.$kaimana->id, false);
        $peta(['print' => 1])->assertSee('Jumlah (2 klasis)')->assertSee('const PAPUA_UTUH = true', false);

        // Petugas menandai letak yang tepat; penulisan diseragamkan dan tanda perkiraan hilang.
        $this->get(route('admin.jemaat.edit', $wagom))->assertOk()->assertSee('Letak di Peta')->assertSee('titikJemaat(', false);
        $data = $isi + ['nama_jemaat' => $wagom->nama_jemaat, 'kode_jemaat' => 'FFK-04', 'klasis_id' => $fakfak->id];
        $this->put(route('admin.jemaat.update', $wagom), $data + ['koordinat_gps' => '-2,9251; 132,2951', 'titik_perkiraan' => '0'])->assertSessionHasNoErrors();
        $wagom->refresh();
        $this->assertSame('-2.9251, 132.2951', $wagom->koordinat_gps);
        $this->assertFalse((bool) $wagom->titik_perkiraan);
        $this->put(route('admin.jemaat.update', $wagom), $data + ['koordinat_gps' => 'dekat pasar'])->assertSessionHasErrors('koordinat_gps');
        // Formulir lama tanpa isian titik tidak menghapus titik.
        $this->put(route('admin.jemaat.update', $wagom), $data)->assertSessionHasNoErrors();
        $this->assertSame('-2.9251, 132.2951', $wagom->fresh()->koordinat_gps);

        // Kantor klasis hanya mendapat pin jemaatnya dan pilihan cetak klasisnya sendiri.
        $ak = $this->pengguna('Admin Klasis', ['klasis_id' => $kaimana->id]);
        Wilayah::reset();
        $this->actingAs($ak);
        $peta()->assertSee('BATU PUTIH')->assertDontSee('EDEN WAGOM')->assertSee('Wilayah klasis saja')->assertDontSee('Seluruh Papua');
        $peta(['klasis' => $fakfak->id])->assertDontSee('EDEN WAGOM');
    }

    public function test_seeder_data_publik_hanya_mengisi_yang_kosong(): void
    {
        $data = json_decode(file_get_contents(database_path('data/wilayah-pelayanan.json')), true);
        $this->assertCount(22, $data['klasis']);
        foreach ($data['jemaat'] as $kode => $j) {
            $this->assertArrayHasKey(substr($kode, 0, 3), $data['klasis']);
            $this->assertTrue($j['lat'] > -9.2 && $j['lat'] < 0.5 && $j['lng'] > 130 && $j['lng'] < 141.1, "$kode di luar Tanah Papua");
        }

        $isi = ['status_jemaat' => 'Mandiri', 'jenis_jemaat' => 'Umum'];
        $ffk = Klasis::create(['nama_klasis' => 'KLASIS FAKFAK', 'kode_klasis' => 'FFK', 'pusat_klasis' => 'Wagom']);
        $ganti = Klasis::create(['nama_klasis' => 'KLASIS KAIMANA', 'kode_klasis' => 'KMN', 'latitude' => '-3.5', 'longitude' => '133.5', 'arsiran_peta' => $this->arsiran()]);
        $a = Jemaat::create($isi + ['klasis_id' => $ffk->id, 'kode_jemaat' => 'FFK-05', 'nama_jemaat' => 'JEMAAT EDEN WERI']);
        $b = Jemaat::create($isi + ['klasis_id' => $ffk->id, 'kode_jemaat' => 'FFK-01', 'nama_jemaat' => 'JEMAAT BETHEL', 'koordinat_gps' => '-2.9, 132.2', 'alamat_gereja' => 'Jalan Yos Sudarso']);
        $s = Setting::utama();
        $s->update(['contact_address' => 'Jl cendrawasih', 'vision' => 'Visi kami']);

        $this->seed(DataPublikSeeder::class);

        $ffk->refresh();
        $this->assertSame('Wagom', $ffk->pusat_klasis);
        $this->assertSame('-2.926', $ffk->latitude);
        $this->assertTrue((bool) $ffk->titik_perkiraan);
        $this->assertSame('MultiPolygon', json_decode($ffk->arsiran_peta, true)['features'][0]['geometry']['type']);
        $this->assertSame(['-3.5', $this->arsiran()], [$ganti->fresh()->latitude, $ganti->fresh()->arsiran_peta]);
        $this->assertSame('-3.198, 132.656', $a->fresh()->koordinat_gps);
        $this->assertSame('Kampung Weri, Kabupaten Fakfak', $a->fresh()->alamat_gereja);
        $this->assertSame(['-2.9, 132.2', 'Jalan Yos Sudarso'], [$b->fresh()->koordinat_gps, $b->fresh()->alamat_gereja]);
        $this->assertStringContainsString('Imam Bonjol', $s->fresh()->contact_address);
        $this->assertSame('Visi kami', $s->fresh()->vision);

        // Dijalankan lagi: tidak ada yang berubah, termasuk perbaikan petugas.
        $a->update(['koordinat_gps' => '-3.2, 132.7', 'titik_perkiraan' => false]);
        $this->seed(DataPublikSeeder::class);
        $this->assertSame('-3.2, 132.7', $a->fresh()->koordinat_gps);
        $this->assertFalse((bool) $a->fresh()->titik_perkiraan);

        // Visi dan misi resmi dipakai bila belum diisi, dan terbaca sebagai lima butir misi.
        $s->update(['vision' => null]);
        $this->seed(DataPublikSeeder::class);
        $vm = Setting::utama()->visiMisi();
        $this->assertStringStartsWith('Menjadi sebuah institusi', $vm['visi']);
        $this->assertCount(5, $vm['misi']);
    }
}
