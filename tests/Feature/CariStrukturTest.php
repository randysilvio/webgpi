<?php

namespace Tests\Feature;

use App\Models\AnggotaJemaat;
use App\Models\Jemaat;
use App\Models\Klasis;
use App\Models\Pegawai;
use App\Models\StrukturOrganisasi;
use App\Models\User;
use App\Support\CariNama;
use App\Support\Wilayah;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Kotak cari pendeta/pegawai dan warga pada formulir Struktur Organisasi. */
class CariStrukturTest extends TestCase
{
    use RefreshDatabase;

    private Jemaat $jemaat;

    private Jemaat $lain;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        Wilayah::reset();
        $klasis = Klasis::create(['nama_klasis' => 'KLASIS FAKFAK']);
        $this->jemaat = Jemaat::create(['nama_jemaat' => 'JEMAAT EDEN WERI', 'klasis_id' => $klasis->id]);
        $this->lain = Jemaat::create(['nama_jemaat' => 'JEMAAT BETHEL', 'klasis_id' => $klasis->id]);
        $this->masuk('Super Admin');
    }

    private function masuk(string $peran, array $isi = []): void
    {
        $u = User::create($isi + ['name' => $peran, 'email' => uniqid().'@contoh.test', 'password' => bcrypt('rahasia123')]);
        $u->assignRole($peran);
        Wilayah::reset();
        $this->actingAs($u);
    }

    private function pegawai(string $nama, array $isi = []): Pegawai
    {
        return Pegawai::create($isi + ['nama_lengkap' => $nama, 'gelar_depan' => 'Pdt.', 'nipg' => 'N'.random_int(100000, 999999), 'jenis_pegawai' => 'Pendeta',
            'status_kepegawaian' => 'Organik', 'status_aktif' => 'Aktif', 'tanggal_lahir' => '1980-05-01', 'jenis_kelamin' => 'L']);
    }

    private function cari(string $q, string $saring = '', string $rute = 'cari-pegawai'): array
    {
        return $this->getJson(route('admin.struktur.'.$rute, ['lingkup' => 'jemaat', 'jemaat_id' => $this->jemaat->id, 'q' => $q, 'saring' => $saring]))->assertOk()->json();
    }

    public function test_pencocokan_nama_memaafkan_cara_mengetik(): void
    {
        $nama = collect(['Yohanis Mukudjey', 'Oemar Hindom', 'Christina Iba', 'Silas Iha', 'Hetty P. Jauply', 'Maria Iha'])->map(fn ($n) => (object) ['n' => $n]);
        $cari = fn ($q) => CariNama::saring($q, $nama, fn ($o) => [$o->n])['hasil']->pluck('n')->all();

        foreach (['mukudjey yohanis' => 'Yohanis Mukudjey', 'Johanis' => 'Yohanis Mukudjey', 'mukujey' => 'Yohanis Mukudjey', 'umar' => 'Oemar Hindom', 'kristina' => 'Christina Iba',
            'pdt. silas' => 'Silas Iha', 'yauply' => 'Hetty P. Jauply', 'yohannis mukudei' => 'Yohanis Mukudjey', 'hindm' => 'Oemar Hindom'] as $q => $harap) {
            $this->assertSame($harap, $cari($q)[0] ?? null, $q);
        }
        $this->assertSame(['Silas Iha', 'Maria Iha'], $cari('iha'), 'Urutan asal dipertahankan, Christina Iba tidak ikut.');
        $this->assertSame([], $cari('zzzqq'));
        $this->assertSame([], $cari('silas hindom'));
    }

    public function test_cari_pendeta_menurut_nama_nipg_tempat_dan_saringan(): void
    {
        $tugas = $this->pegawai('Zeth Tugas', ['jemaat_id' => $this->jemaat->id, 'klasis_id' => $this->jemaat->klasis_id]);
        $ibadah = $this->pegawai('Abner Ibadah', ['jemaat_ibadah_id' => $this->jemaat->id]);
        $luar = $this->pegawai('Bertus Luar', ['jemaat_id' => $this->lain->id, 'nipg' => '1 050681 1008 2 0243']);
        $this->pegawai('Carel Emeritus', ['status_aktif' => 'Emeritus']);
        StrukturOrganisasi::create(['lingkup' => 'jemaat', 'jemaat_id' => $this->lain->id, 'badan' => 'Majelis Jemaat', 'jabatan' => 'Ketua', 'pegawai_id' => $luar->id, 'urutan' => 1, 'aktif' => true]);
        $id = fn (array $r) => array_column($r['hasil'], 'id');

        $this->assertSame([$tugas->id, $ibadah->id, $luar->id], $id($this->cari('')), 'Yang bertugas di jemaat ini paling atas; yang tidak aktif tidak ada.');
        $this->assertSame([$tugas->id], $id($this->cari('', 'tugas')));
        $this->assertSame([$ibadah->id], $id($this->cari('', 'ibadah')));
        $this->assertSame([$luar->id], $id($this->cari('050681')));
        $this->assertSame([$luar->id], $id($this->cari('bethel')));
        $this->assertSame('Sedang menjabat: Ketua Majelis Jemaat JEMAAT BETHEL', $this->cari('bertus')['hasil'][0]['menjabat']);
        $this->assertStringContainsString('Tidak ditemukan', $this->cari('carel')['pesan']);
        $this->assertStringContainsString('mirip', $this->cari('bertsu')['pesan'].$this->cari('ibadsh')['pesan']);
    }

    public function test_cari_warga_hanya_di_wilayahnya(): void
    {
        $buat = fn ($nama, $j, $isi = []) => AnggotaJemaat::create($isi + ['nama_lengkap' => $nama, 'jemaat_id' => $j->id, 'status_keanggotaan' => 'Aktif', 'kategori_keanggotaan' => 'Anggota']);
        $a = $buat('Yohana Iba', $this->jemaat, ['tanggal_sidi' => '2000-01-01']);
        $b = $buat('Johana Hindom', $this->jemaat);
        $luar = $buat('Yohana Luar', $this->lain);
        $this->masuk('Admin Jemaat', ['jemaat_id' => $this->jemaat->id, 'klasis_id' => $this->jemaat->klasis_id]);

        $this->assertEqualsCanonicalizing([$a->id, $b->id], array_column($this->cari('yohana', '', 'cari-warga')['hasil'], 'id'));
        $this->assertSame([$a->id], array_column($this->cari('yohana', 'sidi', 'cari-warga')['hasil'], 'id'));
        $this->assertSame('Ketik nama warga yang dicari.', $this->cari('', '', 'cari-warga')['pesan']);
        foreach (['cari-warga', 'cari-pegawai'] as $r) {
            $this->getJson(route('admin.struktur.'.$r, ['lingkup' => 'jemaat', 'jemaat_id' => $this->lain->id, 'q' => 'yohana']))->assertForbidden();
        }
    }

    public function test_formulir_memakai_kotak_cari_dan_ganti_sumber_nama(): void
    {
        $p = $this->pegawai('Zeth Tugas', ['jemaat_id' => $this->jemaat->id]);
        $w = AnggotaJemaat::create(['nama_lengkap' => 'Yohana Iba', 'jemaat_id' => $this->jemaat->id, 'status_keanggotaan' => 'Aktif', 'kategori_keanggotaan' => 'Anggota']);
        $dasar = ['lingkup' => 'jemaat', 'jemaat_id' => $this->jemaat->id, 'badan' => 'Majelis Jemaat', 'urutan' => 1, 'aktif' => true];
        $ketua = StrukturOrganisasi::create($dasar + ['jabatan' => 'Ketua', 'pegawai_id' => $p->id]);
        $sekretaris = StrukturOrganisasi::create($dasar + ['jabatan' => 'Sekretaris']);
        $p->update(['status_aktif' => 'Cuti']);
        $url = route('admin.struktur.index', ['lingkup' => 'jemaat', 'jemaat_id' => $this->jemaat->id]);

        $this->get($url)->assertOk()->assertSee('pilihNama(', false)->assertSee('data-jangkar="jabatan-'.$ketua->id.'"', false)->assertSee('js/tetap-posisi.js', false)->assertSee('Bertugas di sini')->assertDontSee('<select name="pegawai_id"', false);

        // Isian yang ditolak kembali ke baris asalnya saja.
        $this->from($url)->followingRedirects()->put(route('admin.struktur.update', $sekretaris), ['_form' => 'ubah-'.$sekretaris->id, 'badan' => 'Majelis Jemaat', 'jabatan' => 'Sekretaris', 'pegawai_id' => $p->id, 'aktif' => 1])
            ->assertOk()->assertSee('ubah: true', false);

        // Berganti dari pendeta ke warga: nama pendeta lama tidak tertinggal.
        $this->put(route('admin.struktur.update', $ketua), ['badan' => 'Majelis Jemaat', 'jabatan' => 'Ketua', 'anggota_jemaat_id' => $w->id, 'aktif' => 1])->assertSessionHasNoErrors();
        $this->assertSame([null, $w->id, 'Yohana Iba'], [$ketua->fresh()->pegawai_id, $ketua->fresh()->anggota_jemaat_id, $ketua->fresh()->nama]);
    }
}
