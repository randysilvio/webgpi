<?php

namespace Tests\Feature;

use App\Models\AnggotaJemaat;
use App\Models\Jemaat;
use App\Models\Klasis;
use App\Models\LaporanTriwulan;
use App\Models\PemeriksaanBpp;
use App\Models\TransaksiJemaat;
use App\Models\User;
use App\Models\Visitasi;
use App\Support\Kop;
use App\Support\Pengingat;
use App\Support\Wilayah;
use Carbon\Carbon;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class TriwulanVisitasiBppTest extends TestCase
{
    use RefreshDatabase;

    private Klasis $klasis;

    private Jemaat $jemaat;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2027-04-05 09:00:00');
        Kop::lupakan();
        Wilayah::reset();
        LaporanTriwulan::lupakan();
        Visitasi::lupakan();
        PemeriksaanBpp::lupakan();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->klasis = Klasis::create(['nama_klasis' => 'Klasis Uji']);
        $this->jemaat = Jemaat::create(['nama_jemaat' => 'Jemaat Uji', 'klasis_id' => $this->klasis->id]);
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

    public function test_laporan_triwulan_jemaat_ke_mpk_dengan_statistik_otomatis(): void
    {
        $dasar = ['jemaat_id' => $this->jemaat->id, 'status_keanggotaan' => 'Aktif', 'kategori_keanggotaan' => 'Anggota'];
        AnggotaJemaat::create($dasar + ['nama_lengkap' => 'Kepala', 'status_dalam_keluarga' => 'Kepala Keluarga', 'jenis_kelamin' => 'Laki-laki', 'tanggal_lahir' => '1980-01-01']);
        AnggotaJemaat::create($dasar + ['nama_lengkap' => 'Bayi', 'status_dalam_keluarga' => 'Anak', 'jenis_kelamin' => 'Perempuan', 'tanggal_lahir' => '2027-02-10']);
        AnggotaJemaat::create($dasar + ['nama_lengkap' => 'Lahir April', 'status_dalam_keluarga' => 'Anak', 'tanggal_lahir' => '2027-04-01']);

        $aj = $this->pengguna('Admin Jemaat', ['jemaat_id' => $this->jemaat->id]);
        $this->actingAs($aj);
        $this->assertTrue(Pengingat::gerejawi()->contains('kode', 'triwulan'), 'Triwulan I wajib dilaporkan pada April');

        $this->actingAs($aj)->get(route('admin.triwulan.index'))->assertOk()->assertSee('Triwulan I 2027');
        $this->post(route('admin.triwulan.buat'), ['tahun' => 2027, 'triwulan' => 1])->assertRedirect();
        $l = LaporanTriwulan::firstOrFail();
        $this->assertSame(3, $l->statistik['jiwa']);
        $this->assertSame(1, $l->statistik['kk']);
        $this->assertSame(1, $l->statistik['lahir'], 'Hanya kelahiran dalam triwulan I');
        // Triwulan yang belum dimulai ditolak.
        $this->post(route('admin.triwulan.buat'), ['tahun' => 2027, 'triwulan' => 3])->assertSessionHas('error');

        $this->put(route('admin.triwulan.update', $l), ['aksi' => 'kirim', 'kegiatan' => ''])->assertSessionHasErrors('kegiatan');
        $this->put(route('admin.triwulan.update', $l), ['aksi' => 'kirim', 'kegiatan' => 'Ibadah rumah tangga di semua sektor dan katekisasi berjalan.'])->assertSessionHasNoErrors();
        $this->assertSame('Dikirim', $l->fresh()->status);
        $this->put(route('admin.triwulan.update', $l), ['aksi' => 'simpan', 'kegiatan' => 'ubah'])->assertForbidden();

        $mpk = $this->pengguna('Admin Klasis', ['klasis_id' => $this->klasis->id]);
        $this->actingAs($mpk)->get(route('admin.triwulan.index', ['tahun' => 2027, 'triwulan' => 1]))->assertOk()->assertSee('Perlu diperiksa');
        $this->post(route('admin.triwulan.periksa', $l), ['keputusan' => 'kembalikan'])->assertSessionHasErrors('catatan');
        $this->post(route('admin.triwulan.periksa', $l), ['keputusan' => 'kembalikan', 'catatan' => 'Lengkapi kegiatan wadah'])->assertSessionHasNoErrors();
        $this->assertSame('Dikembalikan', $l->fresh()->status);

        $this->actingAs($aj)->put(route('admin.triwulan.update', $l), ['aksi' => 'kirim', 'kegiatan' => 'Ibadah, katekisasi, dan kegiatan PAR/PAM/PW/PKB berjalan baik.'])->assertSessionHasNoErrors();
        $this->actingAs($mpk)->post(route('admin.triwulan.periksa', $l), ['keputusan' => 'terima'])->assertSessionHasNoErrors();
        $this->assertSame('Diterima', $l->fresh()->status);
        $this->get(route('admin.triwulan.cetak', $l))->assertOk()->assertSee('Laporan Pelayanan');

        // Jemaat lain tidak boleh membuka.
        $lain = Jemaat::create(['nama_jemaat' => 'Jemaat Lain', 'klasis_id' => $this->klasis->id]);
        $this->actingAs($this->pengguna('Pendeta', ['jemaat_id' => $lain->id]))->get(route('admin.triwulan.show', $l))->assertForbidden();
    }

    public function test_visitasi_mpk_dilaporkan_dan_ditindaklanjuti_jemaat(): void
    {
        $mpk = $this->pengguna('Admin Klasis', ['klasis_id' => $this->klasis->id]);
        $this->actingAs($mpk)->get(route('admin.visitasi.index'))->assertOk()->assertSee('Belum divisitasi');
        $luar = Jemaat::create(['nama_jemaat' => 'Jemaat Klasis Lain', 'klasis_id' => Klasis::create(['nama_klasis' => 'Lain'])->id]);
        $this->post(route('admin.visitasi.store'), ['tanggal' => '2027-04-01', 'jemaat_id' => $luar->id])->assertForbidden();
        $this->post(route('admin.visitasi.store'), ['tanggal' => '2027-04-01', 'jemaat_id' => $this->jemaat->id, 'tim' => 'Tim A'])->assertRedirect();
        $v = Visitasi::firstOrFail();
        $this->put(route('admin.visitasi.update', $v), ['aksi' => 'laporkan', 'tanggal' => '2027-04-01'])->assertSessionHasErrors('temuan');
        $this->put(route('admin.visitasi.update', $v), ['aksi' => 'laporkan', 'tanggal' => '2027-04-01', 'temuan' => 'Administrasi tertib', 'rekomendasi' => 'Perbarui data sensus'])->assertSessionHasNoErrors();
        $this->assertNotNull($v->fresh()->dilaporkan_pada);
        // Setelah dilaporkan, MPK tidak lagi mengubah.
        $this->put(route('admin.visitasi.update', $v), ['tanggal' => '2027-04-01', 'temuan' => 'x'])->assertForbidden();

        $pdt = $this->pengguna('Admin Jemaat', ['jemaat_id' => $this->jemaat->id]);
        $this->actingAs($pdt)->put(route('admin.visitasi.update', $v), ['aksi' => 'tindak_lanjut', 'tindak_lanjut' => 'Sensus diperbarui bulan Mei'])->assertSessionHasNoErrors();
        $this->assertSame('Sensus diperbarui bulan Mei', $v->fresh()->tindak_lanjut);
        $this->put(route('admin.visitasi.update', $v), ['tanggal' => '2027-04-01', 'temuan' => 'ubah'])->assertForbidden();
        $this->get(route('admin.visitasi.cetak', $v))->assertOk()->assertSee('Laporan Hasil Visitasi');
    }

    public function test_pemeriksaan_bpp_saldo_sistem_temuan_dan_tindak_lanjut(): void
    {
        $aj = $this->pengguna('Admin Jemaat', ['jemaat_id' => $this->jemaat->id]);
        foreach ([['Pemasukan', 500000, '2027-01-05'], ['Pengeluaran', 120000, '2027-02-10'], ['Pemasukan', 999999, '2027-04-02']] as [$jenis, $n, $tgl]) {
            TransaksiJemaat::forceCreate(['jemaat_id' => $this->jemaat->id, 'jenis_transaksi' => $jenis, 'nominal' => $n, 'tanggal' => $tgl, 'kategori_kas' => 'Kas Umum', 'uraian' => 'uji', 'created_by' => $aj->id]);
        }
        $this->actingAs($aj)->get(route('admin.bpp.index'))->assertOk();
        $this->actingAs($aj)->get(route('admin.bpp.index'))->assertOk();
        $this->post(route('admin.bpp.store'), ['alasan' => 'pergantian_badan', 'diminta_pada' => '2027-04-05', 'periode_dari' => '2027-01-01', 'periode_sampai' => '2027-03-31'])->assertRedirect();
        $p = PemeriksaanBpp::firstOrFail();
        $this->assertSame(380000.0, $p->saldo_buku, 'Saldo sistem sampai akhir periode saja');

        $this->post(route('admin.bpp.temuan', $p), ['uraian' => 'Bukti pengeluaran Februari belum lengkap', 'nilai' => 120000])->assertSessionHasNoErrors();
        $this->put(route('admin.bpp.update', $p), ['aksi' => 'sampaikan'])->assertSessionHasErrors(['tanggal_periksa', 'pemeriksa', 'kesimpulan']);
        $this->put(route('admin.bpp.update', $p), ['aksi' => 'sampaikan', 'tanggal_periksa' => '2027-04-05', 'pemeriksa' => 'A, B, C', 'kas_fisik' => 370000, 'kesimpulan' => 'Wajar dengan catatan'])->assertSessionHasNoErrors();
        $p->refresh();
        $this->assertSame('Disampaikan', $p->status);
        $this->assertSame(-10000.0, $p->selisih);
        $this->assertSame(1, \App\Http\Controllers\Admin\PemeriksaanBppController::temuanTerbuka());

        $t = $p->temuan->first();
        $this->post(route('admin.bpp.tindak-lanjut', [$p, $t]), ['status' => 'Selesai'])->assertSessionHasErrors('tanggapan');
        $this->post(route('admin.bpp.tindak-lanjut', [$p, $t]), ['status' => 'Selesai', 'tanggapan' => 'Kuitansi dilengkapi'])->assertSessionHasNoErrors();
        $this->assertSame('Selesai', $p->fresh()->status);
        $this->delete(route('admin.bpp.destroy', $p))->assertForbidden();
        $this->get(route('admin.bpp.cetak', $p))->assertOk()->assertSee('Berita Acara Pemeriksaan');

        // Klasis mengawasi pemeriksaan jemaatnya tetapi tidak mengubah.
        $mpk = $this->pengguna('Admin Klasis', ['klasis_id' => $this->klasis->id]);
        $this->actingAs($mpk)->get(route('admin.bpp.show', $p))->assertOk();
        $this->put(route('admin.bpp.update', $p), ['kesimpulan' => 'x'])->assertForbidden();
    }
}
