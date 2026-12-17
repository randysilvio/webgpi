<?php

namespace Tests\Feature;

use App\Models\ApbJemaat;
use App\Models\Jemaat;
use App\Models\Klasis;
use App\Models\TransaksiJemaat;
use App\Models\User;
use App\Support\AnggaranJemaat;
use App\Support\Kop;
use App\Support\Periode;
use App\Support\Wilayah;
use Carbon\Carbon;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/** APB Jemaat: rancangan Majelis Jemaat -> ditetapkan Raker Jemaat -> disahkan MPK -> realisasi (Tata Gereja Pasal 21, PP No. 5 Pasal 2–4). */
class AnggaranJemaatTest extends TestCase
{
    use RefreshDatabase;

    private Klasis $klasis;

    private Klasis $klasisLain;

    private Jemaat $jemaat;

    private ?int $penulis = null;

    protected function setUp(): void
    {
        parent::setUp();
        Kop::lupakan();
        Periode::lupakan();
        ApbJemaat::lupakan();
        Wilayah::reset();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->klasis = Klasis::create(['nama_klasis' => 'Klasis Uji']);
        $this->klasisLain = Klasis::create(['nama_klasis' => 'Klasis Lain']);
        $this->jemaat = Jemaat::create(['nama_jemaat' => 'Jemaat Satu', 'klasis_id' => $this->klasis->id]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function pengguna(string $peran, array $isi = []): User
    {
        $u = User::create($isi + ['name' => $peran.' Uji', 'email' => Str::slug($peran).'-'.Str::random(5).'@contoh.test', 'password' => bcrypt('rahasia123')]);
        $u->assignRole($peran);
        Wilayah::reset();

        return $u;
    }

    private function bendahara(): User
    {
        return $this->pengguna('Admin Jemaat', ['jemaat_id' => $this->jemaat->id, 'klasis_id' => $this->klasis->id]);
    }

    private function pos(): array
    {
        return [
            ['jenis' => 'Pendapatan', 'kode' => '1.1', 'uraian' => 'Kolekta Ibadah Minggu', 'jumlah' => 10000000, 'keterangan' => '52 minggu'],
            ['jenis' => 'Pendapatan', 'kode' => '1.2', 'uraian' => 'Persembahan Syukur', 'jumlah' => 2000000],
            ['jenis' => 'Belanja', 'kode' => '2.1', 'uraian' => 'Iuran Jemaat ke Klasis/Sinode', 'jumlah' => 3000000],
            ['jenis' => 'Belanja', 'kode' => '2.2', 'uraian' => 'Biaya Diakonia', 'jumlah' => 1000000],
        ];
    }

    private function kas(string $jenis, string $kode, float $nominal, string $tanggal): TransaksiJemaat
    {
        return TransaksiJemaat::create([
            'jemaat_id' => $this->jemaat->id, 'kategori_kas' => 'Kas Induk Jemaat', 'tanggal' => $tanggal, 'created_by' => $this->penulis ??= $this->pengguna('Super Admin')->id,
            'uraian' => 'uji', 'kode_ayat' => $kode, 'jenis_transaksi' => $jenis, 'nominal' => $nominal,
        ]);
    }

    public function test_alur_rancangan_raker_pengesahan_mpk(): void
    {
        Carbon::setTestNow('2026-11-20 09:00:00');
        $bendahara = $this->bendahara();
        $tahun = 2027;

        // Belum pernah menyusun: formulir berisi contoh pos.
        $this->actingAs($bendahara)->get(route('admin.anggaran-jemaat.susun', ['tahun' => $tahun]))
            ->assertOk()->assertSee('hanya <b>contoh</b>', false)->assertSee('Kolekta Ibadah Minggu');

        // Kode ganda ditolak.
        $ganda = $this->pos();
        $ganda[1]['kode'] = '1.1';
        $this->post(route('admin.anggaran-jemaat.simpan'), ['tahun' => $tahun, 'pos' => $ganda])->assertSessionHas('error');
        $this->assertSame(0, ApbJemaat::count());

        $this->post(route('admin.anggaran-jemaat.simpan'), ['tahun' => $tahun, 'pos' => $this->pos()])->assertSessionHas('success');
        $apb = ApbJemaat::firstOrFail();
        $this->assertSame('Rancangan', $apb->status);
        $this->assertCount(4, $apb->pos);

        // Ditetapkan Raker -> diajukan ke MPK (nomor keputusan wajib).
        $this->post(route('admin.anggaran-jemaat.ajukan'), ['tahun' => $tahun])->assertSessionHasErrors(['raker_nomor', 'raker_tanggal']);
        $this->post(route('admin.anggaran-jemaat.ajukan'), ['tahun' => $tahun, 'raker_nomor' => '05/RAKER/2026', 'raker_tanggal' => '2026-11-15'])
            ->assertSessionHas('success');
        $this->assertSame('Diajukan', $apb->fresh()->status);

        // Admin Jemaat tidak bisa mengesahkan sendiri; MPK klasis lain juga tidak.
        $this->post(route('admin.anggaran-jemaat.putuskan', $apb), ['aksi' => 'sahkan'])->assertForbidden();
        $mpkLain = $this->pengguna('Admin Klasis', ['klasis_id' => $this->klasisLain->id]);
        $this->actingAs($mpkLain)->post(route('admin.anggaran-jemaat.putuskan', $apb), ['aksi' => 'sahkan'])->assertForbidden();

        // MPK klasisnya melihat antrean, mengembalikan (catatan wajib), lalu mengesahkan.
        $mpk = $this->pengguna('Admin Klasis', ['klasis_id' => $this->klasis->id]);
        $this->actingAs($mpk)->get(route('admin.anggaran-jemaat.index', ['tahun' => $tahun]))
            ->assertOk()->assertSee('APBJ menunggu pengesahan MPK')->assertSee('05/RAKER/2026');
        $this->assertSame(1, \App\Http\Controllers\Admin\AnggaranJemaatController::jumlahMenunggu());
        $this->actingAs($mpk)->get(route('admin.anggaran-jemaat.index', ['tahun' => 2026, 'jemaat_id' => $this->jemaat->id]))
            ->assertOk()->assertSee('Sahkan (MPK)');
        $this->post(route('admin.anggaran-jemaat.putuskan', $apb), ['aksi' => 'kembalikan'])->assertSessionHasErrors('catatan');
        $this->post(route('admin.anggaran-jemaat.putuskan', $apb), ['aksi' => 'kembalikan', 'catatan' => 'Pasal diakonia terlalu kecil'])->assertSessionHas('success');
        $this->assertSame('Dikembalikan', $apb->fresh()->status);

        $this->actingAs($bendahara)->post(route('admin.anggaran-jemaat.ajukan'), ['tahun' => $tahun, 'raker_nomor' => '05/RAKER/2026', 'raker_tanggal' => '2026-11-15']);
        $this->actingAs($mpk)->post(route('admin.anggaran-jemaat.putuskan', $apb), ['aksi' => 'sahkan'])->assertSessionHas('success');
        $apb->refresh();
        $this->assertSame('Disahkan', $apb->status);
        $this->assertTrue($apb->bolehDilaksanakan());

        // Perubahan APBJ yang sudah disahkan: wajib alasan, kembali menjadi rancangan (Pasal 3 ayat 4–5).
        $ubah = $this->pos();
        $ubah[3]['jumlah'] = 1500000;
        $this->actingAs($bendahara)->post(route('admin.anggaran-jemaat.simpan'), ['tahun' => $tahun, 'pos' => $ubah])->assertSessionHasErrors('alasan_perubahan');
        $this->post(route('admin.anggaran-jemaat.simpan'), ['tahun' => $tahun, 'pos' => $ubah, 'alasan_perubahan' => 'Tambahan bantuan bencana'])->assertSessionHas('success');
        $apb->refresh();
        $this->assertSame('Rancangan', $apb->status);
        $this->assertSame(1500000.0, (float) $apb->pos->firstWhere('kode', '2.2')->jumlah);

        // Simpan tanpa perubahan tidak mengubah status.
        $apb->update(['status' => 'Disahkan']);
        $this->post(route('admin.anggaran-jemaat.simpan'), ['tahun' => $tahun, 'pos' => $ubah])->assertSessionHas('success');
        $this->assertSame('Disahkan', $apb->fresh()->status);
    }

    public function test_realisasi_dari_buku_kas_dan_apbj_tahun_lalu_berlaku_sementara(): void
    {
        Carbon::setTestNow('2027-01-20 09:00:00');
        $bendahara = $this->bendahara();

        // APBJ 2026 disahkan; APBJ 2027 baru diajukan -> Januari 2027 masih berlaku APBJ 2026 (Pasal 2 ayat 6).
        $lalu = ApbJemaat::create(['jemaat_id' => $this->jemaat->id, 'tahun' => 2026, 'status' => 'Disahkan']);
        $ini = ApbJemaat::create(['jemaat_id' => $this->jemaat->id, 'tahun' => 2027, 'status' => 'Diajukan', 'raker_nomor' => '01/RAKER']);
        foreach ($this->pos() as $i => $p) {
            $lalu->pos()->create($p + ['urutan' => $i]);
            $ini->pos()->create(array_merge($p, ['jumlah' => $p['jumlah'] * 2, 'urutan' => $i]));
        }

        $b = AnggaranJemaat::berlaku($this->jemaat->id, 2027);
        $this->assertTrue($b['sementara']);
        $this->assertSame(2026, (int) $b['apb']->tahun);

        $this->kas('Pemasukan', '1.1', 500000, '2026-12-31'); // sisa kas tahun lalu
        $this->kas('Pemasukan', '1.1', 800000, '2027-01-05');
        $this->kas('Pemasukan', ' 1.1 ', 200000, '2027-01-12'); // spasi diabaikan
        $this->kas('Pengeluaran', '2.2', 1200000, '2027-01-10'); // melampaui 1.000.000
        $this->kas('Pengeluaran', '9.9', 50000, '2027-01-11');    // di luar APBJ
        $this->kas('Pengeluaran', '', 10000, '2027-01-11');       // tanpa kode

        $h = AnggaranJemaat::perhitungan($this->jemaat->id, 2027, 1);
        $baris = collect($h['baris']['Pendapatan'])->keyBy('kode');
        $this->assertSame(1000000.0, $baris['1.1']->realisasi);
        $belanja = collect($h['baris']['Belanja'])->keyBy('kode');
        $this->assertTrue($belanja['2.2']->melampaui);
        $this->assertCount(2, $h['luar']['Belanja']);
        $this->assertSame(500000.0, $h['saldo_awal']);
        $this->assertSame(500000.0 + 1000000 - 1260000, $h['saldo_akhir']);
        $this->assertNotEmpty($h['peringatan']);

        // Lewat masa tenggang 2 bulan: APBJ 2027 yang sudah ditetapkan Raker dapat dilaksanakan (Pasal 2 ayat 7).
        Carbon::setTestNow('2027-03-02 09:00:00');
        $this->assertSame(2027, (int) AnggaranJemaat::berlaku($this->jemaat->id, 2027)['apb']->tahun);
        Carbon::setTestNow('2027-01-20 09:00:00');

        // Buku Kas: pilihan kode dari APBJ, peringatan saat belanja melampaui.
        $this->actingAs($bendahara)->get(route('admin.keuangan-jemaat.index', ['bulan' => 1, 'tahun' => 2027]))
            ->assertOk()->assertSee('Ayat / pasal APBJ')->assertSee('Biaya Diakonia');
        $this->post(route('admin.keuangan-jemaat.store'), [
            'kategori_kas' => 'Kas Induk Jemaat', 'tanggal' => '2027-01-15', 'uraian' => 'Bantuan', 'kode_ayat' => '2.2', 'jenis_transaksi' => 'Pengeluaran', 'nominal' => 100000,
        ])->assertSessionHas('warning', fn ($p) => str_contains($p, 'melampaui anggaran'));

        // Halaman & cetak.
        $this->get(route('admin.anggaran-jemaat.index', ['tahun' => 2027, 'sampai' => 1]))
            ->assertOk()->assertSee('berlaku APBJ 2026')->assertSee('Kode tidak terdapat dalam APBJ');
        $this->get(route('admin.anggaran-jemaat.cetak', ['tahun' => 2027, 'sampai' => 1]))
            ->assertOk()->assertSee('dan Belanja Jemaat Tahun 2027')->assertSee(Kop::NAMA_GEREJA)->assertSee('Majelis Jemaat Satu');
        $this->get(route('admin.anggaran-jemaat.cetak', ['tahun' => 2026, 'sampai' => 12, 'mode' => 'raker']))
            ->assertOk()->assertSee('Rancangan Anggaran Pendapatan')->assertSee('Rancangan 2027');

        // Formulir rancangan 2028 menyalin APBJ 2027 dan menampilkan rujukannya.
        $this->get(route('admin.anggaran-jemaat.susun', ['tahun' => 2028]))->assertOk()->assertSee('disalin dari APBJ 2027');
    }

    public function test_hak_akses_jemaat_lain_dan_sinode_hanya_melihat(): void
    {
        $lain = Jemaat::create(['nama_jemaat' => 'Jemaat Lain', 'klasis_id' => $this->klasisLain->id]);
        $mpk = $this->pengguna('Admin Klasis', ['klasis_id' => $this->klasis->id]);
        $this->actingAs($mpk)->get(route('admin.anggaran-jemaat.index', ['jemaat_id' => $lain->id]))->assertForbidden();
        $this->get(route('admin.anggaran-jemaat.susun'))->assertForbidden();

        $sinode = $this->pengguna('Admin Sinode');
        $this->actingAs($sinode)->get(route('admin.anggaran-jemaat.index'))->assertOk()->assertSee('Jemaat Lain')->assertSee('Jemaat Satu');
        $this->post(route('admin.anggaran-jemaat.simpan'), ['tahun' => now()->year + 1, 'pos' => $this->pos()])->assertForbidden();
    }
}
