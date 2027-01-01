<?php

namespace Tests\Feature;

use App\Models\Klasis;
use App\Models\User;
use App\Support\Wilayah;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Setelah menyimpan, pengguna kembali ke tempat yang sama: saringan daftar (server) dan posisi gulir (skrip). */
class IngatDaftarTest extends TestCase
{
    use RefreshDatabase;

    private Klasis $klasis;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->klasis = Klasis::create(['nama_klasis' => 'KLASIS FAKFAK', 'kode_klasis' => 'FAK']);
        $this->masuk();
    }

    private function masuk(): void
    {
        $u = User::create(['name' => 'Admin', 'email' => uniqid().'@contoh.test', 'password' => bcrypt('rahasia123')]);
        $u->assignRole('Super Admin');
        Wilayah::reset();
        $this->actingAs($u);
    }

    private function ubah()
    {
        return $this->put(route('admin.klasis.update', $this->klasis), ['nama_klasis' => 'KLASIS FAKFAK', 'kode_klasis' => 'FAK']);
    }

    public function test_daftar_dibuka_lagi_dengan_saringan_terakhir_setelah_mengubah_dan_menghapus(): void
    {
        $daftar = route('admin.klasis.index');
        $this->get($daftar.'?search=fak&page=1')->assertOk()->assertSee('js/tetap-posisi.js', false);
        $this->get(route('admin.klasis.edit', $this->klasis))->assertOk();
        $this->ubah()->assertRedirect($daftar.'?search=fak&page=1')->assertSessionHas('success');
        $this->delete(route('admin.klasis.destroy', $this->klasis))->assertRedirect($daftar.'?search=fak&page=1');
    }

    public function test_formulir_ubah_dari_perangkat_dijawab_json_dengan_alamat_daftar(): void
    {
        $daftar = route('admin.klasis.index').'?search=fak';
        $this->get($daftar)->assertOk();
        $isi = ['_method' => 'PUT', 'nama_klasis' => 'KLASIS FAKFAK', 'kode_klasis' => 'FAK'];
        $this->post(route('admin.klasis.update', $this->klasis), $isi, ['X-Luring' => 'kirim'])
            ->assertOk()->assertJson(['ok' => true, 'arah' => $daftar]);
        // Yang ditolak server tidak boleh dianggap terkirim.
        $this->post(route('admin.klasis.update', $this->klasis), ['nama_klasis' => ''] + $isi, ['X-Luring' => 'antre'])
            ->assertStatus(422)->assertJson(['ok' => false]);
    }

    public function test_daftar_tanpa_saringan_dan_data_baru_tidak_memakai_saringan_lama(): void
    {
        $daftar = route('admin.klasis.index');
        $this->get($daftar.'?search=fak')->assertOk();
        // Data baru bisa tidak cocok dengan saringan lama, jadi daftar dibuka utuh.
        $this->post(route('admin.klasis.store'), ['nama_klasis' => 'KLASIS KAIMANA', 'kode_klasis' => 'KMN'])->assertRedirect($daftar);
        $this->get($daftar)->assertOk();
        $this->ubah()->assertRedirect($daftar);
    }

    public function test_saringan_akun_lain_dan_penanda_sekali_pakai_tidak_ikut(): void
    {
        $daftar = route('admin.klasis.index');
        $this->get($daftar.'?baru=1')->assertOk();
        $this->ubah()->assertRedirect($daftar);
        $this->get($daftar.'?search=fak')->assertOk();
        $ingatan = session('saringan_daftar');
        $this->withSession(['saringan_daftar' => ['pengguna' => 0] + $ingatan])->ubah()->assertRedirect($daftar);
    }
}
