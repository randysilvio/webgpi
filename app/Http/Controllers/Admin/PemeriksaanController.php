<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Pemeriksaan;

/** Halaman Pemeriksaan Sistem (Super Admin). */
class PemeriksaanController extends Controller
{
    public function index()
    {
        return view('admin.pemeriksaan.index', ['daftar' => Pemeriksaan::DAFTAR, 'halaman' => Pemeriksaan::halaman()]);
    }

    public function jalankan(string $kode)
    {
        abort_unless(isset(Pemeriksaan::DAFTAR[$kode]), 404);

        return response()->json(['hasil' => Pemeriksaan::jalankan($kode)]);
    }
}
