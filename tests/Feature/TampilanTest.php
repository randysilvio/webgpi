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

    public function test_warna_liturgis_menurut_tata_gereja_pasal_12(): void
    {
        foreach ([
            '2026-11-28' => 'hijau', '2026-11-29' => 'ungu', '2026-12-13' => 'merah_muda', '2026-12-19' => 'merah_muda', '2026-12-20' => 'ungu', '2026-12-23' => 'ungu',
            '2026-12-24' => 'putih', '2026-12-26' => 'putih', '2027-01-10' => 'putih', '2027-01-16' => 'putih', '2027-01-17' => 'hijau',
            '2027-02-05' => 'merah', '2027-02-06' => 'hijau', '2027-02-07' => 'ungu', '2027-03-07' => 'merah_muda', '2027-03-14' => 'ungu', '2027-03-26' => 'hitam', '2027-03-27' => 'ungu',
            '2027-03-28' => 'putih', '2027-04-04' => 'hijau', '2027-05-06' => 'putih', '2027-05-07' => 'hijau', '2027-05-16' => 'merah', '2027-05-23' => 'hijau', '2027-05-25' => 'merah',
        ] as $tgl => $warna) {
            $this->assertSame($warna, Tema::warnaLiturgis(\Carbon\Carbon::parse($tgl)), $tgl);
        }
    }

    public function test_tema_tampil_di_situs_dan_bisa_diatur(): void
    {
        Carbon::setTestNow('2026-12-20 10:00');
        $this->get(route('home'))->assertOk()->assertSee('Selamat Menyambut Natal 2026')->assertSee('--merah: #a3172b', false)->assertSee('efek-musim', false);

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

    public function test_foto_beranda_bisa_diganti_dan_dikembalikan(): void
    {
        Storage::fake('public');
        Setting::utama()->update(['vision' => "Visi\nJemaat yang bersaksi.\nMisi\n1. Pembinaan Umat: Persekutuan.", 'tampilan' => ['mode' => 'mati']]);
        $this->get(route('home'))->assertOk()->assertSee('aset/foto/kesaksian.jpg', false)->assertSee('data-kain="panggung"', false);

        // Hanya pengelola situs.
        $this->actingAs($this->pengguna('Pendeta'))->put(route('admin.tampilan.foto'), ['bawaan' => ['visi' => 1]])->assertForbidden();

        $admin = $this->pengguna('Super Admin');
        $this->actingAs($admin)->get(route('admin.tampilan', ['tab' => 'foto']))->assertOk()->assertSee('Visi dan misi')->assertDontSee('Pakai foto bawaan');
        $this->put(route('admin.tampilan.foto'), ['foto' => ['layanan_2' => UploadedFile::fake()->image('baru.jpg', 1200, 800)]])->assertSessionHasNoErrors();
        $set = Setting::utama()->tampilan;
        $path = $set['beranda']['layanan_2'];
        Storage::disk('public')->assertExists($path);
        $this->assertSame('mati', $set['mode']);   // tema dan popup di kolom yang sama tidak ikut hilang
        $this->get(route('home'))->assertSee($path, false)->assertDontSee('aset/foto/kesaksian.jpg', false);
        $this->get(route('admin.tampilan', ['tab' => 'foto']))->assertSee('Pakai foto bawaan');

        // Foto terlalu kecil dan berkas bukan gambar ditolak; yang tersimpan tetap ada.
        $this->put(route('admin.tampilan.foto'), ['foto' => [
            'visi' => UploadedFile::fake()->image('kecil.jpg', 300, 200), 'kontak' => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf'),
        ]])->assertSessionHasErrors(['foto.visi', 'foto.kontak']);
        Storage::disk('public')->assertExists($path);

        $this->put(route('admin.tampilan.foto'), ['bawaan' => ['layanan_2' => 1]])->assertSessionHasNoErrors();
        Storage::disk('public')->assertMissing($path);
        $this->get(route('home'))->assertSee('aset/foto/kesaksian.jpg', false);
    }

    public function test_beranda_memuat_semua_layanan_dari_panel(): void
    {
        foreach (range(1, 4) as $n) {
            \App\Models\Service::create(['title' => "Layanan $n", 'description' => "Uraian $n", 'list_items' => "Butir $n", 'order' => $n]);
        }
        $this->get(route('home'))->assertOk()->assertSeeInOrder(['Layanan 1', 'Butir 1', 'Layanan 4', 'Uraian 4'])->assertDontSee('Pelayanan kasih');
    }

    public function test_warna_custom_dan_logo_tematik(): void
    {
        Storage::fake('public');
        Carbon::setTestNow('2026-12-20 10:00');
        $admin = $this->pengguna('Super Admin');

        $this->actingAs($admin)->put(route('admin.tampilan.tema'), [
            'mode' => 'otomatis', 'pita' => 1, 'efek' => 1,
            'pakai_warna' => ['natal' => 1, 'paskah' => 1],
            // Paskah dikirim sama dengan bawaan: tidak disimpan sebagai custom.
            'warna' => ['natal' => ['utama' => '#123456', 'pita' => '#0a2a1a'], 'paskah' => ['utama' => Tema::DAFTAR['paskah']['utama'], 'pita' => Tema::DAFTAR['paskah']['pita']]],
            'logo' => ['natal' => UploadedFile::fake()->image('hut.png', 200, 200)],
        ])->assertSessionHasNoErrors();
        Tema::lupakan();

        $set = Tema::pengaturan();
        $this->assertSame(['natal' => ['utama' => '#123456', 'pita' => '#0a2a1a']], $set['warna']);
        Storage::disk('public')->assertExists($set['logo']['natal']);

        auth()->logout();
        $this->get(route('home'))->assertOk()->assertSee('--merah: #123456', false)->assertSee('logo-tematik', false);

        // Berkas bukan gambar ditolak; logo bisa dihapus; warna custom dimatikan.
        $this->actingAs($admin)->put(route('admin.tampilan.tema'), [
            'mode' => 'otomatis', 'logo' => ['paskah' => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf')],
        ])->assertSessionHasErrors('logo.paskah');
        $lama = $set['logo']['natal'];
        $this->put(route('admin.tampilan.tema'), ['mode' => 'otomatis', 'hapus_logo' => ['natal' => 1]])->assertSessionHasNoErrors();
        Tema::lupakan();
        Storage::disk('public')->assertMissing($lama);
        $this->assertSame([], Tema::pengaturan()['warna']);
        $this->assertNull(Tema::aktif()['logo']);
        $this->get(route('admin.tampilan', ['tab' => 'tema']))->assertOk()->assertSee('Warna custom')->assertSee('Logo tematik');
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

    public function test_popup_bulat_berlatar_putih_bisa_dijadikan_bening(): void
    {
        Storage::fake('public');
        $this->actingAs($this->pengguna('Admin Bidang 4'));

        $bulat = function (bool $putih): string {
            $im = imagecreatetruecolor(300, 300);
            imagesavealpha($im, true);
            imagealphablending($im, false);
            imagefill($im, 0, 0, $putih ? imagecolorallocate($im, 255, 255, 255) : imagecolorallocatealpha($im, 255, 255, 255, 127));
            imagefilledellipse($im, 150, 150, 280, 280, imagecolorallocate($im, 20, 48, 110));
            $f = tempnam(sys_get_temp_dir(), 'png');
            imagepng($im, $f);

            return $f;
        };
        $data = ['mulai_tanggal' => now()->toDateString(), 'selesai_tanggal' => now()->addDay()->toDateString()];

        // PNG palet transparan dengan metadata besar sebelum tRNS (ekspor Photoshop/Canva) tetap terdeteksi.
        $p = imagecreate(200, 200);
        imagecolortransparent($p, imagecolorallocate($p, 255, 255, 255));
        imagefilledellipse($p, 100, 100, 180, 180, imagecolorallocate($p, 200, 16, 46));
        $f = tempnam(sys_get_temp_dir(), 'png');
        imagepng($p, $f);
        $raw = file_get_contents($f);
        $teks = "XML:com.adobe.xmp\0\0\0\0\0".str_repeat('<x:xmpmeta/>', 600);
        file_put_contents($f, substr($raw, 0, 33).pack('N', strlen($teks)).'iTXt'.$teks.pack('N', crc32('iTXt'.$teks)).substr($raw, 33));
        $this->post(route('admin.popup.store'), $data + ['judul' => 'Logo Meta', 'gambar' => new UploadedFile($f, 'logo.png', 'image/png', null, true)])->assertSessionHasNoErrors();
        $this->assertTrue(Tema::transparan(PopupAd::where('judul', 'Logo Meta')->value('gambar_path')));

        // Unggah langsung dengan centang "latar putih dijadikan bening".
        $this->post(route('admin.popup.store'), $data + ['judul' => 'Logo Centang', 'hapus_latar' => 1, 'gambar' => new UploadedFile($bulat(true), 'a.png', 'image/png', null, true)])->assertSessionHasNoErrors();
        $this->assertTrue(Tema::transparan(PopupAd::where('judul', 'Logo Centang')->value('gambar_path')));

        // Popup lama berlatar putih: ditandai, lalu satu klik "Jadikan latar bening".
        $this->post(route('admin.popup.store'), $data + ['judul' => 'Logo Lama', 'gambar' => new UploadedFile($bulat(true), 'b.png', 'image/png', null, true)])->assertSessionHasNoErrors();
        $lama = PopupAd::where('judul', 'Logo Lama')->firstOrFail();
        $this->assertFalse(Tema::transparan($lama->gambar_path));
        $this->get(route('admin.tampilan', ['tab' => 'popup']))->assertSee('Berlatar putih')->assertSee('Jadikan latar bening');

        $this->post(route('admin.popup.bening', $lama))->assertSessionHas('success');
        $lama->refresh();
        $this->assertTrue(Tema::transparan($lama->gambar_path));
        $this->assertStringEndsWith('.png', $lama->gambar_path);

        // Di situs: gambar bening tampil tanpa kartu putih.
        auth()->logout();
        $this->get(route('home', ['pratinjau_popup' => 1]))->assertOk()->assertDontSee('rounded-2xl shadow-2xl bg-white', false);
    }
}
