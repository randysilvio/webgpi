<?php

namespace Tests\Feature;

use App\Models\Jemaat;
use App\Models\Klasis;
use App\Models\MutasiPendeta;
use App\Models\Pegawai;
use App\Models\StrukturOrganisasi;
use App\Models\User;
use App\Support\Kop;
use App\Support\Pemeriksaan;
use App\Support\Sirkulasi;
use App\Support\Wilayah;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Tempat tugas, tempat beribadah, dan Ketua Majelis Jemaat saat pendeta dimutasi. */
class PenempatanTest extends TestCase
{
    use RefreshDatabase;

    private Jemaat $asal;

    private Jemaat $tujuan;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        Kop::lupakan();
        $klasis = Klasis::create(['nama_klasis' => 'KLASIS FAKFAK']);
        $this->asal = Jemaat::create(['nama_jemaat' => 'JEMAAT EDEN WERI', 'klasis_id' => $klasis->id]);
        $this->tujuan = Jemaat::create(['nama_jemaat' => 'JEMAAT BETHEL', 'klasis_id' => $klasis->id]);
        $u = User::create(['name' => 'Admin', 'email' => 'admin@contoh.test', 'password' => bcrypt('rahasia123')]);
        $u->assignRole('Super Admin');
        Wilayah::reset();
        $this->actingAs($u);
    }

    private function pendeta(string $nama, ?Jemaat $tugas = null, array $isi = []): Pegawai
    {
        return Pegawai::create($isi + ['nipg' => uniqid(), 'nama_lengkap' => $nama, 'jenis_pegawai' => 'Pendeta', 'status_kepegawaian' => 'Organik', 'status_aktif' => 'Aktif', 'jenis_kelamin' => 'L',
            'tanggal_lahir' => now()->subYears(40)->toDateString(), 'tmt_pegawai' => now()->subYears(3)->toDateString(),
            'klasis_id' => $this->asal->klasis_id, 'jemaat_id' => $tugas?->id, 'jemaat_ibadah_id' => $tugas?->id]);
    }

    private function kmj(Jemaat $j, ?Pegawai $p): StrukturOrganisasi
    {
        return StrukturOrganisasi::create(['lingkup' => 'jemaat', 'klasis_id' => $j->klasis_id, 'jemaat_id' => $j->id, 'badan' => 'Majelis Jemaat', 'jabatan' => 'Ketua',
            'pegawai_id' => $p?->id, 'urutan' => 10, 'aktif' => true, 'periode_mulai' => 2022, 'periode_selesai' => 2027]);
    }

    private function mutasi(Pegawai $p, ?Jemaat $ke, array $isi = [])
    {
        return $this->post(route('admin.mutasi.store', $p), $isi + ['nomor_sk' => 'SK-'.uniqid(), 'jenis_mutasi' => 'Reguler', 'tanggal_sk' => now()->toDateString(),
            'tujuan_klasis_id' => $ke?->klasis_id, 'tujuan_jemaat_id' => $ke?->id]);
    }

    private function namaKmj(Jemaat $j): ?string
    {
        Kop::lupakan();

        return Kop::pejabat('jemaat', 'Ketua', null, $j->id)?->nama;
    }

    private function formulirPegawai(Pegawai $p, array $isi = [])
    {
        return $this->put(route('admin.kepegawaian.pegawai.update', $p), $isi + ['nama_lengkap' => $p->nama_lengkap, 'nipg' => $p->nipg, 'jenis_pegawai' => 'Pendeta', 'status_kepegawaian' => 'Organik',
            'status_aktif' => 'Aktif', 'tanggal_lahir' => '1980-05-01', 'jenis_kelamin' => 'L', 'tanggal_tahbisan' => '2008-01-01', 'tempat_tahbisan' => 'Fakfak']);
    }

    public function test_mutasi_mengakhiri_kmj_lama_menetapkan_yang_baru_dan_dapat_dibatalkan(): void
    {
        $p = $this->pendeta('Abner', $this->asal);
        $lama = $this->kmj($this->asal, $p);
        $this->kmj($this->tujuan, null);
        $this->get(route('admin.kepegawaian.pegawai.mutasi.create', $p))->assertOk()->assertSee('Ketua Majelis Jemaat JEMAAT EDEN WERI')->assertSee('Tetapkan juga sebagai Ketua Majelis Jemaat');

        $this->mutasi($p, $this->tujuan, ['akhiri_jabatan' => 1, 'jadikan_kmj' => 1])->assertSessionHasNoErrors()->assertSessionHas('success')->assertSessionMissing('error');
        $this->assertSame([$this->tujuan->id, $this->tujuan->id], array_values($p->fresh()->only(['jemaat_id', 'jemaat_ibadah_id'])));
        $this->assertFalse($lama->fresh()->aktif);
        $this->assertNull($this->namaKmj($this->asal));
        $this->assertSame('Abner', $this->namaKmj($this->tujuan));
        $this->assertSame(1, StrukturOrganisasi::where('jemaat_id', $this->asal->id)->where('aktif', true)->count(), 'Jabatan lama tampil kosong di bagan.');
        $this->get(route('admin.kepegawaian.pegawai.show', $p))->assertOk()->assertSee('Ketua Majelis Jemaat JEMAAT BETHEL (2022');

        $sk = MutasiPendeta::firstOrFail();
        $this->get(route('admin.mutasi.show', $sk))->assertOk()->assertSee('diakhiri');
        $this->delete(route('admin.mutasi.destroy', $sk))->assertSessionHas('success')->assertSessionMissing('error');
        $this->assertSame([$this->asal->id, $this->asal->id], array_values($p->fresh()->only(['jemaat_id', 'jemaat_ibadah_id'])));
        $this->assertSame('Abner', $this->namaKmj($this->asal));
        $this->assertNull($this->namaKmj($this->tujuan));
        $this->assertSame(1, StrukturOrganisasi::where('jemaat_id', $this->asal->id)->count());
    }

    public function test_tanpa_pilihan_petugas_bagan_tidak_berubah_tetapi_diingatkan(): void
    {
        $p = $this->pendeta('Abner', $this->asal);
        $this->kmj($this->asal, $p);
        $this->mutasi($p, $this->tujuan, ['tempat_ibadah' => 'tetap'])
            ->assertSessionHas('warning', fn ($t) => str_contains($t, 'Abner masih ada di bagan struktur sebagai Ketua Majelis Jemaat'));
        $this->assertSame('Abner', $this->namaKmj($this->asal));
        $this->assertNull($this->namaKmj($this->tujuan));
        $this->assertSame($this->asal->id, $p->fresh()->jemaat_ibadah_id);

        $hasil = json_encode((new Pemeriksaan)->jalankan('struktur'), JSON_UNESCAPED_UNICODE);
        $this->assertStringContainsString('Abner (JEMAAT EDEN WERI)', $hasil);
    }

    public function test_kmj_yang_masih_dijabat_orang_lain_tidak_ditimpa(): void
    {
        $this->kmj($this->tujuan, $this->pendeta('Bertus', $this->tujuan));
        $p = $this->pendeta('Abner', $this->asal);
        $this->mutasi($p, $this->tujuan, ['jadikan_kmj' => 1])->assertSessionHasErrors('jadikan_kmj');
        $this->assertSame($this->asal->id, $p->fresh()->jemaat_id);
        $this->assertSame(0, MutasiPendeta::count());
        $this->assertSame('Bertus', $this->namaKmj($this->tujuan));
    }

    public function test_sk_bertanggal_nanti_menunggu_lalu_berlaku_dan_dua_kmj_bertukar(): void
    {
        $a = $this->pendeta('Abner', $this->asal);
        $b = $this->pendeta('Bertus', $this->tujuan);
        $this->kmj($this->asal, $a);
        $this->kmj($this->tujuan, $b);
        $nanti = ['tanggal_efektif' => now()->addDays(10)->toDateString(), 'akhiri_jabatan' => 1, 'jadikan_kmj' => 1];
        $this->mutasi($a, $this->tujuan, $nanti)->assertSessionHasNoErrors()->assertSessionHas('success', fn ($t) => str_contains($t, 'mulai berlaku'));
        $this->mutasi($b, $this->asal, $nanti)->assertSessionHasNoErrors();

        $this->get(route('admin.dashboard'))->assertOk();
        $this->assertSame($this->asal->id, $a->fresh()->jemaat_id);
        $this->assertSame('Abner', $this->namaKmj($this->asal));
        $this->assertSame(3 * 12, Sirkulasi::analisa($a->fresh())->bulan, 'SK yang menunggu belum memulai masa tugas baru.');
        $this->get(route('admin.kepegawaian.pegawai.show', $a))->assertOk()->assertSee('menunggu berlaku');
        $this->get(route('admin.mutasi.index'))->assertOk()->assertSee('Menunggu berlaku');
        // Selama menunggu tidak ada SK kedua.
        $this->mutasi($a, $this->tujuan)->assertSessionHas('error');
        $this->assertSame(2, MutasiPendeta::count());

        $this->travel(10)->days();
        $this->get(route('admin.dashboard'))->assertOk();
        $this->assertSame([$this->tujuan->id, $this->asal->id], [$a->fresh()->jemaat_id, $b->fresh()->jemaat_id]);
        $this->assertSame(['Bertus', 'Abner'], [$this->namaKmj($this->asal), $this->namaKmj($this->tujuan)]);
        $this->assertSame(0, MutasiPendeta::where('menunggu', true)->count());
    }

    public function test_sk_menunggu_dapat_dibatalkan_dan_tidak_berlaku_bila_pegawai_meninggal(): void
    {
        $p = $this->pendeta('Abner', $this->asal);
        $nanti = ['tanggal_efektif' => now()->addDays(5)->toDateString()];
        $this->mutasi($p, $this->tujuan, $nanti)->assertSessionHasNoErrors();
        $this->delete(route('admin.mutasi.destroy', MutasiPendeta::firstOrFail()))->assertSessionHas('success');
        $this->assertSame([0, $this->asal->id], [MutasiPendeta::count(), $p->fresh()->jemaat_id]);

        $this->mutasi($p, $this->tujuan, $nanti)->assertSessionHasNoErrors();
        $p->fresh()->update(['status_aktif' => 'Meninggal']);
        $this->travel(5)->days();
        $this->get(route('admin.mutasi.index'))->assertOk()->assertSee('Perlu diperiksa');
        $this->assertSame([$this->asal->id, 'Meninggal'], array_values($p->fresh()->only(['jemaat_id', 'status_aktif'])));
    }

    public function test_tempat_tugas_terkunci_di_formulir_setelah_terisi(): void
    {
        $p = $this->pendeta('Abner');
        $this->get(route('admin.kepegawaian.pegawai.edit', $p))->assertOk()->assertSee('name="jemaat_id"', false);
        $this->formulirPegawai($p, ['klasis_id' => $this->asal->klasis_id, 'jemaat_id' => $this->asal->id])->assertSessionHasNoErrors();
        $this->assertSame($this->asal->id, $p->fresh()->jemaat_id);

        $this->get(route('admin.kepegawaian.pegawai.edit', $p))->assertOk()->assertDontSee('name="jemaat_id"', false)->assertSee('Buat SK Mutasi');
        $this->formulirPegawai($p, ['klasis_id' => $this->tujuan->klasis_id, 'jemaat_id' => $this->tujuan->id])->assertSessionHasErrors('jemaat_id');
        // Formulir tanpa kolom tempat tugas tidak mengosongkannya.
        $this->formulirPegawai($p, ['no_hp' => '0812'])->assertSessionHasNoErrors();
        $this->assertSame([$this->asal->id, '0812'], array_values($p->fresh()->only(['jemaat_id', 'no_hp'])));
    }
}
