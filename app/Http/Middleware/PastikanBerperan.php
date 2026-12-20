<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Akun tanpa peran (misalnya akun lama hasil registrasi publik) tidak boleh
 * masuk ke panel administrasi sama sekali.
 */
class PastikanBerperan
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->roles()->count() === 0) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => 'Akun Anda belum diberi hak akses. Hubungi admin sinode untuk aktivasi.',
            ]);
        }

        return $next($request);
    }
}
