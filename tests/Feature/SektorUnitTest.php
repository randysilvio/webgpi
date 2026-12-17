<?php

namespace Tests\Feature;

use App\Models\AnggotaJemaat;
use App\Models\Jemaat;
use App\Models\Klasis;
use App\Models\SektorUnit;
use App\Models\User;
use App\Support\Wilayah;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Sektor & Unit Pelayanan (PP No. 1 Pasal 22–23). */
class SektorUnitTest extends TestCase
{
    use RefreshDatabase;

    public function test_sinkron_ubah_nama_tempatkan_dan_hapus(): void
    {
        Wilayah::reset();
        SektorUnit::lupakan();
        $this->seed(RolesAndPermissionsSeeder::class);
        $klasis = Klasis::create(['nama_klasis' => 'Klasis Uji']);
        $jemaat = Jemaat::create(['nama_jemaat' => 'Jemaat Uji', 'klasis_id' => $klasis->id]);
        $lain = Jemaat::create(['nama_jemaat' => 'Jemaat Lain', 'klasis_id' => $klasis->id]);
        $dasar = ['jemaat_id' => $jemaat->id, 'status_keanggotaan' => 'Aktif'];
        AnggotaJemaat::create($dasar + ['nama_lengkap' => 'KK Satu', 'status_dalam_keluarga' => 'Kepala Keluarga', 'sektor_pelayanan' => 'Sektor Sion', 'unit_pelayanan' => 'Unit 1']);
        AnggotaJemaat::create($dasar + ['nama_lengkap' => 'Istri Satu', 'status_dalam_keluarga' => 'Istri', 'sektor_pelayanan' => 'sektor sion ', 'unit_pelayanan' => 'Unit 1']);
        $tanpa = AnggotaJemaat::create($dasar + ['nama_lengkap' => 'KK Dua', 'status_dalam_keluarga' => 'Kepala Keluarga', 'nomor_kk' => '9201000000000002']);
        $anak = AnggotaJemaat::create($dasar + ['nama_lengkap' => 'Anak Dua', 'status_dalam_keluarga' => 'Anak', 'nomor_kk' => '9201000000000002']);

        $u = User::create(['name' => 'Admin Jemaat', 'email' => 'aj-'.Str::random(4).'@contoh.test', 'password' => bcrypt('rahasia123'), 'jemaat_id' => $jemaat->id]);
        $u->assignRole('Admin Jemaat');

        $this->actingAs($u)->get(route('admin.sektor.index'))->assertOk()->assertSee('Ambil dari data anggota')->assertSee('KK Dua');

        $this->post(route('admin.sektor.sinkron', $jemaat))->assertSessionHasNoErrors();
        $sektor = SektorUnit::where('jenis', 'sektor')->get();
        $this->assertCount(1, $sektor, 'Nama beda huruf besar/spasi dianggap sama');
        $this->assertSame(1, SektorUnit::where('jenis', 'unit')->count());
        $this->assertSame(1, (int) $jemaat->fresh()->jumlah_sektor);

        // Nama ganda ditolak.
        $this->post(route('admin.sektor.store', $jemaat), ['jenis' => 'sektor', 'nama' => 'SEKTOR SION'])->assertSessionHasErrors('nama');

        // Ubah nama ikut memperbarui data anggota.
        $s = $sektor->first();
        $this->put(route('admin.sektor.update', $s), ['nama' => 'Sektor Betlehem', 'rapat_terakhir' => now()->toDateString()])->assertSessionHasNoErrors();
        $this->assertSame(2, AnggotaJemaat::where('sektor_pelayanan', 'Sektor Betlehem')->count());
        $this->assertSame('Sektor Betlehem', AnggotaJemaat::where('nama_lengkap', 'KK Satu')->value('sektor_pelayanan'));

        // Tempatkan KK tanpa sektor ke unit: seluruh keluarga ikut.
        $unit = SektorUnit::where('jenis', 'unit')->first();
        $this->post(route('admin.sektor.tempatkan', $jemaat), ['kepala' => [$tanpa->id], 'tujuan' => $unit->id])->assertSessionHasNoErrors();
        $this->assertSame('Sektor Betlehem', $anak->fresh()->sektor_pelayanan);
        $this->assertSame('Unit 1', $anak->fresh()->unit_pelayanan);

        // Sektor berisi anggota tidak dapat dihapus.
        $this->delete(route('admin.sektor.destroy', $s))->assertSessionHas('error');
        $this->assertNotNull($s->fresh());

        // Jemaat lain tidak boleh diubah.
        $this->post(route('admin.sektor.store', $lain), ['jenis' => 'sektor', 'nama' => 'Sektor X'])->assertForbidden();

        $this->get(route('admin.sektor.index'))->assertOk()->assertSee('Sektor Betlehem')->assertSee('Semua KK aktif sudah masuk sektor');
    }
}
