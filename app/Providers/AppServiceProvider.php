<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Models\WadahKategorialTransaksi; // <-- Import Model Transaksi
use App\Observers\WadahTransaksiObserver; // <-- Import Observer

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Mendaftarkan Observer agar realisasi anggaran terupdate otomatis saat ada transaksi
        WadahKategorialTransaksi::observe(WadahTransaksiObserver::class);

        // Kata sandi baru: minimal 8 karakter, berisi huruf dan angka.
        \Illuminate\Validation\Rules\Password::defaults(fn () => \Illuminate\Validation\Rules\Password::min(8)->letters()->numbers());

        // Tautan atur ulang kata sandi selalu memakai APP_URL, bukan alamat dari permintaan yang bisa dipalsukan.
        \Illuminate\Auth\Notifications\ResetPassword::createUrlUsing(fn ($user, string $token) => rtrim((string) config('app.url'), '/')
            .route('password.reset', ['token' => $token, 'email' => $user->getEmailForPasswordReset()], false));

        // Data dari database tidak pernah menjadi rumus di berkas Excel.
        config(['excel.value_binder.default' => \App\Support\NilaiExcel::class]);

        // Nama hari/bulan berbahasa Indonesia pada surat & laporan (isoFormat / translatedFormat).
        \Carbon\Carbon::setLocale(config('app.locale'));

        // Paginasi memakai tampilan Tailwind yang ringkas.
        \Illuminate\Pagination\Paginator::useTailwind();
    }
}