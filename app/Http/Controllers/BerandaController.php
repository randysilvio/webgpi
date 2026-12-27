<?php

namespace App\Http\Controllers;

use App\Models\AnggotaJemaat;
use App\Models\Jemaat;
use App\Models\JenisWadahKategorial;
use App\Models\Klasis;
use App\Models\Pegawai;
use App\Models\Post;
use App\Models\Service;
use App\Models\Setting;
use App\Support\PetaWilayah;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/** Halaman depan situs publik. */
class BerandaController extends Controller
{
    public function __invoke()
    {
        try {
            $setting = Setting::utama();
            $posts = Post::where('status', 'published')->whereNotNull('published_at')->where('published_at', '<=', now())
                ->latest('published_at')->take(8)->get();
            $services = Service::orderBy('order')->orderBy('created_at')->get();

            // Angka ringkas untuk publik; disimpan 1 jam agar halaman depan tetap ringan.
            $statistik = Cache::remember('beranda.statistik', 3600, fn () => [
                'klasis'  => Klasis::count(),
                'jemaat'  => Jemaat::count(),
                'anggota' => AnggotaJemaat::dihitung()->count(),
                'pendeta' => Pegawai::where('jenis_pegawai', 'Pendeta')->where('status_aktif', 'Aktif')->count(),
            ]);
            $wadah = Cache::remember('beranda.wadah', 3600, fn () => JenisWadahKategorial::tampil()->get(['nama_wadah', 'nama_lengkap']));
            $wilayah = Cache::remember('beranda.wilayah', 3600, fn () => Klasis::withCount('jemaat')
                ->orderBy('nama_klasis')->get(['id', 'nama_klasis', 'pusat_klasis', 'kabupaten_kota']));
            $peta = Cache::remember('beranda.peta', 3600, fn () => PetaWilayah::siluet(Klasis::orderBy('id')->get()));
        } catch (\Throwable $e) {
            Log::warning('Beranda publik memakai data kosong: '.$e->getMessage());
            $setting = new Setting();
            $posts = $services = $wilayah = $wadah = collect();
            $statistik = [];
            $peta = null;
        }

        return view('welcome', compact('setting', 'posts', 'services', 'statistik', 'wilayah', 'wadah', 'peta'));
    }
}
