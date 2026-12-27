<?php

namespace Tests\Feature;

use App\Exports\AnggotaJemaatExport;
use App\Exports\JemaatExport;
use App\Imports\AnggotaJemaatImport;
use App\Imports\JemaatImport;
use App\Models\AnggotaJemaat;
use App\Models\Atestasi;
use App\Models\Jemaat;
use App\Models\Pegawai;
use App\Models\RiwayatAnggota;
use App\Models\StrukturOrganisasi;
use App\Models\User;
use App\Support\Hitungan;
use App\Support\Kop;
use App\Support\Wilayah;
use Database\Seeders\DataContohSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use Tests\TestCase;

class PeningkatanTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Kop::lupakan();
        RiwayatAnggota::lupakan();
        StrukturOrganisasi::lupakan();
        Wilayah::reset();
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

    public function test_atestasi_keluar_gpi_mengubah_status_menjadi_keluar(): void
    {
        $anggota = AnggotaJemaat::where('status_keanggotaan', 'Aktif')->firstOrFail();
        $this->actingAs($this->admin)->post(route('admin.atestasi.store'), [
            'anggota_id' => $anggota->id, 'jenis' => 'keluar_gpi', 'gereja_tujuan' => 'Gereja Lain', 'tanggal_surat' => now()->toDateString(),
        ])->assertSessionHasNoErrors();

        $this->assertSame('Keluar', $anggota->fresh()->status_keanggotaan);

        $atestasi = Atestasi::latest('id')->firstOrFail();
        $this->get(route('admin.atestasi.cetak', $atestasi))->assertOk()->assertSee(Kop::NAMA_GEREJA);
    }

    public function test_status_meninggal_wajib_tanggal_dan_riwayat_tercatat(): void
    {
        $anggota = AnggotaJemaat::where('status_keanggotaan', 'Aktif')->firstOrFail();
        $data = array_merge($anggota->only(['nama_lengkap', 'jemaat_id', 'jenis_kelamin', 'kategori_keanggotaan']), ['status_keanggotaan' => 'Meninggal']);

        $this->actingAs($this->admin)->put(route('admin.anggota-jemaat.update', $anggota), $data)->assertSessionHasErrors('tanggal_meninggal');

        $this->put(route('admin.anggota-jemaat.update', $anggota), $data + ['tanggal_meninggal' => '2026-01-05', 'tempat_pemakaman' => 'TPU Uji'])
            ->assertSessionHasNoErrors();

        $anggota->refresh();
        $this->assertSame('Meninggal', $anggota->status_keanggotaan);
        $this->assertSame('2026-01-05', substr((string) $anggota->tanggal_meninggal, 0, 10));

        $riwayat = RiwayatAnggota::where('anggota_jemaat_id', $anggota->id)->where('aksi', 'diubah')->latest('id')->firstOrFail();
        $this->assertArrayHasKey('status_keanggotaan', $riwayat->perubahan);

        $mutasi = Hitungan::mutasiWarga([$anggota->jemaat_id], 2026);
        $this->assertSame(1, (int) $mutasi[$anggota->jemaat_id]->meninggal);
    }

    public function test_pengingat_menyaring_anggota_tanpa_sektor(): void
    {
        $anggota = AnggotaJemaat::where('status_keanggotaan', 'Aktif')->firstOrFail();
        // Warga lain dilengkapi dulu, supaya hanya satu nama tersaring dan hasilnya tidak bergantung pada pembagian halaman.
        AnggotaJemaat::query()->update(['sektor_pelayanan' => 'Sektor Uji', 'unit_pelayanan' => 'Unit Uji']);
        $anggota->refresh()->update(['sektor_pelayanan' => null]);

        $this->actingAs($this->admin)->get(route('admin.anggota-jemaat.index', ['perlu' => 'tanpa_sektor']))
            ->assertOk()->assertSee($anggota->nama_lengkap);
    }

    public function test_total_jiwa_konsisten_dengan_angka_resmi_per_jemaat(): void
    {
        $total = Hitungan::totalJemaat(Jemaat::query());
        $jumlah = Jemaat::all()->sum(fn ($j) => Hitungan::resmi($j)->jiwa);
        $this->assertSame($jumlah, $total->jiwa);
    }

    public function test_struktur_mps_ketua_wajib_pendeta_dan_masuk_kop(): void
    {
        $pendeta = Pegawai::where('jenis_pegawai', 'Pendeta')->firstOrFail();
        $bukanPendeta = Pegawai::create([
            'nipg' => 'UJI-001', 'nama_lengkap' => 'Pegawai Tata Usaha', 'jenis_kelamin' => 'L', 'tanggal_lahir' => '1985-01-01', 'tempat_lahir' => 'Fakfak',
            'jenis_pegawai' => 'Tenaga Administrasi', 'status_kepegawaian' => 'Organik', 'status_aktif' => 'Aktif',
        ]);

        $this->actingAs($this->admin)->post(route('admin.struktur.store'), [
            'lingkup' => 'sinode', 'badan' => 'MPS', 'jabatan' => 'Ketua', 'pegawai_id' => $bukanPendeta->id,
            'periode_mulai' => 2022, 'periode_selesai' => 2027, 'aktif' => 1,
        ])->assertSessionHasErrors();

        $this->post(route('admin.struktur.store'), [
            'lingkup' => 'sinode', 'badan' => 'MPS', 'jabatan' => 'Ketua', 'pegawai_id' => $pendeta->id,
            'periode_mulai' => 2022, 'periode_selesai' => 2027, 'aktif' => 1,
        ])->assertSessionHasNoErrors();

        Kop::lupakan();
        $this->assertSame($pendeta->nipg, Kop::pejabat('sinode', 'Ketua')?->nipg);
        $this->get(route('admin.struktur.index'))->assertOk()->assertSee($pendeta->nama_lengkap);
        $this->get(route('struktur.publik'))->assertOk()->assertSee($pendeta->nama_lengkap);
    }

    public function test_templat_ekspor_impor_anggota_bolak_balik(): void
    {
        $this->actingAs($this->admin);
        $this->get(route('admin.anggota-jemaat.export', ['template' => 'yes']))->assertOk();
        $this->get(route('admin.anggota-jemaat.export'))->assertOk();

        $jemaat = Jemaat::has('anggotaJemaat')->firstOrFail();
        $kepala = AnggotaJemaat::where('jemaat_id', $jemaat->id)->firstOrFail();
        $kepala->update(['status_dalam_keluarga' => 'Kepala Keluarga', 'tanggal_lahir' => '1980-02-03', 'nik' => '9101010101010001']);
        $jumlahAwal = AnggotaJemaat::where('jemaat_id', $jemaat->id)->count();

        $berkas = tempnam(sys_get_temp_dir(), 'agt').'.xlsx';
        file_put_contents($berkas, Excel::raw(new AnggotaJemaatExport(null, null, $jemaat->id), \Maatwebsite\Excel\Excel::XLSX));

        $impor = new AnggotaJemaatImport($jemaat->id);
        Excel::import($impor, $berkas);
        @unlink($berkas);

        $this->assertSame(0, $impor->baru, implode(' ', $impor->dilewati));
        $this->assertSame($jumlahAwal, AnggotaJemaat::where('jemaat_id', $jemaat->id)->count());
        $this->assertSame('Kepala Keluarga', $kepala->fresh()->status_dalam_keluarga);
        $this->assertSame('1980-02-03', substr((string) $kepala->fresh()->tanggal_lahir, 0, 10));
    }

    public function test_templat_ekspor_impor_jemaat_bolak_balik(): void
    {
        $this->actingAs($this->admin);
        $this->get(route('admin.jemaat.export', ['template' => 'yes']))->assertOk()->assertDownload('templat_impor_jemaat.xlsx');

        $jumlahAwal = Jemaat::count();
        $berkas = tempnam(sys_get_temp_dir(), 'jmt').'.xlsx';
        file_put_contents($berkas, Excel::raw(new JemaatExport(), \Maatwebsite\Excel\Excel::XLSX));

        $impor = new JemaatImport();
        Excel::import($impor, $berkas);
        @unlink($berkas);

        $this->assertSame(0, $impor->baru, implode(' ', $impor->dilewati));
        $this->assertSame($jumlahAwal, $impor->diperbarui);
        $this->assertSame($jumlahAwal, Jemaat::count());
    }
}
