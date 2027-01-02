<?php

namespace App\Http\Middleware;

use App\Support\Aplikasi;
use Closure;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Cookie;

/**
 * 1. Simpan penanda ?aplikasi=android-1.0.0 / windows-1.0.0 di cookie (pemberitahuan versi baru);
 *    aplikasi Android sekaligus menyalakan mode inti (menu pendataan saja).
 * 2. Kiriman dari antrean luring (header X-Luring) dijawab JSON, bukan redirect, supaya perangkat tahu
 *    pasti apakah data diterima atau ditolak (mis. NIK ganda) dan bisa menampilkan alasannya.
 * 3. Header X-Kiriman (nomor unik per pengisian formulir): bila jawaban pertama tidak sampai karena sinyal putus dan
 *    perangkat mengirim lagi, data tidak diproses dua kali; jawaban yang sama diulang.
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

        $nomor = (string) $request->header('X-Kiriman');
        if ($request->headers->has('X-Luring') && $request->getRealMethod() === 'POST' && preg_match('/^[A-Za-z0-9-]{8,64}$/', $nomor)) {
            $kunci = 'kiriman:'.(Auth::id() ?? 0).":$nomor";
            try {
                return Cache::lock("$kunci:giliran", 120)->block(20, function () use ($kunci, $request, $next) {
                    if ($jawab = Cache::get($kunci)) {
                        return response()->json($jawab);
                    }
                    $response = $this->jawab($request, $next);
                    if ($response instanceof JsonResponse && $response->isSuccessful() && ($isi = $response->getData(true)) && ($isi['ok'] ?? false)) {
                        Cache::put($kunci, $isi, now()->addDays(14));
                    }

                    return $response;
                });
            } catch (LockTimeoutException) {
                return response()->json(['ok' => false, 'pesan' => 'Kiriman ini masih diproses.'], 503);
            }
        }

        return $this->jawab($request, $next);
    }

    private function jawab(Request $request, Closure $next)
    {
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
