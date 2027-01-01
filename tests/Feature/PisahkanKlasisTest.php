<?php

namespace Tests\Feature;

use App\Models\AnggotaJemaat;
use App\Models\Jemaat;
use App\Models\Klasis;
use App\Models\Pegawai;
use App\Models\User;
use Database\Seeders\DataPublikSeeder;
use Database\Seeders\PisahkanKlasisSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PisahkanKlasisTest extends TestCase
{
    use RefreshDatabase;

    private function pegawai(string $nama, Klasis $k, array $isi = []): Pegawai
    {
        return Pegawai::create($isi + ['nipg' => 'P'.crc32($nama), 'nama_lengkap' => $nama, 'klasis_id' => $k->id, 'jenis_pegawai' => 'Pendeta', 'status_kepegawaian' => 'Organik', 'status_aktif' => 'Aktif', 'tempat_lahir' => 'Fakfak', 'tanggal_lahir' => '1980-01-01', 'jenis_kelamin' => 'L']);
    }

    public function test_klasis_gabungan_dipisah_bersama_jemaat_warga_dan_pegawainya(): void
    {
        $bidang = fn ($x) => [[[$x, -2], [$x + 1, -2], [$x + 1, -3], [$x, -2]]];
        $jpr = Klasis::create(['nama_klasis' => 'KLASIS JAYAPURA-NABIRE', 'kode_klasis' => 'JPR', 'arsiran_peta' => \App\Support\PetaWilayah::bersihkan(json_encode(['type' => 'MultiPolygon', 'coordinates' => [$bidang(135), $bidang(140)]]))]);
        $srg = Klasis::create(['nama_klasis' => 'KLASIS SORONG-MANOKWARI', 'kode_klasis' => 'SRG']);
        $elim = Jemaat::create(['nama_jemaat' => 'JEMAAT ELIM ABEPURA', 'klasis_id' => $jpr->id, 'kode_jemaat' => 'JPR-05']);
        $efrata = Jemaat::create(['nama_jemaat' => 'JEMAAT EFRATA NABIRE', 'klasis_id' => $jpr->id, 'kode_jemaat' => 'JPR-04']);
        $solafide = Jemaat::create(['nama_jemaat' => 'JEMAAT SOLAFIDE', 'klasis_id' => $srg->id, 'kode_jemaat' => 'SRG-06', 'alamat_gereja' => 'Manokwari']);
        $karmel = Jemaat::create(['nama_jemaat' => 'JEMAAT KARMEL', 'klasis_id' => $srg->id, 'kode_jemaat' => 'SRG-05', 'alamat_gereja' => 'Jl. Manokwari, Sorong']);
        $warga = AnggotaJemaat::create(['nama_lengkap' => 'Warga Efrata', 'jemaat_id' => $efrata->id, 'nomor_buku_induk' => 'JPR-04-00012', 'kode_keluarga_internal' => 'JPR-04-KK-0003']);
        $tetap = AnggotaJemaat::create(['nama_lengkap' => 'Warga Elim', 'jemaat_id' => $elim->id, 'nomor_buku_induk' => 'JPR-05-00012']);

        Role::findOrCreate('Pendeta');
        $akun = User::factory()->create(['klasis_id' => $jpr->id]);
        $akun->assignRole('Pendeta');
        $dafNabire = $this->pegawai('Pdt Daftar Nabire', $jpr, ['user_id' => $akun->id, 'catatan_khusus' => 'Daftar Pegawai GPI Papua: Klasis Nabire (Pdt. X).']);
        $ibadah = $this->pegawai('Pdt Ibadah Efrata', $jpr, ['jemaat_ibadah_id' => $efrata->id, 'catatan_khusus' => 'Nomor Buku Induk JPR-04-00002']);
        $dafSorong = $this->pegawai('Pdt Daftar Sorong', $srg, ['jemaat_ibadah_id' => $solafide->id, 'catatan_khusus' => 'Daftar Pegawai GPI Papua: Klasis Sorong (Pdt. Y).']);
        $ragu = $this->pegawai('Pdt Tanpa Dasar', $jpr, ['catatan_khusus' => 'tempat tugas 2021: KLASIS JAYAPURA-NABIRE']);

        foreach ([1, 2] as $putaran) {
            $this->seed(PisahkanKlasisSeeder::class);
            $this->assertSame(4, Klasis::count(), "putaran $putaran");
        }

        $nbr = Klasis::where('kode_klasis', 'NBR')->first();
        $mkw = Klasis::where('kode_klasis', 'MKW')->first();
        $this->assertSame(['KLASIS JAYAPURA', 'KLASIS SORONG', 'KLASIS NABIRE', 'KLASIS MANOKWARI'], [$jpr->fresh()->nama_klasis, $srg->fresh()->nama_klasis, $nbr->nama_klasis, $mkw->nama_klasis]);
        $this->assertSame([$nbr->id, 'NBR-02'], [$efrata->fresh()->klasis_id, $efrata->fresh()->kode_jemaat]);
        $this->assertSame([$mkw->id, 'MKW-01'], [$solafide->fresh()->klasis_id, $solafide->fresh()->kode_jemaat]);
        $this->assertSame([$jpr->id, $srg->id], [$elim->fresh()->klasis_id, $karmel->fresh()->klasis_id]);
        $this->assertSame(['NBR-02-00012', 'NBR-02-KK-0003'], [$warga->fresh()->nomor_buku_induk, $warga->fresh()->kode_keluarga_internal]);
        $this->assertSame('JPR-05-00012', $tetap->fresh()->nomor_buku_induk);
        $this->assertSame([$nbr->id, $nbr->id, $srg->id, $jpr->id], array_map(fn ($p) => $p->fresh()->klasis_id, [$dafNabire, $ibadah, $dafSorong, $ragu]));
        $this->assertSame($nbr->id, $akun->fresh()->klasis_id);
        $this->assertSame('Nomor Buku Induk NBR-02-00002', $ibadah->fresh()->catatan_khusus);

        $x = fn (Klasis $k) => json_decode($k->fresh()->arsiran_peta, true)['features'][0]['geometry']['coordinates'][0][0][0][0];
        $this->assertEquals([140, 135], [$x($jpr), $x($nbr)]);

        $this->seed(DataPublikSeeder::class);
        $this->assertNotNull($mkw->fresh()->arsiran_peta);
        $this->assertSame('Nabire', $efrata->fresh()->alamat_gereja);
    }

    public function test_data_baru_tanpa_klasis_gabungan_tidak_diubah(): void
    {
        $this->seed(PisahkanKlasisSeeder::class);
        $this->assertSame(0, Klasis::count());

        $jpr = Klasis::create(['nama_klasis' => 'KLASIS JAYAPURA', 'kode_klasis' => 'JPR']);
        $nbr = Klasis::create(['nama_klasis' => 'KLASIS NABIRE', 'kode_klasis' => 'NBR']);
        $ganda = Jemaat::create(['nama_jemaat' => 'JEMAAT EFRATA NABIRE', 'klasis_id' => $jpr->id, 'kode_jemaat' => 'JPR-04']);
        Jemaat::create(['nama_jemaat' => 'JEMAAT EFRATA NABIRE', 'klasis_id' => $nbr->id, 'kode_jemaat' => 'NBR-02']);

        $this->seed(PisahkanKlasisSeeder::class);
        $this->assertSame([2, 2], [Klasis::count(), Jemaat::count()]);
        $this->assertSame('JPR-04', $ganda->fresh()->kode_jemaat, 'jemaat ganda dilaporkan, tidak ditimpa');
    }
}
