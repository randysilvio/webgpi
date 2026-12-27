<?php

namespace Tests\Feature;

use App\Models\AnggotaJemaat;
use App\Models\BukuSidang;
use App\Models\Jemaat;
use App\Models\Klasis;
use App\Models\Pegawai;
use App\Models\RisalahSidang;
use App\Models\User;
use Database\Seeders\DataContohSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class BukuSidangTest extends TestCase
{
    use RefreshDatabase;

    private Jemaat $jemaat;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(DataContohSeeder::class);
        $this->jemaat = Jemaat::firstOrFail();
        Storage::fake('local');
        Storage::fake('public');
        Storage::fake('privat');
    }

    private function pengguna(string $peran, array $atribut = []): User
    {
        $user = User::create(array_merge([
            'name' => $peran.' Uji', 'email' => Str::slug($peran).'-'.Str::random(6).'@contoh.test', 'password' => bcrypt('rahasia123'),
        ], $atribut));
        $user->assignRole($peran);

        return $user;
    }

    private function adminKlasis(): User
    {
        return $this->pengguna('Admin Klasis', ['klasis_id' => $this->jemaat->klasis_id]);
    }

    /** PDF kecil yang sah secara struktur (untuk uji unggah). */
    private function pdf(int $halaman = 2, string $nama = 'dok.pdf'): UploadedFile
    {
        $kids = implode(' ', array_map(fn ($i) => ($i + 3).' 0 R', range(0, $halaman - 1)));
        $isi = "%PDF-1.4\n1 0 obj << /Type /Catalog /Pages 2 0 R >> endobj\n2 0 obj << /Type /Pages /Kids [{$kids}] /Count {$halaman} >> endobj\n";
        foreach (range(0, $halaman - 1) as $i) {
            $isi .= ($i + 3)." 0 obj << /Type /Page /Parent 2 0 R /MediaBox [0 0 612 935] >> endobj\n";
        }
        $isi .= "trailer << /Root 1 0 R >>\n%%EOF\n";

        return UploadedFile::fake()->createWithContent($nama, $isi);
    }

    private function buatBuku(User $user, array $data = []): BukuSidang
    {
        $this->actingAs($user)->post(route('admin.buku-sidang.store'), array_merge([
            'klasis_id' => $this->jemaat->klasis_id, 'jenis' => 'Rakersis', 'ke' => 'IV',
            'tahun' => 2026, 'tahun_program' => 2027, 'tema' => 'Tema Uji', 'tempat' => 'Fakfak',
            'tanggal_mulai' => '2026-03-02', 'tanggal_selesai' => '2026-03-05',
            'nama_ketua' => 'Ketua Uji', 'nipg_ketua' => '123', 'nama_sekretaris' => 'Sekretaris Uji', 'nipg_sekretaris' => '456',
        ], $data))->assertSessionHasNoErrors()->assertRedirect();

        return BukuSidang::latest('id')->firstOrFail();
    }

    public function test_admin_klasis_membuat_buku_dengan_susunan_baku(): void
    {
        $buku = $this->buatBuku($this->adminKlasis());

        $this->assertSame($this->jemaat->klasis_id, $buku->klasis_id);
        $this->assertSame('draft', $buku->status);
        $this->assertCount(13, $buku->bagian);
        $this->assertTrue($buku->bagian->contains('daftar_isi', true));
        $this->assertSame('sampul', $buku->bagian->first()->kelompok);
        $this->assertStringContainsString('06-TAP/RAKERSIS/2026', $buku->bagian->last()->judul);
        $this->assertStringContainsString('2027', $buku->bagian->last()->judul);

        $this->get(route('admin.buku-sidang.show', $buku))->assertOk()->assertSee('Susun Buku');
        $this->get(route('admin.buku-sidang.index'))->assertOk()->assertSee('Rapat Kerja Klasis ke-IV');
    }

    public function test_buku_berikutnya_menyalin_susunan_dan_mengganti_tahun(): void
    {
        $admin = $this->adminKlasis();
        $lama = $this->buatBuku($admin);
        $this->post(route('admin.buku-sidang.bagian.store', $lama), ['judul' => 'Ketetapan Nomor 07-TAP/RAKERSIS/2026 tentang Rekomendasi', 'kelompok' => 'isi'])
            ->assertSessionHasNoErrors();

        $this->get(route('admin.buku-sidang.index'))->assertOk()->assertSee('value="V"', false); // ke- berikutnya diusulkan

        $baru = $this->buatBuku($admin, ['ke' => 'V', 'tahun' => 2027, 'tahun_program' => 2028]);
        $judul = $baru->bagian->pluck('judul');

        $this->assertCount(14, $baru->bagian);
        $this->assertTrue($judul->contains('Ketetapan Nomor 07-TAP/RAKERSIS/2027 tentang Rekomendasi'));
        $this->assertTrue($judul->contains(fn ($j) => str_contains($j, 'Program dan Anggaran Tahun 2028')));
        $this->assertTrue($judul->contains(fn ($j) => str_contains($j, 'Realisasi Program dan Anggaran Tahun 2027')));
    }

    public function test_wilayah_dan_peran_dibatasi(): void
    {
        $buku = $this->buatBuku($this->adminKlasis());

        $lain = Klasis::create(['nama_klasis' => 'Klasis Lain Uji']);
        $adminLain = $this->pengguna('Admin Klasis', ['klasis_id' => $lain->id]);
        $this->actingAs($adminLain)->get(route('admin.buku-sidang.show', $buku))->assertForbidden();
        $this->actingAs($adminLain)->post(route('admin.buku-sidang.store'), ['klasis_id' => $buku->klasis_id, 'jenis' => 'Rakersis', 'tahun' => 2026, 'tahun_program' => 2027])
            ->assertForbidden();

        $adminJemaat = $this->pengguna('Admin Jemaat', ['jemaat_id' => $this->jemaat->id, 'klasis_id' => $this->jemaat->klasis_id]);
        $this->actingAs($adminJemaat)->get(route('admin.buku-sidang.index'))->assertOk()->assertDontSee('Rapat Kerja Klasis ke-IV');
        $this->actingAs($adminJemaat)->get(route('admin.buku-sidang.show', $buku))->assertForbidden();
        $this->actingAs($adminJemaat)->post(route('admin.buku-sidang.store'), ['klasis_id' => $buku->klasis_id])->assertForbidden();

        $buku->update(['status' => 'final', 'file_buku' => 'buku_sidang/x.pdf']);
        $this->actingAs($adminJemaat)->get(route('admin.buku-sidang.show', $buku))->assertOk()->assertDontSee('Susun Buku');
        $this->actingAs($adminJemaat)->get(route('admin.buku-sidang.bagian.berkas', $buku->bagian->get(1)))->assertForbidden();

        $sinode = $this->pengguna('Admin Sinode');
        $this->actingAs($sinode)->get(route('admin.buku-sidang.show', $buku))->assertOk();
        $this->actingAs($sinode)->post(route('admin.buku-sidang.buka', $buku))->assertForbidden();
    }

    public function test_semua_templat_terunduh_dengan_kertas_f4_dan_data(): void
    {
        $buku = $this->buatBuku($this->adminKlasis());

        foreach ($buku->bagian->whereNotNull('kode_template') as $bagian) {
            $res = $this->get(route('admin.buku-sidang.bagian.templat', $bagian));
            $res->assertOk();
            $this->assertStringContainsString('application/msword', $res->headers->get('Content-Type'));
            $this->assertStringContainsString('attachment', $res->headers->get('Content-Disposition'));
            $isi = $res->getContent();
            $this->assertStringContainsString('size: 21.59cm 33.0cm', $isi, $bagian->kode_template);
            $this->assertStringContainsString('margin: 3.0cm 3.0cm 3.0cm 4.0cm', $isi);
            if (str_starts_with($bagian->kode_template, 'kep_')) {
                $this->assertStringContainsString('NIPG. 123', $isi, $bagian->kode_template);
                $this->assertStringContainsString(sprintf('TAP/RAKERSIS/2026'), $isi);
            }
        }

        $program = $buku->bagian->firstWhere('kode_template', 'kep_program');
        $isi = $this->get(route('admin.buku-sidang.bagian.templat', $program))->getContent();
        $this->assertStringContainsString('size: 33.0cm 21.59cm', $isi);
        $this->assertStringContainsString('class="Datar"', $isi);

        $peserta = $buku->bagian->firstWhere('kode_template', 'kep_peserta');
        $this->get(route('admin.buku-sidang.bagian.templat', $peserta))->assertSee(e($this->jemaat->nama_jemaat), false);
    }

    public function test_unggah_bagian_menyimpan_berkas_dan_jumlah_halaman(): void
    {
        $buku = $this->buatBuku($this->adminKlasis());
        $bagian = $buku->bagian->firstWhere('kode_template', 'kata_pengantar');

        // Tanpa jumlah dari peramban: server menghitung sendiri.
        $this->post(route('admin.buku-sidang.bagian.unggah', $bagian), ['berkas' => $this->pdf(3)])->assertSessionHasNoErrors();
        $bagian->refresh();
        $this->assertSame(3, $bagian->jumlah_halaman);
        Storage::disk('local')->assertExists($bagian->file_pdf);
        $lama = $bagian->file_pdf;

        // Jumlah & catatan ukuran dari peramban dipakai; berkas lama diganti.
        $this->post(route('admin.buku-sidang.bagian.unggah', $bagian), ['berkas' => $this->pdf(1), 'jumlah_halaman' => 5, 'catatan_ukuran' => 'Bukan F4: 1 hlm A4'])
            ->assertSessionHasNoErrors();
        $bagian->refresh();
        $this->assertSame(5, $bagian->jumlah_halaman);
        $this->assertSame('Bukan F4: 1 hlm A4', $bagian->catatan_ukuran);
        Storage::disk('local')->assertMissing($lama);

        $this->post(route('admin.buku-sidang.bagian.unggah', $bagian), ['berkas' => UploadedFile::fake()->create('foto.jpg', 10, 'image/jpeg')])
            ->assertSessionHasErrors('berkas');

        $this->get(route('admin.buku-sidang.bagian.berkas', $bagian))->assertOk();
    }

    public function test_susun_lalu_tetapkan_mengarsipkan_ke_risalah(): void
    {
        $admin = $this->adminKlasis();
        $buku = $this->buatBuku($admin);

        $this->post(route('admin.buku-sidang.tetapkan', $buku))->assertSessionHas('error');

        foreach ($buku->bagian->where('daftar_isi', false) as $b) {
            $this->post(route('admin.buku-sidang.bagian.unggah', $b), ['berkas' => $this->pdf(1)])->assertSessionHasNoErrors();
        }

        $this->post(route('admin.buku-sidang.simpan', $buku), ['buku' => $this->pdf(20, 'buku.pdf'), 'jumlah_halaman' => 20], ['Accept' => 'application/json'])
            ->assertOk()->assertJsonStructure(['pesan', 'unduh']);

        // Perubahan susunan sesudah disusun: wajib susun ulang.
        $this->post(route('admin.buku-sidang.bagian.geser', $buku->bagian->get(2)), ['arah' => 'turun']);
        $this->post(route('admin.buku-sidang.tetapkan', $buku))->assertSessionHas('error');
        $this->post(route('admin.buku-sidang.simpan', $buku), ['buku' => $this->pdf(20, 'buku.pdf'), 'jumlah_halaman' => 20], ['Accept' => 'application/json'])->assertOk();

        $this->post(route('admin.buku-sidang.tetapkan', $buku))->assertSessionHas('success');
        $buku->refresh();

        $this->assertSame('final', $buku->status);
        $risalah = RisalahSidang::findOrFail($buku->risalah_sidang_id);
        $this->assertSame('Klasis', $risalah->tingkat_sidang);
        // Buku yang ditetapkan langsung diajukan ke MPS untuk disahkan (PP 2 Pasal 3 ayat 11).
        $this->assertSame('Diajukan', $risalah->status_pengesahan);
        $this->assertSame('MPS', $risalah->pengesah);
        $this->assertContains($risalah->jenis_sidang, ['Rapat Kerja', 'Persidangan']);
        $this->assertSame($buku->klasis_id, (int) $risalah->klasis_id);
        $this->assertSame('2026-03-05', \Illuminate\Support\Carbon::parse($risalah->tanggal_sidang)->toDateString());
        Storage::disk('privat')->assertExists($risalah->file_risalah);

        // Buku terkunci; dibuka kembali oleh klasis lalu ditetapkan ulang memakai arsip risalah yang sama.
        $bagian = $buku->bagian->first();
        $this->post(route('admin.buku-sidang.bagian.unggah', $bagian), ['berkas' => $this->pdf(1)])->assertForbidden();
        $this->post(route('admin.buku-sidang.buka', $buku))->assertSessionHas('warning');
        $this->assertSame('draft', $buku->fresh()->status);
        $this->post(route('admin.buku-sidang.tetapkan', $buku))->assertSessionHas('success');
        $this->assertSame(1, RisalahSidang::count());

        $adminJemaat = $this->pengguna('Admin Jemaat', ['jemaat_id' => $this->jemaat->id, 'klasis_id' => $this->jemaat->klasis_id]);
        $this->actingAs($adminJemaat)->get(route('admin.buku-sidang.unduh', $buku))->assertOk();
    }

    public function test_status_keluar_diterima(): void
    {
        $anggota = AnggotaJemaat::firstOrFail();
        $admin = $this->pengguna('Super Admin');

        $this->actingAs($admin)->put(route('admin.anggota-jemaat.update', $anggota->id), [
            'nama_lengkap' => $anggota->nama_lengkap, 'jemaat_id' => $anggota->jemaat_id,
            'jenis_kelamin' => $anggota->jenis_kelamin, 'status_dalam_keluarga' => $anggota->status_dalam_keluarga ?: 'Kepala Keluarga',
            'status_keanggotaan' => 'Keluar',
        ])->assertSessionHasErrors(['tanggal_pernyataan_keluar', 'tanggal_diumumkan_keluar']);
        $this->assertNotSame('Keluar', $anggota->fresh()->status_keanggotaan);

        // PP 1 Pasal 2 ayat 2b & Pasal 3 ayat 5: pernyataan tertulis lalu diumumkan dalam Ibadah Minggu.
        $this->put(route('admin.anggota-jemaat.update', $anggota->id), [
            'nama_lengkap' => $anggota->nama_lengkap, 'jemaat_id' => $anggota->jemaat_id,
            'jenis_kelamin' => $anggota->jenis_kelamin, 'status_dalam_keluarga' => $anggota->status_dalam_keluarga ?: 'Kepala Keluarga',
            'status_keanggotaan' => 'Keluar', 'tanggal_pernyataan_keluar' => now()->subDays(10)->toDateString(), 'tanggal_diumumkan_keluar' => now()->subDays(3)->toDateString(),
        ])->assertSessionHasNoErrors();

        $this->assertSame('Keluar', $anggota->fresh()->status_keanggotaan);
        $this->assertSame(now()->subDays(3)->toDateString(), \Illuminate\Support\Carbon::parse($anggota->fresh()->tanggal_diumumkan_keluar)->toDateString());
    }

    public function test_pendeta_membaca_pejabat_tanpa_mengubah(): void
    {
        $pendeta = Pegawai::where('jenis_pegawai', 'Pendeta')->whereNotNull('jemaat_id')->firstOrFail();
        $user = $this->pengguna('Pendeta', ['pegawai_id' => $pendeta->id, 'jemaat_id' => $pendeta->jemaat_id, 'klasis_id' => $pendeta->klasis_id]);
        $pendeta->update(['user_id' => $user->id]);

        $this->actingAs($user)->get(route('admin.tata-gereja.pejabat.index'))->assertOk()->assertSee('Mode baca');
        $this->actingAs($user)->get(route('admin.tata-gereja.pejabat.create'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.tata-gereja.sidang.index'))->assertOk();
    }

    public function test_peringatan_masa_jabatan_dan_periode(): void
    {
        $admin = $this->pengguna('Super Admin');
        $anggota = AnggotaJemaat::where('status_keanggotaan', 'Aktif')->whereNotNull('tanggal_sidi')
            ->whereNotIn('id', \App\Models\PejabatGerejawi::pluck('anggota_jemaat_id'))->firstOrFail();

        $simpan = fn (string $jabatan, int $mulai, int $selesai, string $status = 'Demisioner') => $this->actingAs($admin)->post(route('admin.tata-gereja.pejabat.store'), [
            'anggota_jemaat_id' => $anggota->id, 'jabatan' => $jabatan, 'status_aktif' => $status,
            'periode_mulai' => $mulai, 'periode_selesai' => $selesai,
        ]);

        $simpan('Diaken', 2008, 2011)->assertSessionHas('warning', fn ($w) => str_contains($w, 'masa jabatan 5 tahun'));
        $simpan('Penatua', 2012, 2017)->assertSessionMissing('warning');
        $simpan('Penatua', 2017, 2022)->assertSessionMissing('warning');
        $simpan('Penatua', 2022, 2027, 'Aktif')->assertSessionHas('warning', fn ($w) => str_contains($w, 'periode ke-3'));
        $this->assertSame(4, \App\Models\PejabatGerejawi::where('anggota_jemaat_id', $anggota->id)->count());
    }

    public function test_rekap_kk_per_sektor_tanpa_peringatan_selama_batas_dimatikan(): void
    {
        $admin = $this->pengguna('Super Admin');
        $contoh = AnggotaJemaat::where('jemaat_id', $this->jemaat->id)->firstOrFail();
        foreach (range(1, 26) as $i) {
            $baru = $contoh->replicate(['nik', 'email', 'nomor_buku_induk']);
            $baru->fill(['nama_lengkap' => 'KK Uji '.$i, 'status_dalam_keluarga' => 'Kepala Keluarga', 'status_keanggotaan' => 'Aktif',
                'kategori_keanggotaan' => 'Anggota', 'sektor_pelayanan' => 'Sektor Uji', 'unit_pelayanan' => 'Unit Uji', 'nomor_kk' => 'KKUJI'.$i]);
            $baru->save();
        }

        $rekap = collect(\App\Support\Hitungan::kkPerSektor($this->jemaat->id))->firstWhere('sektor', 'Sektor Uji');
        $this->assertSame(26, $rekap['kk']);
        // Peringatan batas KK dimatikan sementara (Hitungan::PERIKSA_BATAS_KK) atas permintaan pengguna.
        $this->assertFalse(\App\Support\Hitungan::PERIKSA_BATAS_KK);
        $this->assertFalse($rekap['lebih']);
        $this->assertFalse($rekap['unit'][0]['lebih']);

        $this->actingAs($admin)->get(route('admin.jemaat.show', $this->jemaat))->assertOk()->assertDontSee('perlu dimekarkan');
    }
}
