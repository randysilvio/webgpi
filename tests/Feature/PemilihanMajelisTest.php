<?php

namespace Tests\Feature;

use App\Models\AnggotaJemaat;
use App\Models\DisiplinGereja;
use App\Models\Jemaat;
use App\Models\Klasis;
use App\Models\PejabatGerejawi;
use App\Models\PemilihanCalon;
use App\Models\PemilihanMajelis;
use App\Models\User;
use App\Support\Kop;
use App\Support\Wilayah;
use Carbon\Carbon;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Pemilihan Penatua & Diaken (Peraturan Khusus No. 5). */
class PemilihanMajelisTest extends TestCase
{
    use RefreshDatabase;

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

    public function test_alur_lengkap_dari_dps_sampai_pentahbisan(): void
    {
        Carbon::setTestNow('2027-01-03 09:00:00');
        Kop::lupakan();
        Wilayah::reset();
        DisiplinGereja::lupakan();
        PemilihanMajelis::lupakan();
        $this->seed(RolesAndPermissionsSeeder::class);
        $klasis = Klasis::create(['nama_klasis' => 'Klasis Uji']);
        $jemaat = Jemaat::create(['nama_jemaat' => 'Jemaat Uji', 'klasis_id' => $klasis->id]);
        $dasar = ['jemaat_id' => $jemaat->id, 'status_keanggotaan' => 'Aktif', 'tanggal_sidi' => '2000-01-01', 'kategori_keanggotaan' => 'Anggota', 'sektor_pelayanan' => 'Sektor A'];

        $sidi = collect(range(1, 12))->map(fn ($i) => AnggotaJemaat::create($dasar + ['nama_lengkap' => 'Pemilih '.$i]));
        $baru = AnggotaJemaat::create($dasar + ['nama_lengkap' => 'Pendatang Baru', 'tanggal_masuk_jemaat' => '2026-10-01']);
        $tamu = AnggotaJemaat::create(['kategori_keanggotaan' => 'Jemaat Tamu', 'nama_lengkap' => 'Tamu'] + $dasar);
        $belumSidi = AnggotaJemaat::create(['tanggal_sidi' => null, 'nama_lengkap' => 'Belum Sidi'] + $dasar);
        $didisiplin = AnggotaJemaat::create($dasar + ['nama_lengkap' => 'Sedang Disiplin']);
        DisiplinGereja::create(['subjek' => 'anggota', 'anggota_jemaat_id' => $didisiplin->id, 'jemaat_id' => $jemaat->id, 'klasis_id' => $klasis->id, 'nama' => 'Sedang Disiplin',
            'pelanggaran' => 'moral', 'bentuk' => ['c'], 'tanggal_keputusan' => '2026-12-01', 'mulai' => '2026-12-01', 'selesai' => '2027-06-01', 'status' => 'dikukuhkan']);
        $lama = PejabatGerejawi::create(['anggota_jemaat_id' => $sidi[11]->id, 'jabatan' => 'Penatua', 'periode_mulai' => 2022, 'periode_selesai' => 2027, 'status_aktif' => 'Aktif']);

        $aj = $this->pengguna('Admin Jemaat', ['jemaat_id' => $jemaat->id]);
        $this->actingAs($aj)->post(route('admin.pemilihan.store'), ['tahun' => 2027, 'kuota_penatua' => 1, 'kuota_diaken' => 1])->assertSessionHasNoErrors();
        $p = PemilihanMajelis::firstOrFail();

        // DPS: hanya sidi; pendatang < 6 bulan, tamu, dan yang didisiplin tidak memenuhi.
        $this->assertSame(15, $p->pemilih()->count());
        $this->assertSame(12, $p->pemilih()->where('memenuhi', true)->count());
        $this->assertFalse((bool) $p->pemilih()->where('anggota_jemaat_id', $baru->id)->value('memenuhi'));
        $this->assertFalse((bool) $p->pemilih()->where('anggota_jemaat_id', $didisiplin->id)->value('memenuhi'));
        $this->assertNull($p->pemilih()->where('anggota_jemaat_id', $belumSidi->id)->first());

        // Keberatan dikabulkan: pendatang dimasukkan oleh Majelis; tidak tertimpa saat daftar diperbarui.
        $baris = $p->pemilih()->where('anggota_jemaat_id', $baru->id)->first();
        $this->post(route('admin.pemilihan.pemilih', [$p, $baris]), ['memenuhi' => 1, 'alasan' => 'Sudah tinggal sejak 2025, data salah'])->assertSessionHasNoErrors();
        $this->post(route('admin.pemilihan.dps', $p))->assertSessionHasNoErrors();
        $this->assertTrue((bool) $baris->fresh()->memenuhi);

        // Tidak dapat ditetapkan sebelum diumumkan dan sebelum 14 hari.
        $this->post(route('admin.pemilihan.langkah', $p), ['aksi' => 'ajukan_dpt'])->assertSessionHas('error');
        $this->post(route('admin.pemilihan.langkah', $p), ['aksi' => 'umumkan_dps', 'tanggal' => '2027-01-03'])->assertSessionHasNoErrors();
        $this->post(route('admin.pemilihan.langkah', $p), ['aksi' => 'ajukan_dpt'])->assertSessionHas('error');
        Carbon::setTestNow('2027-01-18 09:00:00');
        $this->post(route('admin.pemilihan.langkah', $p), ['aksi' => 'ajukan_dpt'])->assertSessionHasNoErrors();
        $this->assertSame('dpt_diajukan', $p->fresh()->tahap);

        // Admin Jemaat tidak dapat mengesahkan; MPK dapat.
        $this->post(route('admin.pemilihan.langkah', $p), ['aksi' => 'sahkan_dpt'])->assertForbidden();
        $mpk = $this->pengguna('Admin Klasis', ['klasis_id' => $klasis->id]);
        $this->actingAs($mpk)->get(route('admin.pemilihan.show', $p))->assertOk()->assertSee('Sahkan DPT');
        $this->post(route('admin.pemilihan.langkah', $p), ['aksi' => 'sahkan_dpt'])->assertSessionHasNoErrors();
        $this->assertSame('pencalonan', $p->fresh()->tahap);

        // Panitia; calon anggota panitia ditolak; pengusul minimal 10 (pemilih < 100); kesediaan wajib.
        $this->actingAs($aj)->post(route('admin.pemilihan.panitia', $p), ['panitia' => [$sidi[0]->id]])->assertSessionHasNoErrors();
        $calon = fn ($a, $j, $isi = []) => $this->post(route('admin.pemilihan.calon', $p), $isi + ['anggota_jemaat_id' => $a->id, 'jabatan' => $j, 'jumlah_pengusul' => 10, 'bersedia' => 1]);
        $calon($sidi[0], 'Penatua')->assertSessionHasErrors('anggota_jemaat_id');
        $calon($sidi[1], 'Penatua', ['jumlah_pengusul' => 9])->assertSessionHasErrors('jumlah_pengusul');
        $calon($sidi[1], 'Penatua', ['bersedia' => null])->assertSessionHasErrors('bersedia');
        $calon($didisiplin, 'Penatua')->assertSessionHasErrors('anggota_jemaat_id');
        foreach ([[1, 'Penatua'], [2, 'Penatua'], [3, 'Diaken'], [4, 'Diaken']] as [$i, $j]) {
            $calon($sidi[$i], $j)->assertSessionHasNoErrors();
        }
        $this->assertSame(4, PemilihanCalon::count());

        $this->post(route('admin.pemilihan.langkah', $p), ['aksi' => 'umumkan_calon', 'tanggal' => '2027-01-18'])->assertSessionHasNoErrors();
        // Orientasi: calon ke-4 tidak hadir → gugur.
        foreach (PemilihanCalon::where('anggota_jemaat_id', '!=', $sidi[4]->id)->get() as $c) {
            $this->post(route('admin.pemilihan.calon.ubah', [$p, $c]), ['aksi' => 'orientasi']);
        }
        $this->post(route('admin.pemilihan.langkah', $p), ['aksi' => 'tetapkan_calon'])->assertSessionHas('error');
        Carbon::setTestNow('2027-02-02 09:00:00');
        $this->post(route('admin.pemilihan.langkah', $p), ['aksi' => 'tetapkan_calon'])->assertSessionHasNoErrors();
        $this->assertSame('gugur', PemilihanCalon::where('anggota_jemaat_id', $sidi[4]->id)->value('status'));
        $this->assertSame(3, PemilihanCalon::where('status', 'tetap')->count());

        // Suara: seri di batas kuota ditolak; lalu diperbaiki.
        $ids = PemilihanCalon::where('status', 'tetap')->pluck('id', 'anggota_jemaat_id');
        $isi = ['tanggal_pemilihan' => '2027-02-02', 'surat_suara_sah' => 11, 'surat_suara_batal' => 1];
        $this->post(route('admin.pemilihan.suara', $p), $isi + ['suara' => [$ids[$sidi[1]->id] => 5, $ids[$sidi[2]->id] => 5, $ids[$sidi[3]->id] => 9]])->assertSessionHasNoErrors();
        $this->post(route('admin.pemilihan.langkah', $p), ['aksi' => 'tetapkan_hasil'])->assertSessionHasErrors('suara');
        $this->post(route('admin.pemilihan.suara', $p), ['surat_suara_sah' => 40] + $isi + ['suara' => [$ids[$sidi[1]->id] => 1]])->assertSessionHasErrors('surat_suara_sah');
        $this->post(route('admin.pemilihan.suara', $p), $isi + ['suara' => [$ids[$sidi[1]->id] => 7, $ids[$sidi[2]->id] => 4, $ids[$sidi[3]->id] => 9]])->assertSessionHasNoErrors();
        $this->post(route('admin.pemilihan.langkah', $p), ['aksi' => 'tetapkan_hasil'])->assertSessionHasNoErrors();
        $this->assertSame(['Pemilih 2', 'Pemilih 4'], PemilihanCalon::where('status', 'terpilih')->orderBy('nama')->pluck('nama')->all());

        $this->get(route('admin.pemilihan.cetak', [$p, 'laporan']))->assertOk()->assertSee('Laporan Pelaksanaan')->assertSee('Pemilih 2');
        $this->get(route('admin.pemilihan.cetak', [$p, 'dpt']))->assertOk()->assertSee('Sektor A');

        // Pentahbisan: pejabat baru masuk register, yang lama demisioner.
        $this->post(route('admin.pemilihan.langkah', $p), ['aksi' => 'tahbiskan', 'tanggal' => '2027-05-16'])->assertSessionHasNoErrors();
        $this->assertSame('Demisioner', $lama->fresh()->status_aktif);
        $this->assertSame(2, PejabatGerejawi::where('status_aktif', 'Aktif')->where('periode_selesai', 2032)->count());
        $this->assertSame('ditahbiskan', $p->fresh()->tahap);
        $this->get(route('admin.pemilihan.show', $p))->assertOk();
        $this->get(route('admin.pemilihan.index'))->assertOk()->assertSee('Ditahbiskan');
    }
}
