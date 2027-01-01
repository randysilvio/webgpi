<?php

namespace App\Http\Middleware;

use App\Support\Aplikasi;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

/**
 * 1. Simpan penanda ?aplikasi=android-1.0.0 / windows-1.0.0 di cookie (pemberitahuan versi baru);
 *    aplikasi Android sekaligus menyalakan mode inti (menu pendataan saja).
 * 2. Kiriman dari antrean luring (header X-Luring) dijawab JSON, bukan redirect, supaya perangkat tahu
 *    pasti apakah data diterima atau ditolak (mis. NIK ganda) dan bisa menampilkan alasannya.
 */
class CatatAplikasi
{
    public function handle(Request $request, Closure $next)
    {
        $penanda = $request->query('aplikasi');
        if (is_string($penanda) && ($urai = Aplikasi::urai($penanda))) {
            if ($request->cookie(Aplikasi::COOKIE) !== $penanda) {
                Cookie::queue(Aplikasi::COOKIE, $penanda, 60 * 24 * 365);
            }
            if ($urai[0] === 'android' && $request->cookie(Aplikasi::COOKIE_MODE) !== 'inti') {
                Cookie::queue(Aplikasi::COOKIE_MODE, 'inti', 60 * 24 * 365);
            }
        }

        $response = $next($request);

        // getRealMethod: formulir ubah dikirim sebagai POST dengan _method=PUT dan harus dijawab JSON juga.
        if ($request->headers->has('X-Luring') && $request->getRealMethod() === 'POST' && $response instanceof RedirectResponse && $request->hasSession()) {
            $sesi = $request->session();
            $errors = $sesi->get('errors');
            $pesanGalat = $errors ? $errors->all() : [];
            if ($sesi->get('error')) {
                $pesanGalat[] = $sesi->get('error');
            }
            $sesiHabis = str_contains($response->getTargetUrl(), '/login');
            $ok = ! $pesanGalat && ! $sesiHabis;
            $jawab = [
                'ok' => $ok,
                'sesi' => $sesiHabis,
                'pesan' => $ok ? ($sesi->get('success') ?: 'Tersimpan.') : implode(' ', $pesanGalat ?: ['Sesi berakhir, silakan masuk lagi.']),
                'peringatan' => $sesi->get('warning'),
                'arah' => $response->getTargetUrl(),
            ];
            // Kiriman langsung ("kirim"): perangkat pindah ke halaman tujuan, jadi pesan dibiarkan tampil di sana.
            // Kiriman antrean ("antre"): pesan sudah dijawab di sini; jangan muncul lagi di halaman berikutnya.
            if ($request->header('X-Luring') === 'antre') {
                $sesi->forget(['errors', 'error', 'success', 'warning', '_old_input']);
            }

            return response()->json($jawab, $ok ? 200 : 422);
        }

        return $response;
    }
}
