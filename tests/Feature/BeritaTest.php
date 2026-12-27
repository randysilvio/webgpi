<?php

namespace Tests\Feature;

use App\Models\Jemaat;
use App\Models\Klasis;
use App\Models\Post;
use App\Models\User;
use App\Support\Wilayah;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Berita: kontributor → redaksi → tayang, dengan foto template. */
class BeritaTest extends TestCase
{
    use RefreshDatabase;

    private function pengguna(string $role, array $attr = []): User
    {
        $u = User::create($attr + ['name' => $role, 'email' => Str::slug($role).'-'.Str::random(4).'@contoh.test', 'password' => bcrypt('rahasia123')]);
        $u->assignRole($role);

        return $u;
    }

    public function test_visi_dan_misi_ditata_terpisah_di_beranda(): void
    {
        $s = \App\Models\Setting::utama();
        $s->update(['vision' => "Visi\r\n\r\nMenjadi berkat.\r\n\r\nMisi\r\n\r\n1. Pembinaan Umat: Meningkatkan persekutuan.\r\n2. Merawat ciptaan\r\nsetiap hari."]);
        $this->assertSame(['visi' => 'Menjadi berkat.', 'misi' => [['judul' => 'Pembinaan Umat', 'isi' => 'Meningkatkan persekutuan.'], ['judul' => null, 'isi' => 'Merawat ciptaan setiap hari.']]], $s->visiMisi());
        $this->get('/')->assertOk()->assertSee('>Misi</h2>', false)->assertSee('>Pembinaan Umat</h3>', false)->assertDontSee('1. Pembinaan');

        // Peta beranda: wilayah klasis dari kabupatennya, titik dari koordinatnya; yang tak dikenal dilewati.
        $k = Klasis::create(['nama_klasis' => 'Klasis Uji', 'kabupaten_kota' => 'Kabupaten Fakfak', 'latitude' => '-2.925', 'longitude' => '132.298']);
        $tanpa = Klasis::create(['nama_klasis' => 'Klasis Tanpa Letak']);
        $peta = \App\Support\PetaWilayah::siluet(Klasis::all());
        $this->assertStringStartsWith('M', $peta['klasis'][$k->id]['d']);
        $this->assertGreaterThan(0, $peta['klasis'][$k->id]['x']);
        $this->assertArrayNotHasKey($tanpa->id, $peta['klasis']);

        // Hanya kalimat visi, atau kosong: bagian misi tidak tampil.
        $s->update(['vision' => 'Jemaat yang bersaksi.']);
        $this->assertSame(['visi' => 'Jemaat yang bersaksi.', 'misi' => []], $s->visiMisi());
        $this->get('/')->assertOk()->assertSee('Jemaat yang bersaksi.')->assertDontSee('>Misi</h2>', false);
        $this->assertSame(['visi' => '', 'misi' => []], (new \App\Models\Setting)->visiMisi());
    }

    public function test_alur_kontributor_redaksi_dan_foto(): void
    {
        Wilayah::reset();
        Storage::fake('public');
        $this->seed(RolesAndPermissionsSeeder::class);
        $klasis = Klasis::create(['nama_klasis' => 'Klasis Uji']);
        $jemaat = Jemaat::create(['nama_jemaat' => 'Jemaat Uji', 'klasis_id' => $klasis->id]);
        $aj = $this->pengguna('Admin Jemaat', ['jemaat_id' => $jemaat->id]);
        $redaksi = $this->pengguna('Admin Bidang 4');

        // Form berisi editor foto berita dan tombol kirim ke redaksi.
        $this->actingAs($aj)->get(route('admin.posts.create'))->assertOk()
            ->assertSee('Ambil foto')->assertSee('fotoBerita(', false)->assertSee('Kirim ke redaksi');

        // Kontributor: judul sama boleh (slug dibuat unik), foto tersimpan, status menunggu redaksi.
        $foto = UploadedFile::fake()->image('foto-berita.jpg', 1600, 900);
        $this->post(route('admin.posts.store'), ['title' => 'Ibadah Minggu', 'content' => 'Isi.', 'aksi' => 'kirim', 'image' => $foto])->assertSessionHasNoErrors();
        $this->post(route('admin.posts.store'), ['title' => 'Ibadah Minggu', 'content' => 'Isi dua.', 'aksi' => 'kirim'])->assertSessionHasNoErrors();
        $p1 = Post::where('slug', 'ibadah-minggu')->firstOrFail();
        $p2 = Post::where('slug', 'ibadah-minggu-2')->firstOrFail();
        $this->assertSame('pending', $p1->status);
        $this->assertSame($jemaat->id, (int) $p1->jemaat_id, 'Wilayah penulis tercatat');
        Storage::disk('public')->assertExists($p1->image_path);

        // Kontributor tidak bisa menerbitkan sendiri.
        $this->post(route('admin.posts.terbitkan', $p1))->assertForbidden();

        // Redaksi: terbitkan satu klik dari daftar; kembalikan satu lagi dengan catatan.
        $this->actingAs($redaksi)->get(route('admin.posts.index', ['status' => 'pending']))->assertOk()->assertSee('Terbitkan');
        $this->post(route('admin.posts.terbitkan', $p1))->assertSessionHasNoErrors();
        $this->assertSame('published', $p1->fresh()->status);
        $this->get(route('posts.public.show', 'ibadah-minggu'))->assertOk();

        $this->put(route('admin.posts.update', $p2), ['title' => 'Ibadah Minggu', 'content' => 'Isi dua.', 'action_type' => 'draft', 'catatan_redaksi' => 'Lengkapi tempat.'])->assertSessionHasNoErrors();
        $this->assertSame('draft', $p2->fresh()->status);
        $this->assertSame('Lengkapi tempat.', $p2->fresh()->rejection_note);

        // Kontributor melihat catatan, memperbaiki, dan mengirim ulang.
        $this->actingAs($aj)->get(route('admin.posts.edit', $p2))->assertOk()->assertSee('Lengkapi tempat.');
        $this->put(route('admin.posts.update', $p2), ['title' => 'Ibadah Minggu di Jemaat Uji', 'content' => 'Isi lengkap.', 'action_type' => 'pending'])->assertSessionHasNoErrors();
        $this->assertSame('pending', $p2->fresh()->status);
        $this->assertSame('ibadah-minggu-2', $p2->fresh()->slug, 'Tautan lama tetap berlaku');

        // Kontributor mengubah berita yang sudah tayang → diperiksa ulang.
        $this->put(route('admin.posts.update', $p1), ['title' => 'Ibadah Minggu', 'content' => 'Ralat.'])->assertSessionHasNoErrors();
        $this->assertSame('pending', $p1->fresh()->status);

        // Redaksi menjadwalkan berita baru.
        $this->actingAs($redaksi)->post(route('admin.posts.store'), ['title' => 'Natal Sinode', 'content' => 'Isi.', 'aksi' => 'jadwal', 'published_at_date' => now()->addDays(3)->toDateString(), 'published_at_time' => '08:00'])->assertSessionHasNoErrors();
        $jadwal = Post::where('slug', 'natal-sinode')->firstOrFail();
        $this->assertSame('published', $jadwal->status);
        $this->assertTrue($jadwal->published_at->isFuture());
        $this->get(route('posts.public.show', 'natal-sinode'))->assertNotFound();
        $this->get(route('admin.posts.index'))->assertSee('Terjadwal');

        // Bagikan foto dari galeri/WhatsApp ke aplikasi → formulir Tulis Berita sudah memuat foto & teks.
        $this->actingAs($aj)->post(route('admin.posts.bagikan'), ['foto' => UploadedFile::fake()->image('wa.jpg', 900, 1200), 'text' => 'Ibadah syukur di Jemaat Uji'])
            ->assertRedirect(route('admin.posts.create'));
        $form = $this->get(route('admin.posts.create'))->assertOk()->assertSee('Ibadah syukur di Jemaat Uji');
        $this->assertCount(1, Storage::disk('public')->files('bagikan'));
        $form->assertSee('storage\\/bagikan', false);
        $this->get(route('admin.posts.create'))->assertDontSee('storage\\/bagikan', false); // hanya sekali

        // Isi lama berbentuk HTML tampil sebagai paragraf, bukan tag; skrip dibuang dan teks biasa tetap apa adanya.
        $lama = new Post(['content' => '<p>Satu &amp; dua</p><p><em>Tiga</em><br>empat <a href="https://contoh.test/a">tautan</a></p><script>alert(1)</script>']);
        $this->assertSame("Satu & dua\n\nTiga\nempat tautan (https://contoh.test/a)", $lama->isiTeks());
        $this->assertSame('<p>Satu &amp; dua</p>', Str::before((string) $lama->isiHtml(), "\n"));
        $biasa = new Post(['content' => "Usia < 17 tahun\r\nbaris dua\r\n\r\nParagraf"]);
        $this->assertSame("Usia < 17 tahun\nbaris dua\n\nParagraf", $biasa->isiTeks());
        $this->assertStringContainsString('Usia &lt; 17', (string) $biasa->isiHtml());
        $p1->update(['content' => '<p>Isi berita lama.</p>', 'status' => 'published', 'published_at' => now()->subHour()]);
        $this->get(route('posts.public.show', $p1->slug))->assertOk()->assertSee('<p>Isi berita lama.</p>', false)->assertDontSee('&lt;p&gt;', false);

        // Simpan draf.
        $this->actingAs($redaksi);
        $this->post(route('admin.posts.store'), ['title' => 'Draf', 'content' => 'Isi.', 'aksi' => 'draf'])->assertSessionHasNoErrors();
        $this->assertSame('draft', Post::where('slug', 'draf')->value('status'));
    }
}
