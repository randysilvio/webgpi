<?php

namespace App\Support;

use App\Models\Klasis;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

/**
 * Peta wilayah pelayanan klasis.
 *
 * Tiap klasis ditandai dengan titik kantor (latitude/longitude) dan/atau arsiran wilayah:
 * kabupaten yang dipilih utuh atau bidang yang digambar sendiri (disimpan sebagai GeoJSON).
 * Bila belum diarsir, peta memakai kabupaten_kota lama sebagai cadangan.
 */
class PetaWilayah
{
    public const WARNA_BAWAAN = '#3B82F6';

    private const MAKS_BIDANG = 200;

    public static function adaKolomArsiran(): bool
    {
        static $ada = null;

        return $ada ??= Schema::hasColumn('klasis', 'arsiran_peta');
    }

    /**
     * Bersihkan GeoJSON kiriman peramban: hanya Polygon/MultiPolygon dengan koordinat sah,
     * dibulatkan 5 desimal (~1 m). Mengembalikan null bila tidak ada arsiran.
     */
    public static function bersihkan(?string $json): ?string
    {
        if ($json === null || trim($json) === '') {
            return null;
        }

        $data = json_decode($json, true);
        if (! is_array($data)) {
            return null;
        }

        $fitur = match ($data['type'] ?? null) {
            'FeatureCollection' => $data['features'] ?? [],
            'Feature' => [$data],
            'Polygon', 'MultiPolygon' => [['type' => 'Feature', 'geometry' => $data]],
            default => [],
        };

        $hasil = [];
        foreach (array_slice(is_array($fitur) ? $fitur : [], 0, self::MAKS_BIDANG) as $f) {
            $geo = is_array($f) ? ($f['geometry'] ?? null) : null;
            $jenis = $geo['type'] ?? null;
            if (! in_array($jenis, ['Polygon', 'MultiPolygon'], true)) {
                continue;
            }
            $koordinat = $jenis === 'Polygon'
                ? self::poligon($geo['coordinates'] ?? null)
                : array_values(array_filter(array_map([self::class, 'poligon'], is_array($geo['coordinates'] ?? null) ? $geo['coordinates'] : [])));
            if (! $koordinat) {
                continue;
            }

            $properti = [];
            $kab = $f['properties']['kabupaten'] ?? null;
            if (is_string($kab) && $kab !== '') {
                $properti['kabupaten'] = mb_substr(strip_tags($kab), 0, 100);
            }

            $hasil[] = ['type' => 'Feature', 'properties' => (object) $properti, 'geometry' => ['type' => $jenis, 'coordinates' => $koordinat]];
        }

        return $hasil ? json_encode(['type' => 'FeatureCollection', 'features' => $hasil], JSON_UNESCAPED_UNICODE) : null;
    }

    /** Satu poligon = daftar cincin; tiap cincin minimal 4 titik [bujur, lintang]. */
    private static function poligon($cincin): ?array
    {
        if (! is_array($cincin)) {
            return null;
        }
        $hasil = [];
        foreach ($cincin as $c) {
            if (! is_array($c)) {
                continue;
            }
            $titik = [];
            foreach ($c as $t) {
                if (is_array($t) && isset($t[0], $t[1]) && is_numeric($t[0]) && is_numeric($t[1])
                    && abs((float) $t[0]) <= 180 && abs((float) $t[1]) <= 90) {
                    $titik[] = [round((float) $t[0], 5), round((float) $t[1], 5)];
                }
            }
            if (count($titik) >= 4) {
                $hasil[] = $titik;
            }
        }

        return $hasil ?: null;
    }

    /** Angka koordinat dari isian (menerima koma desimal). */
    public static function angka($nilai): ?float
    {
        if ($nilai === null || trim((string) $nilai) === '') {
            return null;
        }
        $nilai = str_replace(',', '.', trim((string) $nilai));

        return is_numeric($nilai) ? (float) $nilai : null;
    }

    public static function warna(?string $warna): string
    {
        return is_string($warna) && preg_match('/^#[0-9a-fA-F]{6}$/', $warna) ? $warna : self::WARNA_BAWAAN;
    }

    /** Data klasis siap pakai di peta (JS). */
    public static function data(Collection $klasis, bool $bisaAtur = false): array
    {
        return $klasis->values()->map(function (Klasis $k, $i) use ($bisaAtur) {
            $lat = self::angka($k->latitude);
            $lng = self::angka($k->longitude);
            $arsiran = self::adaKolomArsiran() && $k->arsiran_peta ? json_decode($k->arsiran_peta, true) : null;

            return [
                'no' => $i + 1,
                'id' => $k->id,
                'nama' => $k->nama_klasis,
                'pusat' => $k->pusat_klasis,
                'kabupaten' => $k->kabupaten_kota,
                'warna' => self::warna($k->warna_peta),
                'lat' => $lat !== null && abs($lat) <= 90 ? $lat : null,
                'lng' => $lng !== null && abs($lng) <= 180 ? $lng : null,
                'arsiran' => is_array($arsiran) ? $arsiran : null,
                'jemaat' => $k->jemaat_count ?? null,
                'lihat' => route('admin.klasis.show', $k->id),
                'atur' => $bisaAtur ? route('admin.klasis.edit', $k->id) : null,
            ];
        })->all();
    }
}
