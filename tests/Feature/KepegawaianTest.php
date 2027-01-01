<?php

namespace Tests\Feature;

use App\Models\MutasiPendeta;
use App\Models\Pegawai;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class KepegawaianTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->admin = User::create([
            'name' => 'Admin Uji',
            'email' => 'uji-'.Str::random(8).'@contoh.test',
            'password' => bcrypt('rahasia123'),
        ]);
        $this->admin->assignRole('Super Admin');
        $this->actingAs($this->admin);
    }

    private function buatPegawai(array $ubah = []): Pegawai
    {
        $this->post(route('admin.kepegawaian.pegawai.store'), array_merge([
            'nama_lengkap' => 'Pendeta Uji',
            'nipg' => 'UJI'.random_int(100000, 999999),
            'jenis_pegawai' => 'Pendeta',
            'status_kepegawaian' => 'Organik',
            'status_aktif' => 'Aktif',
            'tanggal_lahir' => '1980-05-01',
            'jenis_kelamin' => 'L',
            'tanggal_tahbisan' => '2008-01-01',
            'tempat_tahbisan' => 'Fakfak',
            'npwp' => '12.345.678.9-012.000',
        ], $ubah))->assertSessionHasNoErrors()->assertRedirect();

        return Pegawai::latest('id')->firstOrFail();
    }

    public function test_tambah_pegawai_menyimpan_kolom_administrasi_dan_peran(): void
    {
        $p = $this->buatPegawai();
        $this->assertSame('12.345.678.9-012.000', $p->npwp);
        $this->assertTrue($p->user->hasRole('Pendeta'));
        $this->assertSame('2040-05-01', $p->tanggal_pensiun->format('Y-m-d'));
    }

    public function test_riwayat_sk_tersimpan_dan_memperbarui_golongan_terakhir(): void
    {
        $p = $this->buatPegawai();
        $this->post(route('admin.kepegawaian.sk.store'), [
            'pegawai_id' => $p->id, 'jenis_sk' => 'SK Berkala', 'nomor_sk' => '01/SK/2026',
            'tanggal_sk' => '2026-01-02', 'tmt_sk' => '2026-02-01', 'golongan_baru' => 'III/b', 'jabatan_baru' => 'Ketua Jemaat',
        ])->assertSessionHasNoErrors();

        $p->refresh();
        $this->assertSame('III/b', $p->golongan_terakhir);
        $this->assertSame('Ketua Jemaat', $p->jabatan_terakhir);
    }

    public function test_pendidikan_dan_keluarga_lainnya_tersimpan(): void
    {
        $p = $this->buatPegawai();
        $this->post(route('admin.kepegawaian.pendidikan.store'), [
            'pegawai_id' => $p->id, 'jenjang' => 'S1', 'nama_institusi' => 'STT Uji', 'tahun_lulus' => 2004,
        ])->assertSessionHasNoErrors();
        $this->post(route('admin.kepegawaian.keluarga.store'), [
            'pegawai_id' => $p->id, 'nama_lengkap' => 'Ibu Mertua', 'hubungan' => 'Lainnya',
        ])->assertSessionHasNoErrors();

        $this->assertSame(1, $p->pendidikan()->count());
        $this->assertSame('Lainnya', $p->keluarga()->first()->hubungan);
        $this->get(route('admin.kepegawaian.pegawai.show', $p))->assertOk()->assertSee('STT Uji');
    }

    public function test_pencarian_mutasi_tidak_error(): void
    {
        $this->get(route('admin.mutasi.index', ['search' => 'uji']))->assertOk();
    }

    public function test_mutasi_emeritus_mencabut_akses_dan_pembatalan_memulihkannya(): void
    {
        $p = $this->buatPegawai();
        $this->post(route('admin.mutasi.store', $p), [
            'tanggal_sk' => '2026-03-01', 'nomor_sk' => 'MUT-'.Str::random(6), 'jenis_mutasi' => 'Emeritus',
        ])->assertSessionHasNoErrors();

        $p->refresh();
        $this->assertSame('Emeritus', $p->status_aktif);
        $this->assertCount(0, $p->user->fresh()->roles);

        $mutasi = MutasiPendeta::where('pegawai_id', $p->id)->firstOrFail();
        $this->assertSame('2026-03-01', $mutasi->tanggal_efektif->format('Y-m-d'));

        $this->delete(route('admin.mutasi.destroy', $mutasi))->assertSessionHasNoErrors();
        $p->refresh();
        $this->assertSame('Aktif', $p->status_aktif);
        $this->assertTrue($p->user->fresh()->hasRole('Pendeta'));
    }

    public function test_edit_tidak_mengaktifkan_kembali_pegawai_meninggal(): void
    {
        $p = $this->buatPegawai();
        $p->update(['status_aktif' => 'Meninggal']);

        $this->get(route('admin.kepegawaian.pegawai.edit', $p))
            ->assertOk()
            ->assertSee('<option value="Meninggal" selected>', false)
            ->assertDontSee('<option value="Aktif" selected>', false);
    }

    public function test_email_kosong_saat_edit_tidak_menghapus_email(): void
    {
        $p = $this->buatPegawai();
        $emailLama = $p->email;

        $this->put(route('admin.kepegawaian.pegawai.update', $p), [
            'nama_lengkap' => $p->nama_lengkap, 'nipg' => $p->nipg, 'jenis_pegawai' => 'Pendeta',
            'status_kepegawaian' => 'Organik', 'status_aktif' => 'Aktif', 'tanggal_lahir' => '1980-05-01',
            'jenis_kelamin' => 'L', 'tanggal_tahbisan' => '2008-01-01', 'tempat_tahbisan' => 'Fakfak', 'email' => '',
        ])->assertSessionHasNoErrors();

        $this->assertSame($emailLama, $p->fresh()->email);
    }

    public function test_impor_pegawai_melengkapi_tanpa_menimpa_dan_tanpa_dobel(): void
    {
        $klasis = \App\Models\Klasis::create(['nama_klasis' => 'KLASIS FAKFAK']);
        $jemaat = \App\Models\Jemaat::create(['nama_jemaat' => 'JEMAAT EDEN WERI', 'klasis_id' => $klasis->id, 'kode_jemaat' => 'FFK-05']);
        $lama = $this->buatPegawai(['nama_lengkap' => 'Yohanes Kabes', 'tanggal_lahir' => '1980-05-27', 'tempat_lahir' => 'Weri']);

        $kolom = array_column(\App\Support\KolomPegawai::DATA, 0);
        $baris = fn (array $isi) => array_map(fn ($k) => $isi[$k] ?? null, array_keys(\App\Support\KolomPegawai::DATA));
        $dasar = ['jenis_pegawai' => 'Pendeta', 'status_kepegawaian' => 'Organik', 'jenis_kelamin' => 'P'];
        $keluarga = array_column(\App\Support\KolomPegawai::KELUARGA, 0);
        $buku = new \PhpOffice\PhpSpreadsheet\Spreadsheet;
        $buku->getActiveSheet()->setTitle('Data')->fromArray([$kolom,
            $baris(['nama_lengkap' => 'YOHANES KABES', 'tanggal_lahir' => '1980-05-27', 'jenis_kelamin' => 'L', 'tempat_lahir' => 'Salah', 'gelar_belakang' => 'S.Th', 'kode_jemaat' => 'FFK-05'] + $dasar),
            $baris(['nama_lengkap' => 'Sara Iba', 'tanggal_lahir' => '1985-02-23', 'nama_klasis' => 'Fakfak', 'nama_jemaat' => 'Eden Weri'] + $dasar),
            $baris(['nama_lengkap' => 'Sarah Iba', 'tanggal_lahir' => '1985-02-23'] + $dasar),
            $baris(['nama_lengkap' => 'Tanpa Lahir'] + $dasar),
        ]);
        $buku->createSheet()->setTitle('Keluarga')->fromArray([$keluarga,
            ['Sara Iba', '1985-02-23', 'Markus Iba', 'Suami', 'L'],
            ['Sara Iba', '1985-02-23', 'Rut Iba', 'Anak', 'P', null, '2012-01-05'],
            ['Orang Lain', '1985-02-23', 'Siapa', 'Anak'],
        ]);
        $jalur = tempnam(sys_get_temp_dir(), 'peg').'.xlsx';
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($buku))->save($jalur);
        $kirim = fn () => $this->post(route('admin.kepegawaian.pegawai.import'), ['import_file' => new \Illuminate\Http\UploadedFile($jalur, 'pegawai.xlsx', null, null, true)]);

        $this->get(route('admin.kepegawaian.pegawai.import-form'))->assertOk()->assertSee('BELUM-0001');
        $kirim()->assertRedirect(route('admin.kepegawaian.pegawai.index'))->assertSessionHas('success')->assertSessionHas('warning', fn ($w) => str_contains($w, '3 catatan') && str_contains($w, 'mirip'));
        $kirim()->assertSessionHas('success', fn ($p) => str_contains($p, '0 pegawai baru, 2 sudah') && str_contains($p, '0 anggota keluarga'));
        @unlink($jalur);

        $this->assertSame(2, Pegawai::count());
        $this->assertSame(['Yohanes Kabes', 'Weri', 'S.Th', $lama->nipg, $jemaat->id], array_values($lama->fresh()->only(['nama_lengkap', 'tempat_lahir', 'gelar_belakang', 'nipg', 'jemaat_id'])));
        $sara = Pegawai::where('nama_lengkap', 'Sara Iba')->firstOrFail();
        $this->assertSame(['BELUM-0001', $klasis->id, $jemaat->id, null], array_values($sara->only(['nipg', 'klasis_id', 'jemaat_id', 'user_id'])));
        $this->assertSame('2045-02-23', $sara->tanggal_pensiun->format('Y-m-d'));
        $this->assertSame(['Anak', 'Suami'], \App\Models\KeluargaPegawai::where('pegawai_id', $sara->id)->orderBy('hubungan')->pluck('hubungan')->all());
        $this->get(route('admin.kepegawaian.pegawai.show', $sara))->assertOk();
        $this->get(route('admin.kepegawaian.pegawai.edit', $sara))->assertOk();
        $this->get(route('admin.kepegawaian.pegawai.print', $sara))->assertOk();
        $this->get(route('admin.kepegawaian.pegawai.export', ['template' => 'yes']))->assertOk();
    }
}
