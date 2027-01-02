<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;

/**
 * Formulir "ubah" bisa dikirim lama setelah dibuka (antrean tanpa sinyal, atau dua petugas sekaligus).
 * Formulir membawa sidik isi kolom saat dibuka (input _awal), sehingga saat disimpan:
 *  - kolom yang tidak disentuh pengguna ini tetapi sudah diubah orang lain tidak dikembalikan ke isi lama;
 *  - kolom yang diubah keduanya dengan isi berbeda dilaporkan sebagai bentrok.
 */
class SuntingBersama
{
    public static function potret(Model $m): string
    {
        return json_encode(array_map([static::class, 'sidik'], array_intersect_key($m->getAttributes(), array_flip($m->getFillable()))));
    }

    /**
     * @return array{0: array, 1: string[]} [isian yang boleh disimpan, kolom yang bentrok]
     */
    public static function saring(Model $m, array $isi, ?string $awal): array
    {
        $awal = json_decode((string) $awal, true);
        if (! is_array($awal)) {
            return [$isi, []]; // formulir versi lama
        }
        $bentrok = [];
        foreach ($isi as $kolom => $nilai) {
            $kini = static::sidik($m->getAttributes()[$kolom] ?? null);
            if (! isset($awal[$kolom]) || $awal[$kolom] === $kini) {
                continue;
            }
            $baru = static::sidik($nilai);
            if ($baru === $awal[$kolom]) {
                unset($isi[$kolom]);
            } elseif ($baru !== $kini) {
                $bentrok[] = $kolom;
            }
        }

        return [$isi, $bentrok];
    }

    private static function sidik(mixed $nilai): string
    {
        $teks = mb_strtolower(trim($nilai instanceof \DateTimeInterface ? $nilai->format('Y-m-d') : (is_bool($nilai) ? (string) (int) $nilai : (string) $nilai)));

        return hash('crc32b', preg_replace(['/^(\d{4}-\d\d-\d\d) 00:00:00$/', '/\r\n/'], ['$1', "\n"], $teks));
    }
}
