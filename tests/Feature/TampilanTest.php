<?php

namespace Tests\Feature;

use App\Models\Jemaat;
use App\Models\Klasis;
use App\Models\PopupAd;
use App\Models\Setting;
use App\Models\User;
use App\Support\Kop;
use App\Support\Tema;
use App\Support\Wilayah;
use Carbon\Carbon;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Panel Tampilan: kop surat berjenjang, tema musiman situs, popup bergilir. */
class TampilanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Kop::lupakan();
        Tema::lupakan();
        Wilayah::reset();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        Kop::lupakan();
        Tema::lupakan();
        parent::tearDown();
    }

    private function pengguna(string $role, array $attr = []): User
    {
        $u = User::create($attr + ['name' => $role, 'email' => Str::slug($role).'-'.Str::random(4).'@contoh.test', 'password' => bcrypt('rahasia123')]);
        $u->assignRole($role);

        return $u;
    }

    public function test_kop_berjenjang_dan_bisa_diubah_dari_panel(): void
    {
        $klasis = Klasis::create(['nama_klasis' => 'Klasis Fakfak', 'kode_klasis' => 'K01', 'alamat_kantor' => 'Jl. Klasis 1, Fakfak', 'email_klasis' => 'fakfak@contoh.test']);
        $jemaat = Jemaat::create(['nama_jemaat' => 'Jemaat Imanuel', 'klasis_id' => $klasis->id, 'alamat_gereja' => 'Jl. Gereja 2']);

        $sinode = Kop::data();
        $this->assertSame('Anggota Persekutuan Gereja-Gereja di Indonesia', $sinode['keanggotaan']);
        $this->assertSame('Majelis Pekerja Sinode', $sinode['badan']);
        $this->assertSame('Jl. Imam Bonjol, Wagom, Pariwari, Fakfak, Papua Barat', $sinode['alamat']);
        $this->assertSame('Email: sinode@gpipapua.org', $sinode['kontak']);

        $k = Kop::untuk(null, $klasis);
        $this->assertSame(['Majelis Pekerja Klasis Fakfak', 'Jl. Klasis 1, Fakfak', 'Email: fakfak@contoh.test'], [$k['badan'], $k['alamat'], $k['kontak']]);
        $j = Kop::untuk($jemaat);
        $this->assertSame(['Majelis Jemaat Imanuel', 'Klasis Fakfak', 'Jl. Gereja 2', ''], [$j['badan'], $j['sub'], $j['alamat'], $j['kontak']]);

        // Komponen kop mencetak urutan baris resmi.
        $html = view('components.kop-surat', ['kop' => $sinode, 'ukuran' => 'normal'])->render();
        $this->assertMatchesRegularExpression('/Gereja Protestan Indonesia di Papua.*Anggota Persekutuan.*Majelis Pekerja Sinode.*Wagom.*sinode@gpipapua\.org/s', $html);

        // Panel: Admin Bidang 4 mengubah kop; Admin Jemaat tidak boleh.
        $this->actingAs($this->pengguna('Admin Jemaat', ['jemaat_id' => $jemaat->id]))->get(route('admin.tampilan'))->assertForbidden();
        $admin = $this->pengguna('Admin Bidang 4');
        $this->actingAs($admin)->get(route('admin.tampilan'))->assertOk()->assertSee('Kop Surat')->assertSee('Pratinjau jenjang');
        $this->put(route('admin.tampilan.kop'), [
            'gereja' => 'Gereja Protestan Indonesia di Papua', 'keanggotaan' => 'Anggota Persekutuan Gereja-Gereja di Indonesia',
            'badan_sinode' => 'Majelis Pekerja Sinode', 'alamat' => 'Jl. Baru 9, Fakfak', 'email' => 'sinode@gpipapua.org', 'tambahan' => 'Telp. 0811',
        ])->assertSessionHasNoErrors();
        Kop::lupakan();
        $this->assertSame('Jl. Baru 9, Fakfak', Kop::data()['alamat']);
        $this->assertSame('Email: sinode@gpipapua.org · Telp. 0811', Kop::data()['kontak']);

        $this->put(route('admin.tampilan.kop'), ['aksi' => 'bawaan'])->assertSessionHasNoErrors();
        Kop::lupakan();
        $this->assertSame(Kop::ALAMAT_SINODE, Kop::data()['alamat']);
    }

    public function test_kalender_tema_otomatis(): void
    {
        $this->assertSame('2026-04-05', Tema::paskah(2026)->toDateString());
        $this->assertSame('2027-03-28', Tema::paskah(2027)->toDateString());
        $kasus = [
            '2026-12-17' => 'natal', '2027-01-03' => 'natal', '2026-02-05' => 'pekabaran_injil', '2026-04-03' => 'jumat_agung',
            '2026-04-05' => 'paskah', '2026-05-14' => 'kenaikan', '2026-05-24' => 'pentakosta', '2026-08-17' => 'kemerdekaan',
            '2026-10-31' => 'reformasi', '2026-06-10' => null,
        ];
        foreach ($kasus as $tgl => $harap) {
            $this->assertSame($harap, Tema::menurutKalender(Carbon::parse($tgl)), $tgl);
        }
        $this->assertSame('Selamat Tahun Baru 2027', Tema::ucapanBawaan('natal', Carbon::parse('2027-01-02')));
        $this->assertSame('Dirgahayu Republik Indonesia ke-81', Tema::ucapanBawaan('kemerdekaan', Carbon::parse('2026-08-17')));
    }

    public function test_tema_tampil_di_situs_dan_bisa_diatur(): void
    {
        Carbon::setTestNow('2026-12-20 10:00');
        $this->get(route('home'))->assertOk()->assertSee('Selamat Menyambut Natal 2026')->assertSee('--merah: #b3121f', false)->assertSee('efek-musim', false);

        $admin = $this->pengguna('Super Admin');
        // Manual: tema khusus dengan jadwal, ucapan sendiri, tanpa hiasan.
        $this->actingAs($admin)->put(route('admin.tampilan.tema'), [
            'mode' => 'manual', 'tema' => 'khusus', 'mulai' => '2026-12-18', 'selesai' => '2026-12-22', 'pita' => 1, 'efek' => 0,
            'khusus_nama' => 'HUT Sinode', 'khusus_warna' => '#0f766e', 'khusus_efek' => 'konfeti', 'ucapan' => ['khusus' => 'Selamat HUT Sinode'],
        ])->assertSessionHasNoErrors();
        Tema::lupakan();
        auth()->logout();
        $this->get(route('home'))->assertSee('Selamat HUT Sinode')->assertSee('--merah: #0f766e', false)->assertDontSee('id="efek-musim"', false);

        // Di luar jadwal kembali ke kalender gerejawi.
        Carbon::setTestNow('2026-12-27 10:00');
        Tema::lupakan();
        $this->get(route('home'))->assertSee('Selamat Hari Natal 2026 dan Tahun Baru 2027');

        // Mati: situs biasa.
        $this->actingAs($admin)->put(route('admin.tampilan.tema'), ['mode' => 'mati'])->assertSessionHasNoErrors();
        Tema::lupakan();
        auth()->logout();
        $this->get(route('home'))->assertDontSee('pita-musim', false);
        // Admin tetap bisa pratinjau.
        $this->actingAs($admin)->get(route('home', ['pratinjau_tema' => 'paskah']))->assertSee('Selamat Paskah 2026');
    }

    public function test_popup_bergilir_transparan_dan_tiga_terbaru(): void
    {
        Storage::fake('public');
        $admin = $this->pengguna('Admin Bidang 4');
        $this->actingAs($admin);

        // PNG transparan asli (kanal alfa).
        $gd = imagecreatetruecolor(40, 40);
        imagesavealpha($gd, true);
        imagefill($gd, 0, 0, imagecolorallocatealpha($gd, 0, 0, 0, 127));
        $png = tempnam(sys_get_temp_dir(), 'png');
        imagepng($gd, $png);
        $this->post(route('admin.popup.store'), [
            'judul' => 'Logo Natal', 'gambar' => new UploadedFile($png, 'natal.png', 'image/png', null, true),
            'mulai_tanggal' => now()->subDay()->toDateString(), 'selesai_tanggal' => now()->addDays(3)->toDateString(), 'tampil_di' => 'semua', 'tautan' => 'https://gpipapua.org/berita',
        ])->assertSessionHasNoErrors();
        $transparan = PopupAd::where('judul', 'Logo Natal')->firstOrFail();
        $this->assertTrue(Tema::transparan($transparan->gambar_path));

        foreach (['Satu', 'Dua', 'Tiga'] as $i => $judul) {
            $this->post(route('admin.popup.store'), [
                'judul' => 'Popup '.$judul, 'gambar' => UploadedFile::fake()->image($judul.'.jpg', 800, 600),
                'mulai_tanggal' => now()->addDays($i)->subDays(3)->toDateString(), 'selesai_tanggal' => now()->addDays(5)->toDateString(), 'tampil_di' => 'semua',
            ])->assertSessionHasNoErrors();
        }
        $this->assertFalse(Tema::transparan(PopupAd::where('judul', 'Popup Satu')->value('gambar_path')));
        // Popup khusus admin tidak tampil di situs.
        $this->post(route('admin.popup.store'), ['judul' => 'Rapat Admin', 'gambar' => UploadedFile::fake()->image('r.jpg'), 'mulai_tanggal' => now()->toDateString(), 'selesai_tanggal' => now()->toDateString(), 'tampil_di' => 'admin'])->assertSessionHasNoErrors();
        // Terjadwal (belum tayang).
        $this->post(route('admin.popup.store'), ['judul' => 'Nanti Saja', 'gambar' => UploadedFile::fake()->image('n.jpg'), 'mulai_tanggal' => now()->addDays(10)->toDateString(), 'selesai_tanggal' => now()->addDays(12)->toDateString()])->assertSessionHasNoErrors();

        $this->get(route('admin.tampilan', ['tab' => 'popup']))->assertOk()->assertSee('Transparan')->assertSee('Terjadwal')->assertSee('Tayang');

        auth()->logout();
        Tema::lupakan();
        $this->get(route('home'))->assertOk()->assertSee('popupBergilir(', false)
            ->assertSee('Logo Natal')->assertSee('Popup Tiga')->assertSee('transparan\\u0022:true', false)
            ->assertDontSee('Rapat Admin')->assertDontSee('Nanti Saja');

        // Hanya 3 terbaru yang dijadwalkan.
        $this->actingAs($admin)->put(route('admin.tampilan.popup'), ['popup_jumlah' => '3', 'popup_jeda' => 8])->assertSessionHasNoErrors();
        Tema::lupakan();
        $this->assertSame(3, Tema::popup('publik')->count());
        $this->assertSame('otomatis', Tema::pengaturan()['mode']);
        $this->get(route('admin.tampilan', ['tab' => 'popup']))->assertSee('Antre (di luar 3 terbaru)');

        // Ubah popup.
        $this->put(route('admin.popup.update', $transparan), ['judul' => 'Logo Natal Baru', 'mulai_tanggal' => now()->toDateString(), 'selesai_tanggal' => now()->addDay()->toDateString(), 'tampil_di' => 'publik'])->assertSessionHasNoErrors();
        $this->assertSame('publik', $transparan->fresh()->tampil_di);

        // Dasbor admin memakai slideshow yang sama.
        $this->get(route('admin.dashboard'))->assertOk()->assertSee('popupBergilir(', false)->assertSee('Rapat Admin');
    }
}
