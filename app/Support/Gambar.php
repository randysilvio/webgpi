<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

/**
 * Pemeriksaan & pengolahan gambar unggahan (popup, logo tematik) dengan GD bawaan PHP.
 *
 *  - transparan(): apakah tepi gambar benar-benar bening (dibaca dari piksel, bukan sekadar kepala berkas),
 *    sehingga PNG palet bermetadata besar (ekspor Photoshop/Canva) pun terdeteksi.
 *  - sudutPutih(): gambar tidak bening tetapi berlatar putih di sekelilingnya (mis. logo bulat di atas kotak putih).
 *  - hapusLatarPutih(): latar putih yang menyambung ke tepi dijadikan bening (putih di dalam gambar tetap).
 */
class Gambar
{
    /** Sisi terpanjang hasil olahan; popup tampil paling tinggi 82vh sehingga ini sudah tajam. */
    private const SISI_MAKS = 1200;

    public static function transparan(?string $path): bool
    {
        return (bool) static::periksa($path)['transparan'];
    }

    public static function sudutPutih(?string $path): bool
    {
        $p = static::periksa($path);

        return ! $p['transparan'] && $p['putih'];
    }

    /** Hasil pemeriksaan disimpan di cache menurut ukuran & waktu berkas, jadi hanya dihitung sekali. */
    private static function periksa(?string $path): array
    {
        $kosong = ['transparan' => false, 'putih' => false];
        if (! $path) {
            return $kosong;
        }
        $berkas = Storage::disk('public')->path($path);
        if (! is_file($berkas)) {
            return $kosong;
        }

        $kunci = 'gambar:'.md5($path.'|'.filesize($berkas).'|'.filemtime($berkas));
        try {
            return Cache::rememberForever($kunci, fn () => static::hitung($berkas));
        } catch (\Throwable $e) {
            return static::hitung($berkas);
        }
    }

    private static function hitung(string $berkas): array
    {
        $im = static::buka($berkas);
        if (! $im) {
            return ['transparan' => static::kepalaTransparan($berkas), 'putih' => false];
        }

        [$bening, $putih, $total] = [0, 0, 0];
        foreach (static::titikTepi(imagesx($im), imagesy($im)) as [$x, $y]) {
            $c = imagecolorsforindex($im, imagecolorat($im, $x, $y));
            $total++;
            if ($c['alpha'] >= 100) {
                $bening++;
            } elseif (min($c['red'], $c['green'], $c['blue']) >= 235) {
                $putih++;
            }
        }
        imagedestroy($im);

        return [
            'transparan' => $bening >= max(1, (int) floor($total / 4)),
            'putih' => $putih >= (int) ceil($total * .75),
        ];
    }

    /**
     * Jadikan latar putih di sekeliling gambar bening dan simpan sebagai PNG baru.
     * Mengembalikan path baru (berkas lama dihapus), atau null bila gagal.
     */
    public static function hapusLatarPutih(string $path, string $folder = 'popup_ads'): ?string
    {
        $disk = Storage::disk('public');
        $berkas = $disk->path($path);
        $im = is_file($berkas) ? static::buka($berkas) : null;
        if (! $im) {
            return null;
        }
        @set_time_limit(120);

        // Perkecil bila sangat besar agar pengolahan cepat.
        $w = imagesx($im);
        $h = imagesy($im);
        $skala = min(1, self::SISI_MAKS / max($w, $h));
        $lw = max(1, (int) round($w * $skala));
        $lh = max(1, (int) round($h * $skala));
        $kanvas = imagecreatetruecolor($lw, $lh);
        imagealphablending($kanvas, false);
        imagesavealpha($kanvas, true);
        imagefill($kanvas, 0, 0, imagecolorallocatealpha($kanvas, 0, 0, 0, 127));
        imagecopyresampled($kanvas, $im, 0, 0, 0, 0, $lw, $lh, $w, $h);
        imagedestroy($im);

        // Telusuri piksel hampir putih yang menyambung dari tepi (putih di bagian dalam tidak ikut).
        // Penanda memakai string satu byte per piksel dan antrean bilangan, supaya hemat memori.
        $batas = 232;
        $n = $lw * $lh;
        $latar = str_repeat("\0", $n);
        $antre = new \SplFixedArray($n);
        [$kepala, $ekor] = [0, 0];
        $terang = function (int $i) use ($kanvas, $batas, $lw): bool {
            $c = imagecolorsforindex($kanvas, imagecolorat($kanvas, $i % $lw, intdiv($i, $lw)));

            return $c["alpha"] >= 100 || min($c["red"], $c["green"], $c["blue"]) >= $batas;
        };
        $masuk = function (int $i) use (&$latar, $antre, &$ekor, $terang): void {
            if ($latar[$i] === "\0" && $terang($i)) {
                $latar[$i] = "\1";
                $antre[$ekor++] = $i;
            }
        };
        for ($x = 0; $x < $lw; $x++) {
            $masuk($x);
            $masuk(($lh - 1) * $lw + $x);
        }
        for ($y = 0; $y < $lh; $y++) {
            $masuk($y * $lw);
            $masuk($y * $lw + $lw - 1);
        }
        while ($kepala < $ekor) {
            $i = $antre[$kepala++];
            $x = $i % $lw;
            if ($x > 0) $masuk($i - 1);
            if ($x < $lw - 1) $masuk($i + 1);
            if ($i >= $lw) $masuk($i - $lw);
            if ($i + $lw < $n) $masuk($i + $lw);
        }
        if ($ekor === 0) {
            imagedestroy($kanvas);

            return null;
        }

        $bening = imagecolorallocatealpha($kanvas, 255, 255, 255, 127);
        $tepi = [];
        for ($k = 0; $k < $ekor; $k++) {
            $i = $antre[$k];
            $x = $i % $lw;
            $y = intdiv($i, $lw);
            imagesetpixel($kanvas, $x, $y, $bening);
            foreach ([[1, 0], [-1, 0], [0, 1], [0, -1]] as [$dx, $dy]) {
                $nx = $x + $dx;
                $ny = $y + $dy;
                if ($nx >= 0 && $ny >= 0 && $nx < $lw && $ny < $lh && $latar[$ny * $lw + $nx] === "\0") {
                    $tepi[$ny * $lw + $nx] = true;
                }
            }
        }
        unset($antre, $latar);
        // Haluskan pinggiran: piksel terang di batas dibuat setengah bening agar tidak ada lingkar putih.
        foreach ($tepi as $i => $_) {
            $x = $i % $lw;
            $y = intdiv($i, $lw);
            $c = imagecolorsforindex($kanvas, imagecolorat($kanvas, $x, $y));
            $min = min($c["red"], $c["green"], $c["blue"]);
            if ($min > 190) {
                $alpha = (int) min(110, round(($min - 190) / ($batas - 190) * 110));
                imagesetpixel($kanvas, $x, $y, imagecolorallocatealpha($kanvas, $c["red"], $c["green"], $c["blue"], max($c["alpha"], $alpha)));
            }
        }
        $baru = trim($folder, '/').'/'.pathinfo($path, PATHINFO_FILENAME).'-bening-'.substr(md5((string) microtime(true)), 0, 6).'.png';
        ob_start();
        imagepng($kanvas, null, 6);
        $isi = ob_get_clean();
        imagedestroy($kanvas);
        if (! $isi || ! $disk->put($baru, $isi)) {
            return null;
        }
        $disk->delete($path);

        return $baru;
    }

    /** Titik pemeriksaan di sepanjang tepi (sudut, tengah sisi, dan beberapa titik di antaranya). */
    private static function titikTepi(int $w, int $h): array
    {
        $titik = [];
        foreach ([0, .1, .25, .5, .75, .9, 1] as $t) {
            $x = (int) min($w - 1, round(($w - 1) * $t));
            $y = (int) min($h - 1, round(($h - 1) * $t));
            $titik[] = [$x, 0];
            $titik[] = [$x, $h - 1];
            $titik[] = [0, $y];
            $titik[] = [$w - 1, $y];
        }

        return $titik;
    }

    private static function buka(string $berkas)
    {
        if (! extension_loaded('gd')) {
            return null;
        }
        $info = @getimagesize($berkas);
        $im = match ($info[2] ?? null) {
            IMAGETYPE_PNG => @imagecreatefrompng($berkas),
            IMAGETYPE_JPEG => @imagecreatefromjpeg($berkas),
            IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($berkas) : null,
            default => null,
        };
        if ($im && ! imageistruecolor($im)) {
            imagepalettetotruecolor($im);
        }
        if ($im) {
            imagealphablending($im, false);
            imagesavealpha($im, true);
        }

        return $im ?: null;
    }

    /** Cadangan tanpa GD: baca potongan PNG sampai IDAT (seluruh berkas, bukan hanya 4 KB awal). */
    private static function kepalaTransparan(string $berkas): bool
    {
        $f = @fopen($berkas, 'rb');
        if (! $f) {
            return false;
        }
        $kepala = fread($f, 33);
        if (! str_starts_with($kepala, "\x89PNG")) {
            fclose($f);

            return false;
        }
        if (in_array(ord($kepala[25] ?? "\0"), [4, 6], true)) {
            fclose($f);

            return true;
        }
        while (! feof($f) && ($len = fread($f, 8)) && strlen($len) === 8) {
            $panjang = unpack('N', substr($len, 0, 4))[1];
            $jenis = substr($len, 4, 4);
            if ($jenis === 'tRNS') {
                fclose($f);

                return true;
            }
            if ($jenis === 'IDAT' || $jenis === 'IEND') {
                break;
            }
            fseek($f, $panjang + 4, SEEK_CUR);
        }
        fclose($f);

        return false;
    }
}
