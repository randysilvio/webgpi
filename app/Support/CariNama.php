<?php

namespace App\Support;

use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Pencarian nama yang memaafkan cara mengetik: urutan kata bebas, gelar diabaikan, ejaan lama dan baru
 * dianggap sama (Johanis/Yohanis, Oemar/Umar, Christina/Kristina), dan salah ketik kecil tetap ditemukan.
 */
class CariNama
{
    /** Kata yang tidak membedakan orang. */
    private const ABAIKAN = ['pdt', 'pdp', 'vik', 'pnt', 'dkn', 'bpk', 'ibu', 'jemaat', 'klasis', 'gpi'];

    private const EJAAN = ['dj' => 'i', 'tj' => 'k', 'ch' => 'k', 'kh' => 'k', 'oe' => 'u', 'ph' => 'f', 'th' => 't', 'x' => 'ks', 'v' => 'f', 'y' => 'i', 'j' => 'i', 'z' => 's', 'c' => 'k', 'q' => 'k'];

    /** @return string[] */
    public static function kata(?string $teks): array
    {
        $kata = preg_split('/[^a-z0-9]+/', strtolower(Str::ascii((string) $teks)), -1, PREG_SPLIT_NO_EMPTY);

        return array_values(array_diff($kata, self::ABAIKAN));
    }

    /**
     * Baris yang cocok, paling tepat di atas. Hasil "mirip" hanya diberikan bila tidak ada yang tepat.
     *
     * @param  iterable<object>  $baris
     * @param  \Closure  $isi  fn($baris): array{0: ?string nama, 1: ?string keterangan (tempat, jabatan), 2: ?string nomor}
     * @return array{hasil: Collection, mirip: bool}
     */
    public static function saring(string $cari, iterable $baris, \Closure $isi): array
    {
        $cari = array_map(fn ($k) => [$k, static::ejaan($k)], static::kata($cari));
        $tepat = $mirip = [];
        foreach ($baris as $b) {
            [$nama, $keterangan, $nomor] = $isi($b) + [null, null, null];
            $kelompok = [[1.0, static::pasangan($nama)], [0.5, static::pasangan($keterangan)]];
            $nomor = preg_replace('/\D/', '', (string) $nomor);
            [$jumlah, $adaMirip] = [0.0, false];
            foreach ($cari as [$asli, $bunyi]) {
                $nilai = ctype_digit($asli) && $nomor !== '' && str_contains($nomor, $asli) ? 100.0 : 0.0;
                foreach ($kelompok as [$bobot, $kata]) {
                    foreach ($kata as [$k, $e]) {
                        $nilai = max($nilai, $bobot * static::nilai($asli, $bunyi, $k, $e));
                    }
                }
                if ($nilai <= 0) {
                    continue 2;
                }
                $jumlah += $nilai;
                $adaMirip = $adaMirip || $nilai < 25;
            }
            if ($adaMirip) {
                $mirip[] = [$jumlah, $b];
            } else {
                $tepat[] = [$jumlah, $b];
            }
        }
        $pakai = $tepat ?: $mirip;
        usort($pakai, fn ($a, $b) => $b[0] <=> $a[0]); // urutan asal dipertahankan bila nilainya sama

        return ['hasil' => collect(array_column($pakai, 1)), 'mirip' => ! $tepat && $mirip];
    }

    /** 100 sama, 90 awalan, 75 ejaan lain, 55 di tengah kata; di bawah 25 berarti hanya mirip; 0 tidak cocok. */
    private static function nilai(string $cari, string $bunyi, string $kata, string $ejaan): float
    {
        if ($cari === $kata) {
            return 100;
        }
        if (str_starts_with($kata, $cari)) {
            return 90;
        }
        if (ctype_digit($cari)) {
            return 0;
        }
        if (str_starts_with($ejaan, $bunyi)) {
            return 75;
        }
        $n = strlen($bunyi);
        if ($n >= 3 && str_contains($kata, $cari)) {
            return 55;
        }
        if ($n < 4) {
            return 0;
        }
        $beda = min(levenshtein($bunyi, $ejaan), levenshtein($bunyi, substr($ejaan, 0, $n)));

        return $beda <= ($n >= 7 ? 2 : 1) ? 24 - 5 * $beda : 0;
    }

    private static function ejaan(string $kata): string
    {
        $k = preg_replace('/(.)\1+/', '$1', strtr($kata, self::EJAAN));

        return strlen($k) > 3 ? rtrim($k, 'h') : $k;
    }

    /** @return array<int, array{0: string, 1: string}> */
    private static function pasangan(?string $teks): array
    {
        return array_map(fn ($k) => [$k, static::ejaan($k)], static::kata($teks));
    }
}
