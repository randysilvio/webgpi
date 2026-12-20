<?php

namespace Tests\Feature;

use App\Models\AnggaranInduk;
use App\Models\Jemaat;
use App\Models\Klasis;
use App\Models\MataAnggaran;
use App\Models\PengesahanApb;
use App\Models\TransaksiInduk;
use App\Models\User;
use App\Support\Kop;
use App\Support\Perbendaharaan;
use App\Support\Periode;
use App\Support\Wilayah;
use Carbon\Carbon;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Perbendaharaan menurut Peraturan Pokok No. 5 Tata Gereja GPI Papua. */
class PerbendaharaanTest extends TestCase
{
    use RefreshDatabase;

    private Klasis $klasis;

    private Jemaat $j1;

    private Jemaat $j2;

    protected function setUp(): void
    {
        parent::setUp();
        Kop::lupakan();
        Perbendaharaan::lupakan();
        Periode::lupakan();
        Wilayah::reset();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->klasis = Klasis::create(['nama_klasis' => 'Klasis Uji']);
        $this->j1 = Jemaat::create(['nama_jemaat' => 'Jemaat Satu', 'klasis_id' => $this->klasis->id]);
        $this->j2 = Jemaat::create(['nama_jemaat' => 'Jemaat Dua', 'klasis_id' => $this->klasis->id]);
        Perbendaharaan::pasangTemplat();
    }

    private function pengguna(string $peran, ?Klasis $klasis = null): User
    {
        $u = User::create(['name' => $peran.' Uji', 'email' => Str::slug($peran).'-'.Str::random(5).'@contoh.test', 'password' => bcrypt('rahasia123'), 'klasis_id' => $klasis?->id]);
        $u->assignRole($peran);
        Wilayah::reset();

        return $u;
    }

    private function akun(string $kode): MataAnggaran
    {
        return MataAnggaran::where('kode', $kode)->firstOrFail();
    }

    private function trx(string $kode, float $nominal, string $tanggal, array $isi = []): TransaksiInduk
    {
        return TransaksiInduk::create($isi + [
            'mata_anggaran_id' => $this->akun($kode)->id, 'klasis_id' => $this->klasis->id, 'jemaat_id' => null,
            'tanggal_transaksi' => $tanggal, 'nominal' => $nominal, 'keterangan' => 'uji',
        ]);
    }

    public function test_templat_kode_akun_bersusun_dan_judul_tidak_bisa_dipilih(): void
    {
        $this->assertSame(count(config('perbendaharaan.templat')), MataAnggaran::count());
        $judul = MataAnggaran::kodeJudul();
        $this->assertArrayHasKey('1.1', $judul);
        $this->assertArrayHasKey('1.1.1', $judul);
        $this->assertArrayNotHasKey('1.1.1.001', $judul);
        $this->assertArrayNotHasKey('2.2.8', $judul); // kode 3 tingkat tanpa turunan = pasal biasa

        $isian = MataAnggaran::untukIsian()->pluck('kode');
        $this->assertTrue($isian->contains('1.1.1.001'));
        $this->assertFalse($isian->contains('1.1'));
        $this->assertSame('1.1', MataAnggaran::kodeBagian('1.1.3.035.02'));
        $this->assertSame('1.1.3', MataAnggaran::kodePos('1.1.3.035.02'));

        // Dipasang ulang: tidak menggandakan; kode lama yang sudah dipakai tidak ditimpa.
        $lama = $this->akun('2.2.9');
        $lama->update(['nama_mata_anggaran' => 'Nama Lama']);
        $this->trx('2.2.9', 1000, now()->toDateString());
        $h = Perbendaharaan::pasangTemplat();
        $this->assertSame(0, $h['baru']);
        $this->assertCount(1, $h['bentrok']);
        $this->assertSame('Nama Lama', $lama->fresh()->nama_mata_anggaran);
    }

    public function test_laporan_realisasi_bersusun_dengan_rincian_titipan_dan_silpa(): void
    {
        $tahun = now()->year;
        $iuran = $this->akun('1.1.1.001');
        AnggaranInduk::create(['mata_anggaran_id' => $iuran->id, 'klasis_id' => $this->klasis->id, 'tahun_anggaran' => $tahun, 'jumlah_target' => 1000000]);
        AnggaranInduk::create(['mata_anggaran_id' => $this->akun('1.1.5.063')->id, 'klasis_id' => $this->klasis->id, 'tahun_anggaran' => $tahun, 'jumlah_target' => 0, 'pro_memori' => true]);
        AnggaranInduk::create(['mata_anggaran_id' => $this->akun('2.1.2.011')->id, 'klasis_id' => $this->klasis->id, 'tahun_anggaran' => $tahun, 'jumlah_target' => 100000]);

        // Tahun lalu: saldo 300.000 -> menjadi sisa lebih tahun lalu otomatis.
        $this->trx('1.1.1.001', 500000, ($tahun - 1).'-06-01');
        $this->trx('2.1.2.011', 200000, ($tahun - 1).'-07-01');

        $this->trx('1.1.1.001', 300000, $tahun.'-01-10', ['jemaat_asal_id' => $this->j1->id]);
        $this->trx('1.1.1.001', 300000, $tahun.'-02-10', ['jemaat_asal_id' => $this->j1->id]);
        $this->trx('1.1.1.001', 200000, $tahun.'-01-12', ['jemaat_asal_id' => $this->j2->id]);
        $this->trx('2.1.2.011', 150000, $tahun.'-01-15');           // melampaui anggaran 100.000
        $this->trx('1.3.1.085', 90000, $tahun.'-01-20');            // titipan diterima
        $this->trx('2.4.1.165', 50000, $tahun.'-01-25');            // titipan disetor

        $lra = Perbendaharaan::lra(['klasis_id' => $this->klasis->id, 'jemaat_id' => null], $tahun, 12);
        $baris = $lra['baris']->keyBy('kode');

        $this->assertEquals(800000, $baris['1.1.1.001']->realisasi);
        $this->assertEquals(80.0, round($baris['1.1.1.001']->persen, 1));
        $rinci = collect($baris['1.1.1.001']->rincian)->keyBy('nama');
        $this->assertEquals(600000, $rinci['Jemaat Satu']['jumlah']);
        $this->assertSame(2, $rinci['Jemaat Satu']['bulan']);

        $this->assertTrue($baris['1.1.5.063']->pm);
        $this->assertTrue($baris['2.1.2.011']->melampaui);
        $this->assertTrue($baris['1.3.1.085']->di_luar);

        // Sisa lebih tahun lalu muncul otomatis (akun bersifat silpa) sebesar saldo akhir tahun lalu.
        $this->assertTrue($baris['1.1.5.060']->otomatis);
        $this->assertEquals(300000, $baris['1.1.5.060']->realisasi);

        // Susunan Bagian -> Pos.
        $this->assertArrayHasKey('1.1', $lra['susunan']['Pendapatan']);
        $this->assertArrayHasKey('1.1.1', $lra['susunan']['Pendapatan']['1.1']['pos']);
        $this->assertEquals(1100000, $lra['susunan']['Pendapatan']['1.1']['realisasi']); // 800.000 + 300.000 silpa

        // Pendapatan - Belanja = saldo Buku Kas.
        $this->assertEquals($lra['saldo_bku'], $lra['total']['saldo']);
        $this->assertEmpty($lra['peringatan']);

        $titip = $lra['titipan']->firstWhere('nama', 'Dompet STT GPI Papua');
        $this->assertEquals(40000, $titip['sisa']);

        // Sampai bulan Januari saja.
        $jan = Perbendaharaan::lra(['klasis_id' => $this->klasis->id, 'jemaat_id' => null], $tahun, 1);
        $this->assertEquals(500000, $jan['baris']->firstWhere('kode', '1.1.1.001')->realisasi);
    }

    public function test_pencatatan_kas_klasis_memberi_peringatan_dan_menolak_silpa_ganda(): void
    {
        $admin = $this->pengguna('Admin Klasis', $this->klasis);
        $tahun = now()->year;
        AnggaranInduk::create(['mata_anggaran_id' => $this->akun('2.1.2.011')->id, 'klasis_id' => $this->klasis->id, 'tahun_anggaran' => $tahun, 'jumlah_target' => 100000]);

        $this->actingAs($admin)->post(route('admin.perbendaharaan.transaksi.store'), [
            'mata_anggaran_id' => $this->akun('2.1.2.011')->id, 'tanggal_transaksi' => now()->toDateString(), 'nominal' => 150000, 'keterangan' => 'ATK',
        ])->assertRedirect()->assertSessionHas('warning', fn ($p) => str_contains($p, 'melampaui anggaran'));

        $this->actingAs($admin)->post(route('admin.perbendaharaan.transaksi.store'), [
            'mata_anggaran_id' => $this->akun('2.1.3.031')->id, 'tanggal_transaksi' => now()->toDateString(), 'nominal' => 5000, 'keterangan' => 'Perjalanan',
        ])->assertSessionHas('warning', fn ($p) => str_contains($p, 'belum dianggarkan'));

        // Judul (Pos) tidak boleh dipakai.
        $this->actingAs($admin)->post(route('admin.perbendaharaan.transaksi.store'), [
            'mata_anggaran_id' => $this->akun('1.1.1')->id, 'tanggal_transaksi' => now()->toDateString(), 'nominal' => 5000, 'keterangan' => 'x',
        ])->assertSessionHasErrors('mata_anggaran_id');

        // Penerimaan dari jemaat tercatat asalnya; jemaat klasis lain ditolak.
        $lain = Jemaat::create(['nama_jemaat' => 'Jemaat Luar', 'klasis_id' => Klasis::create(['nama_klasis' => 'Klasis Lain'])->id]);
        $this->actingAs($admin)->post(route('admin.perbendaharaan.transaksi.store'), [
            'mata_anggaran_id' => $this->akun('1.1.1.001')->id, 'tanggal_transaksi' => now()->toDateString(), 'nominal' => 70000, 'keterangan' => 'Iuran', 'jemaat_asal_id' => $lain->id,
        ])->assertSessionHasErrors('jemaat_asal_id');
        $this->actingAs($admin)->post(route('admin.perbendaharaan.transaksi.store'), [
            'mata_anggaran_id' => $this->akun('1.1.1.001')->id, 'tanggal_transaksi' => now()->toDateString(), 'nominal' => 70000, 'keterangan' => 'Iuran', 'jemaat_asal_id' => $this->j1->id,
        ])->assertSessionHasNoErrors();
        $this->assertSame($this->j1->id, (int) TransaksiInduk::where('nominal', 70000)->value('jemaat_asal_id'));

        // Sudah ada riwayat tahun lalu -> SILPA tidak boleh dicatat manual.
        $this->trx('1.1.1.001', 10000, ($tahun - 1).'-03-01');
        $this->actingAs($admin)->post(route('admin.perbendaharaan.transaksi.store'), [
            'mata_anggaran_id' => $this->akun('1.1.5.060')->id, 'tanggal_transaksi' => now()->toDateString(), 'nominal' => 10000, 'keterangan' => 'Saldo',
        ])->assertSessionHasErrors('mata_anggaran_id');

        $this->actingAs($admin)->get(route('admin.perbendaharaan.transaksi.create'))->assertOk()->assertSee('Diterima dari');
    }

    public function test_alur_pengesahan_apb_klasis_oleh_mps_dan_perubahan_anggaran(): void
    {
        $tahun = now()->year;
        $klasisAdmin = $this->pengguna('Admin Klasis', $this->klasis);
        $bidang2 = $this->pengguna('Admin Bidang 2');
        $iuran = $this->akun('1.1.1.001');
        $bunga = $this->akun('1.1.5.063');

        $this->actingAs($klasisAdmin)->post(route('admin.perbendaharaan.anggaran.store'), [
            'tahun_anggaran' => $tahun,
            'anggaran' => [
                ['mata_anggaran_id' => $iuran->id, 'jumlah_target' => 1200000, 'catatan' => '2 jemaat x 12 bulan'],
                ['mata_anggaran_id' => $bunga->id, 'pm' => '1'],
            ],
        ])->assertRedirect();
        $this->assertTrue((bool) AnggaranInduk::where('mata_anggaran_id', $bunga->id)->value('pro_memori'));
        $this->assertSame('2 jemaat x 12 bulan', AnggaranInduk::where('mata_anggaran_id', $iuran->id)->value('catatan'));

        // Ajukan ke MPS.
        $this->actingAs($klasisAdmin)->post(route('admin.perbendaharaan.anggaran.ajukan'), ['tahun' => $tahun, 'dasar' => 'Keputusan Rakersis 2026'])->assertSessionHas('success');
        $this->assertSame('Diajukan', PengesahanApb::untuk($this->klasis->id, $tahun)->status);

        // Klasis tidak boleh mengesahkan sendiri.
        $this->actingAs($klasisAdmin)->post(route('admin.perbendaharaan.anggaran.putuskan'), ['klasis_id' => $this->klasis->id, 'tahun' => $tahun, 'aksi' => 'sahkan'])->assertForbidden();

        // MPS (Bidang 2) melihat antrean lalu mengesahkan.
        $this->actingAs($bidang2)->get(route('admin.perbendaharaan.anggaran.index'))->assertOk()->assertSee('menunggu pengesahan');
        $this->actingAs($bidang2)->post(route('admin.perbendaharaan.anggaran.putuskan'), ['klasis_id' => $this->klasis->id, 'tahun' => $tahun, 'aksi' => 'sahkan'])->assertSessionHas('success');
        $this->assertSame('Disahkan', PengesahanApb::untuk($this->klasis->id, $tahun)->status);
        $this->assertSame('Disetujui', AnggaranInduk::where('mata_anggaran_id', $iuran->id)->value('status_anggaran'));

        // Perubahan atas APB yang disahkan wajib beralasan dan kembali menjadi rancangan.
        $ubah = ['tahun_anggaran' => $tahun, 'anggaran' => [['mata_anggaran_id' => $iuran->id, 'jumlah_target' => 1500000], ['mata_anggaran_id' => $bunga->id, 'pm' => '1']]];
        $this->actingAs($klasisAdmin)->post(route('admin.perbendaharaan.anggaran.store'), $ubah)->assertSessionHasErrors('alasan_perubahan');
        $this->actingAs($klasisAdmin)->post(route('admin.perbendaharaan.anggaran.store'), $ubah + ['alasan_perubahan' => 'Tambahan jemaat baru'])->assertSessionHasNoErrors();
        $p = PengesahanApb::untuk($this->klasis->id, $tahun);
        $this->assertSame('Draft', $p->status);
        $this->assertSame('Tambahan jemaat baru', $p->catatan);
        $this->assertSame('Perubahan anggaran', collect($p->riwayat)->last()['aksi']);

        // Dikembalikan dengan catatan wajib.
        $this->actingAs($klasisAdmin)->post(route('admin.perbendaharaan.anggaran.ajukan'), ['tahun' => $tahun, 'dasar' => 'Keputusan Rapat MPK']);
        $this->actingAs($bidang2)->post(route('admin.perbendaharaan.anggaran.putuskan'), ['klasis_id' => $this->klasis->id, 'tahun' => $tahun, 'aksi' => 'kembalikan'])->assertSessionHasErrors('catatan');
        $this->actingAs($bidang2)->post(route('admin.perbendaharaan.anggaran.putuskan'), ['klasis_id' => $this->klasis->id, 'tahun' => $tahun, 'aksi' => 'kembalikan', 'catatan' => 'Lengkapi rincian'])->assertSessionHas('success');
        $this->assertSame('Dikembalikan', PengesahanApb::untuk($this->klasis->id, $tahun)->status);
    }

    public function test_halaman_laporan_dan_pemantauan(): void
    {
        $tahun = now()->year;
        $this->trx('1.1.1.001', 250000, now()->startOfMonth()->toDateString(), ['jemaat_asal_id' => $this->j1->id]);
        $klasisAdmin = $this->pengguna('Admin Klasis', $this->klasis);
        $bidang2 = $this->pengguna('Admin Bidang 2');

        $this->actingAs($klasisAdmin)->get(route('admin.perbendaharaan.laporan.realisasi', ['tahun' => $tahun]))
            ->assertOk()->assertSee('Realisasi Anggaran Pendapatan dan Belanja')->assertSee('BAGIAN 1.1')->assertSee('Jemaat Satu')->assertSee('Bendahara Klasis')->assertSee('Tembusan');
        $this->actingAs($klasisAdmin)->get(route('admin.perbendaharaan.laporan.realisasi', ['tahun' => $tahun, 'export' => 'excel']))
            ->assertOk()->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $this->actingAs($klasisAdmin)->get(route('admin.perbendaharaan.laporan.pemantauan'))->assertOk()->assertSee('Jemaat Satu')->assertSee('Jemaat Dua');
        $this->actingAs($bidang2)->get(route('admin.perbendaharaan.laporan.pemantauan'))->assertOk()->assertSee('Klasis Uji');
        $this->actingAs($bidang2)->get(route('admin.perbendaharaan.laporan.realisasi', ['klasis_id' => $this->klasis->id]))->assertOk()->assertSee('Jemaat Satu')->assertDontSee('Ordonatur');
        $this->actingAs($bidang2)->get(route('admin.perbendaharaan.laporan.realisasi'))->assertOk()->assertSee('Ordonatur')->assertSee('Bendahara Sinode');

        $jemaatAdmin = $this->pengguna('Admin Jemaat');
        $this->actingAs($jemaatAdmin)->get(route('admin.perbendaharaan.laporan.pemantauan'))->assertForbidden();

        // Status laporan bulanan (batas tanggal 10).
        Carbon::setTestNow(Carbon::create($tahun, 3, 5));
        $this->assertSame('menunggu', Perbendaharaan::statusLaporan(null));
        $this->assertSame('tepat', Perbendaharaan::statusLaporan(Carbon::create($tahun, 2, 28)));
        Carbon::setTestNow(Carbon::create($tahun, 3, 11));
        $this->assertSame('terlambat', Perbendaharaan::statusLaporan(Carbon::create($tahun, 1, 31)));
        Carbon::setTestNow();
    }
}
