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

        // Simpan draf.
        $this->actingAs($redaksi);
        $this->post(route('admin.posts.store'), ['title' => 'Draf', 'content' => 'Isi.', 'aksi' => 'draf'])->assertSessionHasNoErrors();
        $this->assertSame('draft', Post::where('slug', 'draf')->value('status'));
    }
}
