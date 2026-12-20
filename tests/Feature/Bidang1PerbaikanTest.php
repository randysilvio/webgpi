<?php

namespace Tests\Feature;

use App\Models\AnggotaJemaat;
use App\Models\Jemaat;
use App\Models\MateriKhotbah;
use App\Models\RisalahSidang;
use App\Models\SakramenBaptis;
use App\Models\SakramenNikah;
use App\Models\User;
use Database\Seeders\DataContohSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class Bidang1PerbaikanTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(DataContohSeeder::class);
        $this->admin = $this->pengguna('Super Admin');
    }

    private function pengguna(string $peran, array $atribut = []): User
    {
        $user = User::create(array_merge([
            'name' => $peran.' Uji', 'email' => Str::slug($peran).'-'.Str::random(6).'@contoh.test', 'password' => bcrypt('rahasia123'),
        ], $atribut));
        $user->assignRole($peran);

        return $user;
    }

    public function test_dokumen_katalog_dapat_diubah_dan_disembunyikan(): void
    {
        Storage::fake('local');
        $this->actingAs($this->admin)->post(route('admin.bursa.store'), [
            'judul_dokumen' => 'Liturgi Uji', 'kategori' => 'Surat Gembala', 'deskripsi_singkat' => 'Uji',
            'harga_dokumen' => 0, 'file_dokumen' => UploadedFile::fake()->create('liturgi.pdf', 10, 'application/pdf'),
        ])->assertSessionHasNoErrors();
        $materi = MateriKhotbah::firstOrFail();

        $this->get(route('admin.bursa.edit', $materi))->assertOk()->assertSee('Liturgi Uji');
        $this->put(route('admin.bursa.update', $materi), [
            'judul_dokumen' => 'Liturgi Uji Revisi', 'kategori' => 'Surat Gembala', 'deskripsi_singkat' => 'Uji',
            'harga_dokumen' => 0, 'is_active' => 0,
        ])->assertSessionHasNoErrors();

        $materi->refresh();
        $this->assertSame('Liturgi Uji Revisi', $materi->judul_dokumen);
        $this->assertFalse($materi->is_active);
    }

    public function test_sinode_mengarsipkan_risalah_jemaat_dengan_wilayah(): void
    {
        $jemaat = Jemaat::firstOrFail();
        $this->actingAs($this->admin)->post(route('admin.tata-gereja.sidang.store'), [
            'judul_sidang' => 'Sidang Jemaat Uji', 'tanggal_sidang' => '2026-06-01', 'tingkat_sidang' => 'Jemaat', 'jenis_sidang' => 'Rapat Kerja',
        ])->assertSessionHasErrors('jemaat_id');

        $this->post(route('admin.tata-gereja.sidang.store'), [
            'judul_sidang' => 'Sidang Jemaat Uji', 'tanggal_sidang' => '2026-06-01', 'tingkat_sidang' => 'Jemaat', 'jenis_sidang' => 'Rapat Kerja', 'jemaat_id' => $jemaat->id,
        ])->assertSessionHasNoErrors();

        $risalah = RisalahSidang::firstOrFail();
        $this->assertSame($jemaat->id, (int) $risalah->jemaat_id);
        $this->assertSame($jemaat->klasis_id, (int) $risalah->klasis_id);
    }

    public function test_pejabat_pengajar_dan_status_non_aktif_tersimpan(): void
    {
        $anggota = AnggotaJemaat::where('status_keanggotaan', 'Aktif')->whereNotNull('tanggal_sidi')->firstOrFail();
        $this->actingAs($this->admin)->post(route('admin.tata-gereja.pejabat.store'), [
            'anggota_jemaat_id' => $anggota->id, 'jabatan' => 'Pengajar', 'status_aktif' => 'Aktif',
            'periode_mulai' => 2022, 'periode_selesai' => 2027,
        ])->assertSessionHasNoErrors();

        $pejabat = \App\Models\PejabatGerejawi::firstOrFail();
        $this->put(route('admin.tata-gereja.pejabat.update', $pejabat->id), [
            'jabatan' => 'Pengajar', 'status_aktif' => 'Non-Aktif', 'periode_mulai' => 2022, 'periode_selesai' => 2027,
        ])->assertSessionHasNoErrors();
        $this->assertSame('Non-Aktif', $pejabat->fresh()->status_aktif);
    }

    public function test_tanggal_baptis_tidak_boleh_melewati_tanggal_sidi(): void
    {
        $anggota = AnggotaJemaat::whereNotNull('tanggal_sidi')->whereNotNull('tanggal_baptis')->firstOrFail();
        $baptis = SakramenBaptis::where('anggota_jemaat_id', $anggota->id)->firstOrFail();

        $this->actingAs($this->admin)->put(route('admin.sakramen.baptis.update', $baptis->id), [
            'tanggal_baptis' => \Carbon\Carbon::parse($anggota->tanggal_sidi)->addDay()->toDateString(),
        ])->assertSessionHasErrors('tanggal_baptis');
    }

    public function test_batal_nikah_memulihkan_keluarga_dan_tampil_di_wilayah_istri(): void
    {
        $suami = AnggotaJemaat::where('nama_lengkap', 'Kornelius Mandowen')->firstOrFail();
        $istri = AnggotaJemaat::where('nama_lengkap', 'Agustina Ohee')->firstOrFail();
        $sebelum = $istri->only(['status_pernikahan', 'status_dalam_keluarga', 'kode_keluarga_internal', 'nama_kepala_keluarga', 'jemaat_id', 'nomor_kk']);

        $this->actingAs($this->admin)->post(route('admin.sakramen.nikah.store'), [
            'suami_id' => $suami->id, 'istri_id' => $istri->id, 'no_akta_nikah' => 'NKH-UJI-1',
            'tanggal_nikah' => '2026-05-01', 'tempat_nikah' => 'Gereja Uji', 'pendeta_pelayan' => 'Pdt. Uji',
        ])->assertSessionHasNoErrors();
        $nikah = SakramenNikah::firstOrFail();
        $istriBaru = $istri->fresh();
        $this->assertSame('Istri', $istriBaru->status_dalam_keluarga);
        // Istri bergabung dalam keluarga & jemaat suami.
        $this->assertSame((int) $suami->jemaat_id, (int) $istriBaru->jemaat_id);
        $this->assertSame($suami->fresh()->kode_keluarga_internal, $istriBaru->kode_keluarga_internal);

        $adminSuami = $this->pengguna('Admin Jemaat', ['jemaat_id' => $suami->jemaat_id, 'klasis_id' => $suami->jemaat->klasis_id]);
        $this->actingAs($adminSuami)->get(route('admin.sakramen.nikah.index'))->assertOk()->assertSee('NKH-UJI-1');

        $this->actingAs($this->admin)->delete(route('admin.sakramen.nikah.destroy', $nikah->id))->assertSessionHasNoErrors();
        $this->assertEquals($sebelum, $istri->fresh()->only(array_keys($sebelum)));
    }
}
