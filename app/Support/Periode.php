<?php

namespace App\Support;

use App\Models\TutupBuku;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * Penguncian periode (tutup buku) untuk buku kas.
 *
 * Setiap buku punya satu tanggal "ditutup sampai". Transaksi bertanggal pada atau sebelum
 * tanggal itu tidak dapat ditambah, diubah, atau dihapus. Penjagaan dipasang di model
 * (TransaksiInduk, TransaksiJemaat) sehingga berlaku dari jalur mana pun.
 *
 *  - Menutup   : pemilik buku (Bidang 2 / Super Admin untuk buku sinode, Admin Klasis untuk
 *                buku klasisnya, Admin Jemaat untuk kas jemaatnya), hanya untuk bulan yang sudah berakhir.
 *  - Membuka   : hanya Super Admin dan Admin Bidang 2 (pengawas keuangan), dengan alasan tertulis.
 */
class Periode
{
    public const PEMBUKA = ['Super Admin', 'Admin Bidang 2'];

    /** @var array<string, ?Carbon> */
    private static array $cache = [];

    public static function bukuInduk($klasisId): string
    {
        return $klasisId ? 'induk:klasis:'.(int) $klasisId : 'induk:sinode';
    }

    public static function bukuJemaat($jemaatId): string
    {
        return 'jemaat:'.(int) $jemaatId;
    }

    /** Tanggal terakhir yang terkunci, atau null bila belum pernah ditutup. */
    public static function sampai(string $buku): ?Carbon
    {
        if (! array_key_exists($buku, self::$cache)) {
            $nilai = TutupBuku::where('buku', $buku)->latest('id')->value('sampai_tanggal');
            self::$cache[$buku] = $nilai ? Carbon::parse($nilai)->startOfDay() : null;
        }

        return self::$cache[$buku];
    }

    public static function terkunci(string $buku, $tanggal): bool
    {
        $sampai = static::sampai($buku);

        return $sampai !== null && $tanggal !== null && Carbon::parse($tanggal)->startOfDay()->lte($sampai);
    }

    /** Hentikan penyimpanan bila tanggal berada pada periode yang sudah ditutup. */
    public static function pastikanTerbuka(string $buku, $tanggal, string $kolom = 'tanggal'): void
    {
        if (static::terkunci($buku, $tanggal)) {
            throw ValidationException::withMessages([
                $kolom => 'Buku kas sudah ditutup sampai '.static::sampai($buku)->translatedFormat('d F Y')
                    .'. Transaksi pada periode itu tidak dapat ditambah, diubah, atau dihapus. '
                    .'Bila perlu koreksi, minta Bidang 2 membuka kembali periodenya.',
            ]);
        }
    }

    /** Bulan-bulan yang dapat ditutup: setelah periode terkunci sampai bulan lalu (maks. 24 bulan ke belakang). */
    public static function bulanBisaDitutup(string $buku): array
    {
        $akhir = now()->startOfMonth()->subMonth();
        $mulai = static::sampai($buku)?->copy()->addDay()->startOfMonth() ?? $akhir->copy()->subMonths(23);
        $mulai = $mulai->max($akhir->copy()->subMonths(23));

        $hasil = [];
        for ($b = $akhir->copy(); $b->gte($mulai); $b->subMonth()) {
            $hasil[$b->format('Y-m')] = $b->translatedFormat('F Y');
        }

        return $hasil;
    }

    /** Bulan-bulan yang dapat dibuka kembali (yang sudah terkunci, maks. 24 bulan ke belakang). */
    public static function bulanBisaDibuka(string $buku): array
    {
        $sampai = static::sampai($buku);
        if (! $sampai) {
            return [];
        }

        $hasil = [];
        $b = $sampai->copy()->startOfMonth();
        for ($i = 0; $i < 24; $i++, $b->subMonth()) {
            $hasil[$b->format('Y-m')] = $b->translatedFormat('F Y');
        }

        return $hasil;
    }

    public static function tutup(string $buku, Carbon $bulan, ?string $catatan = null): void
    {
        TutupBuku::create([
            'buku' => $buku,
            'aksi' => 'tutup',
            'sampai_tanggal' => $bulan->copy()->endOfMonth()->toDateString(),
            'catatan' => $catatan,
            'user_id' => Auth::id(),
        ]);
        self::$cache = [];
    }

    /** Buka kembali mulai bulan tertentu: periode terkunci mundur ke akhir bulan sebelumnya. */
    public static function buka(string $buku, Carbon $mulaiBulan, string $alasan): void
    {
        TutupBuku::create([
            'buku' => $buku,
            'aksi' => 'buka',
            'sampai_tanggal' => $mulaiBulan->copy()->startOfMonth()->subDay()->toDateString(),
            'catatan' => $alasan,
            'user_id' => Auth::id(),
        ]);
        self::$cache = [];
    }

    public static function bolehMembuka(): bool
    {
        return (bool) Auth::user()?->hasAnyRole(self::PEMBUKA);
    }

    public static function riwayat(string $buku, int $jumlah = 6)
    {
        return TutupBuku::with('user:id,name')->where('buku', $buku)->latest('id')->limit($jumlah)->get();
    }

    public static function lupakan(): void
    {
        self::$cache = [];
    }
}
