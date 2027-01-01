<?php

namespace Tests\Feature;

use App\Models\AnggotaJemaat;
use App\Models\Jemaat;
use App\Models\Klasis;
use App\Models\Pegawai;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** php artisan data:kosongkan: data gereja kosong, akun dan pengaturan tetap. */
class KosongkanDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_kosongkan_data_gereja_tanpa_menghapus_akun(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $k = Klasis::create(['nama_klasis' => 'KLASIS FAKFAK', 'kode_klasis' => 'FFK']);
        Klasis::create(['nama_klasis' => 'Klasis Anim-Ha', 'kode_klasis' => 'K-023']);
        $j = Jemaat::create(['klasis_id' => $k->id, 'nama_jemaat' => 'JEMAAT BETHEL', 'kode_jemaat' => 'FFK-01']);
        AnggotaJemaat::create(['nama_lengkap' => 'Warga', 'jemaat_id' => $j->id]);
        $u = User::create(['name' => 'Admin', 'email' => 'admin@contoh.test', 'password' => bcrypt('rahasia123'), 'klasis_id' => $k->id, 'jemaat_id' => $j->id]);
        $u->assignRole('Admin Jemaat');
        Setting::utama()->update(['contact_address' => 'Jl. Imam Bonjol']);

        // Melihat saja dan jawaban yang salah tidak mengubah apa pun.
        $this->artisan('data:kosongkan', ['--lihat' => true])->assertSuccessful();
        $this->artisan('data:kosongkan', ['--sudah-dicadangkan' => true])->expectsQuestion('Ketik KOSONGKAN untuk melanjutkan', 'ya')->assertFailed();
        $this->assertSame(1, AnggotaJemaat::count());

        $this->artisan('data:kosongkan', ['--sudah-dicadangkan' => true])->expectsQuestion('Ketik KOSONGKAN untuk melanjutkan', 'KOSONGKAN')->assertSuccessful();
        $this->assertSame([0, 0, 0], [Jemaat::count(), AnggotaJemaat::withTrashed()->count(), Pegawai::withTrashed()->count()]);
        $this->assertSame(['Klasis Anim-Ha'], Klasis::pluck('nama_klasis')->all());
        $u->refresh();
        $this->assertNull($u->klasis_id);
        $this->assertNull($u->jemaat_id);
        $this->assertTrue($u->hasRole('Admin Jemaat'));
        $this->assertSame('Jl. Imam Bonjol', Setting::utama()->contact_address);
    }
}
