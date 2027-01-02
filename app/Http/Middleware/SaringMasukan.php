<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Menahan masukan berbahaya sebelum sampai ke validasi. Menutup celah Laravel 10 yang tidak lagi
 * diperbaiki di versi ini: penyisipan baris pada alamat email (CVE-2026-48019), angka berpangkat
 * raksasa (CVE-2026-142610), dan badan JSON yang dirancang membebani server (CVE-2026-142612).
 */
class SaringMasukan
{
    private const JSON_MAKS = 262144;

    public function handle(Request $request, Closure $next): Response
    {
        // Badan kosong ("" atau "[]") wajar pada permintaan baca yang memakai header JSON.
        if ($request->isJson() && strlen(trim($request->getContent())) > 2) {
            // Hanya sinkronisasi jurnal pelayanan yang mengirim JSON.
            abort_unless($request->is('admin/jurnal'), 415);
            abort_if(strlen($request->getContent()) > self::JSON_MAKS, 413);
        }

        // Saringan daftar selalu satu nilai; "?status[]=a" hanya datang dari alamat yang diutak-atik dan membuat halaman galat.
        if ($request->isMethod('GET') || $request->isMethod('HEAD')) {
            $request->query->replace(array_filter($request->query->all(), 'is_scalar'));
        }

        $masukan = array_merge($request->query->all(), $request->request->all());
        array_walk_recursive($masukan, function ($nilai, $kunci) {
            if (! is_string($nilai)) {
                return;
            }
            abort_if(str_contains((string) $kunci, 'email') && preg_match('/[\r\n\0]/', trim($nilai)), 400);
            abort_if(strlen($nilai) < 64 && preg_match('/^\s*[+-]?[\d.]+e[+-]?\d{3,}\s*$/i', $nilai), 400);
        });

        return $next($request);
    }
}
