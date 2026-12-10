<?php

namespace App\Http\Middleware;

use App\Support\Akses;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Peran yang hanya membaca suatu modul (lihat Akses::KELOLA) tidak dapat menyimpan,
 * mengubah, menghapus, maupun membuka formulir tambah/ubah/impor modul tersebut.
 * Pada halaman yang boleh dilihat, tampilan diberi tanda "mode baca" dan tombol
 * perubahan disembunyikan.
 */
class BatasiUbah
{
    public function handle(Request $request, Closure $next, string $modul): Response
    {
        if (Akses::bolehUbah($modul)) {
            return $next($request);
        }

        $namaRute = (string) optional($request->route())->getName();
        $mengubah = ! in_array($request->method(), ['GET', 'HEAD', 'OPTIONS'], true)
            || preg_match('/\.(create|edit)$|import/', $namaRute);

        if ($mengubah) {
            abort(403, 'Peran Anda hanya dapat melihat modul ini. Perubahan dilakukan oleh '.(Akses::PEMILIK[$modul] ?? 'pemilik modul').'.');
        }

        View::share('modeBaca', Akses::PEMILIK[$modul] ?? 'pemilik modul');
        View::share('modeBacaAwalan', $this->awalanUrl($namaRute));

        return $next($request);
    }

    /** Awalan URL modul yang sedang dibuka (mis. /admin/anggota-jemaat), untuk menyembunyikan tombolnya saja. */
    private function awalanUrl(string $namaRute): ?string
    {
        $dasar = preg_replace('/\.[^.]+$/', '', $namaRute);
        foreach ([$dasar.'.index', $namaRute] as $nama) {
            if ($nama && \Illuminate\Support\Facades\Route::has($nama)) {
                $rute = \Illuminate\Support\Facades\Route::getRoutes()->getByName($nama);
                $uri = preg_replace('#/\{.*$#', '', $rute->uri());

                return '/'.ltrim($uri, '/');
            }
        }

        return null;
    }
}
