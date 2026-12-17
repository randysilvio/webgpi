<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Support\Aplikasi;

/** Halaman unduh aplikasi Android/Windows, info versi untuk aplikasi, dan Digital Asset Links (TWA). */
class AplikasiController extends Controller
{
    public function unduh()
    {
        return view('aplikasi.unduh', [
            'setting' => Setting::first(),
            'berkas' => Aplikasi::berkas(),
            'versi' => Aplikasi::versi(),
            'catatan' => config('aplikasi.catatan'),
            'dipakai' => Aplikasi::dipakai(),
        ]);
    }

    /** Dibaca aplikasi Windows saat dibuka untuk memeriksa versi baru. */
    public function versi()
    {
        $berkas = Aplikasi::berkas();

        return response()->json([
            'nama' => config('aplikasi.nama'),
            'versi' => Aplikasi::versi(),
            'kode' => config('aplikasi.kode'),
            'catatan' => config('aplikasi.catatan'),
            'android' => $berkas['android']['ada'] ? $berkas['android']['url'] : null,
            'windows' => $berkas['windows']['ada'] ? $berkas['windows']['url'] : null,
            'halaman' => route('aplikasi.unduh'),
        ])->header('Cache-Control', 'public, max-age=600');
    }

    /** Membuktikan aplikasi Android milik situs ini, sehingga dibuka layar penuh tanpa bilah alamat. */
    public function assetLinks()
    {
        $sidik = config('aplikasi.sha256_sertifikat');

        return response()->json($sidik ? [[
            'relation' => ['delegate_permission/common.handle_all_urls'],
            'target' => [
                'namespace' => 'android_app',
                'package_name' => config('aplikasi.paket_android'),
                'sha256_cert_fingerprints' => [$sidik],
            ],
        ]] : [], 200, [], JSON_UNESCAPED_SLASHES)->header('Cache-Control', 'public, max-age=3600');
    }
}
