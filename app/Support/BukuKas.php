<?php

namespace App\Support;

use App\Models\Klasis;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * Menentukan "buku" keuangan induk (BKU & APB) yang sedang dibuka.
 *  - Buku Sinode : klasis_id = null, jemaat_id = null
 *  - Buku Klasis : klasis_id = X,    jemaat_id = null
 * Kas jemaat dikelola terpisah di modul Kas Jemaat (TransaksiJemaat).
 */
class BukuKas
{
    /** Buku milik kantor pengguna (tempat ia mencatat). */
    public static function milikPengguna(): array
    {
        return Wilayah::level() === 'klasis'
            ? ['klasis_id' => Wilayah::klasisId(), 'jemaat_id' => null]
            : ['klasis_id' => null, 'jemaat_id' => null];
    }

    /** Buku yang dibuka: pengguna sinode boleh memilih klasis (?klasis_id=), lainnya selalu buku sendiri. */
    public static function dariRequest(Request $request): array
    {
        if (Wilayah::isSinode() && $request->filled('klasis_id')) {
            return ['klasis_id' => (int) $request->klasis_id, 'jemaat_id' => null];
        }

        return static::milikPengguna();
    }

    public static function milikSendiri(array $buku): bool
    {
        if (Wilayah::level() === 'none') {
            return false;
        }

        $milik = static::milikPengguna();

        return (int) $milik['klasis_id'] === (int) ($buku['klasis_id'] ?? 0)
            && empty($buku['jemaat_id']);
    }

    public static function scope(Builder $query, array $buku): Builder
    {
        if (Wilayah::level() === 'none') {
            return $query->whereRaw('1 = 0');
        }

        return $query->where('klasis_id', $buku['klasis_id'])->whereNull('jemaat_id');
    }

    public static function nama(array $buku): string
    {
        if (! $buku['klasis_id']) {
            return 'Kantor Sinode';
        }

        return 'Klasis '.preg_replace('/^Klasis\s+/i', '', Klasis::whereKey($buku['klasis_id'])->value('nama_klasis') ?? '-');
    }

    /** Pilihan buku untuk pengguna sinode (dropdown). */
    public static function pilihan(): array
    {
        if (! Wilayah::isSinode()) {
            return [];
        }

        return ['' => 'Kantor Sinode'] + Klasis::orderBy('nama_klasis')->pluck('nama_klasis', 'id')->map(fn ($n) => 'Klasis '.preg_replace('/^Klasis\s+/i', '', $n))->all();
    }
}
