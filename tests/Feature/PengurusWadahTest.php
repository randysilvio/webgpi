<?php

namespace Tests\Feature;

use App\Models\Jemaat;
use App\Models\JenisWadahKategorial;
use App\Models\User;
use App\Models\WadahKategorialProgramKerja;
use App\Support\Wilayah;
use Database\Seeders\DataContohSeeder;
use Database\Seeders\JenisWadahKategorialSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Akses pengurus wadah kategorial per jenjang (sinode, klasis, jemaat):
 * hanya modul wadah, satu jenis wadah, membaca jenjang di bawahnya, mengubah unit sendiri.
 */
class PengurusWadahTest extends TestCase
{
    use RefreshDatabase;

    private Jemaat $jemaat;
    private JenisWadahKategorial $par;
    private JenisWadahKategorial $lain;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(DataContohSeeder::class);
        if (JenisWadahKategorial::count() < 2) {
            $this->seed(JenisWadahKategorialSeeder::class);
        }
        Wilayah::reset();
        $this->jemaat = Jemaat::firstOrFail();
        [$this->par, $this->lain] = JenisWadahKategorial::orderBy('id')->take(2)->get()->all();
    }

    private function pengguna(string $peran, array $atribut = []): User
    {
        $user = User::create(array_merge([
            'name' => $peran.' Uji', 'email' => Str::slug($peran).'-'.Str::random(6).'@contoh.test', 'password' => bcrypt('rahasia123'),
        ], $atribut));
        $user->assignRole($peran);
        Wilayah::reset();

        return $user;
    }

    private function program(string $tingkat, int $wadahId, array $wil = []): WadahKategorialProgramKerja
    {
        return WadahKategorialProgramKerja::create(array_merge([
            'tahun_program' => now()->year, 'jenis_wadah_id' => $wadahId, 'tingkat' => $tingkat,
            'nama_program' => 'Program '.$tingkat.' '.$wadahId.' '.Str::random(4), 'status_pelaksanaan' => 0, 'target_anggaran' => 0,
        ], $wil));
    }

    public function test_pengurus_jemaat_hanya_wadah_dan_jemaatnya(): void
    {
        $u = $this->pengguna('Pengurus Wadah Jemaat', ['jemaat_id' => $this->jemaat->id, 'klasis_id' => $this->jemaat->klasis_id, 'jenis_wadah_id' => $this->par->id]);
        $this->assertSame('jemaat', Wilayah::level($u));

        $milik = $this->program('jemaat', $this->par->id, ['klasis_id' => $this->jemaat->klasis_id, 'jemaat_id' => $this->jemaat->id]);
        $wadahLain = $this->program('jemaat', $this->lain->id, ['klasis_id' => $this->jemaat->klasis_id, 'jemaat_id' => $this->jemaat->id]);

        // Beranda diarahkan ke Ringkasan Wadah; modul lain tertutup.
        $this->actingAs($u)->get(route('admin.dashboard'))->assertRedirect(route('admin.wadah.ringkasan'));
        $this->get(route('admin.wadah.ringkasan'))->assertOk();
        $this->get(route('admin.anggota-jemaat.index'))->assertForbidden();
        $this->get(route('admin.wadah.jenis.index'))->assertForbidden();

        $this->get(route('admin.wadah.program.index'))->assertOk()
            ->assertSee($milik->nama_program)->assertDontSee($wadahLain->nama_program);
        $this->get(route('admin.wadah.program.edit', $wadahLain))->assertForbidden();
        $this->get(route('admin.wadah.program.edit', $milik))->assertOk();

        // Simpan: wadah & unit dikunci walau form dikirim lain.
        $this->post(route('admin.wadah.program.store'), [
            'tahun_program' => now()->year, 'jenis_wadah_id' => $this->lain->id, 'tingkat' => 'sinode',
            'nama_program' => 'Program Kiriman Pengurus',
        ])->assertSessionHasNoErrors();
        $baru = WadahKategorialProgramKerja::where('nama_program', 'Program Kiriman Pengurus')->firstOrFail();
        $this->assertSame($this->par->id, (int) $baru->jenis_wadah_id);
        $this->assertSame('jemaat', $baru->tingkat);
        $this->assertSame($this->jemaat->id, (int) $baru->jemaat_id);
    }

    public function test_pengurus_klasis_membaca_jemaat_tetapi_mengubah_unit_sendiri(): void
    {
        $u = $this->pengguna('Pengurus Wadah Klasis', ['klasis_id' => $this->jemaat->klasis_id, 'jenis_wadah_id' => $this->par->id]);
        $this->assertSame('klasis', Wilayah::level($u));

        $klasis = $this->program('klasis', $this->par->id, ['klasis_id' => $this->jemaat->klasis_id]);
        $jemaat = $this->program('jemaat', $this->par->id, ['klasis_id' => $this->jemaat->klasis_id, 'jemaat_id' => $this->jemaat->id]);
        $sinode = $this->program('sinode', $this->par->id);

        $this->actingAs($u)->get(route('admin.wadah.program.index'))->assertOk()
            ->assertSee($klasis->nama_program)->assertSee($jemaat->nama_program)->assertDontSee($sinode->nama_program);
        $this->get(route('admin.wadah.program.edit', $klasis))->assertOk();
        $this->get(route('admin.wadah.program.edit', $jemaat))->assertForbidden();
        $this->delete(route('admin.wadah.program.destroy', $jemaat))->assertForbidden();
    }

    public function test_pengurus_sinode_melihat_semua_wilayah_wadahnya(): void
    {
        $u = $this->pengguna('Pengurus Wadah Sinode', ['jenis_wadah_id' => $this->par->id]);
        $this->assertSame('sinode', Wilayah::level($u));

        $jemaat = $this->program('jemaat', $this->par->id, ['klasis_id' => $this->jemaat->klasis_id, 'jemaat_id' => $this->jemaat->id]);
        $lain = $this->program('sinode', $this->lain->id);

        $this->actingAs($u)->get(route('admin.wadah.program.index'))->assertOk()
            ->assertSee($jemaat->nama_program)->assertDontSee($lain->nama_program);
        $this->get(route('admin.wadah.program.edit', $jemaat))->assertForbidden();
        $this->get(route('admin.wadah.statistik.index'))->assertOk();
    }

    public function test_akun_pengurus_tanpa_wadah_tidak_melihat_apa_pun_dan_form_pengguna_mewajibkannya(): void
    {
        $u = $this->pengguna('Pengurus Wadah Sinode');
        $this->assertSame('none', Wilayah::level($u));
        $this->actingAs($u)->get(route('admin.wadah.ringkasan'))->assertForbidden();

        $admin = $this->pengguna('Super Admin');
        $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => 'Ketua PAR Klasis', 'email' => 'par-klasis@contoh.test', 'password' => 'RahasiaKuat123!', 'password_confirmation' => 'RahasiaKuat123!',
            'roles' => ['Pengurus Wadah Klasis'],
        ])->assertSessionHasErrors(['jenis_wadah_id', 'klasis_id']);
    }

    public function test_kantor_tidak_terpengaruh(): void
    {
        $admin = $this->pengguna('Admin Jemaat', ['jemaat_id' => $this->jemaat->id, 'klasis_id' => $this->jemaat->klasis_id, 'jenis_wadah_id' => $this->par->id]);
        $lain = $this->program('jemaat', $this->lain->id, ['klasis_id' => $this->jemaat->klasis_id, 'jemaat_id' => $this->jemaat->id]);

        $this->actingAs($admin)->get(route('admin.wadah.program.index'))->assertOk()->assertSee($lain->nama_program);
        $this->get(route('admin.wadah.program.edit', $lain))->assertOk();
    }
}
