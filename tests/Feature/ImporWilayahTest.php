<?php

namespace Tests\Feature;

use App\Exports\JemaatExport;
use App\Exports\KlasisExport;
use App\Imports\JemaatImport;
use App\Imports\KlasisImport;
use App\Models\AnggotaJemaat;
use App\Models\Jemaat;
use App\Models\Klasis;
use Database\Seeders\BersihkanWilayahSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class ImporWilayahTest extends TestCase
{
    use RefreshDatabase;

    public function test_bersihkan_daftar_keliru_lalu_impor_daftar_resmi_tanpa_dobel(): void
    {
        $fakfak = Klasis::create(['nama_klasis' => 'Klasis Fakfak', 'kode_klasis' => 'K-001', 'pusat_klasis' => 'Kota Fakfak']);
        $weri = Jemaat::create(['nama_jemaat' => 'Jemaat GPI Papua Eden Weri Fakfak', 'klasis_id' => $fakfak->id, 'kode_jemaat' => 'J-2025-AB12', 'alamat_gereja' => 'Distrik Weri']);
        AnggotaJemaat::create(['nama_lengkap' => 'Warga Weri', 'jemaat_id' => $weri->id]);
        $keliru = Jemaat::create(['nama_jemaat' => 'Jemaat GPI Papua Keliru', 'klasis_id' => $fakfak->id, 'kode_jemaat' => 'J-2025-CD34']);
        $jayapura = Klasis::create(['nama_klasis' => 'Klasis Jayapura', 'kode_klasis' => 'K-003']);
        $animHa = Klasis::create(['nama_klasis' => 'Klasis Anim-Ha', 'kode_klasis' => 'K-023']);

        $this->seed(BersihkanWilayahSeeder::class);
        $this->assertNull($keliru->fresh());
        $this->assertNull($jayapura->fresh());
        $this->assertNotNull($animHa->fresh());
        $this->assertNotNull($weri->fresh(), 'yang sudah dipakai data tidak dihapus');

        foreach ([1, 2] as $putaran) {
            $this->impor(new KlasisImport, KlasisExport::KOLOM, [['nama_klasis' => 'KLASIS FAKFAK', 'kode_klasis' => 'FFK'], ['nama_klasis' => 'KLASIS NABIRE', 'kode_klasis' => 'NBR']]);
            $this->impor(new JemaatImport, JemaatExport::KOLOM, [
                ['nama_klasis' => 'KLASIS FAKFAK', 'nama_jemaat' => 'JEMAAT EDEN WERI', 'kode_jemaat' => 'FFK-05'],
                ['nama_klasis' => 'KLASIS NABIRE', 'nama_jemaat' => 'JEMAAT EFRATA NABIRE', 'kode_jemaat' => 'NBR-02'],
            ]);
            $this->assertSame([3, 2], [Klasis::count(), Jemaat::count()], "putaran $putaran");
        }

        $this->assertSame(['KLASIS FAKFAK', 'FFK', 'Kota Fakfak'], array_values($fakfak->fresh()->only(['nama_klasis', 'kode_klasis', 'pusat_klasis'])));
        $this->assertSame(['JEMAAT EDEN WERI', 'FFK-05', 'Distrik Weri'], array_values($weri->fresh()->only(['nama_jemaat', 'kode_jemaat', 'alamat_gereja'])));

        $this->seed(BersihkanWilayahSeeder::class);
        $this->assertSame([3, 2], [Klasis::count(), Jemaat::count()], 'daftar resmi tidak ikut terhapus');
    }

    private function impor(object $import, array $kolom, array $baris): void
    {
        $buku = new Spreadsheet;
        $buku->getActiveSheet()->fromArray([array_map(fn ($k) => is_array($k) ? $k[0] : $k, array_values($kolom)), ...array_map(fn ($b) => array_map(fn ($k) => $b[$k] ?? null, array_keys($kolom)), $baris)]);
        $jalur = tempnam(sys_get_temp_dir(), 'wil').'.xlsx';
        (new Xlsx($buku))->save($jalur);
        Excel::import($import, $jalur);
        @unlink($jalur);
        $this->assertSame([], $import->dilewati);
    }

    public function test_impor_klasis_mengisi_titik_kantor(): void
    {
        $tetap = Klasis::create(['nama_klasis' => 'KLASIS KAIMANA', 'kode_klasis' => 'KMN', 'latitude' => '-3.5', 'longitude' => '133.5']);
        $i = new KlasisImport;
        $this->impor($i, KlasisExport::KOLOM, [
            ['nama_klasis' => 'KLASIS FAKFAK', 'kode_klasis' => 'FFK', 'latitude' => '-2,926', 'longitude' => 132.297, 'titik_perkiraan' => 'Ya'],
            ['nama_klasis' => 'KLASIS KAIMANA', 'kode_klasis' => 'KMN', 'latitude' => -3.6, 'longitude' => 133.7, 'titik_perkiraan' => 'Ya'],
        ]);
        $ffk = Klasis::where('kode_klasis', 'FFK')->first();
        $this->assertSame(['-2.926', '132.297', true], [(string) $ffk->latitude, (string) $ffk->longitude, (bool) $ffk->titik_perkiraan]);
        $this->assertSame('-3.5', (string) $tetap->fresh()->latitude, 'Titik perkiraan tidak menggeser titik yang ada');
        $i->collection(collect([collect(['nama_klasis' => 'KLASIS SALAH', 'kode_klasis' => 'SLH', 'latitude' => '-2.9'])]));
        $this->assertCount(1, $i->dilewati);
        $this->assertFalse(Klasis::where('kode_klasis', 'SLH')->exists());
    }

    public function test_impor_jemaat_mengisi_titik_peta(): void
    {
        $k = Klasis::create(['nama_klasis' => 'KLASIS FAKFAK', 'kode_klasis' => 'FFK']);
        $tetap = Jemaat::create(['klasis_id' => $k->id, 'nama_jemaat' => 'JEMAAT BETHEL', 'kode_jemaat' => 'FFK-01', 'koordinat_gps' => '-2.9, 132.2', 'alamat_gereja' => 'Jalan Yos Sudarso', 'status_jemaat' => 'Mandiri', 'jenis_jemaat' => 'Umum']);
        $i = new JemaatImport;
        $this->impor($i, JemaatExport::KOLOM, [
            ['nama_klasis' => 'KLASIS FAKFAK', 'nama_jemaat' => 'JEMAAT BETHEL', 'kode_jemaat' => 'FFK-01', 'alamat_gereja' => 'Fakfak', 'koordinat_gps' => '-2.5, 132.5', 'titik_perkiraan' => 'Ya'],
            ['nama_klasis' => 'KLASIS FAKFAK', 'nama_jemaat' => 'JEMAAT EDEN WERI', 'kode_jemaat' => 'FFK-05', 'koordinat_gps' => '-3.198, 132.656', 'titik_perkiraan' => 'Ya'],
            ['nama_klasis' => 'KLASIS FAKFAK', 'nama_jemaat' => 'JEMAAT PNIEL', 'kode_jemaat' => 'FFK-13', 'koordinat_gps' => '-2,9296; 132,2782'],
        ]);
        $i->collection(collect([collect(['nama_klasis' => 'KLASIS FAKFAK', 'nama_jemaat' => 'JEMAAT SALAH', 'kode_jemaat' => 'FFK-99', 'koordinat_gps' => 'dekat pasar'])]));

        $this->assertSame('-2.9, 132.2', $tetap->fresh()->koordinat_gps, 'Titik perkiraan tidak menggeser titik yang ada');
        $this->assertSame('Jalan Yos Sudarso', $tetap->fresh()->alamat_gereja);
        $weri = Jemaat::where('kode_jemaat', 'FFK-05')->first();
        $this->assertSame(['-3.198, 132.656', true], [$weri->koordinat_gps, (bool) $weri->titik_perkiraan]);
        $pniel = Jemaat::where('kode_jemaat', 'FFK-13')->first();
        $this->assertSame(['-2.9296, 132.2782', false], [$pniel->koordinat_gps, (bool) $pniel->titik_perkiraan]);
        $this->assertSame(1, count($i->dilewati));
        $this->assertFalse(Jemaat::where('kode_jemaat', 'FFK-99')->exists());
    }

    public function test_impor_satu_folder_sekaligus_dan_aman_diulang(): void
    {
        $folder = sys_get_temp_dir().DIRECTORY_SEPARATOR.'impor-'.uniqid();
        $tulis = function (string $nama, array $kolom, array $baris) use ($folder) {
            is_dir(dirname("$folder/$nama")) || mkdir(dirname("$folder/$nama"), 0700, true);
            $buku = new Spreadsheet;
            $buku->getActiveSheet()->fromArray([array_map(fn ($k) => is_array($k) ? $k[0] : $k, array_values($kolom)), ...array_map(fn ($b) => array_map(fn ($k) => $b[$k] ?? null, array_keys($kolom)), $baris)]);
            (new Xlsx($buku))->save("$folder/$nama");
        };
        $orang = ['nama_lengkap' => 'Nama Lengkap', 'tanggal_lahir' => 'Tanggal Lahir', 'jenis_kelamin' => 'Jenis Kelamin'];
        $tulis('01 IMPOR KLASIS.xlsx', KlasisExport::KOLOM, [['nama_klasis' => 'KLASIS FAKFAK', 'kode_klasis' => 'FFK']]);
        $tulis('02 IMPOR JEMAAT.xlsx', JemaatExport::KOLOM, [
            ['nama_klasis' => 'KLASIS FAKFAK', 'nama_jemaat' => 'JEMAAT EDEN WERI', 'kode_jemaat' => 'FFK-05'],
            ['nama_klasis' => 'KLASIS FAKFAK', 'nama_jemaat' => 'JEMAAT PNIEL', 'kode_jemaat' => 'FFK-13'],
        ]);
        $tulis('04 IMPOR ANGGOTA JEMAAT/KLASIS FAKFAK/FFK-05 JEMAAT EDEN WERI.xlsx', $orang, [['nama_lengkap' => 'Warga Satu', 'tanggal_lahir' => '1980-01-02', 'jenis_kelamin' => 'L'], ['nama_lengkap' => 'Warga Dua', 'tanggal_lahir' => '1982-03-04', 'jenis_kelamin' => 'P']]);
        // Kode yang di web menunjuk jemaat lain tidak boleh dimasuki warga dari berkas ini.
        $tulis('04 IMPOR ANGGOTA JEMAAT/KLASIS FAKFAK/FFK-13 JEMAAT LAIN.xlsx', $orang, [['nama_lengkap' => 'Warga Salah Alamat']]);

        $this->artisan('data:impor', ['folder' => $folder, '--lihat' => true])->assertSuccessful();
        $this->artisan('data:impor', ['folder' => $folder])->expectsConfirmation('Impor ke database ini?', 'no')->assertFailed();
        $this->assertSame(0, Klasis::where('kode_klasis', 'FFK')->count());

        $lama = glob(storage_path('app/catatan-impor-*.txt'));
        foreach ([1, 2] as $putaran) {
            $this->artisan('data:impor', ['folder' => $folder, '--ya' => true])->expectsOutputToContain('FFK-13 di web bernama JEMAAT PNIEL')->assertFailed();
            $this->assertSame(['Warga Dua', 'Warga Satu'], AnggotaJemaat::orderBy('nama_lengkap')->pluck('nama_lengkap')->map(fn ($n) => ucwords(strtolower($n)))->all(), "putaran $putaran");
        }
        unlink("$folder/04 IMPOR ANGGOTA JEMAAT/KLASIS FAKFAK/FFK-13 JEMAAT LAIN.xlsx");
        $this->artisan('data:impor', ['folder' => $folder, '--klasis' => 'FFK', '--ya' => true])->assertSuccessful();
        $this->assertSame(2, AnggotaJemaat::count());

        array_map('unlink', array_diff(glob(storage_path('app/catatan-impor-*.txt')), $lama));
        (new \Illuminate\Filesystem\Filesystem)->deleteDirectory($folder);
    }
}
