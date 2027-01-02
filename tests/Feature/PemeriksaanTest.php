<?php

namespace Tests\Feature;

use App\Models\AnggotaJemaat;
use App\Models\Jemaat;
use App\Models\StrukturOrganisasi;
use App\Models\SuratMasuk;
use App\Models\User;
use App\Support\Kop;
use App\Support\Pemeriksaan;
use App\Support\Wilayah;
use Database\Seeders\DataContohSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Halaman Pemeriksaan Sistem: hanya Super Admin, hanya membaca, dan menemukan masalah yang sengaja dibuat. */
class PemeriksaanTest extends TestCase
{
    use RefreshDatabase;

    private function pengguna(string $peran, array $isi = []): User
    {
        $u = User::create($isi + ['name' => $peran, 'email' => Str::random(8).'@contoh.test', 'password' => bcrypt('rahasia123')]);
        $u->assignRole($peran);
        Wilayah::reset();

        return $u;
    }

    private function masalah(string $kode): string
    {
        return collect(Pemeriksaan::jalankan($kode))->where('status', '!=', 'ok')->pluck('teks')->implode("\n");
    }

    public function test_pemeriksaan(): void
    {
        $this->withoutMockingConsoleOutput(); // keluaran perintah keamanan:periksa dibaca sungguhan
        Storage::fake('public');
        Storage::fake('privat');
        Kop::lupakan();
        StrukturOrganisasi::lupakan();
        $this->seed([RolesAndPermissionsSeeder::class, DataContohSeeder::class]);
        $url = fn (string $k) => route('admin.pemeriksaan.jalankan', $k);

        // Hanya Super Admin.
        $this->actingAs($this->pengguna('Admin Sinode'));
        $this->get(route('admin.pemeriksaan.index'))->assertForbidden();
        $this->post($url('server'))->assertForbidden();

        $this->actingAs($this->pengguna('Super Admin'));
        $this->get(route('admin.pemeriksaan.index'))->assertOk()->assertSee('Periksa semua')->assertSee('Menu Persuratan');
        $this->post($url('tidak-ada'))->assertNotFound();

        $this->assertTrue(collect($this->post($url('server'))->json('hasil'))->contains(fn ($h) => str_starts_with($h['teks'], 'OPcache')));

        // Tiap tombol berjalan tanpa terhenti dan tidak mengubah data.
        DB::enableQueryLog();
        foreach (array_keys(Pemeriksaan::DAFTAR) as $kode) {
            $hasil = $this->post($url($kode))->assertOk()->json('hasil');
            $this->assertNotEmpty($hasil, $kode);
            foreach ($hasil as $h) {
                $this->assertContains($h['status'], ['ok', 'awas', 'galat']);
                $this->assertStringNotContainsString('Pemeriksaan berhenti', $h['teks'], $kode);
            }
        }
        $ubah = collect(DB::getQueryLog())->pluck('query')->filter(fn ($q) => preg_match('/^\s*(insert|update|delete|alter|drop|create|truncate)/i', $q));
        $this->assertSame([], $ubah->values()->all());

        // Masalah yang dibuat harus ditemukan.
        $jemaat = Jemaat::firstOrFail();
        [$a, $b] = AnggotaJemaat::take(2)->get()->all();
        DB::table('anggota_jemaat')->whereIn('id', [$a->id, $b->id])->update(['nama_lengkap' => 'Kembar Uji', 'tanggal_lahir' => '1990-01-01', 'status_keanggotaan' => 'Aktif']);
        $this->assertStringContainsString('1 nama dan tanggal lahir yang sama: Kembar Uji', $this->masalah('anggota'));

        $this->assertStringNotContainsString('tanpa klasis', $this->masalah('pengguna'));
        $this->pengguna('Admin Klasis');
        $this->assertStringContainsString('akun klasis tanpa klasis', $this->masalah('pengguna'));

        $baris = ['lingkup' => 'jemaat', 'jemaat_id' => $jemaat->id, 'badan' => 'Majelis Jemaat', 'aktif' => true, 'anggota_jemaat_id' => $a->id];
        StrukturOrganisasi::create($baris + ['jabatan' => 'Ketua']);
        StrukturOrganisasi::create(['badan' => 'Bidang'] + $baris + ['jabatan' => 'Sub Bidang Multi Media']);
        $this->assertStringNotContainsString('jabatan ganda', $this->masalah('struktur')); // rangkap satu sub bidang dibolehkan
        StrukturOrganisasi::create($baris + ['jabatan' => 'Sekretaris']);
        $this->assertStringContainsString('orang memegang jabatan ganda', $this->masalah('struktur'));

        SuratMasuk::create(['no_agenda' => 'UJI-1', 'no_surat' => '1', 'tanggal_surat' => now()->subDays(30), 'tanggal_terima' => now()->subDays(30), 'asal_surat' => 'Uji', 'perihal' => 'Uji', 'file_path' => 'surat_masuk/hilang.pdf']);
        $this->assertStringContainsString('UJI-1', $this->masalah('surat'));
        $this->assertStringContainsString('hilang.pdf', $this->masalah('berkas'));

        DB::table('transaksi_jemaat')->insert(['jemaat_id' => $jemaat->id, 'kategori_kas' => 'Kas Uji', 'tanggal' => now(), 'uraian' => 'Uji', 'jenis_transaksi' => 'Pengeluaran', 'nominal' => 5000, 'created_by' => auth()->id()]);
        $this->assertStringContainsString('(Kas Uji)', $this->masalah('keuangan'));
    }
}
