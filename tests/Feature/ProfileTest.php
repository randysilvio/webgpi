<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Profil pengguna. Aturan aplikasi: setiap akun wajib punya peran (middleware "berperan"),
 * dan akun tidak dapat dihapus sendiri (dinonaktifkan oleh admin lewat menu Pengguna).
 */
class ProfileTest extends TestCase
{
    use RefreshDatabase;

    private function pengguna(): User
    {
        Role::findOrCreate('Admin Jemaat', 'web');
        $user = User::factory()->create();
        $user->assignRole('Admin Jemaat');

        return $user;
    }

    public function test_profile_page_is_displayed(): void
    {
        $this->actingAs($this->pengguna())->get('/profile')->assertOk();
    }

    public function test_profile_information_can_be_updated(): void
    {
        $user = $this->pengguna();

        $this->actingAs($user)->patch('/profile', ['name' => 'Test User', 'email' => 'test@example.com', 'kata_sandi_email' => 'password'])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $user->refresh();
        $this->assertSame('Test User', $user->name);
        $this->assertSame('test@example.com', $user->email);
        $this->assertNull($user->email_verified_at);
    }

    public function test_ganti_email_wajib_kata_sandi(): void
    {
        $user = $this->pengguna();
        $lama = $user->email;

        $this->actingAs($user)->patch('/profile', ['name' => 'Uji', 'email' => 'lain@example.com'])->assertSessionHasErrors('kata_sandi_email');
        $this->patch('/profile', ['name' => 'Uji', 'email' => 'lain@example.com', 'kata_sandi_email' => 'salah'])->assertSessionHasErrors('kata_sandi_email');
        $this->assertSame($lama, $user->fresh()->email);
    }

    public function test_email_verification_status_is_unchanged_when_the_email_address_is_unchanged(): void
    {
        $user = $this->pengguna();

        $this->actingAs($user)->patch('/profile', ['name' => 'Test User', 'email' => $user->email])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertNotNull($user->refresh()->email_verified_at);
    }

    public function test_akun_tidak_dapat_dihapus_sendiri(): void
    {
        $user = $this->pengguna();

        $this->actingAs($user)->delete('/profile', ['password' => 'password'])->assertStatus(405);
        $this->assertNotNull($user->fresh());
    }

    public function test_akun_tanpa_peran_dikeluarkan(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/profile')->assertRedirect(route('login'));
        $this->assertGuest();
    }
}
