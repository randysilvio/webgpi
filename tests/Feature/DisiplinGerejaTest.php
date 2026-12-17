<?php

namespace Tests\Feature;

use App\Models\AnggotaJemaat;
use App\Models\DisiplinGereja;
use App\Models\Jemaat;
use App\Models\JurnalPelayanan;
use App\Models\Klasis;
use App\Models\Pegawai;
use App\Models\PejabatGerejawi;
use App\Models\User;
use App\Support\Kop;
use App\Support\Wilayah;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Penggembalaan & Disiplin Gereja (Peraturan Khusus No. 1). */
class DisiplinGerejaTest extends TestCase
{
    use RefreshDatabase;

    private Klasis $klasis;

    private Jemaat $jemaat;

    private AnggotaJemaat $anggota;

    protected function setUp(): void
    {
        parent::setUp();
        Kop::lupakan();
        Wilayah::reset();
        DisiplinGereja::lupakan();
        JurnalPelayanan::lupakan();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->klasis = Klasis::create(['nama_klasis' => 'Klasis Uji']);
        $this->jemaat = Jemaat::create(['nama_jemaat' => 'Jemaat Uji', 'klasis_id' => $this->klasis->id]);
        $this->anggota = AnggotaJemaat::create(['nama_lengkap' => 'Anggota Uji', 'jemaat_id' => $this->jemaat->id, 'status_keanggotaan' => 'Aktif', 'tanggal_sidi' => '2000-01-01']);
    }

    private function pengguna(string $peran, array $isi = []): User
    {
        $u = User::create($isi + ['name' => $peran.' Uji', 'email' => Str::slug($peran).'-'.Str::random(5).'@contoh.test', 'password' => bcrypt('rahasia123')]);
        $u->assignRole($peran);
        Wilayah::reset();

        return $u;
    }

    private function pendeta(?Jemaat $jemaat = null): User
    {
        $p = Pegawai::create([
            'nipg' => 'P-'.Str::random(4), 'nama_lengkap' => 'Pdt. Uji', 'jenis_kelamin' => 'L', 'tanggal_lahir' => '1980-01-01', 'tempat_lahir' => 'Fakfak',
            'jenis_pegawai' => 'Pendeta', 'status_kepegawaian' => 'Organik', 'status_aktif' => 'Aktif',
            'klasis_id' => $this->klasis->id, 'jemaat_id' => ($jemaat ?? $this->jemaat)->id,
        ]);

        return $this->pengguna('Pendeta', ['pegawai_id' => $p->id]);
    }

    private function isian(array $ubah = []): array
    {
        return $ubah + [
            'subjek' => 'anggota', 'subjek_id' => $this->anggota->id, 'pelanggaran' => 'moral', 'bentuk' => ['a', 'c'],
            'didengar_pada' => now()->subDays(3)->toDateString(), 'tanggal_keputusan' => now()->toDateString(),
            'mulai' => now()->toDateString(), 'lama_bulan' => 6, 'pertimbangan' => 'Sudah digembalakan beberapa kali.',
        ];
    }

    public function test_alur_majelis_mpk_mps_dan_pembatasan_hak(): void
    {
        $pendeta = $this->pendeta();

        // Tenggang waktu di luar 3 bulan – 3 tahun ditolak; harus mendengar lebih dulu.
        $this->actingAs($pendeta)->post(route('admin.disiplin.store'), $this->isian(['lama_bulan' => 2]))->assertSessionHasErrors('lama_bulan');
        $this->post(route('admin.disiplin.store'), $this->isian(['didengar_pada' => now()->addDay()->toDateString()]))->assertSessionHasErrors('didengar_pada');
        // Huruf f hanya untuk pegawai.
        $this->post(route('admin.disiplin.store'), $this->isian(['bentuk' => ['f']]))->assertSessionHasErrors('bentuk');

        $this->post(route('admin.disiplin.store'), $this->isian())->assertSessionHasNoErrors()->assertRedirect();
        $d = DisiplinGereja::firstOrFail();
        $this->assertSame('menunggu_mpk', $d->status);
        $this->assertSame($this->klasis->id, (int) $d->klasis_id);
        $this->assertSame(now()->addMonthsNoOverflow(6)->subDay()->toDateString(), $d->selesai->toDateString());

        // Hak memilih/dipilih langsung dibatasi selama disiplin sementara berjalan.
        $this->assertSame([$this->anggota->id], DisiplinGereja::anggotaTerbatas());

        // Tidak boleh dua catatan yang berjalan bersamaan.
        $this->post(route('admin.disiplin.store'), $this->isian())->assertSessionHasErrors('subjek_id');

        // Pendeta tidak dapat memutuskan atas nama MPK.
        $this->post(route('admin.disiplin.putuskan', $d), ['keputusan' => 'terima'])->assertForbidden();

        $mpk = $this->pengguna('Admin Klasis', ['klasis_id' => $this->klasis->id]);
        $this->actingAs($mpk)->post(route('admin.disiplin.putuskan', $d), ['keputusan' => 'tolak'])->assertSessionHasErrors('catatan');
        $this->post(route('admin.disiplin.putuskan', $d), ['keputusan' => 'terima'])->assertSessionHasNoErrors();
        $this->assertSame('menunggu_mps', $d->fresh()->status);

        // Admin Bidang 3 hanya memutus disiplin pegawai; Bidang 1 memutus disiplin anggota.
        $this->actingAs($this->pengguna('Admin Bidang 3'))->post(route('admin.disiplin.putuskan', $d), ['keputusan' => 'terima'])->assertForbidden();
        $this->actingAs($this->pengguna('Admin Bidang 1'))->post(route('admin.disiplin.putuskan', $d), ['keputusan' => 'terima'])->assertSessionHasNoErrors();
        $this->assertSame('dikukuhkan', $d->fresh()->status);

        // Pelantikan pejabat ditolak selama disiplin membatasi hak.
        $admin = $this->pengguna('Super Admin');
        $this->actingAs($admin)->post(route('admin.tata-gereja.pejabat.store'), [
            'anggota_jemaat_id' => $this->anggota->id, 'jabatan' => 'Penatua', 'status_aktif' => 'Aktif', 'periode_mulai' => now()->year, 'periode_selesai' => now()->year + 5,
        ])->assertSessionHasErrors('anggota_jemaat_id');
        $this->assertSame(0, PejabatGerejawi::count());

        // Perpanjang lalu pulihkan oleh Majelis Jemaat (pendeta).
        $this->actingAs($pendeta)->post(route('admin.disiplin.perpanjang', $d), ['lama_bulan' => 3, 'catatan' => 'Belum tampak perubahan'])->assertSessionHasNoErrors();
        $this->assertSame(1, (int) $d->fresh()->diperpanjang);
        $this->post(route('admin.disiplin.pulihkan', $d), ['catatan' => 'Sudah bertobat dan aktif kembali'])->assertSessionHasNoErrors();
        $this->assertSame('dipulihkan', $d->fresh()->status);
        $this->assertSame([], DisiplinGereja::anggotaTerbatas());
        $this->assertCount(5, $d->fresh()->riwayat);

        $this->get(route('admin.disiplin.show', $d))->assertOk()->assertSee('Dipulihkan');
        $this->get(route('admin.disiplin.cetak', $d))->assertOk()->assertSee('Anggota Uji');
    }

    public function test_disiplin_pegawai_oleh_mpk_dan_penyekatan(): void
    {
        $pegawai = Pegawai::create([
            'nipg' => 'G-1', 'nama_lengkap' => 'Guru Jemaat', 'jenis_kelamin' => 'L', 'tanggal_lahir' => '1980-01-01', 'tempat_lahir' => 'Fakfak',
            'jenis_pegawai' => 'Tenaga Administrasi', 'status_kepegawaian' => 'Organik', 'status_aktif' => 'Aktif', 'klasis_id' => $this->klasis->id, 'jemaat_id' => $this->jemaat->id,
        ]);
        $pendeta = $this->pendeta();
        $this->actingAs($pendeta)->get(route('admin.disiplin.create', ['subjek' => 'pegawai']))->assertForbidden();

        $mpk = $this->pengguna('Admin Klasis', ['klasis_id' => $this->klasis->id]);
        $this->actingAs($mpk)->post(route('admin.disiplin.store'), $this->isian(['subjek' => 'pegawai', 'subjek_id' => $pegawai->id, 'pelanggaran' => 'indisipliner', 'bentuk' => ['d']]))
            ->assertSessionHasNoErrors();
        $d = DisiplinGereja::firstOrFail();
        $this->assertSame('menunggu_mps', $d->status);
        $this->assertNotNull(DisiplinGereja::untukPegawai($pegawai->id));

        // Pendeta jemaat tidak melihat disiplin pegawai; Admin Jemaat tidak membuka modul.
        $this->actingAs($pendeta)->get(route('admin.disiplin.show', $d))->assertForbidden();
        $this->actingAs($this->pengguna('Admin Jemaat', ['jemaat_id' => $this->jemaat->id]))->get(route('admin.disiplin.index'))->assertForbidden();

        // Klasis lain tidak melihat.
        $lain = Klasis::create(['nama_klasis' => 'Klasis Lain']);
        $this->actingAs($this->pengguna('Admin Klasis', ['klasis_id' => $lain->id]))->get(route('admin.disiplin.show', $d))->assertForbidden();

        $this->actingAs($this->pengguna('Admin Bidang 3'))->post(route('admin.disiplin.putuskan', $d), ['keputusan' => 'tolak', 'catatan' => 'Bukti tidak cukup'])->assertSessionHasNoErrors();
        $this->assertSame('dibatalkan', $d->fresh()->status);
        $this->assertNull(DisiplinGereja::untukPegawai($pegawai->id));
    }

    public function test_jurnal_penggembalaan_rahasia(): void
    {
        $pendeta = $this->pendeta();
        $this->actingAs($pendeta)->get(route('admin.jurnal.create', ['anggota' => $this->anggota->id]))->assertOk()->assertSee('Anggota Uji');

        // Penggembalaan wajib menyebut anggota.
        $this->post(route('admin.jurnal.store'), ['kategori' => 'Penggembalaan: Perkunjungan', 'tanggal_kegiatan' => now()->toDateString(), 'konteks_situasi' => 'Kunjungan'])
            ->assertSessionHasErrors('anggota_jemaat_id');
        $this->post(route('admin.jurnal.store'), ['kategori' => 'Kategori Asal', 'tanggal_kegiatan' => now()->toDateString(), 'konteks_situasi' => 'X'])
            ->assertSessionHasErrors('kategori');

        $this->post(route('admin.jurnal.store'), [
            'kategori' => 'Penggembalaan: Percakapan Pastoral', 'anggota_jemaat_id' => $this->anggota->id,
            'tanggal_kegiatan' => now()->toDateString(), 'konteks_situasi' => 'ISI RAHASIA PERCAKAPAN',
        ])->assertSessionHasNoErrors();
        $j = JurnalPelayanan::firstOrFail();
        $this->assertTrue($j->rahasia);
        $this->get(route('admin.jurnal.show', $j))->assertOk()->assertSee('ISI RAHASIA PERCAKAPAN');

        // Admin Klasis & Bidang 1 melihat ada catatan, tetapi tidak isinya.
        $mpk = $this->pengguna('Admin Klasis', ['klasis_id' => $this->klasis->id]);
        $this->actingAs($mpk)->get(route('admin.jurnal.index'))->assertOk()->assertDontSee('ISI RAHASIA PERCAKAPAN')->assertSee('Rahasia');
        $this->get(route('admin.jurnal.show', $j))->assertForbidden();

        // Pendeta pengganti di jemaat yang sama dapat membaca (kesinambungan).
        $pengganti = $this->pendeta();
        $this->actingAs($pengganti)->get(route('admin.jurnal.show', $j))->assertOk();

        // Pendeta jemaat lain tidak.
        $lain = Jemaat::create(['nama_jemaat' => 'Jemaat Lain', 'klasis_id' => $this->klasis->id]);
        $this->actingAs($this->pendeta($lain))->get(route('admin.jurnal.show', $j))->assertForbidden();
    }
}
