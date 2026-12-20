<?php

namespace Tests\Feature;

use App\Models\AnggotaJemaat;
use App\Models\Jemaat;
use App\Models\Pegawai;
use App\Models\User;
use Database\Seeders\DataContohSeeder;
use Database\Seeders\JenisWadahKategorialSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Setiap halaman GET Bidang 1 terbuka tanpa error untuk tiap peran yang berhak. */
class Bidang1HalamanTest extends TestCase
{
    use RefreshDatabase;

    private const AWALAN = ['admin.sakramen.', 'admin.tata-gereja.', 'admin.jurnal.', 'admin.bursa.', 'admin.wadah.'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(JenisWadahKategorialSeeder::class);
        $this->seed(DataContohSeeder::class);
    }

    private function pengguna(string $peran, array $atribut = []): User
    {
        $user = User::create(array_merge([
            'name' => $peran.' Uji',
            'email' => Str::slug($peran).'-'.Str::random(6).'@contoh.test',
            'password' => bcrypt('rahasia123'),
        ], $atribut));
        $user->assignRole($peran);

        return $user;
    }

    /** Route GET Bidang 1 tanpa parameter. */
    private function ruteTanpaParameter(): array
    {
        $hasil = [];
        foreach (Route::getRoutes() as $rute) {
            $nama = (string) $rute->getName();
            if (! in_array('GET', $rute->methods(), true) || ! Str::startsWith($nama, self::AWALAN)) {
                continue;
            }
            if (! str_contains($rute->uri(), '{')) {
                $hasil[] = $nama;
            }
        }

        return $hasil;
    }

    private function bukaSemua(User $user): array
    {
        $gagal = [];
        foreach ($this->ruteTanpaParameter() as $nama) {
            $status = $this->actingAs($user)->get(route($nama))->getStatusCode();
            if ($status >= 500) {
                $gagal[] = "$nama => $status";
            }
        }

        return $gagal;
    }

    public function test_semua_halaman_terbuka_untuk_super_admin_dan_bidang_1(): void
    {
        foreach (['Super Admin', 'Admin Bidang 1', 'Admin Sinode'] as $peran) {
            $this->assertSame([], $this->bukaSemua($this->pengguna($peran)), "Halaman error untuk $peran");
        }
    }

    public function test_semua_halaman_terbuka_untuk_admin_jemaat_dan_klasis(): void
    {
        $jemaat = Jemaat::firstOrFail();
        $this->assertSame([], $this->bukaSemua($this->pengguna('Admin Jemaat', ['jemaat_id' => $jemaat->id, 'klasis_id' => $jemaat->klasis_id])));
        $this->assertSame([], $this->bukaSemua($this->pengguna('Admin Klasis', ['klasis_id' => $jemaat->klasis_id])));
    }

    public function test_semua_halaman_terbuka_untuk_pendeta(): void
    {
        $pendeta = Pegawai::where('jenis_pegawai', 'Pendeta')->firstOrFail();
        $user = $this->pengguna('Pendeta', [
            'pegawai_id' => $pendeta->id, 'jemaat_id' => $pendeta->jemaat_id, 'klasis_id' => $pendeta->klasis_id,
        ]);
        $pendeta->update(['user_id' => $user->id]);

        $this->assertSame([], $this->bukaSemua($user));
    }

    public function test_halaman_ubah_sakramen_dan_cetak_terbuka(): void
    {
        $admin = $this->pengguna('Super Admin');
        $anggota = AnggotaJemaat::whereNotNull('tanggal_baptis')->firstOrFail();
        $baptis = \App\Models\SakramenBaptis::where('anggota_jemaat_id', $anggota->id)->firstOrFail();

        $this->actingAs($admin)->get(route('admin.sakramen.baptis.edit', $baptis->id))->assertOk();
        $this->actingAs($admin)->get(route('admin.sakramen.baptis.cetak', $baptis->id))->assertOk();

        if ($sidi = \App\Models\SakramenSidi::first()) {
            $this->actingAs($admin)->get(route('admin.sakramen.sidi.edit', $sidi->id))->assertOk();
            $this->actingAs($admin)->get(route('admin.sakramen.sidi.cetak', $sidi->id))->assertOk();
        }
        if ($nikah = \App\Models\SakramenNikah::first()) {
            $this->actingAs($admin)->get(route('admin.sakramen.nikah.edit', $nikah->id))->assertOk();
            $this->actingAs($admin)->get(route('admin.sakramen.nikah.cetak', $nikah->id))->assertOk();
        }
    }
}
