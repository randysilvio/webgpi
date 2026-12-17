<?php

namespace Tests\Feature;

use App\Models\AnggotaJemaat;
use App\Models\Atestasi;
use App\Models\Jemaat;
use App\Models\JenisWadahKategorial;
use App\Models\PejabatGerejawi;
use App\Models\RisalahSidang;
use App\Models\StrukturOrganisasi;
use App\Models\User;
use App\Support\Kop;
use App\Support\Wilayah;
use Database\Seeders\DataContohSeeder;
use Database\Seeders\JenisWadahKategorialSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Penyelarasan lanjutan dengan Tata Gereja: Sidang & Keputusan (pengesahan berjenjang), pengurus wadah,
 * surat pindah, bendahara, batas periode pejabat, keluar dari keanggotaan, dan jemaat tamu.
 */
class TataGerejaLanjutanTest extends TestCase
{
    use RefreshDatabase;

    private Jemaat $jemaat;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(DataContohSeeder::class);
        Kop::lupakan();
        Wilayah::reset();
        RisalahSidang::lupakan();
        $this->jemaat = Jemaat::firstOrFail();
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

    public function test_hasil_sidang_jemaat_diajukan_dan_disahkan_mpk(): void
    {
        $adminJemaat = $this->pengguna('Admin Jemaat', ['jemaat_id' => $this->jemaat->id, 'klasis_id' => $this->jemaat->klasis_id]);

        $this->actingAs($adminJemaat)->post(route('admin.tata-gereja.sidang.store'), [
            'judul_sidang' => 'Rapat Kerja Jemaat Uji', 'tanggal_sidang' => now()->subDays(5)->toDateString(),
            'tingkat_sidang' => 'Jemaat', 'jenis_sidang' => 'Rapat Kerja',
        ])->assertSessionHasNoErrors()->assertSessionHas('success');

        $sidang = RisalahSidang::firstOrFail();
        $this->assertSame('Diajukan', $sidang->status_pengesahan);
        $this->assertSame('MPK', $sidang->pengesah);
        $this->assertSame('Rapat Kerja Jemaat', $sidang->nama_jenis);
        $this->assertFalse($sidang->boleh_dilaksanakan);

        // Jemaat tidak dapat mengesahkan sendiri.
        $this->post(route('admin.tata-gereja.sidang.putuskan', $sidang), ['aksi' => 'sahkan'])->assertForbidden();

        // MPK klasis lain juga tidak.
        $klasisLain = \App\Models\Klasis::where('id', '!=', $this->jemaat->klasis_id)->first();
        if ($klasisLain) {
            $mpkLain = $this->pengguna('Admin Klasis', ['klasis_id' => $klasisLain->id]);
            $this->actingAs($mpkLain)->post(route('admin.tata-gereja.sidang.putuskan', $sidang), ['aksi' => 'sahkan'])->assertForbidden();
        }

        $mpk = $this->pengguna('Admin Klasis', ['klasis_id' => $this->jemaat->klasis_id]);
        $this->actingAs($mpk)->get(route('admin.tata-gereja.sidang.index'))->assertOk()
            ->assertSee('Menunggu pengesahan Anda')->assertSee('Rapat Kerja Jemaat Uji');
        $this->assertSame(1, \App\Support\Menu::lencana('sidang'));

        $this->post(route('admin.tata-gereja.sidang.putuskan', $sidang), ['aksi' => 'kembalikan'])->assertSessionHasErrors('catatan_pengesahan');
        $this->post(route('admin.tata-gereja.sidang.putuskan', $sidang), ['aksi' => 'kembalikan', 'catatan_pengesahan' => 'Lampirkan daftar hadir'])->assertSessionHas('success');
        $this->assertSame('Dikembalikan', $sidang->fresh()->status_pengesahan);

        $this->actingAs($adminJemaat)->post(route('admin.tata-gereja.sidang.ajukan', $sidang), ['ringkasan_keputusan' => 'Program dan APBJ ditetapkan'])->assertSessionHas('success');
        $this->assertSame('Diajukan', $sidang->fresh()->status_pengesahan);

        $this->actingAs($mpk)->post(route('admin.tata-gereja.sidang.putuskan', $sidang), ['aksi' => 'sahkan'])->assertSessionHas('success');
        $sidang->refresh();
        $this->assertSame('Disahkan', $sidang->status_pengesahan);
        $this->assertTrue($sidang->boleh_dilaksanakan);

        // Keputusan yang sudah disahkan tidak dapat dihapus oleh jemaat.
        $this->actingAs($adminJemaat)->delete(route('admin.tata-gereja.sidang.destroy', $sidang))->assertSessionHas('error');
        $this->assertNotNull($sidang->fresh());
    }

    public function test_hasil_sidang_klasis_disahkan_mps_dan_tenggang_tiga_bulan(): void
    {
        $mpk = $this->pengguna('Admin Klasis', ['klasis_id' => $this->jemaat->klasis_id]);
        $this->actingAs($mpk)->post(route('admin.tata-gereja.sidang.store'), [
            'judul_sidang' => 'Rakersis Uji', 'tanggal_sidang' => now()->subMonths(2)->toDateString(),
            'tingkat_sidang' => 'Klasis', 'jenis_sidang' => 'Rapat Kerja',
        ])->assertSessionHasNoErrors()->assertSessionHas('warning'); // terlambat > 1 bulan

        $sidang = RisalahSidang::firstOrFail();
        $this->assertSame('MPS', $sidang->pengesah);
        $this->post(route('admin.tata-gereja.sidang.putuskan', $sidang), ['aksi' => 'sahkan'])->assertForbidden();

        // Sesudah 3 bulan belum disahkan, keputusan dapat dilaksanakan (PP 2 Pasal 3 ayat 13).
        $sidang->update(['diajukan_pada' => now()->subMonths(3)->subDay()]);
        $this->assertTrue($sidang->fresh()->boleh_dilaksanakan);

        $bidang1 = $this->pengguna('Admin Bidang 1');
        $this->actingAs($bidang1)->post(route('admin.tata-gereja.sidang.putuskan', $sidang), ['aksi' => 'sahkan'])->assertSessionHas('success');
        $this->assertSame('Disahkan', $sidang->fresh()->status_pengesahan);

        // Sidang Sinode langsung berlaku; arsip lama boleh dicatat sebagai sudah disahkan dengan nomor surat.
        $super = $this->pengguna('Super Admin');
        $this->actingAs($super)->post(route('admin.tata-gereja.sidang.store'), [
            'judul_sidang' => 'Sidang Sinode XI', 'tanggal_sidang' => now()->subYear()->toDateString(), 'tingkat_sidang' => 'Sinode', 'jenis_sidang' => 'Persidangan',
        ])->assertSessionHasNoErrors();
        $this->assertSame('Berlaku', RisalahSidang::where('judul_sidang', 'Sidang Sinode XI')->value('status_pengesahan'));

        $this->post(route('admin.tata-gereja.sidang.store'), [
            'judul_sidang' => 'Sidang Jemaat 2021', 'tanggal_sidang' => '2021-05-01', 'tingkat_sidang' => 'Jemaat', 'jenis_sidang' => 'Persidangan',
            'jemaat_id' => $this->jemaat->id, 'sudah_disahkan' => 1,
        ])->assertSessionHasErrors('catatan_pengesahan');
        $this->post(route('admin.tata-gereja.sidang.store'), [
            'judul_sidang' => 'Sidang Jemaat 2021', 'tanggal_sidang' => '2021-05-01', 'tingkat_sidang' => 'Jemaat', 'jenis_sidang' => 'Persidangan',
            'jemaat_id' => $this->jemaat->id, 'sudah_disahkan' => 1, 'catatan_pengesahan' => 'SK MPK No. 12/2021',
        ])->assertSessionHasNoErrors();
        $this->assertSame('Disahkan', RisalahSidang::where('judul_sidang', 'Sidang Jemaat 2021')->value('status_pengesahan'));

        $this->get(route('admin.tata-gereja.sidang.index'))->assertOk()->assertSee('Sidang &amp; Keputusan', false)->assertSee('Berlaku (Sidang Sinode)');
    }

    public function test_templat_rakersis_mengikuti_peserta_tata_gereja(): void
    {
        $tatib = file_get_contents(resource_path('views/admin/buku_sidang/templat/kep_tatib.blade.php'));
        $peserta = file_get_contents(resource_path('views/admin/buku_sidang/templat/kep_peserta.blade.php'));
        $this->assertStringNotContainsString('Badan Pemeriksa', $tatib.$peserta);
        $this->assertStringNotContainsString('Koordinator Pelayanan Kategorial', $tatib.$peserta);
        $this->assertStringNotContainsString("'Bendahara', 'Anggota'] as \$j", $peserta);
        $this->assertStringNotContainsString('suara terbanyak peserta yang hadir', $tatib);
        $this->assertStringContainsString('MAJELIS PEKERJA SINODE', $peserta);
        $this->assertStringContainsString('Peserta Luar Biasa', $peserta);
    }

    public function test_pengurus_inti_wadah_satu_per_jabatan_dan_masa_pelayanan(): void
    {
        $this->seed(JenisWadahKategorialSeeder::class);
        $wadah = JenisWadahKategorial::where('nama_wadah', 'PP')->first() ?? JenisWadahKategorial::whereNull('jenis_kelamin')->firstOrFail();
        $admin = $this->pengguna('Super Admin');
        $data = fn (array $x = []) => array_merge([
            'jenis_wadah_id' => $wadah->id, 'tingkat' => 'jemaat', 'jemaat_id' => $this->jemaat->id, 'klasis_id' => $this->jemaat->klasis_id,
            'jabatan' => 'Sekretaris', 'periode_mulai' => '2025-01-01', 'periode_selesai' => '2028-01-01', 'is_active' => 1,
        ], $x);

        $this->actingAs($admin)->post(route('admin.wadah.pengurus.store'), $data())->assertSessionHasNoErrors()->assertSessionMissing('warning');
        $this->post(route('admin.wadah.pengurus.store'), $data(['jabatan' => 'sekretaris']))->assertSessionHasErrors('jabatan');
        // Masa pengurus jemaat 3 tahun; 5 tahun memberi peringatan.
        $this->post(route('admin.wadah.pengurus.store'), $data(['jabatan' => 'Bendahara', 'periode_selesai' => '2030-01-01']))
            ->assertSessionHasNoErrors()->assertSessionHas('warning');
        $this->assertSame('Komisi Pelayanan (KOMPEL) Klasis', \App\Models\WadahKategorialPengurus::sebutan('klasis'));
    }

    public function test_surat_pindah_antar_jemaat_bukan_atestasi(): void
    {
        $a = new Atestasi(['jenis' => 'antar_jemaat']);
        $b = new Atestasi(['jenis' => 'keluar_gpi']);
        $this->assertSame('Surat Keterangan Pindah', $a->jenis_surat);
        $this->assertSame('Surat Atestasi', $b->jenis_surat);
        $this->assertStringContainsString('margin: 3cm 3cm 3cm 4cm', file_get_contents(resource_path('views/admin/atestasi/cetak.blade.php')));
    }

    public function test_bendahara_bukan_unsur_majelis_tetapi_tetap_terbaca(): void
    {
        $this->assertNotContains(['Bendahara', null], StrukturOrganisasi::SUSUNAN_BAKU['jemaat']);
        $this->assertContains(['Wakil Sekretaris', null], StrukturOrganisasi::SUSUNAN_BAKU['jemaat']);

        $anggota = AnggotaJemaat::where('jemaat_id', $this->jemaat->id)->firstOrFail();
        // Data lama: bendahara tercatat di bawah Majelis Jemaat tetap dipakai sebagai penanda tangan.
        $lama = StrukturOrganisasi::create(['lingkup' => 'jemaat', 'jemaat_id' => $this->jemaat->id, 'badan' => 'Majelis Jemaat', 'jabatan' => 'Bendahara', 'anggota_jemaat_id' => $anggota->id, 'aktif' => true, 'urutan' => 50]);
        $this->assertSame($anggota->nama_lengkap, Kop::pejabat('jemaat', 'Bendahara', null, $this->jemaat->id)?->nama);

        // Bagian Bendahara tersendiri diutamakan.
        $lain = AnggotaJemaat::where('jemaat_id', $this->jemaat->id)->where('id', '!=', $anggota->id)->firstOrFail();
        StrukturOrganisasi::create(['lingkup' => 'jemaat', 'jemaat_id' => $this->jemaat->id, 'badan' => 'Bendahara', 'jabatan' => 'Bendahara', 'anggota_jemaat_id' => $lain->id, 'aktif' => true, 'urutan' => 10]);
        Kop::lupakan();
        $this->assertSame($lain->nama_lengkap, Kop::pejabat('jemaat', 'Bendahara', null, $this->jemaat->id)?->nama);

        // Siapkan susunan baku membuat baris Bendahara di bagiannya sendiri.
        $lama->delete();
        StrukturOrganisasi::query()->delete();
        $admin = $this->pengguna('Super Admin');
        $this->actingAs($admin)->post(route('admin.struktur.siapkan', ['lingkup' => 'jemaat', 'jemaat_id' => $this->jemaat->id]))->assertSessionHas('success');
        $this->assertSame(['Bendahara'], StrukturOrganisasi::where('jabatan', 'Bendahara')->pluck('badan')->all());
    }

    public function test_pengajar_tidak_dibatasi_periode(): void
    {
        $anggota = AnggotaJemaat::where('status_keanggotaan', 'Aktif')->whereNotNull('tanggal_sidi')->firstOrFail();
        $admin = $this->pengguna('Super Admin');
        $this->actingAs($admin)->post(route('admin.tata-gereja.pejabat.store'), [
            'anggota_jemaat_id' => $anggota->id, 'jabatan' => 'Pengajar', 'status_aktif' => 'Aktif', 'periode_mulai' => 2020, 'periode_selesai' => 2030,
        ])->assertSessionHasNoErrors()->assertSessionMissing('warning');

        PejabatGerejawi::query()->delete();
        $this->post(route('admin.tata-gereja.pejabat.store'), [
            'anggota_jemaat_id' => $anggota->id, 'jabatan' => 'Penatua', 'status_aktif' => 'Aktif', 'periode_mulai' => 2020, 'periode_selesai' => 2030,
        ])->assertSessionHasNoErrors()->assertSessionHas('warning');
    }

    public function test_jemaat_tamu_lebih_enam_bulan_diingatkan(): void
    {
        $anggota = AnggotaJemaat::where('jemaat_id', $this->jemaat->id)->where('status_keanggotaan', 'Aktif')->firstOrFail();
        $anggota->forceFill(['kategori_keanggotaan' => 'Jemaat Tamu', 'keterangan_kategori' => 'Dari gereja lain', 'tanggal_masuk_jemaat' => now()->subMonths(7)->toDateString()])->save();

        $admin = $this->pengguna('Super Admin');
        $this->actingAs($admin)->get(route('admin.anggota-jemaat.index'))->assertOk()->assertSee('jemaat tamu sudah lebih dari 6 bulan');
        $this->get(route('admin.anggota-jemaat.index', ['tamu_lama' => 1]))->assertOk()->assertSee($anggota->nama_lengkap);
    }
}
