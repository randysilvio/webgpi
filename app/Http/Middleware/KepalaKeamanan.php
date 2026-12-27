<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Header keamanan untuk semua jawaban: batasi asal skrip, larang disisipkan situs lain, dan kunci HTTPS. */
class KepalaKeamanan
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $h = $response->headers;

        $h->set('X-Content-Type-Options', 'nosniff');
        $h->set('X-Frame-Options', 'SAMEORIGIN');
        $h->set('Referrer-Policy', $request->is('perbarui-data/*', 'reset-password/*') ? 'same-origin' : 'strict-origin-when-cross-origin');
        $h->set('Permissions-Policy', 'camera=(self), geolocation=(self), microphone=(), payment=(), usb=()');
        $h->remove('X-Powered-By');
        if (! headers_sent()) {
            header_remove('X-Powered-By');
        }

        // Halaman berisi data keluarga atau token rahasia tidak disimpan peramban dan tidak diindeks.
        if ($request->is('perbarui-data/*', 'reset-password/*')) {
            $h->set('Cache-Control', 'no-store, private');
            $h->set('X-Robots-Tag', 'noindex, nofollow');
        } elseif ($request->is('admin', 'admin/*', 'login', 'profile')) {
            $h->set('X-Robots-Tag', 'noindex, nofollow');
        }

        if ($request->isSecure() && app()->isProduction()) {
            $h->set('Strict-Transport-Security', 'max-age=31536000');
        }

        if (str_starts_with((string) $h->get('Content-Type', 'text/html'), 'text/html')) {
            $h->set('Content-Security-Policy', $this->csp($request));
        }

        return $response;
    }

    private function csp(Request $request): string
    {
        // Pembaca KTP/KK memuat mesin OCR dan modelnya dari luar; hanya dua halaman itu yang diizinkan.
        $pindai = $request->is('admin/sensus/pindai-*');
        $luar = $pindai ? ' https://cdn.jsdelivr.net' : '';
        $data = $pindai ? $luar.' https://huggingface.co https://*.huggingface.co https://*.hf.co https://raw.githubusercontent.com https://media.githubusercontent.com' : '';

        return implode('; ', [
            "default-src 'self'",
            // Alpine memerlukan unsafe-eval; skrip kecil di halaman memerlukan unsafe-inline.
            "script-src 'self' 'unsafe-inline' 'unsafe-eval' blob:".$luar,
            "worker-src 'self' blob:".$luar,
            "style-src 'self' 'unsafe-inline'",
            "img-src 'self' data: blob: https://tiles.maps.eox.at https://*.tile.openstreetmap.org",
            "font-src 'self' data:",
            "connect-src 'self' data: blob: https://tiles.maps.eox.at https://*.tile.openstreetmap.org".$data,
            "frame-src 'self' blob:",
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'self'",
        ]);
    }
}
