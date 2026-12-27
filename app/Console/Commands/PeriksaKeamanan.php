<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\BerkasPrivat;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

/** Dijalankan di server sesudah deploy: php artisan keamanan:periksa */
class PeriksaKeamanan extends Command
{
    protected $signature = 'keamanan:periksa';

    protected $description = 'Periksa pengaturan server, akun lemah, dan berkas yang terbuka';

    private int $masalah = 0;

    public function handle(): int
    {
        $this->cek('APP_ENV=production', app()->isProduction(), 'Ubah APP_ENV di .env server.');
        $this->cek('APP_DEBUG=false', ! config('app.debug'), 'APP_DEBUG=true menampilkan isi kode dan kata sandi database saat terjadi galat.');
        $this->cek('APP_KEY terisi', strlen((string) config('app.key')) > 20, 'Jalankan php artisan key:generate.');
        $this->cek('APP_URL memakai https', str_starts_with((string) config('app.url'), 'https://'), 'Isi APP_URL dengan alamat https situs.');
        $this->cek('Kata sandi database terisi', filled(config('database.connections.'.config('database.default').'.password')), 'Beri kata sandi pada akun database.');

        $lemah = User::with('roles')->get()->filter(fn ($u) => $u->roles->isNotEmpty()
            && collect(['password', 'admin', 'admin123', '12345678', 'password123', 'contoh12345'])->contains(fn ($s) => Hash::check($s, $u->password)));
        $this->cek('Tidak ada akun dengan kata sandi mudah ditebak', $lemah->isEmpty(), 'Ganti segera: '.$lemah->map(fn ($u) => $u->email.' ('.$u->roles->pluck('name')->implode(', ').')')->implode('; '));
        $contoh = User::where('email', 'like', '%@contoh.test')->count();
        $this->cek('Tidak ada akun contoh', $contoh === 0, "$contoh akun contoh. Hapus dengan: php artisan db:seed --class=HapusContohSeeder");

        $sisa = collect(BerkasPrivat::FOLDER)->sum(fn ($f) => count(Storage::disk('public')->allFiles($f)));
        $this->cek('Lampiran privat tidak berada di folder publik', $sisa === 0, "$sisa berkas masih di folder publik. Jalankan php artisan migrate.");

        if (str_starts_with((string) config('app.url'), 'https://')) {
            foreach (['.env', 'storage/logs/laravel.log', '.git/config', 'vendor.zip', 'composer.lock'] as $jalur) {
                try {
                    $status = Http::timeout(10)->withOptions(['stream' => true])->get(rtrim(config('app.url'), '/').'/'.$jalur)->status();
                    $this->cek("/$jalur tidak bisa dibuka umum", $status !== 200, 'Berkas ini terbuka! Arahkan domain ke folder public.');
                } catch (\Throwable) {
                    $this->warn("  ?  /$jalur tidak dapat diperiksa (situs tidak terjangkau dari server).");
                }
            }
        }

        $this->newLine();
        $this->masalah ? $this->error("{$this->masalah} hal perlu diperbaiki.") : $this->info('Semua pemeriksaan lulus.');

        return $this->masalah ? self::FAILURE : self::SUCCESS;
    }

    private function cek(string $nama, bool $lulus, string $saran): void
    {
        if ($lulus) {
            $this->line("  OK    $nama");

            return;
        }
        $this->masalah++;
        $this->warn("  AWAS  $nama");
        $this->line("        $saran");
    }
}
