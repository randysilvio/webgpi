<?php

namespace Tests\Feature;

use App\Models\Jemaat;
use App\Models\Klasis;
use App\Models\SuratMasuk;
use App\Models\User;
use App\Support\Menu;
use App\Support\Wilayah;
use Database\Seeders\DataContohSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SuratMasukTest extends TestCase
{
    use RefreshDatabase;

    public function test_surat_belum_didisposisi_terhitung_dan_tersaring(): void
    {
        $this->seed([RolesAndPermissionsSeeder::class, DataContohSeeder::class]);
        $klasis = Jemaat::firstOrFail()->klasis_id;
        $lain = Klasis::create(['nama_klasis' => 'Klasis Lain Uji', 'kode_klasis' => 'KLU'])->id;
        $admin = User::create(['name' => 'Uji', 'email' => 'surat-uji@contoh.test', 'password' => bcrypt('rahasia123'), 'klasis_id' => $klasis]);
        $admin->assignRole('Admin Klasis');
        Wilayah::reset();
        $this->actingAs($admin);

        $awal = Menu::lencana('surat');
        $isi = ['no_surat' => '1/U', 'tanggal_surat' => now(), 'tanggal_terima' => now(), 'asal_surat' => 'Uji'];
        $baru = SuratMasuk::create($isi + ['no_agenda' => 'UJI-1', 'perihal' => 'Perihal baru', 'klasis_id' => $klasis]);
        SuratMasuk::create($isi + ['no_agenda' => 'UJI-2', 'perihal' => 'Perihal selesai', 'klasis_id' => $klasis, 'status_disposisi' => 'Sudah', 'disposisi_kepada' => 'Arsip']);
        SuratMasuk::create($isi + ['no_agenda' => 'UJI-3', 'perihal' => 'Perihal klasis lain', 'klasis_id' => $lain]);

        $this->assertSame($awal + 1, Menu::lencana('surat'));
        $menunggu = route('admin.e-office.surat-masuk.index', ['status' => 'menunggu']);
        $selesai = route('admin.e-office.surat-masuk.index', ['status' => 'selesai']);
        $this->get($menunggu)->assertOk()->assertSee('Perihal baru')->assertSee('Menunggu')->assertDontSee('Perihal selesai')->assertDontSee('Perihal klasis lain');
        $this->get($selesai)->assertOk()->assertSee('Perihal selesai')->assertDontSee('Perihal baru');

        $this->post(route('admin.e-office.surat-masuk.disposisi', $baru), ['disposisi_kepada' => 'Sekretaris Klasis'])->assertSessionHasNoErrors();
        $this->assertSame($awal, Menu::lencana('surat'));
        $this->get($selesai)->assertSee('Perihal baru');
        $this->get($menunggu)->assertDontSee('Perihal baru');
    }
}
