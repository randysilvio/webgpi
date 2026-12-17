<?php

namespace Tests\Feature;

use App\Models\Jemaat;
use App\Models\Klasis;
use App\Models\MutasiPendeta;
use App\Models\Pegawai;
use App\Models\RiwayatSk;
use App\Models\UsulanMutasi;
use App\Models\User;
use App\Support\Kop;
use App\Support\Sirkulasi;
use App\Support\Wilayah;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Sirkulasi kepegawaian menurut Peraturan Pokok No. 4 (Pasal 7, 9, 10, 11). */
class SirkulasiPegawaiTest extends TestCase
{
    use RefreshDatabase;

    private Klasis $kA;

    private Klasis $kB;

    private Jemaat $jA1;

    private Jemaat $jA2;

    private Jemaat $jB1;

    protected function setUp(): void
    {
        parent::setUp();
        Kop::lupakan();
        Sirkulasi::lupakan();
        Wilayah::reset();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->kA = Klasis::create(['nama_klasis' => 'Klasis A Uji']);
        $this->kB = Klasis::create(['nama_klasis' => 'Klasis B Uji']);
        $this->jA1 = Jemaat::create(['nama_jemaat' => 'Jemaat A1', 'klasis_id' => $this->kA->id]);
        $this->jA2 = Jemaat::create(['nama_jemaat' => 'Jemaat A2', 'klasis_id' => $this->kA->id]);
        $this->jB1 = Jemaat::create(['nama_jemaat' => 'Jemaat B1', 'klasis_id' => $this->kB->id]);
    }

    private function pegawai(array $isi = []): Pegawai
    {
        return Pegawai::create($isi + [
            'nipg' => 'UJI-'.Str::random(8), 'nama_lengkap' => 'Pdt '.Str::random(5), 'jenis_pegawai' => 'Pendeta', 'status_kepegawaian' => 'Organik', 'status_aktif' => 'Aktif',
            'tanggal_lahir' => now()->subYears(40)->toDateString(), 'tmt_pegawai' => now()->subYears(3)->toDateString(),
            'klasis_id' => $this->kA->id, 'jemaat_id' => $this->jA1->id,
        ]);
    }

    private function pengguna(string $peran, ?Klasis $klasis = null): User
    {
        $u = User::create(['name' => $peran.' Uji', 'email' => Str::slug($peran).'-'.Str::random(5).'@contoh.test', 'password' => bcrypt('rahasia123'), 'klasis_id' => $klasis?->id]);
        $u->assignRole($peran);
        Wilayah::reset();

        return $u;
    }

    public function test_status_sirkulasi_mengikuti_tata_gereja(): void
    {
        $kode = fn (array $isi) => Sirkulasi::analisa($this->pegawai($isi))->kode;

        $this->assertSame('belum', $kode(['tmt_pegawai' => now()->subMonths(18)->toDateString()]));
        $this->assertSame('jatuh_tempo', $kode(['tmt_pegawai' => now()->subYears(3)->toDateString()]));
        $this->assertSame('lewat', $kode(['tmt_pegawai' => now()->subYears(5)->toDateString()]));
        $this->assertSame('pra_pensiun', $kode(['tanggal_lahir' => now()->subYears(60)->addMonths(6)->toDateString(), 'tmt_pegawai' => now()->subYears(5)->toDateString()]));
        $this->assertSame('pensiun', $kode(['tanggal_lahir' => now()->subYears(61)->toDateString()]));
        $this->assertSame('percobaan', $kode(['status_kepegawaian' => 'Calon', 'tmt_pegawai' => now()->subYear()->toDateString()]));
        $this->assertSame('siap_diangkat', $kode(['status_kepegawaian' => 'Calon', 'tmt_pegawai' => now()->subMonths(30)->toDateString()]));
        $this->assertSame('lewat_percobaan', $kode(['status_kepegawaian' => 'Calon', 'tmt_pegawai' => now()->subYears(4)->toDateString()]));
        $this->assertSame('non_organik', $kode(['status_kepegawaian' => 'Kontrak']));
        $this->assertSame('tidak_dirotasi', $kode(['status_aktif' => 'Tugas Belajar']));
        $this->assertSame('tanpa_data', $kode(['tmt_pegawai' => null]));

        // Masa tugas dihitung dari TMT mutasi terakhir yang menempatkan, bukan TMT pertama.
        $p = $this->pegawai(['tmt_pegawai' => now()->subYears(10)->toDateString()]);
        MutasiPendeta::create(['pegawai_id' => $p->id, 'nomor_sk' => 'SK-'.Str::random(4), 'jenis_mutasi' => 'Reguler', 'tanggal_sk' => now()->subYear(), 'tanggal_efektif' => now()->subYear(), 'tujuan_klasis_id' => $this->kA->id, 'tujuan_jemaat_id' => $this->jA1->id]);
        $a = Sirkulasi::analisa($p->fresh());
        $this->assertSame('belum', $a->kode);
        $this->assertSame(12, $a->bulan);
    }

    public function test_usulan_mpk_lalu_ditetapkan_mps(): void
    {
        $mpkA = $this->pengguna('Admin Klasis', $this->kA);
        $mpkB = $this->pengguna('Admin Klasis', $this->kB);
        $mps = $this->pengguna('Admin Bidang 3');
        $baru = $this->pegawai(['tmt_pegawai' => now()->subYear()->toDateString()]);
        $lama = $this->pegawai(['tmt_pegawai' => now()->subYears(5)->toDateString()]);

        // Belum 2 tahun: reguler ditolak; khusus wajib alasan.
        $this->actingAs($mpkA)->post(route('admin.kepegawaian.usulan.store', $baru->id), ['jenis' => 'Reguler', 'tujuan_jemaat_id' => $this->jA2->id, 'pertimbangan' => 'Uji'])
            ->assertSessionHasErrors('jenis');
        $this->actingAs($mpkA)->post(route('admin.kepegawaian.usulan.store', $baru->id), ['jenis' => 'Khusus', 'tujuan_jemaat_id' => $this->jA2->id, 'pertimbangan' => 'Uji'])
            ->assertSessionHasErrors('alasan_khusus');

        // MPK klasis lain tidak boleh mengusulkan pegawai di luar wilayahnya.
        $this->actingAs($mpkB)->get(route('admin.kepegawaian.usulan.create', $lama->id))->assertForbidden();

        // Usulan reguler yang sah (klasis tujuan diturunkan dari jemaat tujuan).
        $this->actingAs($mpkA)->post(route('admin.kepegawaian.usulan.store', $lama->id), ['jenis' => 'Reguler', 'tujuan_jemaat_id' => $this->jB1->id, 'pertimbangan' => 'Lewat 4 tahun'])
            ->assertRedirect(route('admin.kepegawaian.sirkulasi'));
        $u = UsulanMutasi::firstOrFail();
        $this->assertSame([$this->kB->id, 'Diusulkan', $this->kA->id], [(int) $u->tujuan_klasis_id, $u->status, (int) $u->klasis_pengusul_id]);

        // Usulan ganda ditolak.
        $this->actingAs($mpkA)->post(route('admin.kepegawaian.usulan.store', $lama->id), ['jenis' => 'Reguler', 'tujuan_jemaat_id' => $this->jA2->id, 'pertimbangan' => 'x'])
            ->assertSessionHas('error');

        // MPK tidak boleh menetapkan/menolak; MPS melihat lencana dan formulir SK terisi dari usulan.
        $this->actingAs($mpkA)->post(route('admin.kepegawaian.usulan.tolak', $u->id), ['catatan_keputusan' => 'x'])->assertForbidden();
        $this->actingAs($mps);
        $this->assertSame(1, \App\Support\Menu::lencana('usulan_mutasi'));
        $this->get(route('admin.kepegawaian.pegawai.mutasi.create', [$lama->id, 'usulan' => $u->id]))->assertOk()
            ->assertSee('Tetapkan Usulan Mutasi')->assertSee('Jemaat B1');

        // Penetapan SK: pegawai pindah, usulan ditetapkan.
        $this->post(route('admin.mutasi.store', $lama->id), [
            'nomor_sk' => '001/SK/MPS/UJI', 'jenis_mutasi' => 'Reguler', 'tanggal_sk' => now()->toDateString(), 'tanggal_efektif' => now()->toDateString(),
            'tujuan_klasis_id' => $this->kB->id, 'tujuan_jemaat_id' => $this->jB1->id, 'usulan_mutasi_id' => $u->id,
        ])->assertRedirect(route('admin.kepegawaian.pegawai.show', $lama->id));
        $this->assertSame($this->jB1->id, (int) $lama->fresh()->jemaat_id);
        $this->assertSame('Ditetapkan', $u->fresh()->status);
        $this->assertSame('belum', Sirkulasi::analisa($lama->fresh())->kode);

        // Pembatalan SK: penempatan kembali, usulan menunggu lagi.
        $mutasi = MutasiPendeta::where('nomor_sk', '001/SK/MPS/UJI')->firstOrFail();
        $this->delete(route('admin.mutasi.destroy', $mutasi->id))->assertRedirect(route('admin.mutasi.index'));
        $this->assertSame($this->jA1->id, (int) $lama->fresh()->jemaat_id);
        $this->assertSame('Diusulkan', $u->fresh()->status);

        // Penolakan wajib alasan.
        $this->post(route('admin.kepegawaian.usulan.tolak', $u->id), [])->assertSessionHasErrors('catatan_keputusan');
        $this->post(route('admin.kepegawaian.usulan.tolak', $u->id), ['catatan_keputusan' => 'Formasi belum tersedia'])->assertRedirect();
        $this->assertSame('Ditolak', $u->fresh()->status);
    }

    public function test_aturan_masa_tugas_saat_mencatat_sk(): void
    {
        $mps = $this->pengguna('Admin Bidang 3');
        $baru = $this->pegawai(['tmt_pegawai' => now()->subYear()->toDateString()]);
        $isi = ['nomor_sk' => 'SK-'.Str::random(5), 'tanggal_sk' => now()->toDateString(), 'tanggal_efektif' => now()->toDateString(), 'tujuan_klasis_id' => $this->kA->id, 'tujuan_jemaat_id' => $this->jA2->id];

        // Reguler sebelum 2 tahun ditolak; khusus tanpa alasan ditolak; khusus dengan alasan diterima.
        $this->actingAs($mps)->post(route('admin.mutasi.store', $baru->id), $isi + ['jenis_mutasi' => 'Reguler'])->assertSessionHasErrors('jenis_mutasi');
        $this->post(route('admin.mutasi.store', $baru->id), $isi + ['jenis_mutasi' => 'Khusus'])->assertSessionHasErrors('alasan_khusus');
        $this->post(route('admin.mutasi.store', $baru->id), $isi + ['jenis_mutasi' => 'Khusus', 'alasan_khusus' => 'Alasan kedinasan'])->assertSessionHasNoErrors();
        $this->assertSame('Alasan kedinasan', MutasiPendeta::latest('id')->value('alasan_khusus'));

        // Persiapan pensiun: tidak dimutasi reguler.
        $tua = $this->pegawai(['tanggal_lahir' => now()->subYears(60)->addMonths(5)->toDateString(), 'tmt_pegawai' => now()->subYears(6)->toDateString()]);
        $this->post(route('admin.mutasi.store', $tua->id), ['nomor_sk' => 'SK-T1'] + $isi + ['jenis_mutasi' => 'Reguler'])->assertSessionHasErrors('jenis_mutasi');

        // Diberhentikan (Pasal 11 ayat 2): mengakhiri masa tugas tanpa tujuan.
        $p = $this->pegawai();
        $this->post(route('admin.mutasi.store', $p->id), ['nomor_sk' => 'SK-B1', 'jenis_mutasi' => 'Diberhentikan', 'tanggal_sk' => now()->toDateString()])->assertSessionHasNoErrors();
        $this->assertSame('Diberhentikan', $p->fresh()->status_aktif);
        $this->assertNull($p->fresh()->jemaat_id);
    }

    public function test_daftar_urut_golongan_dan_halaman(): void
    {
        $a = $this->pegawai(['nama_lengkap' => 'Senior III/d', 'golongan_terakhir' => 'III/d']);
        $b = $this->pegawai(['nama_lengkap' => 'Tertinggi IV/a', 'golongan_terakhir' => 'IV/a']);
        $c = $this->pegawai(['nama_lengkap' => 'Junior III/d', 'golongan_terakhir' => 'III/d']);
        RiwayatSk::create(['pegawai_id' => $a->id, 'nomor_sk' => 'G1', 'tanggal_sk' => now()->subYears(5), 'tmt_sk' => now()->subYears(5), 'jenis_sk' => 'Kenaikan Golongan', 'golongan_baru' => 'III/d']);
        RiwayatSk::create(['pegawai_id' => $c->id, 'nomor_sk' => 'G2', 'tanggal_sk' => now()->subYear(), 'tmt_sk' => now()->subYear(), 'jenis_sk' => 'Kenaikan Golongan', 'golongan_baru' => 'III/d']);

        $this->assertSame(41, Sirkulasi::nilaiGolongan('IV/a'));
        $this->assertSame(34, Sirkulasi::nilaiGolongan('III/d'));

        $this->actingAs($this->pengguna('Admin Bidang 3'));
        $dug = Sirkulasi::dug();
        $this->assertSame(['Tertinggi IV/a', 'Senior III/d', 'Junior III/d'], $dug->map(fn ($r) => $r->pegawai->nama_lengkap)->all());
        $this->assertTrue($dug[1]->naik);   // 5 tahun dalam golongan
        $this->assertFalse($dug[2]->naik);

        $this->get(route('admin.kepegawaian.sirkulasi'))->assertOk()->assertSee('Sirkulasi Pegawai')->assertSee('Jemaat tanpa pendeta aktif');
        $this->get(route('admin.kepegawaian.sirkulasi.cetak'))->assertOk()->assertSee('RENCANA SIRKULASI PEGAWAI');
        $this->get(route('admin.kepegawaian.dug'))->assertOk()->assertSee('Tertinggi IV/a');
        $this->get(route('admin.kepegawaian.dug', ['cetak' => 1]))->assertOk()->assertSee('DAFTAR URUT GOLONGAN');
        $this->get(route('admin.kepegawaian.usulan'))->assertOk();
        $this->get(route('admin.kepegawaian.pegawai.show', $a->id))->assertOk()->assertSee('Usulkan mutasi');

        // Admin Jemaat tidak dapat membuka usulan.
        $this->actingAs($this->pengguna('Admin Jemaat'))->get(route('admin.kepegawaian.usulan'))->assertForbidden();
    }
}
