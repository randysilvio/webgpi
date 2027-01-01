<?php

namespace App\Support;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

/**
 * Satu lembar cetak bagan struktur sebagai SVG utuh: kop, judul, bagan, dan tanda air logo.
 * Garis dan tulisan berupa vektor sehingga tajam pada ukuran berapa pun; hanya foto dan logo yang punya batas resolusi.
 */
class LembarBagan
{
    /** kode => [nama, lebar cm, tinggi cm, dpi unduhan JPG, kegunaan] */
    public const UKURAN = [
        'f4' => ['F4', 33, 21.59, 300, 'Lampiran laporan dan arsip'],
        'a3' => ['A3', 42, 29.7, 300, 'Papan pengumuman kecil'],
        'a2' => ['A2', 59.4, 42, 300, 'Ruang kantor'],
        '90x60' => ['60 × 90 cm', 90, 60, 200, 'Ruang kantor, dibingkai'],
        'a0' => ['A0', 118.9, 84.1, 150, 'Ruang rapat'],
        '150x100' => ['1 × 1,5 m', 150, 100, 150, 'Aula dan ruang sidang (disarankan)'],
        '300x200' => ['2 × 3 m', 300, 200, 100, 'Spanduk / baliho'],
    ];

    /** Ketajaman foto paling rendah yang masih baik: dilihat dekat (sampai A2) dan dilihat dari jauh. */
    private const DPI_DEKAT = 150;

    private const DPI_JAUH = 72;

    private const T = 1000;   // tinggi lembar dalam satuan gambar

    /** @var string[] */
    private array $kurangTajam = [];

    private string $svg = '';

    private function __construct(private string $ukuran)
    {
    }

    /**
     * @param  \Closure(float): array  $bagan  menerima rasio bidang, mengembalikan keluaran BaganStruktur
     */
    public static function buat(string $ukuran, array $kop, string $judul, \Closure $bagan): self
    {
        $l = new self($ukuran);
        $l->susun($kop, $judul, $bagan);

        return $l;
    }

    public function svg(): string
    {
        return $this->svg;
    }

    /** Nama pemilik foto (atau "Logo gereja") yang resolusinya kurang untuk ukuran ini. @return string[] */
    public function kurangTajam(): array
    {
        return $this->kurangTajam;
    }

    private function susun(array $kop, string $judul, \Closure $bagan): void
    {
        [, $cmL, $cmT] = self::UKURAN[$this->ukuran];
        $h = self::T;
        $w = $h * $cmL / $cmT;
        $u = $h / 22.2;   // satu "cm" pada lembar F4; seluruh ukuran ikut membesar sebanding
        $px = $u * 1.0;

        // ---- Kop: isi sama dengan kop surat resmi (App\Support\Kop), ditata untuk lembar mendatar.
        $baris = array_values(array_filter([
            [mb_strtoupper($kop['gereja']), .66, 700],
            [mb_strtoupper($kop['keanggotaan']), .35, 700],
            [mb_strtoupper($kop['badan']), .55, 700],
            [mb_strtoupper((string) ($kop['sub'] ?? '')), .42, 700],
            [collect([$kop['alamat'] ?? null, $kop['kontak'] ?? null])->filter()->implode(' · '), .39, 400],
        ], fn ($b) => $b[0] !== ''));
        $tLogo = 2.45 * $u;
        $tTeks = collect($baris)->sum(fn ($b) => $b[1] * 1.17) * $u;
        $atas = .75 * $u;
        $tKop = max($tLogo, $tTeks);
        $isi = '';
        $y = $atas + ($tKop - $tTeks) / 2;
        $terlebar = 0;
        foreach ($baris as [$teks, $uk, $tebal]) {
            $y += $uk * 1.17 * $u;
            $isi .= '<text x="'.round($w / 2, 1).'" y="'.round($y - .27 * $uk * $u, 1).'" font-size="'.round($uk * $u, 2).'" font-weight="'.$tebal.'" text-anchor="middle">'.e($teks).'</text>';
            $terlebar = max($terlebar, $this->lebar($teks) * $uk * $u);
        }
        $logo = $kop['logo'] ?? null;
        $gambar = fn (float $x, float $y, float $s, string $tambah = '') => '<image href="'.e($logo).'" x="'.round($x, 1).'" y="'.round($y, 1).'" width="'.round($s, 1).'" height="'.round($s, 1).'" preserveAspectRatio="xMidYMid meet"'.$tambah.'/>';
        if ($logo) {
            $isi .= $gambar(max($px, $w / 2 - $terlebar / 2 - .7 * $u - $tLogo), $atas + ($tKop - $tLogo) / 2, $tLogo);
        }
        $y = $atas + $tKop + .2 * $u;
        $garis = fn (float $y, float $t) => '<rect x="'.round($px, 1).'" y="'.round($y, 2).'" width="'.round($w - 2 * $px, 1).'" height="'.round($t * $u, 2).'" fill="#000"/>';
        $isi .= $garis($y, .085).$garis($y + .17 * $u, .028);
        $y += .2 * $u + .3 * $u;

        // ---- Judul
        $ukJudul = min(.45 * $u, ($w - 2 * $px) / max(1, $this->lebar(mb_strtoupper($judul)) * 1.06));
        $y += $ukJudul * .8;
        $isi .= '<text x="'.round($w / 2, 1).'" y="'.round($y, 1).'" font-family="Arial, Helvetica, sans-serif" font-size="'.round($ukJudul, 2).'" font-weight="700" text-anchor="middle">'.e(mb_strtoupper($judul)).'</text>';
        $y += .32 * $u;

        // ---- Bagan, dihitung untuk bidang yang tersisa sehingga memenuhi lembar.
        $bw = $w - 2 * $px;
        $bh = $h - $y - .7 * $u;
        $b = $bagan($bw / $bh);
        $skala = min($bw / $b['lebar'], $bh / $b['tinggi']);
        $bx = $px + ($bw - $b['lebar'] * $skala) / 2;
        $by = $y + ($bh - $b['tinggi'] * $skala) / 2;

        $air = '';
        if ($logo) {
            $s = $h * .8;
            $air = $gambar(($w - $s) / 2, $y + ($h - $y - $s) / 2, $s, ' opacity=".06"');
        }

        $this->svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 '.round($w, 1).' '.$h.'" width="'.$cmL.'cm" height="'.$cmT.'cm" font-family="\'Times New Roman\', Times, serif" role="img" aria-label="'.e($judul).'">'
            .'<defs>'.$b['defs'].'</defs><rect width="100%" height="100%" fill="#fff"/>'.$air.$isi
            .'<g transform="translate('.round($bx, 2).' '.round($by, 2).') scale('.round($skala, 5).')" font-family="Arial, Helvetica, sans-serif">'.$b['isi'].'</g></svg>';

        $this->periksa($b['foto'], $skala * $cmT / $h, $logo, $tLogo * $cmT / $h);
    }

    /** Bandingkan piksel foto dengan ukuran cetaknya. */
    private function periksa(Collection $foto, float $cmPerSatuan, ?string $logo, float $cmLogo): void
    {
        $min = self::UKURAN[$this->ukuran][2] <= 42 ? self::DPI_DEKAT : self::DPI_JAUH;
        if ($logo && ($p = @getimagesizefromstring((string) base64_decode(substr($logo, (int) strpos($logo, ',') + 1)))) && max($p[0], $p[1]) / ($cmLogo / 2.54) < $min) {
            $this->kurangTajam[] = 'Logo gereja';
        }
        foreach ($foto as [$nama, $path, $l, $t]) {
            $p = @getimagesize(Storage::disk('public')->path($path));
            // Foto dipotong memenuhi kotaknya, jadi sisi yang paling "tertarik" menentukan ketajaman.
            if ($p && min($p[0] / $l, $p[1] / $t) / $cmPerSatuan * 2.54 < $min) {
                $this->kurangTajam[] = $nama;
            }
        }
        $this->kurangTajam = array_values(array_unique($this->kurangTajam));
    }

    /** Perkiraan lebar teks Times tebal untuk ukuran huruf 1. */
    private function lebar(string $teks): float
    {
        $n = 0;
        foreach (mb_str_split($teks) as $c) {
            $n += str_contains(' .,I()-·:', $c) ? .33 : (mb_strtoupper($c) === $c ? .71 : .47);
        }

        return $n;
    }
}
