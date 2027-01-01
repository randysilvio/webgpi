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

    /** Warna pembeda bagi klasis yang warnanya belum dipilih (masih warna bawaan). */
    private const WARNA_PEMBEDA = [
        '#1D4E89', '#B3392F', '#2F7D4F', '#C98A1B', '#6B3F87', '#1C8C93', '#A8497A', '#7A5230',
        '#7E9A2B', '#4C5B6B', '#D9703A', '#5A7FC0', '#7C1F3A', '#4FA88A', '#A79BC9', '#C9B458',
        '#E3A6A1', '#1F4D3A', '#9CC7E0', '#8F3F12', '#C3D69B', '#3A2F6B', '#D65F8C', '#5E6B2A',
    ];

    private const MAKS_BIDANG = 200;

    public static function adaKolomArsiran(): bool
    {
        static $ada = null;

        return $ada ??= Schema::hasColumn('klasis', 'arsiran_peta');
    }

    /** Penanda "titik masih perkiraan" pada klasis dan jemaat. */
    public static function adaKolomPerkiraan(string $tabel): bool
    {
        static $ada = [];

        return $ada[$tabel] ??= Schema::hasColumn($tabel, 'titik_perkiraan');
    }

    /** Koordinat satu isian "lintang, bujur" (koma desimal diterima: "-2,93; 132,30"); null bila tidak sah. */
    public static function titik(?string $nilai): ?array
    {
        $nilai = trim((string) $nilai);
        $bagian = preg_split('/\s*;\s*|\s*,\s+|\s+/', $nilai);
        if (count($bagian) !== 2) {
            $bagian = explode(',', $nilai);
        }
        if (count($bagian) !== 2) {
            return null;
        }
        [$lat, $lng] = [self::angka($bagian[0]), self::angka($bagian[1])];

        return $lat !== null && $lng !== null && abs($lat) <= 90 && abs($lng) <= 180 ? [round($lat, 6), round($lng, 6)] : null;
    }

    /** Jemaat satu klasis berurutan kode untuk pin dan daftar cetakan; lat/lng null bila belum bertitik. */
    private static function jemaat(Klasis $k): array
    {
        return $k->jemaat->sortBy('kode_jemaat', SORT_NATURAL)->values()->map(function ($j, $i) {
            $titik = self::titik($j->koordinat_gps);

            return [
                'no' => $i + 1,
                'nama' => $j->nama_jemaat,
                'alamat' => $j->alamat_gereja,
                'lat' => $titik[0] ?? null,
                'lng' => $titik[1] ?? null,
                'perkiraan' => (bool) $j->titik_perkiraan,
                'lihat' => route('admin.jemaat.show', $j->id),
            ];
        })->all();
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

    /**
     * Warna tampilan tiap klasis [id => warna]. Klasis yang belum dipilihkan warna diberi warna pembeda
     * agar daftar dan peta (terutama cetakan) dapat dicocokkan; data klasis tidak diubah.
     * Dihitung dari semua klasis supaya warnanya sama di peta sinode, klasis, dan cetakan.
     */
    private static function warnaTampilan(): array
    {
        $warna = Klasis::orderBy('id')->pluck('warna_peta', 'id')->map(fn ($w) => strtoupper(self::warna($w)));
        $belum = $warna->filter(fn ($w) => $w === self::WARNA_BAWAAN);
        $terpakai = $warna->diff([self::WARNA_BAWAAN])->all();
        $sisa = array_values(array_diff(self::WARNA_PEMBEDA, $terpakai)) ?: self::WARNA_PEMBEDA;

        foreach ($belum->keys() as $i => $id) {
            $warna[$id] = $sisa[$i % count($sisa)];
        }

        return $warna->all();
    }

    /**
     * Peta siluet Tanah Papua untuk beranda publik (SVG, tanpa peta luar): daratan serta wilayah dan titik tiap klasis.
     * Wilayah diambil dari arsiran klasis, atau dari kabupaten/kota yang tercatat bila belum diarsir.
     *
     * @return array{lebar: int, tinggi: int, daratan: string, klasis: array<int, array{d: ?string, x: ?float, y: ?float}>}|null
     */
    public static function siluet(Collection $klasis): ?array
    {
        $berkas = public_path('peta/papua-kab.geojson');
        $fitur = is_file($berkas) ? (json_decode((string) file_get_contents($berkas), true)['features'] ?? []) : [];
        if (! $fitur) {
            return null;
        }

        [$barat, $utara, $timur, $selatan, $lebar] = [128.7, 1.3, 141.1, -9.3, 1000];
        $skala = $lebar / ($timur - $barat);
        $titik = fn ($t) => [round(($t[0] - $barat) * $skala, 1), round(($utara - $t[1]) * $skala, 1)];
        $jalur = function (array $geo) use ($titik): string {
            $d = '';
            foreach ($geo['type'] === 'Polygon' ? [$geo['coordinates']] : $geo['coordinates'] as $poligon) {
                $cincin = self::sederhanakan(array_map($titik, $poligon[0] ?? []), 1.1);
                $x = array_column($cincin, 0);
                // Pulau yang terlalu kecil untuk terlihat dilewati.
                if (count($cincin) >= 4 && max($x) - min($x) > 2.5) {
                    $d .= 'M'.implode('L', array_map(fn ($t) => $t[0].' '.$t[1], array_slice($cincin, 0, -1))).'Z';
                }
            }

            return $d;
        };

        $kabupaten = [];
        foreach ($fitur as $f) {
            $kabupaten[self::kunciKabupaten($f['properties']['NAME_2'])] = $jalur($f['geometry']);
        }

        $hasil = [];
        foreach ($klasis as $k) {
            $arsiran = self::adaKolomArsiran() && $k->arsiran_peta ? json_decode($k->arsiran_peta, true) : null;
            $d = implode('', array_map(fn ($f) => $jalur($f['geometry']), $arsiran['features'] ?? []))
                ?: ($kabupaten[self::kunciKabupaten((string) $k->kabupaten_kota)] ?? null);
            [$lat, $lng] = [self::angka($k->latitude), self::angka($k->longitude)];
            $diPeta = $lat !== null && $lng !== null && $lng > $barat && $lng < $timur && $lat < $utara && $lat > $selatan;
            [$x, $y] = $diPeta ? $titik([$lng, $lat]) : [null, null];
            if ($d || $diPeta) {
                $hasil[$k->id] = ['d' => $d, 'x' => $x, 'y' => $y];
            }
        }

        return ['lebar' => $lebar, 'tinggi' => (int) round(($utara - $selatan) * $skala), 'daratan' => implode('', $kabupaten), 'klasis' => $hasil];
    }

    /** "Kab. Fakfak", "Kota Sorong", dan "Fakfak" dicocokkan menurut namanya saja, sama seperti peta di panel admin. */
    private static function kunciKabupaten(string $nama): string
    {
        return preg_replace('/[^a-z]/', '', preg_replace('/^(kabupaten|kab\.?|kotamadya|kota)\s+/', '', mb_strtolower(trim($nama))));
    }

    /** Douglas-Peucker: buang titik yang menyimpang kurang dari $batas satuan gambar. */
    private static function sederhanakan(array $t, float $batas): array
    {
        $n = count($t);
        if ($n < 5) {
            return $t;
        }
        $simpan = [0 => true, $n - 1 => true];
        $tumpuk = [[0, $n - 1]];
        while ($tumpuk) {
            [$a, $b] = array_pop($tumpuk);
            [$dx, $dy] = [$t[$b][0] - $t[$a][0], $t[$b][1] - $t[$a][1]];
            $panjang = hypot($dx, $dy);
            [$jauh, $di] = [0.0, 0];
            for ($i = $a + 1; $i < $b; $i++) {
                [$px, $py] = [$t[$i][0] - $t[$a][0], $t[$i][1] - $t[$a][1]];
                $jarak = $panjang > 0 ? abs($px * $dy - $py * $dx) / $panjang : hypot($px, $py);
                if ($jarak > $jauh) {
                    [$jauh, $di] = [$jarak, $i];
                }
            }
            if ($jauh > $batas) {
                $simpan[$di] = true;
                array_push($tumpuk, [$a, $di], [$di, $b]);
            }
        }
        ksort($simpan);

        return array_values(array_intersect_key($t, $simpan));
    }

    /** Data klasis siap pakai di peta (JS). */
    public static function data(Collection $klasis, bool $bisaAtur = false): array
    {
        $warna = $klasis->isEmpty() ? [] : self::warnaTampilan();

        return $klasis->values()->map(function (Klasis $k) use ($bisaAtur, $warna) {
            $lat = self::angka($k->latitude);
            $lng = self::angka($k->longitude);
            $arsiran = self::adaKolomArsiran() && $k->arsiran_peta ? json_decode($k->arsiran_peta, true) : null;

            return [
                'id' => $k->id,
                'nama' => $k->nama_klasis,
                'pusat' => $k->pusat_klasis,
                'kabupaten' => $k->kabupaten_kota,
                'warna' => $warna[$k->id] ?? self::warna($k->warna_peta),
                'lat' => $lat !== null && abs($lat) <= 90 ? $lat : null,
                'lng' => $lng !== null && abs($lng) <= 180 ? $lng : null,
                'arsiran' => is_array($arsiran) ? $arsiran : null,
                'perkiraan' => (bool) $k->titik_perkiraan,
                'jemaat' => $k->jemaat_count ?? null,
                'pin' => $k->relationLoaded('jemaat') ? self::jemaat($k) : [],
                'lihat' => route('admin.klasis.show', $k->id),
                'atur' => $bisaAtur ? route('admin.klasis.edit', $k->id) : null,
            ];
        })->all();
    }
}
