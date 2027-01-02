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

        $kepala->update(['alamat_lengkap' => '=1+1 <Jalan> & "Gereja"']);
        $ekspor = new AnggotaJemaatExport(null, null, $jemaat->id);
        $berkas = \App\Support\XlsxAlir::tulis($ekspor->headings(), $ekspor->baris());
        $lembar = \PhpOffice\PhpSpreadsheet\IOFactory::createReader('Xlsx')->load($berkas)->getActiveSheet();
        $this->assertSame($jumlahAwal + 1, $lembar->getHighestDataRow());
        $isi = collect($lembar->toArray())->flatten();
        $this->assertTrue($isi->contains('9101010101010001'), 'NIK tetap 16 digit');
        $this->assertTrue($isi->contains('=1+1 <Jalan> & "Gereja"'), 'isian berawalan = tetap teks, bukan rumus');

        $impor = new AnggotaJemaatImport($jemaat->id);
        Excel::import($impor, $berkas, null, \Maatwebsite\Excel\Excel::XLSX);
        @unlink($berkas);

        $this->assertSame(0, $impor->baru, implode(' ', $impor->dilewati));
        $this->assertSame($jumlahAwal, AnggotaJemaat::where('jemaat_id', $jemaat->id)->count());
        $this->assertSame('Kepala Keluarga', $kepala->fresh()->status_dalam_keluarga);
        $this->assertSame('1980-02-03', substr((string) $kepala->fresh()->tanggal_lahir, 0, 10));
    }

    public function test_impor_anggota_mengikat_keluarga_dan_tidak_menimpa_orang_senama(): void
    {
        $jemaat = Jemaat::firstOrFail();
        $baris = collect([
            ['nama_lengkap' => 'Uji Senama', 'kode_keluarga_internal' => 'LAMA-1', 'status_dalam_keluarga' => 'Kepala Keluarga', 'tanggal_lahir' => '1970-01-02', 'jenis_kelamin' => 'L'],
            ['nama_lengkap' => 'Uji Senama', 'kode_keluarga_internal' => 'LAMA-2', 'tanggal_lahir' => null],
            ['nama_lengkap' => 'Uji Senama', 'kode_keluarga_internal' => 'LAMA-3', 'tanggal_lahir' => null],
            ['nama_lengkap' => 'Uji Senama', 'kode_keluarga_internal' => 'LAMA-1', 'tanggal_lahir' => '1970-01-02', 'jenis_kelamin' => 'P'],
            ['nama_lengkap' => 'Uji Anak', 'kode_keluarga_internal' => 'LAMA-1', 'status_dalam_keluarga' => 'Anak', 'tanggal_lahir' => '2001-01-02'],
            ['nama_lengkap' => 'Uji Anak', 'telepon' => '0811', 'tanggal_lahir' => '2001-01-02'],
        ])->map(fn ($b) => collect($b));

        $impor = new AnggotaJemaatImport($jemaat->id);
        $impor->collection($baris);
        $this->assertSame([5, 1], [$impor->baru, $impor->diperbarui], implode(' ', $impor->dilewati));

        // Berkas yang sama diimpor lagi: tidak ada orang baru dan tiap orang tetap di keluarganya.
        $lagi = new AnggotaJemaatImport($jemaat->id);
        $lagi->collection($baris);
        $this->assertSame([0, 6], [$lagi->baru, $lagi->diperbarui], implode(' ', $lagi->dilewati));

        $anak = AnggotaJemaat::where('nama_lengkap', 'Uji Anak')->sole();
        $this->assertSame('0811', $anak->telepon);
        $this->assertCount(3, \App\Support\Keluarga::anggota($anak));
        $this->assertSame(['LAMA-1', 'LAMA-1', 'LAMA-2', 'LAMA-3'], AnggotaJemaat::where('nama_lengkap', 'Uji Senama')->orderBy('kode_keluarga_internal')->pluck('kode_keluarga_internal')->all());
    }

    public function test_impor_data_lama_tidak_merusak_data_web_dan_mendaftarkan_sektor(): void
    {
        $jemaat = Jemaat::firstOrFail();
        $sektor = \App\Models\SektorUnit::create(['jemaat_id' => $jemaat->id, 'jenis' => 'sektor', 'nama' => 'Sektor Galilea']);
        $web = AnggotaJemaat::create(['jemaat_id' => $jemaat->id, 'nama_lengkap' => 'Impor Ayah', 'tanggal_lahir' => '1970-01-02', 'nomor_kk' => '9203011504189999',
            'status_dalam_keluarga' => 'Kepala Keluarga', 'sektor_pelayanan' => 'Sektor Web', 'unit_pelayanan' => 'Unit Web', 'telepon' => '0812', 'status_keanggotaan' => 'Aktif']);
        $wafat = AnggotaJemaat::create(['jemaat_id' => $jemaat->id, 'nama_lengkap' => 'Impor Wafat', 'tanggal_lahir' => '1950-01-02', 'status_keanggotaan' => 'Meninggal', 'tanggal_meninggal' => '2026-05-01', 'sektor_pelayanan' => 'Sektor Web']);
        $baris = collect([
            ['nama_lengkap' => 'IMPOR  AYAH', 'tanggal_lahir' => '1970-01-02', 'kode_keluarga_internal' => 'LAMA-1', 'status_dalam_keluarga' => 'Kepala Keluarga', 'telepon' => '0899', 'tempat_lahir' => 'Fakfak', 'sektor_pelayanan' => 'Sektor Lama', 'unit_pelayanan' => 'Unit Lama'],
            ['nama_lengkap' => 'Impor Anak', 'tanggal_lahir' => '2001-01-02', 'kode_keluarga_internal' => 'LAMA-1', 'status_dalam_keluarga' => 'Anak', 'sektor_pelayanan' => 'Sektor Lama'],
            ['nama_lengkap' => 'Impor Wafat', 'tanggal_lahir' => '1950-01-02', 'status_keanggotaan' => 'Aktif', 'sektor_pelayanan' => ''],
            ['nama_lengkap' => 'Impor Lain', 'kode_keluarga_internal' => 'LAMA-2', 'sektor_pelayanan' => 'SEKTOR GALILEA', 'unit_pelayanan' => 'Unit 1'],
            ['nama_lengkap' => 'Impor Lain Dua', 'kode_keluarga_internal' => 'LAMA-3', 'sektor_pelayanan' => 'Efata'],
        ])->map(fn ($b) => collect($b));
        // Terdaftar: Efata, Unit 1, serta Sektor Web dan Unit Web yang dipakai keluarga di web.
        $impor = new AnggotaJemaatImport($jemaat->id, true);
        $impor->collection($baris);
        $this->assertSame([3, 2, 4], [$impor->baru, $impor->diperbarui, $impor->sektorBaru], implode(' ', $impor->dilewati));

        $this->assertSame(['Impor Ayah', '0812', 'Fakfak', 'Sektor Web', 'Unit Web', '9203011504189999', null],
            array_values($web->fresh()->only(['nama_lengkap', 'telepon', 'tempat_lahir', 'sektor_pelayanan', 'unit_pelayanan', 'nomor_kk', 'kode_keluarga_internal'])));
        $this->assertSame(['Meninggal', '2026-05-01'], [$wafat->fresh()->status_keanggotaan, substr((string) $wafat->fresh()->tanggal_meninggal, 0, 10)]);
        $anak = AnggotaJemaat::where('nama_lengkap', 'Impor Anak')->sole();
        $this->assertSame(['9203011504189999', 'Sektor Web', 'Unit Web'], array_values($anak->only(['nomor_kk', 'sektor_pelayanan', 'unit_pelayanan'])), 'Ikut keluarga versi web');
        $this->assertSame(['Sektor Galilea', 'Unit 1'], array_values(AnggotaJemaat::where('nama_lengkap', 'Impor Lain')->sole()->only(['sektor_pelayanan', 'unit_pelayanan'])));
        $this->assertSame(['Unit 1'], $sektor->unit()->pluck('nama')->all());
        $this->assertSame(['Efata', 'Sektor Galilea'], \App\Models\SektorUnit::where('jemaat_id', $jemaat->id)->where('jenis', 'sektor')->whereIn('nama', ['Efata', 'Sektor Galilea', 'Sektor Lama'])->orderBy('nama')->pluck('nama')->all());

        // Nomor induk milik orang lain di web tidak diambil alih, dan orangnya tetap masuk.
        $web->update(['nomor_buku_induk' => 'UJI-01-00001']);
        $nomor = new AnggotaJemaatImport($jemaat->id, true);
        $nomor->collection(collect([
            collect(['nama_lengkap' => 'Impor Nomor', 'nomor_buku_induk' => 'UJI-01-00001', 'no_kk_jemaat' => 'UJI-01-KK-0001']),
            collect(['nama_lengkap' => 'Impor Nomor Dua', 'nomor_buku_induk' => 'UJI-01-00002', 'no_kk_jemaat' => 'UJI-01-KK-0001']),
        ]));
        $this->assertSame([2, 1], [$nomor->baru, count($nomor->dilewati)]);
        $this->assertSame('Impor Ayah', $web->fresh()->nama_lengkap);
        $satu = AnggotaJemaat::where('nama_lengkap', 'Impor Nomor')->sole();
        $this->assertSame([null, 'UJI-01-KK-0001'], array_values($satu->only(['nomor_buku_induk', 'kode_keluarga_internal'])));
        $this->assertSame('UJI-01-00002', AnggotaJemaat::where('nama_lengkap', 'Impor Nomor Dua')->sole()->nomor_buku_induk);
        $this->actingAs($this->admin)->get(route('admin.anggota-jemaat.show', $satu))->assertOk()->assertSee('UJI-01-KK-0001');

        // Cara timpa: isi berkas dipakai, kolom kosong tetap tidak menghapus.
        (new AnggotaJemaatImport($jemaat->id))->collection(collect([collect(['nama_lengkap' => 'Impor Ayah', 'tanggal_lahir' => '1970-01-02', 'telepon' => '0899', 'sektor_pelayanan' => ''])]));
        $this->assertSame(['0899', 'Sektor Web'], array_values($web->fresh()->only(['telepon', 'sektor_pelayanan'])));
        $this->actingAs($this->admin)->get(route('admin.anggota-jemaat.import-form'))->assertOk()->assertSee('Lengkapi yang kosong saja');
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
