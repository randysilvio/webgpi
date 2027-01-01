<?php

namespace Tests\Feature;

use App\Models\Klasis;
use App\Models\StrukturOrganisasi as S;
use App\Support\Kop;
use App\Support\Periode;
use App\Support\Wilayah;
use Database\Seeders\FakfakDataContohSeeder;
use Database\Seeders\FakfakLengkapContohSeeder;
use Database\Seeders\HapusContohSeeder;
use Database\Seeders\JenisWadahKategorialSeeder;
use Database\Seeders\MataAnggaranSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\TampilanContohSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Data contoh Klasis Fakfak: lengkap, tanpa jabatan ganda, aman diulang, dan dapat dihapus bersih. */
class DataContohFakfakTest extends TestCase
{
    use RefreshDatabase;

    private const TABEL = ['struktur_organisasi', 'transaksi_jemaat', 'transaksi_induk', 'apb_jemaat', 'aset_gereja', 'surat_masuk', 'surat_keluar', 'risalah_sidang', 'buku_sidang', 'pemilihan_majelis',
        'jurnal_pelayanans', 'atestasi', 'disiplin_gereja', 'wadah_kategorial_pengurus', 'wadah_kategorial_kegiatan', 'visitasi', 'pemeriksaan_bpp', 'laporan_triwulan', 'sektor_unit', 'riwayat_sk_pegawai', 'mutasi_pendeta', 'tutup_buku'];

    public function test_isi_ulang_aman_dan_hapus_bersih(): void
    {
        Storage::fake('public');
        Kop::lupakan();
        S::lupakan();
        Periode::lupakan();
        Wilayah::reset();
        $this->seed([RolesAndPermissionsSeeder::class, JenisWadahKategorialSeeder::class, MataAnggaranSeeder::class, TampilanContohSeeder::class]);
        $jumlah = fn () => collect(self::TABEL)->mapWithKeys(fn ($t) => [$t => DB::table($t)->count()])->all();

        $this->seed([FakfakLengkapContohSeeder::class, FakfakDataContohSeeder::class]);
        $pertama = $jumlah();
        $this->assertSame([], array_keys($pertama, 0, true), 'Ada modul yang kosong.');

        foreach (S::where('aktif', true)->get() as $s) {
            $this->assertSame([], S::bentrok($s->only(['lingkup', 'klasis_id', 'jemaat_id', 'badan', 'jabatan', 'bidang', 'pegawai_id', 'anggota_jemaat_id', 'aktif']), $s->id));
        }
        $pengurus = DB::table('wadah_kategorial_pengurus')->where('is_active', true)->pluck('anggota_jemaat_id');
        $this->assertSame($pengurus->count(), $pengurus->unique()->count());

        $this->seed([FakfakLengkapContohSeeder::class, FakfakDataContohSeeder::class]);
        $this->assertSame($pertama, $jumlah());

        $this->seed(HapusContohSeeder::class);
        $this->assertSame(0, Klasis::where('kode_klasis', 'like', 'CTH-%')->count());
        $this->assertSame([], array_keys(array_filter($jumlah())), 'Ada data contoh yang tertinggal.');
    }
}
