<?php

namespace App\Http\Controllers;

use App\Models\AnggotaJemaat;
use App\Models\Jemaat;
use App\Models\Klasis;
use App\Models\Pegawai;
use App\Models\Post;
use App\Models\Service;
use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/** Halaman depan situs publik. */
class BerandaController extends Controller
{
    public function __invoke()
    {
        try {
            $setting = Setting::firstOrCreate(['id' => 1]);
            $posts = Post::where('status', 'published')->whereNotNull('published_at')->where('published_at', '<=', now())
                ->latest('published_at')->take(6)->get();
            $services = Service::orderBy('order')->orderBy('created_at')->get();

            // Angka ringkas untuk publik; disimpan 1 jam agar halaman depan tetap ringan.
            $statistik = Cache::remember('beranda.statistik', 3600, fn () => [
                'klasis'  => Klasis::count(),
                'jemaat'  => Jemaat::count(),
                'anggota' => AnggotaJemaat::dihitung()->count(),
                'pendeta' => Pegawai::where('jenis_pegawai', 'Pendeta')->where('status_aktif', 'Aktif')->count(),
            ]);
            $wilayah = Cache::remember('beranda.wilayah', 3600, fn () => Klasis::withCount('jemaat')
                ->orderBy('nama_klasis')->get(['id', 'nama_klasis', 'pusat_klasis', 'kabupaten_kota']));
        } catch (\Throwable $e) {
            Log::warning('Beranda publik memakai data kosong: '.$e->getMessage());
            $setting = new Setting();
            $posts = $services = $wilayah = collect();
            $statistik = [];
        }

        return view('welcome', compact('setting', 'posts', 'services', 'statistik', 'wilayah'));
    }
}
