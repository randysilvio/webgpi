<?php

namespace App\Http\Middleware;

use App\Support\Aktivitas;
use App\Support\Penempatan;
use Closure;
use Illuminate\Http\Request;

/** SK mutasi yang tanggal berlakunya tiba diterapkan saat panel dibuka (server tidak memakai penjadwal). */
class BerlakukanMutasi
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->is('admin', 'admin/*') && $request->user()) {
            try {
                // Bukan pekerjaan pengguna yang kebetulan membuka panel.
                if ($n = Aktivitas::diam(fn () => Penempatan::berlakukanYangTiba())) {
                    Aktivitas::otomatis('Mutasi', "$n SK mulai berlaku");
                }
            } catch (\Throwable $e) {
                // Jangan menghalangi pekerjaan lain; dicoba lagi pada permintaan berikutnya.
                report($e);
            }
        }

        return $next($request);
    }
}
