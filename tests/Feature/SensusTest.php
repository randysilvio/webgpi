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

    public function test_pindai_kk_mencatat_perantau_dan_beda_agama_tanpa_menghitungnya(): void
    {
        $admin = $this->adminJemaat();
        $kirim = fn (array $anggota, string $sektor = 'Sektor 2') => $this->actingAs($admin)->post(route('admin.sensus.pindai.simpan'), [
            'jemaat_id' => $this->jemaat->id, 'nomor_kk' => '9203011111110019', 'sektor_pelayanan' => $sektor, 'unit_pelayanan' => 'Unit 3', 'anggota' => $anggota,
        ]);
        $ambil = fn (string $nik) => AnggotaJemaat::where('nik', $nik)->firstOrFail();
        $sebelum = \App\Support\Hitungan::jemaat($this->jemaat->id);

        $ayah = ['nama_lengkap' => 'Ahmad Uji', 'nik' => '9203011203780019', 'status_dalam_keluarga' => 'Kepala Keluarga', 'keadaan' => 'beda_agama'];
        $ibu = ['nama_lengkap' => 'Ruth Uji', 'nik' => '9203015507820019', 'status_dalam_keluarga' => 'Kepala Keluarga', 'keadaan' => 'tinggal'];
        $anak = ['nama_lengkap' => 'Yakob Uji', 'nik' => '9203011005030019', 'status_dalam_keluarga' => 'Anak', 'keadaan' => 'merantau', 'tempat_rantau' => 'Makassar'];
        $adik = ['nama_lengkap' => 'Lea Uji', 'nik' => '9203015005060019', 'status_dalam_keluarga' => 'Anak', 'keadaan' => 'sektor_lain', 'sektor_pelayanan' => 'Sektor 5', 'unit_pelayanan' => 'Unit 9'];
        $kirim([$ayah, $ibu, $anak, $adik])->assertSessionHasNoErrors()->assertSessionHas('success');

        $this->assertSame(['Tidak Aktif', 'Beda agama', 'Famili Lain'], array_values($ambil($ayah['nik'])->only(['status_keanggotaan', 'alasan_tidak_aktif', 'status_dalam_keluarga'])));
        $this->assertSame('Merantau: Makassar', $ambil($anak['nik'])->keterangan_status);
        $this->assertSame('Kepala Keluarga', $ambil($ibu['nik'])->status_dalam_keluarga);
        $this->assertSame(['Sektor 5', 'Unit 9'], array_values($ambil($adik['nik'])->only(['sektor_pelayanan', 'unit_pelayanan'])));
        $sesudah = \App\Support\Hitungan::jemaat($this->jemaat->id);
        $this->assertSame([2, 1], [$sesudah->jiwa - $sebelum->jiwa, $sesudah->kk - $sebelum->kk], 'Hanya ibu dan adik dihitung, KK tetap satu');

        // Pindai ulang KK lama (ayah kepala, ibu istri): status, kepala keluarga, dan sektor sendiri tidak dibalik.
        $kirim([['keadaan' => 'tinggal'] + $ayah, ['status_dalam_keluarga' => 'Istri'] + $ibu, ['keadaan' => 'tinggal'] + $adik], 'Sektor 3')->assertSessionHas('success');
        $kirim([$ayah, ['status_dalam_keluarga' => 'Istri'] + $ibu, ['keadaan' => 'tinggal'] + $anak, ['keadaan' => 'tinggal'] + $adik], 'Sektor 3')->assertSessionHas('success')->assertSessionHas('warning');
        $this->assertSame('Kepala Keluarga', $ambil($ibu['nik'])->status_dalam_keluarga);
        $this->assertSame('Sektor 3', $ambil($ibu['nik'])->sektor_pelayanan);
        $this->assertSame('Sektor 5', $ambil($adik['nik'])->sektor_pelayanan);
        $this->assertSame('Tidak Aktif', $ambil($anak['nik'])->status_keanggotaan, 'Perantau tidak aktif kembali diam-diam');

        // Dua kepala keluarga yang sama-sama tinggal di sini ditolak.
        $kirim([$ibu, ['nama_lengkap' => 'Dua Kepala', 'status_dalam_keluarga' => 'Kepala Keluarga']])->assertSessionHas('error');
        $this->assertFalse(AnggotaJemaat::where('nama_lengkap', 'Dua Kepala')->exists());

        // Kembali dari rantau: alasan hilang dengan sendirinya.
        $ambil($anak['nik'])->update(['status_keanggotaan' => 'Aktif']);
        $this->assertNull($ambil($anak['nik'])->keterangan_status);
        $this->actingAs($admin)->get(route('admin.anggota-jemaat.show', $ambil($ayah['nik'])))->assertOk()->assertSee('Beda agama');
    }

    public function test_ibu_menjadi_kepala_keluarga_setelah_ayah_tiada(): void
    {
        $admin = $this->adminJemaat();
        $dasar = ['jemaat_id' => $this->jemaat->id, 'nomor_kk' => '9203011111110029', 'status_keanggotaan' => 'Aktif'];
        $ayah = AnggotaJemaat::create($dasar + ['nama_lengkap' => 'Ayah Contoh', 'status_dalam_keluarga' => 'Kepala Keluarga', 'nama_kepala_keluarga' => 'Ayah Contoh']);
        $ibu = AnggotaJemaat::create($dasar + ['nama_lengkap' => 'Ibu Contoh', 'status_dalam_keluarga' => 'Istri', 'nama_kepala_keluarga' => 'Ayah Contoh']);
        $jadikan = fn () => $this->actingAs($admin)->post(route('admin.sensus.kepala'), ['anggota_id' => $ibu->id]);

        $jadikan()->assertSessionHas('error');
        $this->assertSame('Istri', $ibu->fresh()->status_dalam_keluarga, 'Ayah masih aktif');

        $ayah->update(['status_keanggotaan' => 'Meninggal', 'tanggal_meninggal' => now()->toDateString()]);
        $kk = \App\Support\Hitungan::jemaat($this->jemaat->id)->kk;
        $this->get(route('admin.sensus.index'))->assertOk()->assertSee('Keluarga tanpa kepala keluarga aktif')->assertSee('Ibu Contoh');
        $this->get(route('admin.anggota-jemaat.show', $ibu))->assertOk()->assertSee('Jadikan kepala keluarga');

        $jadikan()->assertSessionHas('success');
        $this->assertSame(['Kepala Keluarga', 'Ibu Contoh'], array_values($ibu->fresh()->only(['status_dalam_keluarga', 'nama_kepala_keluarga'])));
        $this->assertSame($kk + 1, \App\Support\Hitungan::jemaat($this->jemaat->id)->kk);
        $this->assertSame($ibu->id, $ibu->fresh()->kepalaKeluarga->id);
        $this->get(route('admin.sensus.index'))->assertDontSee('Keluarga tanpa kepala keluarga aktif')->assertSee('Ibu Contoh');

        $pendeta = $this->pengguna('Pendeta', ['jemaat_id' => $this->jemaat->id]);
        $this->actingAs($pendeta)->post(route('admin.sensus.kepala'), ['anggota_id' => $ibu->id])->assertForbidden();
    }

    public function test_layar_pindai_menawarkan_sektor_sebelum_foto(): void
    {
        $sektor = \App\Models\SektorUnit::create(['jemaat_id' => $this->jemaat->id, 'jenis' => 'sektor', 'nama' => 'Sektor Baku']);
        \App\Models\SektorUnit::create(['jemaat_id' => $this->jemaat->id, 'jenis' => 'unit', 'nama' => 'Unit Baku', 'induk_id' => $sektor->id]);
        $this->assertContains(['nama' => 'Sektor Baku', 'unit' => ['Unit Baku']], \App\Models\SektorUnit::peta($this->jemaat->id));
        $this->actingAs($this->adminJemaat());
        foreach (['admin.sensus.pindai', 'admin.sensus.ktp'] as $r) {
            $this->get(route($r))->assertOk()->assertSeeInOrder(['Sektor Baku', 'Ambil foto', 'Merantau (kuliah/kerja)']);
        }
    }

    public function test_struktur_cari_warga_jemaat(): void
    {
        $this->actingAs($this->adminJemaat())
            ->getJson(route('admin.struktur.cari-warga', ['lingkup' => 'jemaat', 'jemaat_id' => $this->jemaat->id, 'q' => 'Maria U']))
            ->assertOk()->assertJsonFragment(['id' => $this->istri->id]);
    }
}
