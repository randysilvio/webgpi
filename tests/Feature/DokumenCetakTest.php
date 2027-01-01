<?php

namespace Tests\Feature;

use App\Models\AnggotaJemaat;
use App\Models\Jemaat;
use App\Models\JenisWadahKategorial;
use App\Models\Pegawai;
use App\Models\StrukturOrganisasi;
use App\Models\User;
use App\Models\WadahKategorialPengurus;
use App\Support\Kop;
use App\Support\Wilayah;
use Database\Seeders\DataContohSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/** Yang menandatangani dokumen adalah pejabat, tidak pernah sistem atau akun yang sedang masuk. */
class DokumenCetakTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(DataContohSeeder::class);
        Kop::lupakan();
        Wilayah::reset();
        $this->admin = User::create(['name' => 'Nama Akun Uji', 'email' => 'cetak-uji@contoh.test', 'password' => bcrypt('rahasia123')]);
        $this->admin->assignRole('Super Admin');
        $this->actingAs($this->admin);
    }

    private function pejabat(string $nama, array $isi): void
    {
        $p = Pegawai::create(['nama_lengkap' => $nama, 'nipg' => 'N'.random_int(100000, 999999), 'jenis_pegawai' => 'Pendeta', 'status_kepegawaian' => 'Organik',
            'status_aktif' => 'Aktif', 'tanggal_lahir' => '1980-05-01', 'jenis_kelamin' => 'L']);
        StrukturOrganisasi::create($isi + ['pegawai_id' => $p->id, 'urutan' => 1, 'aktif' => true]);
        Kop::lupakan();
    }

    public function test_tidak_ada_dokumen_yang_ditandatangani_sistem_atau_akun(): void
    {
        $diperiksa = 0;
        foreach (File::allFiles(resource_path('views/admin')) as $f) {
            $isi = $f->getContents();
            if (! preg_match('/@page|x-kop-surat/', $isi) || str_contains($f->getRelativePathname(), 'panduan')) {
                continue;
            }
            $diperiksa++;
            $this->assertDoesNotMatchRegularExpression('/Administrator|Sistem Manajemen|user\(\)->name|user\(\)\?->name/', $isi, $f->getRelativePathname());
        }
        $this->assertGreaterThan(15, $diperiksa);
    }

    public function test_cetakan_data_memakai_cap_sistem_tanpa_tanda_tangan(): void
    {
        $biodata = view('admin.pegawai.pdf_biodata', ['pegawai' => Pegawai::firstOrFail()])->render();
        $this->assertStringContainsString('DICETAK DARI SISTEM INFORMASI GPI PAPUA', $biodata);
        $this->assertStringNotContainsString('Disahkan', $biodata);
        foreach ([route('admin.laporan.renstra.print'), route('admin.wadah.statistik.print'), route('admin.jemaat.cetak', Jemaat::firstOrFail()), route('admin.kepegawaian.pegawai.print', Pegawai::firstOrFail())] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_rekap_jiwa_ditandatangani_bidang_dan_majelis_menurut_lingkup(): void
    {
        $this->pejabat('Kabid Organisasi', ['lingkup' => 'sinode', 'badan' => 'Bidang', 'jabatan' => 'Bidang Organisasi']);
        $this->get(route('admin.laporan.jiwa.cetak'))->assertOk()->assertSee('Bidang Keuangan, Pembangunan dan Perbendaharaan')->assertSee('Kabid Organisasi')->assertDontSee('Nama Akun Uji');
    }

    public function test_daftar_aset_ditandatangani_ketua_majelis_kantor_pemakai(): void
    {
        $this->pejabat('Ketua Sinode Uji', ['lingkup' => 'sinode', 'badan' => 'MPS', 'jabatan' => 'Ketua']);
        $this->get(route('admin.perbendaharaan.aset.cetak-semua'))->assertOk()->assertSee('Ketua Majelis Pekerja Sinode')->assertSee('Ketua Sinode Uji')->assertDontSee('Pimpinan / Ketua Majelis');
    }

    public function test_laporan_wadah_menyebut_ketua_dan_bendahara_wadah(): void
    {
        $jenis = JenisWadahKategorial::firstOrCreate(['nama_wadah' => 'PERWATA']);
        $warga = AnggotaJemaat::firstOrFail();
        WadahKategorialPengurus::create(['jenis_wadah_id' => $jenis->id, 'tingkat' => 'sinode', 'anggota_jemaat_id' => $warga->id, 'jabatan' => 'Bendahara', 'periode_mulai' => '2026-01-01', 'periode_selesai' => '2030-12-31', 'is_active' => true]);
        $this->get(route('admin.wadah.laporan.cetak', ['jenis_wadah_id' => $jenis->id]))->assertOk()
            ->assertSeeInOrder(['Ketua PERWATA', 'Bendahara PERWATA', '(....', $warga->nama_lengkap]);
        $this->get(route('admin.perbendaharaan.laporan.gabungan', ['export' => 'pdf']))->assertOk();
    }
}
