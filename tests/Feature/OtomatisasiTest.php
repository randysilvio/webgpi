<?php

namespace Tests\Feature;

use App\Models\AnggotaJemaat;
use App\Models\AsetGereja;
use App\Models\Atestasi;
use App\Models\DisiplinGereja;
use App\Models\Jemaat;
use App\Models\JenisWadahKategorial;
use App\Models\Klasis;
use App\Models\LaporanTriwulan;
use App\Models\MutasiPendeta;
use App\Models\PejabatGerejawi;
use App\Models\Pegawai;
use App\Models\SektorUnit;
use App\Models\StrukturOrganisasi;
use App\Models\SuratKeluar;
use App\Models\User;
use App\Models\WadahKategorialPengurus;
use App\Support\JabatanOtomatis;
use App\Support\Kop;
use App\Support\Pengingat;
use App\Support\Wilayah;
use Database\Seeders\DataContohSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Penyesuaian yang dikerjakan sistem; nomor induk, akta, dan surat tetap diisi petugas. */
class OtomatisasiTest extends TestCase
{
    use RefreshDatabase;

    private Jemaat $jemaat;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(DataContohSeeder::class);
        Kop::lupakan();
        StrukturOrganisasi::lupakan();
        SektorUnit::lupakan();
        LaporanTriwulan::lupakan();
        Wilayah::reset();
        JabatanOtomatis::ambilCatatan();
        $this->jemaat = Jemaat::firstOrFail();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function pengguna(string $peran, ?Jemaat $jemaat = null): User
    {
        $u = User::create(['name' => $peran, 'email' => Str::random(8).'@contoh.test', 'password' => bcrypt('rahasia123'),
            'jemaat_id' => $jemaat?->id, 'klasis_id' => $jemaat?->klasis_id]);
        $u->assignRole($peran);
        Wilayah::reset();

        return $u;
    }

    private function warga(string $nama, array $isi = []): AnggotaJemaat
    {
        return AnggotaJemaat::create($isi + ['nama_lengkap' => $nama, 'jemaat_id' => $this->jemaat->id, 'status_keanggotaan' => 'Aktif', 'kategori_keanggotaan' => 'Anggota']);
    }

    /** Warga dengan semua jenis jabatan. */
    private function beriJabatan(AnggotaJemaat $a): array
    {
        $wadah = JenisWadahKategorial::first() ?? JenisWadahKategorial::create(['nama_wadah' => 'PW Uji', 'rentang_usia_min' => 17, 'rentang_usia_max' => 60]);

        return [
            PejabatGerejawi::create(['anggota_jemaat_id' => $a->id, 'jabatan' => 'Penatua', 'periode_mulai' => 2025, 'periode_selesai' => 2030, 'status_aktif' => 'Aktif']),
            WadahKategorialPengurus::create(['jenis_wadah_id' => $wadah->id, 'tingkat' => 'jemaat', 'klasis_id' => $this->jemaat->klasis_id, 'jemaat_id' => $this->jemaat->id,
                'anggota_jemaat_id' => $a->id, 'jabatan' => 'Ketua', 'periode_mulai' => '2025-01-01', 'periode_selesai' => '2028-01-01', 'is_active' => true]),
            SektorUnit::create(['jemaat_id' => $this->jemaat->id, 'jenis' => 'sektor', 'nama' => 'Sektor '.Str::random(4), 'koordinator_id' => $a->id]),
            StrukturOrganisasi::create(['lingkup' => 'jemaat', 'klasis_id' => $this->jemaat->klasis_id, 'jemaat_id' => $this->jemaat->id, 'badan' => 'Majelis Jemaat',
                'jabatan' => 'Anggota', 'anggota_jemaat_id' => $a->id, 'aktif' => true, 'urutan' => 90]),
        ];
    }

    public function test_warga_meninggal_menghentikan_jabatan_dan_status_pasangan(): void
    {
        $kk = ['nomor_kk' => '9203011111110777', 'status_pernikahan' => 'Menikah'];
        $suami = $this->warga('Suami Uji', $kk + ['status_dalam_keluarga' => 'Kepala Keluarga', 'jenis_kelamin' => 'Laki-laki']);
        $istri = $this->warga('Istri Uji', $kk + ['status_dalam_keluarga' => 'Istri', 'jenis_kelamin' => 'Perempuan']);
        [$pejabat, $pengurus, $sektor, $struktur] = $this->beriJabatan($suami);

        // Merantau/Tidak Aktif belum mengakhiri jabatan.
        $suami->update(['status_keanggotaan' => 'Tidak Aktif']);
        $this->assertSame('Aktif', $pejabat->fresh()->status_aktif);

        $this->actingAs($this->pengguna('Admin Jemaat', $this->jemaat))->put(route('admin.anggota-jemaat.update', $suami), [
            'nama_lengkap' => 'Suami Uji', 'jemaat_id' => $this->jemaat->id, 'status_keanggotaan' => 'Meninggal', 'tanggal_meninggal' => now()->toDateString(),
            'nomor_kk' => $kk['nomor_kk'], 'status_dalam_keluarga' => 'Kepala Keluarga', 'status_pernikahan' => 'Menikah', 'jenis_kelamin' => 'Laki-laki',
        ])->assertSessionHasNoErrors()->assertSessionHas('warning', fn ($p) => str_contains($p, 'Penatua') && str_contains($p, 'bagan struktur') && str_contains($p, 'Istri Uji'));

        $this->assertSame('Non-Aktif', $pejabat->fresh()->status_aktif);
        $this->assertFalse($pengurus->fresh()->is_active);
        $this->assertNull($sektor->fresh()->koordinator_id);
        $this->assertTrue($struktur->fresh()->aktif, 'Bagan struktur tetap diubah manual');
        $this->assertSame('Cerai Mati', $istri->fresh()->status_pernikahan);
    }

    public function test_pasangan_yang_tidak_pasti_tidak_diubah(): void
    {
        $kk = ['nomor_kk' => '9203011111110778', 'status_pernikahan' => 'Menikah'];
        $ayah = $this->warga('Ayah', $kk + ['status_dalam_keluarga' => 'Kepala Keluarga', 'jenis_kelamin' => 'Laki-laki']);
        $ibu = $this->warga('Ibu', $kk + ['status_dalam_keluarga' => 'Istri', 'jenis_kelamin' => 'Perempuan']);
        $menantu = $this->warga('Menantu', $kk + ['status_dalam_keluarga' => 'Famili Lain', 'jenis_kelamin' => 'Perempuan']);

        $menantu->update(['status_keanggotaan' => 'Meninggal']);
        $this->assertSame(['Menikah', 'Menikah'], [$ayah->fresh()->status_pernikahan, $ibu->fresh()->status_pernikahan]);
        $ibu->update(['status_keanggotaan' => 'Pindah']);
        $this->assertSame('Menikah', $ayah->fresh()->status_pernikahan, 'Pindah bukan cerai');
    }

    public function test_atestasi_membawa_keluarga_tanpa_kk_dan_mengosongkan_sektor(): void
    {
        $tujuan = Jemaat::whereKeyNot($this->jemaat->id)->firstOrFail();
        $rumah = ['kode_keluarga_internal' => 'KK-UJI-1', 'sektor_pelayanan' => 'Sektor 1', 'unit_pelayanan' => 'Unit 1'];
        $ayah = $this->warga('Ayah Pindah', $rumah + ['status_dalam_keluarga' => 'Kepala Keluarga']);
        $anak = $this->warga('Anak Pindah', $rumah + ['status_dalam_keluarga' => 'Anak']);
        [$pejabat] = $this->beriJabatan($ayah);

        $this->actingAs($this->pengguna('Admin Jemaat', $this->jemaat));
        $this->get(route('admin.atestasi.create', ['anggota' => $ayah->id]))->assertOk()->assertSee('Anak Pindah')->assertSee('No. KK belum ada');
        $this->post(route('admin.atestasi.store'), ['anggota_id' => $ayah->id, 'keluarga' => [$anak->id], 'jenis' => 'antar_jemaat',
            'jemaat_tujuan_id' => $tujuan->id, 'tanggal_surat' => now()->toDateString()])->assertSessionHasNoErrors();
        $this->assertSame('Aktif', $pejabat->fresh()->status_aktif, 'Belum pindah sebelum diterima');

        $this->actingAs($this->pengguna('Admin Jemaat', $tujuan))->post(route('admin.atestasi.terima', Atestasi::latest('id')->firstOrFail()))->assertSessionHas('success');
        foreach ([$ayah, $anak] as $a) {
            $this->assertSame([$tujuan->id, null, null, 'KK-UJI-1'], array_values($a->fresh()->only(['jemaat_id', 'sektor_pelayanan', 'unit_pelayanan', 'kode_keluarga_internal'])));
        }
        $this->assertSame('Non-Aktif', $pejabat->fresh()->status_aktif);
    }

    public function test_kode_aset_berurutan_per_kantor(): void
    {
        $lain = Jemaat::whereKeyNot($this->jemaat->id)->firstOrFail();
        $this->jemaat->update(['kode_jemaat' => 'FFK-01']);
        $lain->update(['kode_jemaat' => 'FFK-011']);
        $simpan = function (User $u, array $isi = []) {
            $this->actingAs($u)->post(route('admin.perbendaharaan.aset.store'), $isi + ['nama_aset' => 'Kursi', 'kategori' => 'Meubelair', 'kondisi' => 'Baik'])->assertSessionHasNoErrors();

            return AsetGereja::latest('id')->firstOrFail();
        };
        $saya = $this->pengguna('Admin Jemaat', $this->jemaat);
        $this->assertSame('AST-FFK-01-0001', $simpan($saya)->kode_aset);
        $kedua = $simpan($saya);
        $this->assertSame('AST-FFK-01-0002', $kedua->kode_aset);
        $kedua->delete();
        $this->assertSame('AST-FFK-01-0003', $simpan($saya)->kode_aset, 'Nomor aset terhapus tidak dipakai ulang');
        $this->assertSame('LABEL-LAMA', $simpan($saya, ['kode_aset' => 'LABEL-LAMA'])->kode_aset);
        $this->assertSame('AST-FFK-011-0001', $simpan($this->pengguna('Admin Jemaat', $lain))->kode_aset);
        $this->assertSame('AST-SINODE-0001', $simpan($this->pengguna('Super Admin'))->kode_aset);
    }

    public function test_draf_triwulan_muncul_sendiri_dan_angkanya_terbaru(): void
    {
        Carbon::setTestNow('2027-04-05 09:00:00');
        $this->actingAs($this->pengguna('Admin Jemaat', $this->jemaat));
        $this->get(route('admin.triwulan.index'))->assertOk()->assertSee('Lengkapi');
        $this->get(route('admin.triwulan.index'))->assertOk();
        $l = LaporanTriwulan::where('jemaat_id', $this->jemaat->id)->where('tahun', 2027)->where('triwulan', 1)->get();
        $this->assertCount(1, $l);
        $this->assertSame('Draft', $l[0]->status);

        $this->warga('Warga Baru');
        $this->get(route('admin.triwulan.show', $l[0]))->assertOk()->assertViewHas('l', fn ($x) => $x->statistik['jiwa'] === $l[0]->statistik['jiwa'] + 1);

        // Kantor sinode hanya menerima laporan, tidak dibuatkan draf.
        $jumlah = LaporanTriwulan::count();
        $this->actingAs($this->pengguna('Super Admin'))->get(route('admin.triwulan.index'))->assertOk();
        $this->assertSame($jumlah, LaporanTriwulan::count());
    }

    public function test_mutasi_pendeta_mengosongkan_sektor_keluarga_dan_pembatalan_memulihkannya(): void
    {
        $tujuan = Jemaat::whereKeyNot($this->jemaat->id)->firstOrFail();
        $pendeta = Pegawai::create(['nipg' => 'UJI-MUT', 'nama_lengkap' => 'Pdt Uji', 'jenis_pegawai' => 'Pendeta', 'status_kepegawaian' => 'Organik', 'status_aktif' => 'Aktif',
            'tanggal_lahir' => now()->subYears(40)->toDateString(), 'tmt_pegawai' => now()->subYears(3)->toDateString(), 'klasis_id' => $this->jemaat->klasis_id, 'jemaat_id' => $this->jemaat->id]);
        $isi = ['kategori_keanggotaan' => 'Keluarga Pendeta', 'pegawai_id' => $pendeta->id, 'sektor_pelayanan' => 'Sektor 1', 'unit_pelayanan' => 'Unit 2', 'tanggal_masuk_jemaat' => '2024-02-01'];
        $istri = $this->warga('Istri Pendeta', $isi);
        // Anak yang sudah lebih dulu tercatat di jemaat tujuan tidak diubah.
        $anak = $this->warga('Anak Pendeta', ['jemaat_id' => $tujuan->id, 'sektor_pelayanan' => 'Sektor 9'] + $isi);

        $this->actingAs($this->pengguna('Super Admin'))->post(route('admin.mutasi.store', $pendeta), ['nomor_sk' => 'SK-MUT-1', 'jenis_mutasi' => 'Reguler',
            'tanggal_sk' => now()->toDateString(), 'tujuan_klasis_id' => $tujuan->klasis_id, 'tujuan_jemaat_id' => $tujuan->id])->assertSessionHasNoErrors()->assertSessionHas('success');
        $baca = fn ($a) => array_values($a->fresh()->only(['jemaat_id', 'sektor_pelayanan', 'unit_pelayanan']));
        $this->assertSame([$tujuan->id, null, null], $baca($istri));
        $this->assertSame([$tujuan->id, 'Sektor 9', 'Unit 2'], $baca($anak));

        $this->delete(route('admin.mutasi.destroy', MutasiPendeta::where('nomor_sk', 'SK-MUT-1')->firstOrFail()))->assertSessionHas('success');
        $this->assertSame([$this->jemaat->id, 'Sektor 1', 'Unit 2'], $baca($istri));
        $this->assertSame('2024-02-01', Carbon::parse($istri->fresh()->tanggal_masuk_jemaat)->toDateString());
    }

    public function test_pindah_jemaat_lewat_formulir_tidak_membawa_sektor_lama(): void
    {
        $tujuan = Jemaat::whereKeyNot($this->jemaat->id)->firstOrFail();
        $this->actingAs($this->pengguna('Super Admin'));
        $simpan = fn ($a, $jemaat, $sektor) => $this->put(route('admin.anggota-jemaat.update', $a), ['nama_lengkap' => $a->nama_lengkap, 'jemaat_id' => $jemaat->id,
            'status_keanggotaan' => 'Aktif', 'sektor_pelayanan' => $sektor, 'unit_pelayanan' => 'Unit 1'])->assertSessionHasNoErrors()->assertSessionHas('success');
        $a = $this->warga('Warga Satu', ['sektor_pelayanan' => 'Sektor 1', 'unit_pelayanan' => 'Unit 1']);
        $simpan($a, $this->jemaat, 'Sektor 1');
        $this->assertSame('Sektor 1', $a->fresh()->sektor_pelayanan);
        $simpan($a, $tujuan, 'Sektor 1');
        $this->assertSame([null, null], [$a->fresh()->sektor_pelayanan, $a->fresh()->unit_pelayanan]);

        $b = $this->warga('Warga Dua', ['sektor_pelayanan' => 'Sektor 1', 'unit_pelayanan' => 'Unit 1']);
        $simpan($b, $tujuan, 'Sektor 3');
        $this->assertSame(['Sektor 3', null], [$b->fresh()->sektor_pelayanan, $b->fresh()->unit_pelayanan]);
    }

    /** Laporan lama tanpa klasis, atau jemaat yang dipindah klasis, tidak melahirkan draf kedua. */
    public function test_draf_triwulan_tidak_ganda_bila_klasis_berbeda(): void
    {
        Carbon::setTestNow('2027-04-05 09:00:00');
        $klasis = $this->jemaat->klasis_id;
        $l = LaporanTriwulan::create(['lingkup' => 'jemaat', 'klasis_id' => null, 'jemaat_id' => $this->jemaat->id, 'tahun' => 2027, 'triwulan' => 1,
            'statistik' => ['jiwa' => 1], 'kegiatan' => 'Ibadah dan perkunjungan warga', 'status' => 'Dikirim', 'dikirim_pada' => now()]);

        $this->actingAs($this->pengguna('Admin Jemaat', $this->jemaat))->get(route('admin.triwulan.index'))->assertOk()
            ->assertViewHas('wajib', fn ($w) => $w->is($l))->assertViewHas('saya', fn ($s) => $s->contains($l));
        $this->assertSame(1, LaporanTriwulan::where('jemaat_id', $this->jemaat->id)->count());
        $this->assertNotContains('triwulan', Pengingat::ringkasan()->pluck('kode'));

        $mpk = $this->pengguna('Admin Klasis');
        $mpk->update(['klasis_id' => $klasis]);
        Wilayah::reset();
        $this->actingAs($mpk->fresh())->get(route('admin.triwulan.index'))->assertOk()
            ->assertViewHas('masuk', fn ($m) => $m->contains(fn ($r) => $r->laporan?->is($l)));
        $this->post(route('admin.triwulan.periksa', $l), ['keputusan' => 'terima'])->assertSessionHas('success');
        $this->assertSame('Diterima', $l->fresh()->status);
    }

    public function test_pengingat_tamu_lama_dan_masa_jabatan(): void
    {
        $tamu = $this->warga('Tamu Lama', ['kategori_keanggotaan' => 'Jemaat Tamu', 'keterangan_kategori' => 'Gereja lain', 'tanggal_masuk_jemaat' => now()->subMonths(8)->toDateString()]);
        $habis = $this->warga('Penatua Habis');
        $masih = $this->warga('Penatua Masih');
        foreach ([[$habis, now()->year], [$masih, now()->year + 2]] as [$a, $selesai]) {
            PejabatGerejawi::create(['anggota_jemaat_id' => $a->id, 'jabatan' => 'Penatua', 'periode_mulai' => $selesai - 5, 'periode_selesai' => $selesai, 'status_aktif' => 'Aktif']);
        }
        StrukturOrganisasi::create(['lingkup' => 'jemaat', 'klasis_id' => $this->jemaat->klasis_id, 'jemaat_id' => $this->jemaat->id, 'badan' => 'Majelis Jemaat',
            'jabatan' => 'Anggota', 'anggota_jemaat_id' => $habis->id, 'aktif' => true, 'urutan' => 90, 'periode_mulai' => now()->year - 5, 'periode_selesai' => now()->year - 1]);

        $this->actingAs($this->pengguna('Admin Jemaat', $this->jemaat));
        $kode = Pengingat::ringkasan()->pluck('kode');
        foreach (['tamu_lama', 'masa_pejabat', 'masa_struktur'] as $k) {
            $this->assertContains($k, $kode);
        }
        $this->get(route('admin.anggota-jemaat.index', ['perlu' => 'tamu_lama']))->assertOk()->assertSee('Tamu Lama')->assertDontSee('Penatua Habis');
        $this->get(route('admin.tata-gereja.pejabat.index', ['habis' => 1]))->assertOk()->assertSee('Penatua Habis')->assertDontSee('Penatua Masih');
        $this->get(route('admin.dashboard'))->assertOk()->assertSee('Masa jabatan Penatua/Diaken');
        $this->assertSame('Aktif', PejabatGerejawi::where('anggota_jemaat_id', $habis->id)->value('status_aktif'), 'Hanya mengingatkan');
    }

    private function disiplin(AnggotaJemaat $a, array $bentuk, string $status): DisiplinGereja
    {
        return DisiplinGereja::create(['subjek' => 'anggota', 'anggota_jemaat_id' => $a->id, 'jemaat_id' => $a->jemaat_id, 'klasis_id' => $this->jemaat->klasis_id, 'nama' => $a->nama_lengkap,
            'pelanggaran' => 'moral', 'bentuk' => $bentuk, 'didengar_pada' => now()->subDays(9), 'tanggal_keputusan' => now()->subDays(8), 'mulai' => now()->subDays(8),
            'selesai' => now()->addMonths(6), 'status' => $status, 'pertimbangan' => 'Pertimbangan uji']);
    }

    public function test_jemaat_pindah_klasis_membawa_data_berjalan_dan_meninggalkan_arsip(): void
    {
        $lama = $this->jemaat->klasis_id;
        $baru = Klasis::create(['nama_klasis' => 'Klasis Baru Uji']);
        $akun = $this->pengguna('Admin Jemaat', $this->jemaat);
        $mpk = $this->pengguna('Admin Klasis', $this->jemaat);
        $a = $this->warga('Pengurus Uji');
        [, $pengurus] = $this->beriJabatan($a);
        $bekas = $pengurus->replicate()->fill(['is_active' => false]);
        $bekas->save();
        $aset = AsetGereja::create(['nama_aset' => 'Kursi', 'kode_aset' => 'K-1', 'kategori' => 'Meubelair', 'kondisi' => 'Baik', 'klasis_id' => $lama, 'jemaat_id' => $this->jemaat->id]);
        $surat = SuratKeluar::create(['no_surat' => '1/UJI', 'tanggal_surat' => now(), 'tujuan_surat' => 'x', 'perihal' => 'x', 'klasis_id' => $lama, 'jemaat_id' => $this->jemaat->id]);
        $jalan = $this->disiplin($a, ['a'], 'menunggu_mpk');
        $selesai = $this->disiplin($a, ['a'], 'dipulihkan');

        $this->actingAs($this->pengguna('Super Admin'))->put(route('admin.jemaat.update', $this->jemaat), ['nama_jemaat' => $this->jemaat->nama_jemaat, 'klasis_id' => $baru->id,
            'status_jemaat' => 'Mandiri', 'jenis_jemaat' => 'Umum'])->assertSessionHasNoErrors()->assertSessionHas('success', fn ($p) => str_contains($p, 'Ikut ke klasis baru') && str_contains($p, '1 pengurus wadah'));
        foreach (['akun' => $akun, 'pengurus' => $pengurus, 'aset' => $aset, 'disiplin berjalan' => $jalan] as $nama => $m) {
            $this->assertSame($baru->id, (int) $m->fresh()->klasis_id, $nama);
        }
        foreach (['akun klasis' => $mpk, 'bekas pengurus' => $bekas, 'surat' => $surat, 'disiplin selesai' => $selesai] as $nama => $m) {
            $this->assertSame((int) $lama, (int) $m->fresh()->klasis_id, $nama);
        }
    }

    public function test_disiplin_bebas_jabatan_dikukuhkan_menghentikan_jabatan(): void
    {
        $a = $this->warga('Penatua Disiplin');
        [$pejabat, $pengurus, $sektor, $struktur] = $this->beriJabatan($a);
        $this->actingAs($this->pengguna('Super Admin'));

        $ringan = $this->disiplin($a, ['a'], 'menunggu_mps');
        $this->post(route('admin.disiplin.putuskan', $ringan), ['keputusan' => 'terima'])->assertSessionHas('success');
        $this->assertSame('Aktif', $pejabat->fresh()->status_aktif, 'Hanya huruf d yang menghentikan jabatan');

        $d = $this->disiplin($a, ['a', 'd'], 'menunggu_mpk');
        $this->post(route('admin.disiplin.putuskan', $d), ['keputusan' => 'terima']);
        $this->assertSame('Aktif', $pejabat->fresh()->status_aktif, 'Belum dikukuhkan MPS');
        $this->post(route('admin.disiplin.putuskan', $d), ['keputusan' => 'terima'])
            ->assertSessionHas('success', fn ($p) => str_contains($p, 'Penatua'))->assertSessionHas('warning', fn ($p) => str_contains($p, 'bagan struktur'));
        $this->assertSame('Non-Aktif', $pejabat->fresh()->status_aktif);
        $this->assertFalse($pengurus->fresh()->is_active);
        $this->assertNull($sektor->fresh()->koordinator_id);
        $this->assertTrue($struktur->fresh()->aktif);
        $this->assertStringContainsString('Jabatan dihentikan', json_encode($d->fresh()->riwayat));
    }

    public function test_pegawai_purnabakti_diingatkan_bila_masih_di_bagan(): void
    {
        $p = Pegawai::create(['nipg' => 'UJI-EM', 'nama_lengkap' => 'Pdt Emeritus', 'jenis_pegawai' => 'Pendeta', 'status_kepegawaian' => 'Organik', 'status_aktif' => 'Aktif',
            'tanggal_lahir' => now()->subYears(61)->toDateString(), 'tmt_pegawai' => now()->subYears(30)->toDateString(), 'klasis_id' => $this->jemaat->klasis_id, 'jemaat_id' => $this->jemaat->id]);
        $s = StrukturOrganisasi::create(['lingkup' => 'jemaat', 'klasis_id' => $this->jemaat->klasis_id, 'jemaat_id' => $this->jemaat->id, 'badan' => 'Majelis Jemaat',
            'jabatan' => 'Ketua', 'pegawai_id' => $p->id, 'aktif' => true, 'urutan' => 1]);
        $this->actingAs($this->pengguna('Super Admin'))->post(route('admin.mutasi.store', $p), ['nomor_sk' => 'SK-EM', 'jenis_mutasi' => 'Emeritus', 'tanggal_sk' => now()->toDateString()])
            ->assertSessionHas('warning', fn ($t) => str_contains($t, 'Pdt Emeritus masih ada di bagan struktur'));
        $this->assertTrue($s->fresh()->aktif);
        $this->assertSame($p->id, (int) $s->fresh()->pegawai_id);
    }

    public function test_atestasi_tercatat_di_surat_keluar_dan_memperingatkan_disiplin_tanpa_membuka_rahasia(): void
    {
        $tujuan = Jemaat::whereKeyNot($this->jemaat->id)->firstOrFail();
        $a = $this->warga('Warga Rahasia');
        $this->disiplin($a, ['a'], 'dikukuhkan');
        $arah = 'mengenai penggembalaan anggota dalam surat ini';

        // Admin jemaat tidak berwenang atas perkara disiplin: diarahkan tanpa rincian.
        $this->actingAs($this->pengguna('Admin Jemaat', $this->jemaat));
        $this->get(route('admin.atestasi.create', ['anggota' => $a->id]))->assertOk()->assertSee($arah)->assertDontSee('dalam penggembalaan disiplin sampai');
        $this->get(route('admin.atestasi.create', ['anggota' => $this->warga('Warga Biasa')->id]))->assertOk()->assertDontSee($arah);
        $this->post(route('admin.atestasi.store'), ['anggota_id' => $a->id, 'jenis' => 'antar_jemaat', 'jemaat_tujuan_id' => $tujuan->id, 'tanggal_surat' => now()->toDateString()])->assertSessionHasNoErrors();
        $at = Atestasi::latest('id')->firstOrFail();
        $arsip = SuratKeluar::where('no_surat', $at->nomor_surat)->get();
        $this->assertCount(1, $arsip);
        $this->assertSame($this->jemaat->id, (int) $arsip[0]->jemaat_id);
        $this->assertStringContainsString('Warga Rahasia', $arsip[0]->perihal);
        $this->assertStringNotContainsString('isiplin', $arsip[0]->perihal.$arsip[0]->ringkasan);

        // Lama tidak dijawab: diingatkan ke jemaat asal, bukan jemaat tujuan.
        $this->assertNotContains('atestasi_lama', Pengingat::ringkasan()->pluck('kode'));
        Atestasi::whereKey($at->id)->update(['created_at' => now()->subDays(31)]);
        $this->assertContains('atestasi_lama', Pengingat::ringkasan()->pluck('kode'));
        $this->actingAs($this->pengguna('Admin Jemaat', $tujuan))->get(route('admin.atestasi.show', $at))->assertOk()->assertSee($arah);
        $this->assertNotContains('atestasi_lama', Pengingat::ringkasan()->pluck('kode'));
        $this->actingAs($this->pengguna('Super Admin'))->get(route('admin.atestasi.show', $at))->assertOk()->assertSee('dalam penggembalaan disiplin sampai');

        $this->post(route('admin.atestasi.batal', $at));
        $this->assertStringContainsString('Dibatalkan jemaat asal', $arsip[0]->fresh()->ringkasan);
    }
}
