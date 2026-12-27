<?php

namespace App\Http\Controllers;

use App\Models\Jemaat;
use App\Models\Klasis;
use App\Models\Setting;
use App\Models\TautanKeluarga;
use App\Models\UsulanPerubahan;
use App\Support\Akses;
use App\Support\Aplikasi;
use App\Support\Pengingat;
use App\Support\Sensus;
use App\Support\Wilayah;
use Illuminate\Support\Facades\Cookie;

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

    /**
     * Beranda aplikasi Android: tombol besar untuk pekerjaan pendataan, progres sensus, dan antrean.
     * Bisa dibuka semua pengguna; isinya mengikuti hak akses masing-masing.
     */
    public function beranda()
    {
        $level = Wilayah::level();
        $progres = collect();
        $total = null;
        $antrean = 0;
        $wilayah = $this->namaWilayah();

        if (Akses::boleh('sensus')) {
            $ids = Wilayah::scopeKolom(Jemaat::query(), 'id', 'klasis_id')->pluck('id')->all();
            $progres = Sensus::progres($ids, match ($level) { 'jemaat' => 'sektor', 'klasis' => 'jemaat', default => 'klasis' });
            $kk = $progres->sum('kk');
            $total = (object) ['kk' => $kk, 'sudah' => $progres->sum('sudah'), 'persen' => $kk ? round($progres->sum('sudah') * 100 / $kk) : 0];
            $antrean = TautanKeluarga::tersedia() ? Wilayah::scopeKolom(UsulanPerubahan::menunggu(), 'jemaat_id', null)->count() : 0;
        }

        return view('aplikasi.beranda', [
            'menu' => collect(Aplikasi::menuInti())->reject(fn ($m) => $m['route'] === 'admin.aplikasi')->values(),
            'progres' => $progres,
            'total' => $total,
            'antrean' => $antrean,
            'wilayah' => $wilayah,
            'bolehCari' => Akses::boleh('anggota'),
            'bolehTambah' => Akses::bolehUbah('anggota'),
            'pengingat' => Pengingat::pendataan(),
            'ulangTahun' => Pengingat::ulangTahun(5),
            'hutNikah' => Pengingat::hutNikah(3),
        ]);
    }

    /** Akun, ukuran tulisan, simpanan tanpa sinyal, dan versi aplikasi. */
    public function setelan()
    {
        return view('aplikasi.setelan', [
            'wilayah' => $this->namaWilayah(),
            'versi' => Aplikasi::versi(),
            'dipakai' => Aplikasi::dipakai(),
            'baru' => (bool) Aplikasi::perluPembaruan(),
            'halaman' => collect(Aplikasi::menuInti())->pluck('route')
                ->when(Akses::bolehUbah('anggota'), fn ($r) => $r->push('admin.anggota-jemaat.create'))
                ->map(fn ($r) => route($r))->values(),
        ]);
    }

    private function namaWilayah(): ?string
    {
        return match (Wilayah::level()) {
            'jemaat' => optional(Jemaat::find(Wilayah::jemaatId()))->nama_jemaat,
            'klasis' => optional(Klasis::find(Wilayah::klasisId()))->nama_klasis,
            default => 'Sinode GPI Papua',
        };
    }

    /** Pindah antara mode inti (pendataan) dan versi lengkap; diingat di perangkat ini. */
    public function mode(string $mode)
    {
        Cookie::queue(Aplikasi::COOKIE_MODE, $mode, 60 * 24 * 365);

        return redirect()->route($mode === 'inti' ? 'admin.aplikasi' : 'admin.dashboard');
    }

    /** Token CSRF segar untuk mengirim antrean luring (token lama di formulir bisa sudah kedaluwarsa). */
    public function token()
    {
        return response()->json(['token' => csrf_token()])->header('Cache-Control', 'no-store');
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
