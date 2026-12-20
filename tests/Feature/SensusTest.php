<?php

namespace Tests\Feature;

use App\Models\AnggotaJemaat;
use App\Models\Jemaat;
use App\Models\TautanKeluarga;
use App\Models\UsulanPerubahan;
use App\Models\User;
use App\Support\Kop;
use App\Support\Nik;
use App\Support\Sensus;
use App\Support\Wilayah;
use Database\Seeders\DataContohSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class SensusTest extends TestCase
{
    use RefreshDatabase;

    private Jemaat $jemaat;

    private AnggotaJemaat $kepala;

    private AnggotaJemaat $istri;

    protected function setUp(): void
    {
        parent::setUp();
        Kop::lupakan();
        TautanKeluarga::lupakan();
        Sensus::lupakan();
        Wilayah::reset();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(DataContohSeeder::class);

        $this->jemaat = Jemaat::firstOrFail();
        $dasar = ['jemaat_id' => $this->jemaat->id, 'status_keanggotaan' => 'Aktif', 'nomor_kk' => '9203011504180002', 'sektor_pelayanan' => 'Sektor Uji'];
        $this->kepala = AnggotaJemaat::create($dasar + ['nama_lengkap' => 'Yohanes Uji', 'status_dalam_keluarga' => 'Kepala Keluarga', 'jenis_kelamin' => 'Laki-laki', 'tanggal_lahir' => '1978-03-12', 'telepon' => '081234567890']);
        $this->istri = AnggotaJemaat::create($dasar + ['nama_lengkap' => 'Maria Uji', 'status_dalam_keluarga' => 'Istri', 'jenis_kelamin' => 'Perempuan', 'tanggal_lahir' => '1982-07-15']);
    }

    private function pengguna(string $peran, array $atribut = []): User
    {
        $user = User::create(array_merge([
            'name' => $peran.' Uji', 'email' => Str::slug($peran).'-'.Str::random(6).'@contoh.test', 'password' => bcrypt('rahasia123'),
        ], $atribut));
        $user->assignRole($peran);

        return $user;
    }

    private function adminJemaat(): User
    {
        return $this->pengguna('Admin Jemaat', ['jemaat_id' => $this->jemaat->id, 'klasis_id' => $this->jemaat->klasis_id]);
    }

    public function test_pemeriksaan_nik(): void
    {
        $this->assertSame(['tanggal_lahir' => '1982-07-15', 'jenis_kelamin' => 'Perempuan', 'kode_wilayah' => '920301'], Nik::urai('9203015507820003'));
        $this->assertSame([], Nik::masalah('9203015507820003', '1982-07-15', 'Perempuan'));
        $this->assertCount(1, Nik::masalah('9203015507820003', '1982-07-15', 'Laki-laki'));
        $this->assertCount(1, Nik::masalah('9203015507820003', '1983-07-15', 'Perempuan'));
        $this->assertSame(['NIK harus 16 angka.'], Nik::masalah('92030155078200'));

        $this->istri->update(['nik' => '9203011507820003']); // tanpa +40 untuk perempuan
        $this->actingAs($this->adminJemaat())->get(route('admin.anggota-jemaat.index', ['perlu' => 'nik_salah']))
            ->assertOk()->assertSee('Maria Uji')->assertDontSee('Yohanes Uji');
    }

    public function test_alur_link_warga_sampai_disetujui(): void
    {
        $admin = $this->adminJemaat();
        $this->actingAs($admin)->post(route('admin.sensus.tautan', $this->istri))->assertSessionHas('tautan');
        $tautan = TautanKeluarga::firstOrFail();
        $this->assertSame($this->kepala->id, $tautan->anggota_jemaat_id, 'Link selalu atas nama kepala keluarga');
        $this->assertStringContainsString('wa.me/6281234567890', session('tautan')['wa']);

        auth()->logout();
        $this->get(route('perbarui-data.show', $tautan->token))->assertOk()->assertSee('Maria Uji')->assertSee('Yohanes Uji');

        $this->post(route('perbarui-data.store', $tautan->token), [
            'anggota' => [
                $this->kepala->id => ['pekerjaan_utama' => 'Guru', 'nama_lengkap' => 'Yohanes Uji', 'jenis_kelamin' => 'Laki-laki', 'nik' => ''],
                $this->istri->id => ['nama_lengkap' => 'Maria Uji'],
            ],
            'baru' => [['nama_lengkap' => 'Bayi Uji', 'jenis_kelamin' => 'Perempuan', 'tanggal_lahir' => '2026-05-01', 'status_dalam_keluarga' => 'Anak']],
            'keluarga' => ['alamat_lengkap' => 'Jl. Imam Bonjol 12'],
        ])->assertOk()->assertSee('2 perubahan');

        $this->assertNull($this->kepala->fresh()->pekerjaan_utama, 'Data resmi belum berubah sebelum diverifikasi');
        $this->assertSame(2, UsulanPerubahan::menunggu()->count());

        // Warga memperbaiki kirimannya sebelum diverifikasi: usulan diganti, tidak bertambah.
        $this->post(route('perbarui-data.store', $tautan->token), [
            'anggota' => [$this->kepala->id => ['pekerjaan_utama' => 'Guru SD']],
        ])->assertOk();
        $usulanKepala = UsulanPerubahan::menunggu()->where('anggota_jemaat_id', $this->kepala->id)->firstOrFail();
        $this->assertSame('Guru SD', $usulanKepala->data['ubah']['pekerjaan_utama']);

        $this->actingAs($admin)->get(route('admin.sensus.antrean'))->assertOk()->assertSee('Guru SD')->assertSee('Bayi Uji');
        // Petugas mengoreksi nilai sebelum menyetujui.
        $this->post(route('admin.sensus.usulan.setujui', $usulanKepala), ['kolom' => ['pekerjaan_utama', '__'], 'nilai' => ['pekerjaan_utama' => 'Guru Sekolah Dasar']])
            ->assertSessionHasNoErrors();
        $this->assertSame('Guru Sekolah Dasar', $this->kepala->fresh()->pekerjaan_utama);
        $this->assertNotNull($this->kepala->fresh()->terakhir_diverifikasi);

        $bayi = UsulanPerubahan::menunggu()->whereNull('anggota_jemaat_id')->firstOrFail();
        $this->post(route('admin.sensus.usulan.setujui', $bayi))->assertSessionHasNoErrors();
        $anak = AnggotaJemaat::where('nama_lengkap', 'Bayi Uji')->firstOrFail();
        $this->assertSame('9203011504180002', $anak->nomor_kk);
        $this->assertSame('Sektor Uji', $anak->sektor_pelayanan);
        $this->assertSame('Anak', $anak->status_dalam_keluarga);
    }

    public function test_data_sudah_benar_langsung_terverifikasi_dan_link_kedaluwarsa(): void
    {
        $tautan = TautanKeluarga::untuk($this->kepala, null);
        $this->post(route('perbarui-data.store', $tautan->token))->assertOk()->assertSee('benar');
        $this->assertSame(now()->toDateString(), substr((string) $this->istri->fresh()->terakhir_diverifikasi, 0, 10));
        $this->assertSame(0, UsulanPerubahan::count());

        $tautan->update(['kedaluwarsa_pada' => now()->subDay()]);
        $this->get(route('perbarui-data.show', $tautan->token))->assertStatus(410);
    }

    public function test_verifikasi_berjenjang_sinode_boleh_menyetujui_tetapi_tidak_mengubah_anggota_langsung(): void
    {
        $tautan = TautanKeluarga::untuk($this->kepala, null);
        $this->post(route('perbarui-data.store', $tautan->token), ['anggota' => [$this->istri->id => ['pekerjaan_utama' => 'Bidan']]]);
        $usulan = UsulanPerubahan::firstOrFail();

        $sinode = $this->pengguna('Admin Sinode');
        $this->actingAs($sinode)->get(route('admin.sensus.antrean'))->assertOk()->assertSee('Bidan');
        $this->put(route('admin.anggota-jemaat.update', $this->istri), ['nama_lengkap' => 'X', 'jemaat_id' => $this->jemaat->id, 'status_keanggotaan' => 'Aktif'])->assertForbidden();
        $this->post(route('admin.sensus.usulan.setujui', $usulan))->assertSessionHasNoErrors();
        $this->assertSame('Bidan', $this->istri->fresh()->pekerjaan_utama);

        // Pendeta hanya melihat.
        $pendeta = $this->pengguna('Pendeta', ['jemaat_id' => $this->jemaat->id]);
        $this->actingAs($pendeta)->get(route('admin.sensus.index'))->assertOk();
        $this->post(route('admin.sensus.tandai', $this->kepala))->assertForbidden();
    }

    public function test_simpan_hasil_pindai_kk_tanpa_menggandakan(): void
    {
        $admin = $this->adminJemaat();
        $kirim = fn ($anggota) => $this->actingAs($admin)->post(route('admin.sensus.pindai.simpan'), [
            'jemaat_id' => $this->jemaat->id, 'nomor_kk' => '9203011111110009', 'alamat_lengkap' => 'Wagom, Fakfak', 'sektor_pelayanan' => 'Sektor 2',
            'anggota' => $anggota,
        ]);

        $kirim([
            ['nama_lengkap' => 'PETRUS BARU', 'nik' => '9203011203780009', 'status_dalam_keluarga' => 'KEPALA KELUARGA', 'status_pernikahan' => 'KAWIN TERCATAT', 'pendidikan_terakhir' => 'SLTA/SEDERAJAT'],
            ['nama_lengkap' => 'Ruth Baru', 'nik' => '9203015507820009', 'status_dalam_keluarga' => 'Istri'],
        ])->assertSessionHasNoErrors()->assertSessionHas('success');

        $petrus = AnggotaJemaat::where('nik', '9203011203780009')->firstOrFail();
        $this->assertSame('Petrus Baru', $petrus->nama_lengkap);
        $this->assertSame('1978-03-12', substr((string) $petrus->tanggal_lahir, 0, 10), 'Tanggal lahir diambil dari NIK');
        $this->assertSame('Laki-laki', $petrus->jenis_kelamin);
        $this->assertSame('Menikah', $petrus->status_pernikahan);
        $this->assertSame('SMA/Sederajat', $petrus->pendidikan_terakhir);
        $ruth = AnggotaJemaat::where('nik', '9203015507820009')->firstOrFail();
        $this->assertSame('Perempuan', $ruth->jenis_kelamin);
        $this->assertSame($petrus->kode_keluarga_internal, $ruth->kode_keluarga_internal);

        // Pindai ulang: diperbarui, bukan digandakan.
        $kirim([['nama_lengkap' => 'Petrus Baru', 'nik' => '9203011203780009', 'pekerjaan_utama' => 'Nelayan']])->assertSessionHas('success');
        $this->assertSame(1, AnggotaJemaat::where('nik', '9203011203780009')->count());
        $this->assertSame('Nelayan', $petrus->fresh()->pekerjaan_utama);

        // NIK yang terdaftar di jemaat lain tidak dipindahkan diam-diam.
        $lain = Jemaat::whereKeyNot($this->jemaat->id)->firstOrFail();
        AnggotaJemaat::create(['nama_lengkap' => 'Orang Lain', 'nik' => '9203010101900001', 'jemaat_id' => $lain->id, 'status_keanggotaan' => 'Aktif']);
        $kirim([['nama_lengkap' => 'Orang Lain', 'nik' => '9203010101900001']])->assertSessionHas('warning');
        $this->assertSame($lain->id, (int) AnggotaJemaat::where('nik', '9203010101900001')->value('jemaat_id'));

        $this->get(route('admin.sensus.index'))->assertOk()->assertSee('Petrus Baru');
        $this->get(route('admin.sensus.pindai'))->assertOk()->assertSee('pindai-kk.js');
    }

    public function test_struktur_cari_warga_jemaat(): void
    {
        $this->actingAs($this->adminJemaat())
            ->getJson(route('admin.struktur.cari-warga', ['lingkup' => 'jemaat', 'jemaat_id' => $this->jemaat->id, 'q' => 'Maria U']))
            ->assertOk()->assertJsonFragment(['id' => $this->istri->id]);
    }
}
