<?php

namespace App\Http\Middleware;

use App\Support\Aplikasi;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

/** Simpan penanda ?aplikasi=android-1.0.0 / windows-1.0.0 di cookie (untuk pemberitahuan versi baru). */
class CatatAplikasi
{
    public function handle(Request $request, Closure $next)
    {
        $penanda = $request->query('aplikasi');
        if (is_string($penanda) && Aplikasi::urai($penanda) && $request->cookie(Aplikasi::COOKIE) !== $penanda) {
            Cookie::queue(Aplikasi::COOKIE, $penanda, 60 * 24 * 365);
        }

        return $next($request);
    }
}
