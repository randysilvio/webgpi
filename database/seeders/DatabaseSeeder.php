<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Log;
use App\Models\User;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Panggil Seeder Role dan Permission (Pondasi Keamanan)
        $this->call(RolesAndPermissionsSeeder::class); 

        // 2. Buat User Super Admin pertama
        // Akun yang sudah ada tidak disentuh, supaya kata sandinya tidak kembali ke bawaan.
        $sandi = app()->environment('local', 'testing') ? 'password' : \Illuminate\Support\Str::password(16, symbols: false);
        $admin = User::firstOrCreate(
            ['email' => 'admin@gpipapua.org'],
            ['name' => 'Super Admin', 'password' => bcrypt($sandi)]
        );
        if ($admin->wasRecentlyCreated) {
            $this->command?->warn('Kata sandi awal admin@gpipapua.org: '.$sandi.' (catat, hanya tampil sekali)');
        }
        $admin->assignRole('Super Admin');
        Log::info('User Super Admin default berhasil disiapkan.');

        // 3. Panggil Seeder Mata Anggaran (Fase 7: Perbendaharaan)
        // Pastikan file MataAnggaranSeeder.php sudah Anda buat sebelumnya
        if (class_exists(MataAnggaranSeeder::class)) {
            $this->call(MataAnggaranSeeder::class);
            Log::info('Master Mata Anggaran berhasil dimuat.');
        }

        // Panggil seeder lain jika diperlukan
        // $this->call(KlasisSeeder::class);
    }
}