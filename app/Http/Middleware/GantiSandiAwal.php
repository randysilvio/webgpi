<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Akun dengan kata sandi awal (php artisan akun:buat) hanya dapat membuka profil sampai kata sandinya diganti,
 * karena daftar kata sandi awal pernah dipegang orang lain. Super Admin yang memakai "Masuk sebagai" tidak dihalangi.
 */
class GantiSandiAwal
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->is('admin', 'admin/*') && $request->user()?->wajib_ganti_sandi
            && ! $request->session()->has('impersonate_by') && ! $request->routeIs('admin.users.stop_impersonate')) {
            $ke = redirect()->route('profile.edit'); // halaman profil sudah menampilkan petunjuknya

            // Kiriman luring harus dijawab gagal supaya isiannya tidak dianggap terkirim.
            return $request->headers->has('X-Luring') ? $ke->with('error', 'Ganti kata sandi awal Anda terlebih dahulu.') : $ke;
        }

        return $next($request);
    }
}
