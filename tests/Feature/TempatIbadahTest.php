<?php

namespace Tests\Feature;

use App\Models\BukuSidang;
use App\Models\Jemaat;
use App\Models\Klasis;
use App\Models\Pegawai;
use App\Models\StrukturOrganisasi;
use App\Models\User;
use App\Support\BukuSidangTemplat;
use App\Support\Kop;
use App\Support\Sirkulasi;
use App\Support\Wilayah;
use Database\Seeders\PisahkanTempatIbadahSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Pendeta yang beribadah di jemaat, yang bertugas di jemaat, dan Ketua Majelis Jemaat adalah tiga hal berbeda. */
class TempatIbadahTest extends TestCase
{
    use RefreshDatabase;

    private Klasis $klasis;

    private Jemaat $jemaat;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        Kop::lupakan();
        Wilayah::reset();
        $this->klasis = Klasis::create(['nama_klasis' => 'KLASIS FAKFAK']);
        $this->jemaat = Jemaat::create(['nama_jemaat' => 'JEMAAT EDEN WERI', 'klasis_id' => $this->klasis->id, 'kode_jemaat' => 'FFK-05']);
        $admin = User::create(['name' => 'Admin', 'email' => 'admin-ibadah@contoh.test', 'password' => bcrypt('rahasia123')]);
        $admin->assignRole('Super Admin');
        $this->actingAs($admin);
    }

    private function pendeta(string $nama, array $isi = []): Pegawai
    {
        return Pegawai::create($isi + ['nama_lengkap' => $nama, 'nipg' => 'N'.random_int(100000, 999999), 'jenis_pegawai' => 'Pendeta', 'status_kepegawaian' => 'Organik',
            'status_aktif' => 'Aktif', 'tanggal_lahir' => '1980-05-01', 'jenis_kelamin' => 'L', 'klasis_id' => $this->klasis->id]);
    }

    private function jadikanKmj(Pegawai $p): StrukturOrganisasi
    {
        Kop::lupakan();

        return StrukturOrganisasi::create(['lingkup' => 'jemaat', 'jemaat_id' => $this->jemaat->id, 'badan' => 'Majelis Jemaat', 'jabatan' => 'Ketua', 'pegawai_id' => $p->id, 'urutan' => 1, 'aktif' => true]);
    }

    public function test_pilihan_jemaat_bisa_dicari(): void
    {
        $p = $this->pendeta('Abner Ibadah', ['jemaat_ibadah_id' => $this->jemaat->id]);
        $this->get(route('admin.kepegawaian.pegawai.create'))->assertOk()->assertSee('name="jemaat_ibadah_id" class="input w-full pilih-cari"', false)->assertSee('select2-4.1.0.min.js')->assertSee('select2:open');
        $this->get(route('admin.kepegawaian.pegawai.edit', $p))->assertOk()->assertSee('name="jemaat_ibadah_id" class="input w-full pilih-cari"', false);
        $this->get(route('admin.kepegawaian.pegawai.mutasi.create', $p))->assertOk()->assertSee('name="tempat_ibadah" class="input pilih-cari"', false);

        // Impor: satu-satunya jemaat langsung terpilih; bila jemaatnya dari beberapa klasis, nama klasis ikut ditulis.
        $impor = route('admin.anggota-jemaat.import-form');
        $this->get($impor)->assertOk()->assertSee('value="'.$this->jemaat->id.'" selected', false)->assertDontSee('JEMAAT EDEN WERI (');
        Jemaat::create(['nama_jemaat' => 'JEMAAT EDEN WERI', 'klasis_id' => Klasis::create(['nama_klasis' => 'KLASIS MERAUKE'])->id, 'kode_jemaat' => 'MRK-01']);
        $this->get($impor)->assertSee('JEMAAT EDEN WERI (KLASIS FAKFAK)')->assertSee('JEMAAT EDEN WERI (KLASIS MERAUKE)')->assertDontSee('value="'.$this->jemaat->id.'" selected', false);
    }

    public function test_ketua_majelis_jemaat_hanya_dari_struktur(): void
    {
        $ibadah = $this->pendeta('Abner Ibadah', ['jemaat_ibadah_id' => $this->jemaat->id]);
        $tugas = $this->pendeta('Bertus Tugas', ['jemaat_id' => $this->jemaat->id]);
        $this->assertNull(Kop::pejabat('jemaat', 'Ketua', null, $this->jemaat->id));
        $this->get(route('admin.jemaat.show', $this->jemaat))->assertOk()
            ->assertSee('belum ditetapkan')->assertSeeInOrder(['yang bertugas di jemaat ini', $tugas->nama_lengkap, 'yang beribadah di sini', $ibadah->nama_lengkap]);

        $this->jadikanKmj($tugas);
        $this->assertSame($tugas->nipg, Kop::pejabat('jemaat', 'Ketua', null, $this->jemaat->id)->nipg);
        $this->get(route('admin.jemaat.cetak', $this->jemaat))->assertOk();
        $this->getJson(route('admin.struktur.cari-pegawai', ['lingkup' => 'jemaat', 'jemaat_id' => $this->jemaat->id]))->assertOk()
            ->assertSeeInOrder(['bertugas di JEMAAT EDEN WERI', 'beribadah di JEMAAT EDEN WERI']);
    }

    public function test_jemaat_yang_hanya_dihadiri_pendeta_tetap_butuh_pendeta(): void
    {
        $this->pendeta('Abner Ibadah', ['jemaat_ibadah_id' => $this->jemaat->id]);
        $this->assertTrue(Sirkulasi::jemaatTanpaPendeta()->contains('id', $this->jemaat->id));
        $this->pendeta('Bertus Tugas', ['jemaat_id' => $this->jemaat->id]);
        $this->assertFalse(Sirkulasi::jemaatTanpaPendeta()->contains('id', $this->jemaat->id));
    }

    public function test_buku_sidang_memakai_kmj_dari_struktur(): void
    {
        $this->pendeta('Abner Ibadah', ['jemaat_ibadah_id' => $this->jemaat->id]);
        $tugas = $this->pendeta('Bertus Tugas', ['jemaat_id' => $this->jemaat->id]);
        $buku = new BukuSidang(['klasis_id' => $this->klasis->id, 'tahun' => 2027]);
        $data = (fn () => $this->dataPeserta($buku))->call(app(BukuSidangTemplat::class));
        $this->assertNull($data['ketuaJemaat'][$this->jemaat->id]);
        $this->assertCount(0, $data['pegawaiKlasis'], 'Yang hanya beribadah bukan pegawai kantor klasis.');

        $this->jadikanKmj($tugas);
        $data = (fn () => $this->dataPeserta($buku))->call(app(BukuSidangTemplat::class));
        $this->assertStringContainsString('Bertus Tugas', $data['ketuaJemaat'][$this->jemaat->id]);
    }

    public function test_formulir_menyimpan_tempat_ibadah_di_klasis_lain(): void
    {
        $lain = Klasis::create(['nama_klasis' => 'KLASIS KAIMANA']);
        $p = $this->pendeta('Abner Ibadah', ['klasis_id' => $lain->id]);
        $this->get(route('admin.kepegawaian.pegawai.edit', $p))->assertOk()->assertSee('Jemaat Tempat Beribadah');
        $this->put(route('admin.kepegawaian.pegawai.update', $p), ['nama_lengkap' => $p->nama_lengkap, 'nipg' => $p->nipg, 'jenis_pegawai' => 'Pendeta', 'status_kepegawaian' => 'Organik',
            'status_aktif' => 'Aktif', 'tanggal_lahir' => '1980-05-01', 'jenis_kelamin' => 'L', 'tanggal_tahbisan' => '2008-01-01', 'tempat_tahbisan' => 'Fakfak',
            'klasis_id' => $lain->id, 'jemaat_ibadah_id' => $this->jemaat->id])->assertSessionHasNoErrors();
        $this->assertSame([$lain->id, null, $this->jemaat->id], array_values($p->fresh()->only(['klasis_id', 'jemaat_id', 'jemaat_ibadah_id'])));
        $this->get(route('admin.kepegawaian.pegawai.show', $p))->assertOk()->assertSee('Beribadah di JEMAAT EDEN WERI');
        $this->assertStringContainsString('Tempat Beribadah', view('admin.pegawai.pdf_biodata', ['pegawai' => $p->fresh()])->render());
        $this->get(route('admin.kepegawaian.pegawai.print', $p))->assertOk();
        $this->get(route('admin.kepegawaian.pegawai.index'))->assertOk()->assertSee('Penempatan belum dicatat');
        $this->get(route('admin.kepegawaian.pegawai.create'))->assertOk()->assertSee('Jemaat Tempat Beribadah');
    }

    public function test_impor_membedakan_tempat_tugas_dan_tempat_ibadah(): void
    {
        $import = new \App\Imports\PegawaiImport;
        $dasar = ['jenis_pegawai' => 'Pendeta', 'status_kepegawaian' => 'Organik', 'jenis_kelamin' => 'L', 'tanggal_lahir' => '1980-05-01', 'nama_klasis' => 'KLASIS FAKFAK'];
        $import->sheets()[0]->collection(collect([
            collect(['nama_lengkap' => 'Abner Ibadah', 'kode_jemaat_ibadah' => 'FFK-05'] + $dasar),
            collect(['nama_lengkap' => 'Bertus Tugas', 'kode_jemaat' => 'FFK-05'] + $dasar),
            collect(['nama_lengkap' => 'Carel Keliru', 'kode_jemaat_ibadah' => 'XXX-99'] + $dasar),
        ]));
        $ambil = fn ($n) => array_values(Pegawai::where('nama_lengkap', $n)->firstOrFail()->only(['jemaat_id', 'jemaat_ibadah_id']));
        $this->assertSame([null, $this->jemaat->id], $ambil('Abner Ibadah'));
        $this->assertSame([$this->jemaat->id, null], $ambil('Bertus Tugas'));
        $this->assertSame([null, null], $ambil('Carel Keliru'));
        $this->assertCount(1, $import->dilewati);
    }

    public function test_seeder_memisahkan_impor_lama_tanpa_menyentuh_penempatan_berdasar(): void
    {
        $j = ['jemaat_id' => $this->jemaat->id];
        $lama = $this->pendeta('Abner Lama', $j);
        $imporUlang = $this->pendeta('Agus Ulang', $j + ['jemaat_ibadah_id' => $this->jemaat->id]);
        $jabatan = $this->pendeta('Bertus Jabatan', $j + ['jabatan_terakhir' => 'Ketua MJ']);
        $kmj = $this->pendeta('Carel Kmj', $j);
        $this->jadikanKmj($kmj);
        $akun = $this->pendeta('Daud Akun', $j + ['user_id' => auth()->id()]);
        $mutasi = $this->pendeta('Elia Mutasi', $j);
        DB::table('mutasi_pendeta')->insert(['pegawai_id' => $mutasi->id, 'nomor_sk' => 'SK-1', 'tanggal_sk' => '2024-01-01', 'jenis_mutasi' => 'Penempatan Awal']);

        $this->seed(PisahkanTempatIbadahSeeder::class);

        foreach ([$lama, $imporUlang] as $p) {
            $this->assertSame([null, $this->jemaat->id], array_values($p->fresh()->only(['jemaat_id', 'jemaat_ibadah_id'])));
        }
        foreach ([$jabatan, $kmj, $akun, $mutasi] as $p) {
            $this->assertSame($this->jemaat->id, $p->fresh()->jemaat_id, $p->nama_lengkap);
        }
    }
}
