<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;

/**
 * Setelah mengubah atau menghapus data, daftar dibuka lagi dengan saringan dan nomor halaman yang terakhir dipakai
 * (posisi gulirnya dipulihkan public/js/tetap-posisi.js). Membuka daftar tanpa saringan menghapus ingatan ini.
 */
class IngatDaftar
{
    private const KUNCI = 'saringan_daftar';

    /** Penanda sekali pakai, bukan saringan. */
    private const ABAIKAN = ['baru', 'aplikasi'];

    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);
        if (! $request->is('admin/*') || ! $request->hasSession() || ! $request->user()) {
            return $response;
        }

        $sesi = $request->session();
        $pemilik = $request->user()->getAuthIdentifier();
        $ingatan = $sesi->get(self::KUNCI, []);
        $ingatan = ($ingatan['pengguna'] ?? null) === $pemilik ? $ingatan['isi'] : [];

        if ($request->isMethod('get') && ! $request->ajax() && $response->getStatusCode() === 200
            && str_starts_with((string) $response->headers->get('Content-Type', 'text/html'), 'text/html')) {
            unset($ingatan[$request->url()]);
            if ($saringan = Arr::query(Arr::except($request->query(), self::ABAIKAN))) {
                $ingatan = array_slice([$request->url() => $saringan] + $ingatan, 0, 15, true);
            }
            $sesi->put(self::KUNCI, ['pengguna' => $pemilik, 'isi' => $ingatan]);
        } elseif (in_array($request->method(), ['PUT', 'PATCH', 'DELETE'], true) && $response instanceof RedirectResponse
            && isset($ingatan[$response->getTargetUrl()])) {
            $response->setTargetUrl($response->getTargetUrl().'?'.$ingatan[$response->getTargetUrl()]);
        }

        return $response;
    }
}
