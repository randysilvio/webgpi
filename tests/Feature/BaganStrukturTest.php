<?php

namespace Tests\Feature;

use App\Models\AnggotaJemaat;
use App\Models\Jemaat;
use App\Models\Klasis;
use App\Models\Pegawai;
use App\Models\StrukturOrganisasi as S;
use App\Models\User;
use App\Support\Kop;
use App\Support\Wilayah;
use Database\Seeders\DataContohSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Bagan struktur: susunan lengkap, pencegahan jabatan ganda, foto, dan cetak. */
class BaganStrukturTest extends TestCase
{
    use RefreshDatabase;

    private Jemaat $jemaat;

    protected function setUp(): void
    {
        parent::setUp();
        Kop::lupakan();
        S::lupakan();
        Wilayah::reset();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(DataContohSeeder::class);
        $this->jemaat = Jemaat::has('anggotaJemaat', '>=', 2)->firstOrFail();
        $this->actingAs($this->pengguna('Super Admin'));
    }

    private function pengguna(string $peran, array $isi = []): User
    {
        $u = User::create(['name' => $peran, 'email' => Str::random(8).'@contoh.test', 'password' => bcrypt('rahasia123')] + $isi);
        $u->assignRole($peran);

        return $u;
    }

    private function pendeta(string $nama): Pegawai
    {
        return Pegawai::create(['nipg' => 'UJ-'.Str::random(6), 'nama_lengkap' => $nama, 'jenis_kelamin' => 'L', 'tanggal_lahir' => '1985-01-01', 'tempat_lahir' => 'Fakfak',
            'jenis_pegawai' => 'Pendeta', 'status_kepegawaian' => 'Organik', 'status_aktif' => 'Aktif']);
    }

    private function simpan(array $isi)
    {
        return $this->post(route('admin.struktur.store'), $isi + ['lingkup' => 'sinode', 'badan' => 'MPS', 'aktif' => 1, 'periode_mulai' => 2022, 'periode_selesai' => 2027]);
    }

    public function test_lengkapi_susunan_aman_diulang_dan_memindahkan_kominfo(): void
    {
        $ketua = $this->pendeta('Yosafat Uji');
        S::create(['lingkup' => 'sinode', 'badan' => 'MPS', 'jabatan' => 'Ketua', 'pegawai_id' => $ketua->id, 'urutan' => 10, 'aktif' => true, 'periode_mulai' => 2022, 'periode_selesai' => 2027]);
        S::create(['lingkup' => 'sinode', 'badan' => 'MPS', 'jabatan' => 'Wakil Sekretaris', 'bidang' => 'Bidang KOMINFO', 'urutan' => 60, 'aktif' => true]);
        S::create(['lingkup' => 'sinode', 'badan' => 'MPS', 'jabatan' => 'Bendahara', 'urutan' => 70, 'aktif' => true]);

        $this->post(route('admin.struktur.siapkan', ['lingkup' => 'sinode']))->assertSessionHas('success');
        $jumlah = S::count();
        $this->post(route('admin.struktur.siapkan', ['lingkup' => 'sinode']))->assertSessionHas('success', 'Susunan sudah lengkap menurut Tata Gereja.');
        $this->assertSame($jumlah, S::count());

        $mps = S::where('badan', 'MPS');
        $this->assertSame(5, (clone $mps)->where('jabatan', 'Anggota')->count());
        $this->assertSame([$ketua->id], (clone $mps)->where('jabatan', 'Ketua')->pluck('pegawai_id')->all());
        $this->assertNull((clone $mps)->where('jabatan', 'Wakil Sekretaris')->value('bidang'));
        $this->assertStringContainsString('Komunikasi dan Informasi', (clone $mps)->where('jabatan', 'Wakil Ketua III')->value('bidang'));
        $this->assertSame(['Bendahara'], S::where('jabatan', 'Bendahara')->pluck('badan')->all());
        $this->assertSame(2027, (int) (clone $mps)->where('jabatan', 'Sekretaris')->value('periode_selesai'));
    }

    public function test_ubah_periode_sekaligus_tanpa_menghapus_nama(): void
    {
        $ketua = $this->pendeta('Ketua Periode');
        $isi = ['lingkup' => 'sinode', 'aktif' => true, 'periode_mulai' => 2012, 'periode_selesai' => 2017];
        $a = S::create($isi + ['badan' => 'MPS', 'jabatan' => 'Ketua', 'pegawai_id' => $ketua->id]);
        $b = S::create($isi + ['badan' => 'BPP', 'jabatan' => 'Ketua']);
        $lama = S::create(['aktif' => false] + $isi + ['badan' => 'MPS', 'jabatan' => 'Sekretaris']);
        $bendahara = S::create(['lingkup' => 'sinode', 'badan' => 'Bendahara', 'jabatan' => 'Bendahara', 'aktif' => true]);
        $luar = S::create(['lingkup' => 'jemaat', 'jemaat_id' => $this->jemaat->id, 'badan' => 'Majelis Jemaat', 'jabatan' => 'Ketua'] + $isi);
        $periode = fn (S $s) => $s->fresh()->periode;
        $url = route('admin.struktur.periode', ['lingkup' => 'sinode']);
        $this->get(route('admin.struktur.index'))->assertOk()->assertSee('Ubah periode');

        $this->put($url, ['mulai' => 2022, 'selesai' => 2027])->assertSessionHasNoErrors()->assertSessionHas('success', fn ($p) => str_contains($p, '2 jabatan'));
        $this->assertSame(['2022–2027', '2022–2027', '2012–2017', null, '2012–2017'], array_map($periode, [$a, $b, $lama, $bendahara, $luar]));
        $this->assertSame($ketua->id, $a->fresh()->pegawai_id);

        $this->put($url, ['mulai' => 2023, 'selesai' => 2027, 'bagian' => 'BPP'])->assertSessionHas('warning');
        $this->assertSame(['2022–2027', '2023–2027'], array_map($periode, [$a, $b]));
        $this->put($url, ['mulai' => 2027, 'selesai' => 2022])->assertSessionHasErrorsIn('periode', 'selesai');

        $this->actingAs($this->pengguna('Admin Jemaat', ['jemaat_id' => $this->jemaat->id, 'klasis_id' => $this->jemaat->klasis_id]));
        \App\Support\Wilayah::reset();
        $this->put($url, ['mulai' => 2030, 'selesai' => 2035])->assertForbidden();
        $this->assertSame('2022–2027', $periode($a));
    }

    public function test_jabatan_dan_orang_tidak_bisa_ganda(): void
    {
        [$a, $b] = [$this->pendeta('Andreas Uji'), $this->pendeta('Barnabas Uji')];
        $this->simpan(['jabatan' => 'Ketua', 'pegawai_id' => $a->id])->assertSessionHasNoErrors();

        // Jabatan yang sama, termasuk beda huruf/spasi.
        $this->simpan(['jabatan' => ' ketua ', 'pegawai_id' => $b->id])->assertSessionHasErrors('jabatan');
        $this->simpan(['jabatan' => 'Ketua Dua', 'pegawai_id' => $b->id])->assertSessionHasErrors('jabatan');
        // Orang yang sama di majelis, BPP, atau bendahara.
        $this->simpan(['jabatan' => 'Sekretaris', 'pegawai_id' => $a->id])->assertSessionHasErrors('pegawai_id');
        $this->simpan(['badan' => 'BPP', 'jabatan' => 'Ketua', 'pegawai_id' => $a->id])->assertSessionHasErrors('pegawai_id');
        $this->simpan(['jabatan' => 'Bendahara', 'pegawai_id' => $b->id])->assertSessionHasErrors('jabatan');
        // Warga yang terhubung ke pegawai yang sama tetap dikenali sebagai orang yang sama.
        $warga = AnggotaJemaat::firstOrFail();
        $warga->forceFill(['pegawai_id' => $a->id])->saveQuietly();
        $this->simpan(['jabatan' => 'Anggota', 'anggota_jemaat_id' => $warga->id])->assertSessionHasErrors('anggota_jemaat_id');

        // Boleh merangkap satu sub bidang, tidak dua.
        $this->simpan(['badan' => 'Bidang', 'jabatan' => 'Sub Bidang Multi Media', 'pegawai_id' => $a->id])->assertSessionHasNoErrors();
        $this->simpan(['badan' => 'Bidang', 'jabatan' => 'Sub Bidang Pengelolaan Data', 'pegawai_id' => $a->id])->assertSessionHasErrors('pegawai_id');

        // Mengubah baris sendiri tidak dianggap ganda; mengaktifkan kembali baris lama yang bentrok ditolak.
        $baris = S::where('jabatan', 'Ketua')->firstOrFail();
        $ubah = ['badan' => 'MPS', 'jabatan' => 'Ketua', 'pegawai_id' => $a->id, 'periode_mulai' => 2022, 'periode_selesai' => 2027];
        $this->put(route('admin.struktur.update', $baris->id), $ubah + ['aktif' => 1])->assertSessionHasNoErrors();
        $this->put(route('admin.struktur.update', $baris->id), $ubah + ['aktif' => 0])->assertSessionHasNoErrors();
        $this->simpan(['jabatan' => 'Ketua', 'pegawai_id' => $b->id])->assertSessionHasNoErrors();
        $this->put(route('admin.struktur.update', $baris->id), $ubah + ['aktif' => 1])->assertSessionHasErrors('jabatan');
        $this->assertSame(1, S::where('badan', 'MPS')->where('jabatan', 'Ketua')->where('aktif', true)->count());
    }

    public function test_ketua_mpk_satu_sumber(): void
    {
        $klasis = $this->jemaat->klasis;
        $ketua = $this->pendeta('Ketua Lama');
        $klasis->forceFill(['ketua_mpk_pendeta_id' => $ketua->id])->save();

        $this->post(route('admin.struktur.siapkan', ['lingkup' => 'klasis', 'klasis_id' => $klasis->id]))->assertSessionHas('success');
        $baris = S::where('badan', 'MPK')->where('jabatan', 'Ketua')->sole();
        $this->assertSame($ketua->id, $baris->pegawai_id);

        $baru = $this->pendeta('Ketua Baru');
        $this->put(route('admin.struktur.update', $baris->id), ['badan' => 'MPK', 'jabatan' => 'Ketua', 'pegawai_id' => $baru->id, 'aktif' => 1])->assertSessionHasNoErrors();
        $this->assertSame($baru->id, (int) Klasis::find($klasis->id)->ketua_mpk_pendeta_id);
        $this->get(route('admin.klasis.show', $klasis->id))->assertOk()->assertSee('Ketua Baru');

        $this->delete(route('admin.struktur.destroy', $baris->id));
        $this->assertNull(Klasis::find($klasis->id)->ketua_mpk_pendeta_id);
    }

    public function test_cetak_semua_lingkup_dengan_garis_lengkap(): void
    {
        $this->simpan(['jabatan' => 'Ketua', 'pegawai_id' => $this->pendeta('Silas <b>Iha</b>')->id]);
        foreach ([['lingkup' => 'sinode'], ['lingkup' => 'klasis', 'klasis_id' => $this->jemaat->klasis_id], ['lingkup' => 'jemaat', 'jemaat_id' => $this->jemaat->id]] as $p) {
            $this->get(route('admin.struktur.cetak', $p))->assertOk(); // masih kosong pun tidak galat
            $this->post(route('admin.struktur.siapkan', $p));
            foreach (['f4', 'a3'] as $kertas) {
                $isi = $this->get(route('admin.struktur.cetak', $p + ['kertas' => $kertas]))->assertOk()->getContent();
                $svg = Str::between($isi, '<svg', '</svg>');
                $this->assertNotFalse(simplexml_load_string('<svg'.$svg.'</svg>'), 'SVG tidak sah');
                foreach (['komando', 'pengawasan', 'tanggung', 'koordinasi'] as $garis) {
                    $this->assertStringContainsString('data-garis="'.$garis.'"', $svg);
                }
            }
        }
        $this->get(route('admin.struktur.cetak', ['lingkup' => 'sinode']))->assertDontSee('<b>Iha</b>', false);

        $this->post(route('admin.struktur.kantor'), ['wilayah' => 'Papua Selatan'])->assertSessionHas('success');
        $this->post(route('admin.struktur.kantor'), ['wilayah' => ' Papua  Selatan '])->assertSessionHasErrors('wilayah');
        $this->get(route('admin.struktur.cetak', ['lingkup' => 'sinode', 'kantor' => 'Papua Selatan']))->assertOk()->assertSee('data-garis="staf"', false);
        $this->get(route('admin.struktur.cetak', ['lingkup' => 'sinode', 'kantor' => 'Tidak Ada']))->assertNotFound();
        $this->get(route('admin.struktur.index'))->assertOk()->assertSee('Cetak bagan');
        $this->get(route('struktur.publik'))->assertOk();
    }

    public function test_ukuran_cetak_dan_bagan_tanpa_foto_seragam(): void
    {
        $this->post(route('admin.struktur.siapkan', ['lingkup' => 'sinode']));
        $isi = fn (array $p) => $this->get(route('admin.struktur.cetak', $p + ['lingkup' => 'sinode']))->assertOk()->getContent();

        foreach (\App\Support\LembarBagan::UKURAN as $kode => [, $lebar, $tinggi, $dpi]) {
            $this->assertStringContainsString("@page { size: {$lebar}cm {$tinggi}cm", $isi(['kertas' => $kode]));
            $this->assertLessThanOrEqual(16384, $lebar / 2.54 * $dpi, 'Melewati batas kanvas peramban.');
        }
        $this->assertStringContainsString('size: 42cm 29.7cm', $isi(['kertas' => 'ngawur']));

        // Kotak dan garis sama persis dengan maupun tanpa foto; hanya kolom fotonya yang hilang.
        foreach (['/<polyline[^>]*>/', '/<rect[^>]*rx="5"[^>]*>/'] as $pola) {
            preg_match_all($pola, $isi(['kertas' => 'a3', 'foto' => 1]), $dengan);
            preg_match_all($pola, $isi(['kertas' => 'a3', 'foto' => 0]), $tanpa);
            $this->assertNotEmpty($dengan[0]);
            $this->assertSame($dengan[0], $tanpa[0]);
        }
    }

    public function test_bagan_lengkap_walau_kosong_dan_template(): void
    {
        $klasis = $this->jemaat->klasis;
        $ketua = $this->pendeta('Ketua Tercatat');
        $klasis->forceFill(['ketua_mpk_pendeta_id' => $ketua->id])->save();
        $jumlah = S::count();
        $sinode = ['lingkup' => 'sinode'];
        $buka = function (array $p) {
            $svg = '<svg'.Str::between($this->get(route('admin.struktur.cetak', $p))->assertOk()->getContent(), '<svg', '</svg>').'</svg>';
            $this->assertNotFalse(simplexml_load_string($svg), 'SVG tidak sah');

            return $svg;
        };

        // Belum ada satu baris pun, tetapi bagannya sudah utuh dan tidak ada yang tersimpan.
        foreach ([$sinode, ['lingkup' => 'klasis', 'klasis_id' => $klasis->id], ['lingkup' => 'jemaat', 'jemaat_id' => $this->jemaat->id]] as $p) {
            $svg = $buka($p);
            foreach (['KETUA', 'WAKIL KETUA III', 'WAKIL SEKRETARIS', 'BENDAHARA', 'ANGGOTA', 'belum diisi'] as $teks) {
                $this->assertStringContainsString('>'.$teks.'<', $svg);
            }
            $this->assertStringNotContainsString('data-isian', $svg);
        }
        $this->assertStringContainsString('Ketua Tercatat', $buka(['lingkup' => 'klasis', 'klasis_id' => $klasis->id]));
        $this->assertSame($jumlah, S::count());

        // Susunan sebagian: urutan tetap menurut Tata Gereja dan bagannya sama dengan susunan yang sudah disiapkan.
        $this->simpan(['badan' => 'BPP', 'jabatan' => 'Anggota', 'nama_manual' => 'Anggota Pengawas']);
        $this->simpan(['jabatan' => 'Ketua', 'pegawai_id' => $this->pendeta('Silas Iha')->id])->assertSessionHasNoErrors();
        $sebelum = $buka($sinode);
        $this->assertStringContainsString('Silas Iha', $sebelum);
        $this->post(route('admin.struktur.siapkan', $sinode));
        preg_match_all('/<polyline[^>]*>/', $sebelum, $a);
        preg_match_all('/<polyline[^>]*>/', $buka($sinode), $b);
        $this->assertSame($b[0], $a[0]);

        // Template: tanpa nama, ada ruang isian, periode kosong.
        $templat = $buka($sinode + ['isi' => 'kosong']);
        $this->assertStringNotContainsString('Silas Iha', $templat);
        $this->assertStringNotContainsString('belum diisi', $templat);
        $this->assertStringNotContainsString('PERIODE 2022', $templat);
        $this->assertStringContainsString('data-isian="nama"', $templat);
        $this->assertStringContainsString('>Foto<', $templat);
        $this->assertStringContainsString('STAF TATA USAHA', $templat);
        $this->assertStringNotContainsString('>Foto<', $buka($sinode + ['isi' => 'kosong', 'foto' => 0]));
        $kantor = $buka($sinode + ['kantor' => '_templat']);
        $this->assertStringContainsString('KEPALA KANTOR', $kantor);
        $this->assertSame(3, substr_count($kantor, '>Staf</text><line data-isian'));
        $this->get(route('admin.struktur.index'))->assertOk()->assertSee('Template kosong');
    }

    public function test_foto_warga_sekali_unggah_dan_batas_wilayah(): void
    {
        Storage::fake('public');
        $warga = AnggotaJemaat::where('jemaat_id', $this->jemaat->id)->where('status_keanggotaan', 'Aktif')->firstOrFail();
        $admin = $this->pengguna('Admin Jemaat', ['jemaat_id' => $this->jemaat->id, 'klasis_id' => $this->jemaat->klasis_id]);
        Wilayah::reset();
        $isi = ['lingkup' => 'jemaat', 'jemaat_id' => $this->jemaat->id, 'badan' => 'Majelis Jemaat', 'jabatan' => 'Sekretaris', 'anggota_jemaat_id' => $warga->id, 'aktif' => 1];
        $this->actingAs($admin)->post(route('admin.struktur.store'), $isi + ['foto' => UploadedFile::fake()->create('x.svg', 5, 'image/svg+xml')])->assertSessionHasErrors('foto');
        $this->post(route('admin.struktur.store'), $isi + ['foto' => UploadedFile::fake()->create('foto.jpg', 50, 'image/jpeg')])->assertSessionHasNoErrors();

        $path = $warga->fresh()->foto_path;
        Storage::disk('public')->assertExists($path);
        $this->get(route('admin.struktur.cetak', ['lingkup' => 'jemaat', 'jemaat_id' => $this->jemaat->id]))->assertSee($path, false);
        $this->get(route('admin.struktur.cetak', ['lingkup' => 'jemaat', 'jemaat_id' => $this->jemaat->id, 'foto' => 0]))->assertDontSee($path, false);

        $lain = Jemaat::whereKeyNot($this->jemaat->id)->first() ?? tap($this->jemaat->replicate(), fn ($j) => $j->forceFill(['kode_jemaat' => 'UJI-LAIN', 'nama_jemaat' => 'Lain', 'email_jemaat' => null])->save());
        $this->assertContains($this->get(route('admin.struktur.cetak', ['lingkup' => 'jemaat', 'jemaat_id' => $lain->id]))->status(), [403, 404]);
        $this->post(route('admin.struktur.kantor'), ['wilayah' => 'X'])->assertForbidden();
    }
}
