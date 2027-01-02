<?php

namespace Tests\Feature;

use App\Imports\AnggotaJemaatImport;
use App\Models\AnggotaJemaat;
use App\Models\Jemaat;
use App\Models\TautanKeluarga;
use App\Models\User;
use App\Models\UsulanPerubahan;
use App\Support\CocokAnggota;
use App\Support\Kop;
use App\Support\Sensus;
use App\Support\Wilayah;
use Database\Seeders\DataContohSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Pindai, impor, kiriman tanpa sinyal, dan link warga tidak boleh merusak atau menggandakan data lama. */
class DataTidakRusakTest extends TestCase
{
    use RefreshDatabase;

    private Jemaat $jemaat;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Kop::lupakan();
        TautanKeluarga::lupakan();
        Sensus::lupakan();
        Wilayah::reset();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(DataContohSeeder::class);
        $this->jemaat = Jemaat::firstOrFail();
        $this->admin = User::create(['name' => 'Admin Uji', 'email' => Str::random(8).'@contoh.test', 'password' => bcrypt('rahasia123'), 'jemaat_id' => $this->jemaat->id, 'klasis_id' => $this->jemaat->klasis_id]);
        $this->admin->assignRole('Admin Jemaat');
        $this->actingAs($this->admin);
    }

    private function warga(string $nama, array $isi = []): AnggotaJemaat
    {
        return AnggotaJemaat::create($isi + ['jemaat_id' => $this->jemaat->id, 'nama_lengkap' => $nama, 'status_keanggotaan' => 'Aktif']);
    }

    private function pindai(array $anggota, array $isi = [])
    {
        return $this->post(route('admin.sensus.pindai.simpan'), $isi + ['jemaat_id' => $this->jemaat->id, 'nomor_kk' => '9203011111115001', 'anggota' => $anggota]);
    }

    private function jumlah(): int
    {
        return AnggotaJemaat::where('jemaat_id', $this->jemaat->id)->count();
    }

    private function tanggal(AnggotaJemaat $a, string $kolom = 'tanggal_lahir'): string
    {
        return substr((string) $a->fresh()->{$kolom}, 0, 10);
    }

    public function test_pindai_kk_melengkapi_dan_hanya_mengganti_yang_dicentang(): void
    {
        $a = $this->warga('YOHANIS MATEUS', ['nomor_kk' => '9203011111115001', 'status_dalam_keluarga' => 'Kepala Keluarga', 'tanggal_lahir' => '1980-01-02', 'pekerjaan_utama' => 'Nelayan',
            'tempat_lahir' => 'Fak-Fak', 'status_pernikahan' => 'Menikah', 'alamat_lengkap' => 'Jl. Lama 1']);
        $kk = ['nama_lengkap' => 'Yohanis Mateus', 'tanggal_lahir' => '1980-01-20', 'pekerjaan_utama' => 'Petani', 'tempat_lahir' => 'FAKFAK', 'status_pernikahan' => 'Kawin', 'golongan_darah' => 'O', 'status_dalam_keluarga' => 'Kepala Keluarga'];

        $cek = $this->post(route('admin.sensus.pindai.cocok'), ['jemaat_id' => $this->jemaat->id, 'nomor_kk' => '9203011111115001', 'anggota' => [$kk]], ['Accept' => 'application/json'])->assertOk();
        $cek->assertJsonPath('baris.0.ada.nilai.tanggal_lahir', '1980-01-02')->assertJsonPath('baris.0.ada.nilai.pekerjaan_utama', 'Nelayan');

        $this->pindai([$kk], ['alamat_lengkap' => 'Jl. Baru 9'])->assertSessionHas('success');
        $this->assertStringContainsString('Tanggal lahir', session('warning'));
        $a->refresh();
        $this->assertSame(['1980-01-02', 'Nelayan', 'Fak-Fak', 'O', 'YOHANIS MATEUS', 'Jl. Lama 1'], [$this->tanggal($a), $a->pekerjaan_utama, $a->tempat_lahir, $a->golongan_darah, $a->nama_lengkap, $a->alamat_lengkap]);
        // Anggota baru mengikuti alamat keluarga yang tercatat, sehingga satu keluarga tidak punya dua alamat.
        $this->pindai([$kk, ['nama_lengkap' => 'Anak Uji', 'tanggal_lahir' => '2010-05-06', 'status_dalam_keluarga' => 'Anak']], ['alamat_lengkap' => 'Jl. Baru 9'])->assertSessionHas('success');
        $this->assertSame('Jl. Lama 1', AnggotaJemaat::where('nama_lengkap', 'like', 'Anak Uji')->value('alamat_lengkap'));

        $this->pindai([$kk + ['ganti' => ['tanggal_lahir']]], ['alamat_lengkap' => 'Jl. Baru 9', 'ganti_alamat' => '1'])->assertSessionHas('success');
        $a->refresh();
        $this->assertSame(['1980-01-20', 'Nelayan', 'Jl. Baru 9'], [$this->tanggal($a), $a->pekerjaan_utama, $a->alamat_lengkap]);
    }

    public function test_nik_sama_tetapi_orangnya_beda_ditanyakan(): void
    {
        $lama = $this->warga('Petrus Kareth', ['nik' => '9203010203800001', 'tanggal_lahir' => '1980-03-02']);
        $awal = $this->jumlah();
        $lain = ['nama_lengkap' => 'Salomina Hindom', 'nik' => '9203010203800001', 'tanggal_lahir' => '1991-05-05', 'status_dalam_keluarga' => 'Kepala Keluarga'];

        $this->pindai([$lain])->assertSessionHas('error');
        $this->assertSame($awal, $this->jumlah());
        $this->pindai([$lain + ['pilihan' => 'baru']])->assertSessionHas('success')->assertSessionHas('warning');
        $this->assertSame($awal + 1, $this->jumlah());
        $this->assertSame('Petrus Kareth', $lama->fresh()->nama_lengkap);
        $this->assertNull($lama->fresh()->nomor_kk);
        $this->assertNull(AnggotaJemaat::where('nama_lengkap', 'Salomina Hindom')->value('nik'));
    }

    public function test_nama_mirip_dengan_tanggal_lahir_sama_ditanyakan_di_seluruh_jemaat(): void
    {
        $this->warga('Yohana Wenda Tanggahma', ['tanggal_lahir' => '1999-09-09', 'jenis_kelamin' => 'Perempuan', 'kode_keluarga_internal' => 'LAMA-1']);
        $awal = $this->jumlah();
        foreach (['Yohanna Wenda Tanggahma', 'Yohana Tanggahma', 'Tanggahma Yohana'] as $nama) {
            $this->pindai([['nama_lengkap' => $nama, 'tanggal_lahir' => '1999-09-09', 'status_dalam_keluarga' => 'Kepala Keluarga']])->assertSessionHas('error');
        }
        $this->assertSame($awal, $this->jumlah());
        $this->assertFalse(CocokAnggota::mirip('Yosep Tanggahma', 'Maria Tanggahma'));
        $this->assertFalse(CocokAnggota::mirip('Ana', 'Eva'));
        // Kembar yang keduanya sudah tercatat tidak tertukar.
        $x = $this->warga('Maria Uji Kembar', ['tanggal_lahir' => '2001-01-01', 'nomor_kk' => '9203011111115001', 'status_dalam_keluarga' => 'Kepala Keluarga']);
        $y = $this->warga('Marta Uji Kembar', ['tanggal_lahir' => '2001-01-01', 'nomor_kk' => '9203011111115001', 'status_dalam_keluarga' => 'Famili Lain']);
        $this->pindai([['nama_lengkap' => 'Marta Uji Kembar', 'tanggal_lahir' => '2001-01-01', 'golongan_darah' => 'A'], ['nama_lengkap' => 'Maria Uji Kembar', 'tanggal_lahir' => '2001-01-01', 'golongan_darah' => 'B']])->assertSessionHas('success');
        $this->assertSame(['B', 'A'], [$x->fresh()->golongan_darah, $y->fresh()->golongan_darah]);
    }

    public function test_nik_dan_nomor_induk_orang_yang_sudah_dihapus_dapat_dipakai_lagi(): void
    {
        $hapus = $this->warga('Salah Ketik', ['nik' => '9203010203800009', 'nomor_buku_induk' => 'UJI-9']);
        $hapus->delete();
        $this->pindai([['nama_lengkap' => 'Ruben Benar', 'nik' => '9203010203800009', 'status_dalam_keluarga' => 'Kepala Keluarga']])->assertSessionHas('success');
        $baru = AnggotaJemaat::where('nik', '9203010203800009')->firstOrFail();
        $this->assertSame('Ruben Benar', $baru->nama_lengkap);
        $baru->update(['nomor_buku_induk' => 'UJI-9']);
        $arsip = AnggotaJemaat::withTrashed()->find($hapus->id);
        $this->assertNull($arsip->nik);
        $this->assertStringContainsString('9203010203800009', $arsip->catatan);
        $this->assertStringContainsString('UJI-9', $arsip->catatan);
    }

    public function test_kiriman_yang_sama_hanya_diproses_sekali(): void
    {
        $isi = ['nama_lengkap' => 'Kiriman Ganda', 'jemaat_id' => $this->jemaat->id, 'status_keanggotaan' => 'Aktif'];
        $kirim = fn (string $id, string $cara) => $this->post(route('admin.anggota-jemaat.store'), $isi, ['X-Luring' => $cara, 'X-Kiriman' => $id]);
        $awal = $this->jumlah();
        $kirim('kirim-uji-0001', 'kirim')->assertOk()->assertJsonPath('ok', true);
        $kirim('kirim-uji-0001', 'antre')->assertOk()->assertJsonPath('ok', true);
        $this->assertSame($awal + 1, $this->jumlah());
        // Yang ditolak boleh dicoba lagi.
        $kirim('kirim-uji-0002', 'antre')->assertStatus(422);
        AnggotaJemaat::where('nama_lengkap', 'Kiriman Ganda')->firstOrFail()->delete();
        $kirim('kirim-uji-0002', 'antre')->assertOk();
        $this->assertSame($awal + 1, $this->jumlah());
    }

    public function test_tambah_anggota_menanyakan_orang_yang_sudah_terdaftar(): void
    {
        $this->warga('Ester Nauw', ['tanggal_lahir' => '1988-08-08']);
        $awal = $this->jumlah();
        $isi = ['nama_lengkap' => 'ESTER  NAUW', 'tanggal_lahir' => '1988-08-08', 'jemaat_id' => $this->jemaat->id, 'status_keanggotaan' => 'Aktif'];
        $this->post(route('admin.anggota-jemaat.store'), $isi)->assertSessionHas('error')->assertSessionHas('mungkinSama');
        $this->post(route('admin.anggota-jemaat.store'), ['nama_lengkap' => 'Ester Nauuw'] + $isi)->assertSessionHas('error');
        $this->assertSame($awal, $this->jumlah());
        $this->withSession(['mungkinSama' => ['Ester Nauw']])->get(route('admin.anggota-jemaat.create'))->assertOk()->assertSee('name="bukan_sama"', false);
        // Senama dengan tanggal lahir lain memang orang lain.
        $this->post(route('admin.anggota-jemaat.store'), ['tanggal_lahir' => '2005-05-05'] + $isi)->assertSessionHas('success');
        $this->post(route('admin.anggota-jemaat.store'), $isi + ['bukan_sama' => '1'])->assertSessionHas('success');
        $this->assertSame($awal + 2, $this->jumlah());
    }

    public function test_formulir_ubah_yang_sudah_lama_dibuka_tidak_menimpa_perubahan_orang_lain(): void
    {
        $a = $this->warga('Lukas Uji', ['telepon' => '0811', 'alamat_lengkap' => 'Jl. A', 'pekerjaan_utama' => 'Guru']);
        $html = $this->get(route('admin.anggota-jemaat.edit', $a))->assertOk()->getContent();
        $this->assertSame(1, preg_match('/name="_awal" value="([^"]+)"/', $html, $m));
        $form = ['_awal' => html_entity_decode($m[1]), 'nama_lengkap' => 'Lukas Uji', 'jemaat_id' => $this->jemaat->id, 'status_keanggotaan' => 'Aktif', 'telepon' => '0811', 'alamat_lengkap' => 'Jl. A', 'pekerjaan_utama' => 'Petani'];
        // Sementara itu petugas lain memperbarui telepon dan alamat.
        AnggotaJemaat::find($a->id)->update(['telepon' => '0899', 'alamat_lengkap' => 'Jl. B']);

        $this->put(route('admin.anggota-jemaat.update', $a), $form)->assertSessionHas('success');
        $this->assertSame(['0899', 'Jl. B', 'Petani'], array_values($a->fresh()->only(['telepon', 'alamat_lengkap', 'pekerjaan_utama'])));

        // Kolom yang sama diubah dua orang: ditahan, tidak saling menimpa.
        $this->put(route('admin.anggota-jemaat.update', $a), ['alamat_lengkap' => 'Jl. C'] + $form)->assertSessionHas('error');
        $this->assertSame('Jl. B', $a->fresh()->alamat_lengkap);
        $this->assertStringContainsString('Alamat', session('error'));
    }

    public function test_impor_menahan_nama_mirip_dan_nik_milik_orang_lain(): void
    {
        $nik = $this->warga('Petrus Kareth', ['nik' => '9203010203800001', 'tanggal_lahir' => '1980-03-02']);
        $induk = $this->warga('Yakob Hegemur', ['nomor_buku_induk' => 'UJI-001', 'tanggal_lahir' => '1970-01-01']);
        $mirip = $this->warga('Yohana Tanggahma', ['tanggal_lahir' => '1999-09-09']);
        $awal = $this->jumlah();
        $baris = collect([
            collect(['nama_lengkap' => 'Salomina Hindom', 'nik' => '9203010203800001', 'tanggal_lahir' => '1991-05-05', 'telepon' => '0812']),
            collect(['nama_lengkap' => 'Ruth Patiran', 'nomor_buku_induk' => 'UJI-001', 'tanggal_lahir' => '1995-05-05']),
            collect(['nama_lengkap' => 'Yohanna Tanggahma', 'tanggal_lahir' => '1999-09-09', 'telepon' => '0813']),
        ]);
        foreach ([true, false] as $lengkapi) {
            $impor = new AnggotaJemaatImport($this->jemaat->id, $lengkapi);
            $impor->collection($baris);
            $this->assertSame(['Petrus Kareth', null], array_values($nik->fresh()->only(['nama_lengkap', 'telepon'])));
            $this->assertSame('Yakob Hegemur', $induk->fresh()->nama_lengkap);
            $this->assertNull($mirip->fresh()->telepon);
            $this->assertStringContainsString('mirip', implode(' ', $impor->dilewati));
        }
        $this->assertSame($awal + 1, $this->jumlah(), 'Hanya Ruth yang masuk, tanpa nomor induk milik Yakob');
        $this->assertNull(AnggotaJemaat::where('nama_lengkap', 'Ruth Patiran')->value('nomor_buku_induk'));

        // Petugas memastikan memang orang lain.
        (new AnggotaJemaatImport($this->jemaat->id, true, true))->collection($baris);
        $this->assertSame($awal + 2, $this->jumlah());
        // Diulang: keduanya sudah ada, tidak ada yang bertambah atau tertukar.
        $ulang = new AnggotaJemaatImport($this->jemaat->id, true);
        $ulang->collection($baris->push(collect(['nama_lengkap' => 'Yohana Tanggahma', 'tanggal_lahir' => '1999-09-09'])));
        $this->assertSame([0, $awal + 2], [$ulang->baru, $this->jumlah()]);
    }

    public function test_usulan_warga_tidak_menggandakan_dan_tidak_membalik_koreksi_kantor(): void
    {
        $kepala = $this->warga('Yosep Uji', ['nomor_kk' => '9203011111116001', 'status_dalam_keluarga' => 'Kepala Keluarga', 'telepon' => '0811']);
        $tautan = TautanKeluarga::untuk($kepala, $this->admin->id);
        $baru = ['baru' => [['nama_lengkap' => 'Anak Uji Baru', 'tanggal_lahir' => '2020-02-02', 'status_dalam_keluarga' => 'Anak']]];
        $this->post(route('perbarui-data.store', $tautan->token), $baru)->assertOk();
        $this->post(route('perbarui-data.store', $tautan->token), $baru)->assertOk();
        $this->assertSame(1, UsulanPerubahan::whereNull('anggota_jemaat_id')->count(), 'Dikirim dua kali tetap satu usulan');

        // Kantor sudah lebih dulu memasukkan anaknya lewat pindai KK.
        $anak = $this->warga('Anak Uji Baru', ['nomor_kk' => '9203011111116001', 'tanggal_lahir' => '2020-02-02', 'status_dalam_keluarga' => 'Anak']);
        $jumlah = $this->jumlah();
        $u = UsulanPerubahan::whereNull('anggota_jemaat_id')->firstOrFail();
        $this->post(route('admin.sensus.usulan.setujui-semua'), ['ids' => [$u->id]])->assertSessionHas('success');
        $this->assertSame($jumlah, $this->jumlah());
        $this->assertSame($anak->id, (int) $u->fresh()->anggota_jemaat_id);
        $this->post(route('admin.sensus.usulan.tolak', $u));
        $this->assertSame('disetujui', $u->fresh()->status, 'Yang sudah diproses tidak dapat dibalik');

        // Namanya hanya mirip: ditahan sampai petugas memastikan.
        $this->post(route('perbarui-data.store', $tautan->token), ['baru' => [['nama_lengkap' => 'Anak Uji Barru', 'tanggal_lahir' => '2020-02-02']]])->assertOk();
        $m = UsulanPerubahan::menunggu()->whereNull('anggota_jemaat_id')->firstOrFail();
        $this->post(route('admin.sensus.usulan.setujui', $m))->assertSessionHas('warning');
        $this->assertSame(['menunggu', $jumlah], [$m->fresh()->status, $this->jumlah()]);
        $this->get(route('admin.sensus.antrean'))->assertOk()->assertSee('name="orang_baru"', false)->assertSee('Anak Uji Baru');
        $this->post(route('admin.sensus.usulan.setujui', $m), ['orang_baru' => '1'])->assertSessionHas('success');
        $this->assertSame($jumlah + 1, $this->jumlah());

        // Telepon sudah dikoreksi kantor setelah warga mengirim: "setujui semua" tidak membaliknya.
        $this->post(route('perbarui-data.store', $tautan->token), ['anggota' => [$kepala->id => ['telepon' => '0822', 'pekerjaan_utama' => 'Petani']]])->assertOk();
        $kepala->update(['telepon' => '0833']);
        $t = UsulanPerubahan::menunggu()->firstOrFail();
        $this->post(route('admin.sensus.usulan.setujui-semua'), ['ids' => [$t->id]])->assertSessionHas('warning');
        $this->assertSame(['0833', 'Petani'], array_values($kepala->fresh()->only(['telepon', 'pekerjaan_utama'])));
    }
}
