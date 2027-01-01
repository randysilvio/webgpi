<?php

namespace App\Support;

use App\Models\StrukturOrganisasi as S;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

/**
 * Menggambar bagan struktur (SVG) menurut bagan Tata Gereja GPI Papua hal. 187-190 dengan lima jenis garis hubungan.
 *
 * Ukuran kolom dan jarak baris menyesuaikan perbandingan sisi kertas, sehingga bagan memenuhi halaman baik untuk
 * susunan lengkap maupun jemaat kecil. Jenis garis dibedakan warna DAN pola agar terbaca bila dicetak hitam putih.
 */
class BaganStruktur
{
    /** jenis => [label, warna, pola putus-putus, tebal, geser dari garis komando] */
    public const GARIS = [
        'komando' => ['Komando / Pelayanan', '#15171c', '', 3.2, 0],
        'pengawasan' => ['Pengawasan', '#2563c9', '16 5 3 5 3 5', 2.2, -18],
        'tanggung' => ['Pertanggungjawaban', '#d9650b', '14 5 3 5', 2.2, -9],
        'koordinasi' => ['Koordinasi / Konsultasi', '#1f8a4c', '8 5', 2.2, 9],
        'staf' => ['Staf', '#89690b', '2.5 4', 2.6, 0],
    ];

    private const HITAM = '#15171c';

    private const PUDAR = '#6b7280';

    private const BIRU = '#14306e';

    private string $garis = '';

    private string $kotak = '';

    private int $nomor = 0;

    /** @var array<int, array{0:string, 1:string, 2:float, 3:float}> [nama, berkas, lebar, tinggi] untuk pemeriksaan ketajaman */
    private array $daftarFoto = [];

    /**
     * @param  float  $kolom  lebar satu kolom bagan
     * @param  float  $v  pengali jarak dan tinggi baris
     * @param  bool  $templat  nama dan foto berupa ruang isian kosong
     */
    private function __construct(private bool $foto, private float $kolom = 380, private float $v = 1, private bool $templat = false)
    {
    }

    /** @param  float  $rasio  lebar : tinggi bidang cetak */
    public static function majelis(Collection $baris, string $lingkup, bool $foto = true, float $rasio = 1.75, bool $templat = false): array
    {
        return self::penuhi($foto, $templat, $rasio, 380, fn (self $b) => $b->gambarMajelis($baris, $lingkup));
    }

    public static function kantor(Collection $baris, bool $foto = true, float $rasio = 1.75, bool $templat = false): array
    {
        return self::penuhi($foto, $templat, $rasio, 430, fn (self $b) => $b->gambarKantor($baris));
    }

    /** Gambar dengan ukuran dasar, lalu lebarkan kolom atau renggangkan baris sampai bidang cetak terisi. */
    private static function penuhi(bool $foto, bool $templat, float $rasio, float $kolom, \Closure $gambar): array
    {
        $v = 1.0;
        for ($i = 0; $i < 4; $i++) {
            $b = new self($foto, $kolom, $v, $templat);
            [$w, $h] = $gambar($b);
            $beda = ($w / $h) / $rasio;
            if (abs($beda - 1) < .01) {
                break;
            }
            if ($beda < 1 && $v <= 1) {
                $kolom /= $beda;
            } else {
                $v = max(1, min(2.1, $v * $beda));
            }
        }

        return $b->hasil($w, $h);
    }

    // ------------------------------------------------------------------ susunan

    /** @return array{0:float, 1:float} lebar dan tinggi */
    private function gambarMajelis(Collection $baris, string $lingkup): array
    {
        $v = $this->v;
        $kol = $this->kolom;
        $lebar = $kol - 46;
        $majelis = $baris->where('badan', S::MAJELIS[$lingkup]);
        $unit = $baris->where('badan', S::BADAN_BIDANG);
        $satu = fn (string $j) => $majelis->firstWhere('jabatan', $j);
        $bendahara = $baris->where('badan', S::BADAN_BENDAHARA)->firstWhere('jabatan', 'Bendahara') ?? $satu('Bendahara');
        $baku = array_merge(array_column(S::SUSUNAN_BAKU[$lingkup], 0), ['Bendahara']);
        $anggota = $majelis->filter(fn ($s) => $s->jabatan === 'Anggota' || ! in_array($s->jabatan, $baku, true))->values();
        $staf = $unit->where('jabatan', 'Staf Tata Usaha')->values();

        // Cabang: wakil ketua beserta bidang yang dibinanya (WK III membina dua bidang).
        $cabang = [];
        foreach (array_keys(S::BIDANG_WAKIL) as $wk) {
            $bidang = [];
            foreach (S::BIDANG as $nama => [$pembina]) {
                $sub = $unit->where('bidang', $nama)->values();
                $kepala = $unit->firstWhere('jabatan', $nama);
                if ($pembina === $wk && ($kepala || $sub->isNotEmpty())) {
                    $bidang[] = [$nama, $kepala, $sub];
                }
            }
            if ($satu($wk) || $bidang) {
                $cabang[] = ['wakil' => $satu($wk), 'nama' => $wk, 'bidang' => $bidang, 'lebar' => max(1, count($bidang))];
            }
        }

        // Bagi cabang ke kiri dan kanan garis tengah supaya seimbang.
        $jumlah = array_sum(array_column($cabang, 'lebar'));
        [$kiri, $kanan, $isi] = [[], [], 0];
        foreach ($cabang as $c) {
            if (! $kanan && $isi + $c['lebar'] <= (int) ceil($jumlah / 2)) {
                $kiri[] = $c;
                $isi += $c['lebar'];
            } else {
                $kanan[] = $c;
            }
        }
        $sisi = max(2, $isi, $jumlah - $isi);
        $w = (2 * $sisi + 1) * $kol;
        $tengah = $w / 2;
        $ujung = $kol / 2;
        $tk = 104 * $v;                                  // tinggi kotak pimpinan
        $wKetua = min($lebar * 1.16, 2 * ($kol - $lebar / 2 - 34));
        $tKetua = 142 * $v;

        // ---- Baris atas: Ketua, Penghentar Jemaat, Bendahara, BP, BPP
        $y0 = 6;
        $this->kartu($tengah, $y0, 'Ketua', $satu('Ketua'), 'utama', $wKetua, $tKetua);
        $bawahKetua = $y0 + $tKetua;
        $bawahAtas = $bawahKetua;
        [$tepiKiri, $tepiKanan] = [$tengah - $wKetua / 2, $tengah + $wKetua / 2];
        $yKoord = $y0 + 24 * $v;
        $bpp = $baris->where('badan', 'BPP');
        // Tanpa cabang di kanan, BPP diturunkan mengisi sisi kanan bagan.
        $bppTurun = $kanan === [];

        if ($lingkup === 'sinode') {
            $bawahAtas = max($bawahAtas, $this->daftar($ujung, $y0, 'Badan Pertimbangan', $baris->where('badan', 'Badan Pertimbangan'), $lebar));
            $this->hubung([[$tepiKiri, $yKoord], [$ujung + $lebar / 2, $yKoord]], ['koordinasi'], false, true);
        } else {
            $this->keterangan($ujung - $lebar / 2, $y0 + 4);
            $bawahAtas = max($bawahAtas, $y0 + 150);
        }

        $xBendahara = $bppTurun ? $tengah + $sisi * $kol / 2 + $kol / 4 : $tengah + $kol;
        $yBendahara = $bawahKetua - $tk + ($bppTurun ? 0 : 14 * $v);
        $this->kartu($xBendahara, $yBendahara, 'Bendahara', $bendahara, 'pimpinan', $lebar, $tk);
        $yHub = $yBendahara + $tk / 2;
        $this->hubung([[$tepiKanan, $yHub], [$xBendahara - $lebar / 2, $yHub]], ['komando', 'tanggung', 'koordinasi']);
        $bawahAtas = max($bawahAtas, $yBendahara + $tk);
        if (! $bppTurun) {
            $bawahAtas = max($bawahAtas, $this->daftar($w - $ujung, $y0, 'Badan Pengawas Perbendaharaan', $bpp, $lebar));
            $this->hubung([[$tepiKanan, $yKoord], [$w - $ujung - $lebar / 2, $yKoord]], ['koordinasi'], false, true);
            // BPP mengawasi pengelolaan perbendaharaan (Peraturan Khusus No. 3 Pasal 5).
            $this->hubung([[$xBendahara + $lebar / 2, $yHub], [$w - $ujung - $lebar / 2, $yHub]], ['pengawasan'], false, true);
        }

        if ($penghentar = $satu('Penghentar Jemaat')) {
            $yp = $bawahKetua - 30 * $v;
            $this->kartu($tengah - $kol, $yp, 'Penghentar Jemaat', $penghentar, 'pimpinan', $lebar, $tk);
            $ys = $yp + $tk - 24 * $v;
            $this->hubung([[$tengah - $kol + $lebar / 2, $ys], [$tengah, $ys]], ['komando'], false);
            $bawahAtas = max($bawahAtas, $yp + $tk);
        }

        // ---- Wakil Ketua dan Sekretaris
        $relKeuangan = $bawahAtas + 26 * $v;
        $relKomando = $relKeuangan + 42 * $v;
        $yWakil = $relKomando + 44 * $v;
        $bawahWakil = $yWakil + $tk;
        $yBidang = $bawahWakil + 98 * $v;
        $relAwas = $bawahWakil + 64 * $v;
        $bawah = $bawahWakil;
        $sekretaris = $satu('Sekretaris');
        $wakilSek = $satu('Wakil Sekretaris');

        foreach ([[-1, $kiri, $isi], [1, $kanan, $jumlah - $isi]] as [$arah, $daftar, $n]) {
            // Cabang yang lebih sedikit dibentangkan agar sisi itu tetap terisi.
            $satuan = $n ? $sisi * $kol / $n : 0;
            $awal = $arah < 0 ? 0 : $tengah + $kol / 2;
            foreach ($daftar as $c) {
                $xWakil = $awal + $c['lebar'] * $satuan / 2;
                $dariKetua = [[$tengah, $bawahKetua], [$tengah, $relKomando], [$xWakil, $relKomando]];
                if ($c['wakil']) {
                    $this->kartu($xWakil, $yWakil, $c['nama'], $c['wakil'], 'pimpinan', $lebar, $tk);
                    $this->hubung([...$dariKetua, [$xWakil, $yWakil]], ['komando', 'tanggung', 'koordinasi']);
                    $xTurun = $xWakil + $lebar * .25;
                    $this->hubung([[$xBendahara, $yBendahara + $tk], [$xBendahara, $relKeuangan], [$xTurun, $relKeuangan], [$xTurun, $yWakil]], ['pengawasan', 'koordinasi'], false);
                }
                foreach ($c['bidang'] as $i => [$nama, $kepala, $sub]) {
                    $xb = $awal + ($i + .5) * $satuan;
                    $yc = $bawahWakil + 30 * $v;
                    $jalur = $c['wakil'] ? [[$xWakil, $bawahWakil], [$xWakil, $yc], [$xb, $yc], [$xb, $yBidang]] : [...$dariKetua, [$xWakil, $yc], [$xb, $yc], [$xb, $yBidang]];
                    $this->hubung($jalur, ['komando', 'pengawasan', 'tanggung', 'koordinasi']);
                    // Sekretaris memimpin sekretariat dan bidang-bidang (Petunjuk Teknis): garis pengawasan mendatar.
                    if ($sekretaris) {
                        $this->hubung([[$tengah, $relAwas], [$xb - self::GARIS['pengawasan'][4], $relAwas]], ['pengawasan'], false, true);
                    }
                    $tb = 76 * $v;
                    $ts = 70 * $v;
                    $this->kartu($xb, $yBidang, $nama, $kepala, 'bidang', $lebar, $tb);
                    $y = $yBidang + $tb;
                    foreach ($sub as $s) {
                        $this->hubung([[$xb, $y], [$xb, $y + 14 * $v]], ['komando']);
                        $this->kartu($xb, $y + 14 * $v, $s->jabatan, $s, 'sub', $lebar, $ts);
                        $y += 14 * $v + $ts;
                    }
                    $bawah = max($bawah, $y);
                }
                $awal += $c['lebar'] * $satuan;
            }
        }
        if ($bppTurun) {
            $bawah = max($bawah, $this->daftar($xBendahara, $yWakil, 'Badan Pengawas Perbendaharaan', $bpp, $lebar * 1.15));
            $xAwas = $xBendahara + $lebar * .3;
            $this->hubung([[$xAwas, $yBendahara + $tk], [$xAwas, $yWakil]], ['pengawasan'], false, true);
            $xLuar = $w - 20;
            $this->hubung([[$tepiKanan, $yKoord], [$xLuar, $yKoord], [$xLuar, $yWakil + 24 * $v], [$xBendahara + $lebar * .575, $yWakil + 24 * $v]], ['koordinasi'], false, true);
        }

        // ---- Kolom tengah: Ketua -> Sekretaris -> Wakil Sekretaris -> Staf / Anggota
        $poros = ['komando', 'pengawasan', 'koordinasi'];
        $yAkhir = $bawahKetua;
        if ($sekretaris) {
            $this->kartu($tengah, $yWakil, 'Sekretaris', $sekretaris, 'pimpinan', $lebar, $tk);
            $this->hubung([[$tengah, $bawahKetua], [$tengah, $yWakil]], $poros);
            $yAkhir = $bawahWakil;
        }
        if ($wakilSek) {
            $this->kartu($tengah, $yBidang, 'Wakil Sekretaris', $wakilSek, 'pimpinan', $lebar, $tk);
            $this->hubung([[$tengah, $yAkhir], [$tengah, $yBidang]], $poros);
            $yAkhir = $yBidang + $tk;
        }
        if ($staf->isNotEmpty() && ($sekretaris || $wakilSek)) {
            $yStaf = max($yAkhir, $yBidang) + 44 * $v;
            $wStaf = $kol - $lebar / 2 - 30 - 14;   // dari garis poros sampai kolom bidang di sebelahnya
            $xStaf = $tengah + 30 + $wStaf / 2;
            $bawah = max($bawah, $this->daftar($xStaf, $yStaf, 'Staf Tata Usaha', $staf, $wStaf));
            $this->hubung([[$xStaf, $yAkhir], [$xStaf, $yStaf]], ['staf']);
        }
        $bawah = max($bawah, $yAkhir);

        if ($anggota->isNotEmpty()) {
            $y = $bawah + 42 * $v;
            $this->hubung([[$tengah, $yAkhir], [$tengah, $y]], $poros);
            $bawah = $this->kelompok($w, $y, 'Anggota', $anggota);
        }
        if ($lingkup === 'sinode') {
            $this->keterangan(($kol - $lebar) / 2, $bawah + 26, true);
            $bawah += 32;
        }

        return [$w, $bawah + 6];
    }

    /** @return array{0:float, 1:float} */
    private function gambarKantor(Collection $baris): array
    {
        $v = $this->v;
        $kol = $this->kolom;
        $w = 3 * $kol;
        $x = $w / 2;
        $lebar = $kol - 50;
        $satu = fn ($j) => $baris->firstWhere('jabatan', $j);
        $semua = ['komando', 'pengawasan', 'tanggung', 'koordinasi'];
        [$tk, $t] = [130 * $v, 104 * $v];

        $this->keterangan(25, 10);
        $this->kartu($x, 6, 'Kepala Kantor Perwakilan', $satu('Kepala Kantor Perwakilan'), 'utama', $lebar * 1.12, $tk);
        $xb = $w - $kol / 2;
        $yb = 6 + $tk * .5 + 62 * $v;
        $this->kartu($xb, $yb, 'Bendahara', $satu('Bendahara'), 'pimpinan', $lebar, $t);
        $this->hubung([[$x + $lebar * .56, 6 + $tk * .5], [$xb, 6 + $tk * .5], [$xb, $yb]], ['komando', 'tanggung', 'koordinasi']);
        $y1 = 6 + $tk;
        $y2 = $y1 + 90 * $v;
        $this->kartu($x, $y2, 'Sekretaris', $satu('Sekretaris'), 'pimpinan', $lebar, $t);
        $y3 = $y2 + $t + 84 * $v;
        foreach ([[$y1, $y2], [$y2 + $t, $y3]] as [$a, $b]) {
            $this->hubung([[$x, $a], [$x, $b]], $semua);
            $this->hubung([[$x + $lebar * .22, $a], [$x + $lebar * .22, $b]], ['staf']);
        }
        $bawah = $this->kelompok($w, $y3, 'Staf', $baris->where('jabatan', 'Staf')->values());

        return [$w, $bawah + 6];
    }

    // ------------------------------------------------------------------ garis

    /**
     * Hubungkan titik-titik siku dengan beberapa jenis garis sejajar.
     * Panah koordinasi menunjuk ke atasan (titik pertama).
     */
    private function hubung(array $titik, array $jenis, bool $panah = true, bool $lurus = false): void
    {
        foreach ($jenis as $j) {
            [, $warna, $pola, $tebal, $geser] = self::GARIS[$j];
            if ($lurus || $jenis === ['staf']) {
                $geser = 0;
            } elseif (! in_array('komando', $jenis, true)) {
                $geser /= 2;
            }
            $d = collect($this->sejajar($titik, $geser))->map(fn ($t) => round($t[0], 1).','.round($t[1], 1))->implode(' ');
            $elemen = '<polyline data-garis="'.$j.'" points="'.$d.'" fill="none" stroke="'.$warna.'" stroke-width="'.$tebal.'"'
                .($pola ? ' stroke-dasharray="'.$pola.'"' : '')
                .($panah && $j === 'koordinasi' ? ' marker-start="url(#panah)"' : '').'/>';
            // Komando digambar paling atas di antara garis supaya persilangan jelas.
            $this->garis = $j === 'komando' ? $this->garis.$elemen : $elemen.$this->garis;
        }
    }

    /** Geser garis siku sejauh $d tegak lurus arahnya, sudutnya tetap menyatu. */
    private function sejajar(array $titik, float $d): array
    {
        $bersih = [];
        foreach ($titik as $t) {
            if (! $bersih || abs(end($bersih)[0] - $t[0]) > .01 || abs(end($bersih)[1] - $t[1]) > .01) {
                $bersih[] = $t;
            }
        }
        $titik = $bersih;
        if (! $d || count($titik) < 2) {
            return $titik;
        }
        $arah = fn (float $a, float $b) => abs($a - $b) < .01 ? 0 : ($a <=> $b);
        $normal = [];
        for ($i = 0; $i < count($titik) - 1; $i++) {
            $normal[] = [-$arah($titik[$i + 1][1], $titik[$i][1]) * $d, $arah($titik[$i + 1][0], $titik[$i][0]) * $d];
        }
        $hasil = [];
        foreach ($titik as $i => [$x, $y]) {
            $a = $normal[$i - 1] ?? $normal[$i];
            $b = $normal[$i] ?? $a;
            $hasil[] = $a == $b ? [$x + $a[0], $y + $a[1]] : [$x + $a[0] + $b[0], $y + $a[1] + $b[1]];
        }

        return $hasil;
    }

    private function keterangan(float $x, float $y, bool $mendatar = false): void
    {
        if (! $mendatar) {
            $this->kotak .= $this->teks($x, $y + 14, 'Keterangan:', 17, self::HITAM, 700, 'start');
            $y += 38;
        }
        foreach (self::GARIS as [$label, $warna, $pola, $tebal]) {
            $this->kotak .= '<line x1="'.$x.'" y1="'.$y.'" x2="'.($x + 74).'" y2="'.$y.'" stroke="'.$warna.'" stroke-width="'.$tebal.'"'.($pola ? ' stroke-dasharray="'.$pola.'"' : '').'/>'
                .$this->teks($x + 84, $y + 5, $label, 16, self::HITAM, 400, 'start');
            if ($mendatar) {
                $x += 84 + $this->lebar($label, 16) + 34;
            } else {
                $y += 24;
            }
        }
    }

    // ------------------------------------------------------------------ kotak

    private function bingkai(float $x, float $y, float $w, float $h, string $latar, string $tepi, float $tebal = 1.8): string
    {
        return '<rect x="'.round($x, 1).'" y="'.round($y, 1).'" width="'.round($w, 1).'" height="'.round($h, 1).'" rx="5" fill="'.$latar.'" stroke="'.$tepi.'" stroke-width="'.$tebal.'"/>';
    }

    /** Pengali ukuran huruf mengikuti besar kotak. */
    private function besar(float $maks = 1.3): float
    {
        return min($maks, sqrt($this->v) * min(1.14, sqrt($this->kolom / 380)));
    }

    /** Kotak satu jabatan; $x = titik tengah. */
    private function kartu(float $x, float $y, string $jabatan, ?S $s, string $gaya, float $w, float $h): void
    {
        [$latar, $tepi, $warnaJabatan, $warnaNama] = match ($gaya) {
            'utama' => [self::BIRU, '#0f2555', '#f0dc8c', '#ffffff'],
            'pimpinan' => ['#ffffff', self::BIRU, self::BIRU, self::HITAM],
            'bidang' => ['#dfe6f4', '#325399', self::BIRU, self::HITAM],
            default => ['#ffffff', '#8ba2d0', '#323742', self::HITAM],
        };
        $kiri = $x - $w / 2;
        $this->kotak .= '<g>'.$this->bingkai($kiri, $y, $w, $h, $latar, $tepi, $gaya === 'utama' ? 3 : 1.8);
        // Ukuran huruf selalu dihitung seolah ada kolom foto, sehingga bagan dengan dan tanpa foto seragam.
        $kolomFoto = min($h * .75, $w * .34);
        $sempit = $w - $kolomFoto - 18;
        $lf = $this->foto ? $kolomFoto : 0;
        if ($lf) {
            $this->potret($kiri, $y, $lf, $h, $s, $gaya === 'utama');
        }
        $besar = $this->besar();
        $unit = in_array($gaya, ['bidang', 'sub'], true);
        $ruang = $w - $lf - 18;
        $kosong = ! $s?->nama;
        $blok = [
            [...$this->seragam($unit ? $jabatan : mb_strtoupper($jabatan), $sempit, $ruang, ['utama' => 21, 'pimpinan' => 17, 'bidang' => 15.5, 'sub' => 14.5][$gaya] * $besar, 2), $warnaJabatan, 700],
            [...$this->seragam($kosong ? 'belum diisi' : $s->nama, $sempit, $ruang, ($kosong ? 14 : ['utama' => 22, 'pimpinan' => 18, 'bidang' => 16, 'sub' => 15.5][$gaya]) * $besar, $unit ? 2 : 3),
                $kosong ? ($gaya === 'utama' ? '#bccae6' : self::PUDAR) : $warnaNama, $kosong ? 400 : 600],
        ];
        if ($this->templat) {
            $this->isian($kiri + $lf, $y, $w - $lf, $h, $blok[0], $gaya === 'utama');

            return;
        }
        // Kecilkan bersama bila tinggi kotak tidak cukup.
        $tinggi = collect($blok)->sum(fn ($b) => count($b[0]) * $b[1] * 1.16) + 6;
        $skala = min(1, ($h - 8) / $tinggi);
        $yt = $y + ($h - $tinggi * $skala) / 2;
        foreach ($blok as [$baris, $uk, $warna, $tebal]) {
            foreach ($baris as $teks) {
                $yt += $uk * $skala * 1.16;
                $this->kotak .= $this->teks($kiri + $lf + ($w - $lf) / 2, $yt - $uk * $skala * .28, $teks, $uk * $skala, $warna, $tebal);
            }
            $yt += 6 * $skala;
        }
        $this->kotak .= '</g>';
    }

    /** Isi kotak template: jabatan di atas, ruang tulis nama di bawahnya. Menutup grup kotak. */
    private function isian(float $x, float $y, float $w, float $h, array $jabatan, bool $gelap): void
    {
        [$baris, $uk, $warna, $tebal] = $jabatan;
        $skala = min(1, $h * .46 / (count($baris) * $uk * 1.16));
        $uk *= $skala;
        $yt = $y + $h * .07;
        foreach ($baris as $teks) {
            $yt += $uk * 1.16;
            $this->kotak .= $this->teks($x + $w / 2, $yt - $uk * .28, $teks, $uk, $warna, $tebal);
        }
        $tepi = $w * .07;
        if ($gelap) {
            // Latar biru tidak dapat ditulisi, jadi Ketua diberi bidang putih.
            $atas = $yt + $h * .05;
            $this->kotak .= '<rect x="'.round($x + $tepi, 1).'" y="'.round($atas, 1).'" width="'.round($w - 2 * $tepi, 1).'" height="'.round($y + $h * .91 - $atas, 1).'" rx="3" fill="#ffffff"/>';
        } else {
            $this->kotak .= $this->garisIsian($x + $tepi, $x + $w - $tepi, $y + $h * .86);
        }
        $this->kotak .= '</g>';
    }

    private function garisIsian(float $x1, float $x2, float $y): string
    {
        return '<line data-isian="nama" x1="'.round($x1, 1).'" y1="'.round($y, 1).'" x2="'.round($x2, 1).'" y2="'.round($y, 1).'" stroke="'.self::PUDAR.'" stroke-width="1.3"/>';
    }

    /** Daftar orang dalam satu badan (BP, BPP, Staf). Mengembalikan posisi bawahnya. */
    private function daftar(float $x, float $y, string $judul, Collection $orang, float $w): float
    {
        $orang = $orang->values();
        $besar = $this->besar(1.25);
        [$bj, $uj] = $this->lipat(mb_strtoupper($judul), $w - 14, 15 * $besar, 2);
        $tj = count($bj) * $uj * 1.14 + 14;
        $t = 45 * $this->v;
        $n = max(1, $orang->count());
        $h = $tj + $n * $t + 4;
        $kiri = $x - $w / 2;
        $this->kotak .= '<g>'.$this->bingkai($kiri, $y, $w, $h, '#fdf8e6', '#a98410');
        foreach ($bj as $i => $teks) {
            $this->kotak .= $this->teks($x, $y + 8 + ($i + .82) * $uj * 1.14, $teks, $uj, '#56420b', 700);
        }
        if ($orang->isEmpty()) {
            $this->kotak .= $this->teks($x, $y + $tj + $t * .6, 'belum diisi', 14 * $besar, self::PUDAR, 400);
        }
        $kolomFoto = min($t * .7, $w * .2);
        $sempit = $w - $kolomFoto - 22;
        $lf = $this->foto ? $kolomFoto : 0;
        foreach ($orang as $i => $s) {
            $yb = $y + $tj + $i * $t;
            if ($lf) {
                $this->potret($kiri + 7, $yb, $lf, $t - 4, $s);
            }
            $xt = $kiri + $lf + 15;
            $ruang = $w - $lf - 22;
            if ($this->templat) {
                if (! str_starts_with($s->jabatan, 'Staf')) {
                    $this->kotak .= $this->teks($xt, $yb + $t * .3, $s->jabatan, min(12.5 * $besar, $t * .28), '#6d530a', 600, 'start');
                }
                $this->kotak .= $this->garisIsian($xt, $xt + $ruang, $yb + $t * .84);

                continue;
            }
            $nama = $s->nama ?: 'belum diisi';
            [$warna, $tebal] = $s->nama ? [self::HITAM, 600] : [self::PUDAR, 400];
            // Jabatan staf sudah tertulis di judul, jadi seluruh ruang dipakai untuk nama.
            if (str_starts_with($s->jabatan, 'Staf')) {
                [$bn, $un] = $this->seragam($nama, $sempit, $ruang, 14 * $besar, 3);
                $yn = $yb + ($t - 4) / 2 - (count($bn) - 1) * $un * .55 + $un * .35;
                foreach ($bn as $k => $b) {
                    $this->kotak .= $this->teks($xt, $yn + $k * $un * 1.1, $b, $un, $warna, $tebal, 'start');
                }
            } else {
                [$bn, $un] = $this->seragam($nama, $sempit, $ruang, 15 * $besar, 1);
                $this->kotak .= $this->teks($xt, $yb + $t * .34, $s->jabatan, min(12.5 * $besar, $t * .3), '#6d530a', 600, 'start')
                    .$this->teks($xt, $yb + $t * .74, $bn[0], min($un, $t * .4), $warna, $tebal, 'start');
            }
        }
        $this->kotak .= '</g>';

        return $y + $h;
    }

    /** Kotak anggota selebar bagan; kotak orang dibagi rata memenuhi lebarnya. */
    private function kelompok(float $w, float $y, string $judul, Collection $orang): float
    {
        $tepi = 23;
        $n = max(1, $orang->count());
        $maks = (int) max(1, floor(($w - 2 * $tepi) / ($this->kolom * .84)));
        $lajur = $n <= $maks ? $n : (int) ceil($n / ceil($n / $maks));
        $deret = $orang->chunk($lajur)->values();
        $tj = 38 * min(1.3, $this->v);
        $t = 74 * $this->v;
        $jarak = 12;
        $h = $tj + max(1, $deret->count()) * ($t + $jarak) + 2;
        $uk = 18 * min(1.2, $this->besar());
        $this->kotak .= $this->bingkai($tepi, $y, $w - 2 * $tepi, $h, '#f5f6f8" fill-opacity=".7', self::BIRU)
            .$this->teks($w / 2, $y + $tj / 2 + $uk * .35, mb_strtoupper($judul), $uk, self::BIRU, 700);
        $ruang = ($w - 2 * $tepi - $jarak) / $lajur;
        $lebar = min($ruang - $jarak, $this->kolom * 1.45);
        foreach ($deret as $i => $isi) {
            $m = $isi->count();
            foreach ($isi->values() as $k => $s) {
                $this->kartu($w / 2 + ($k - ($m - 1) / 2) * $ruang, $y + $tj + $i * ($t + $jarak), $s->jabatan, $s, 'sub', $lebar, $t);
            }
        }

        return $y + $h;
    }

    private function potret(float $x, float $y, float $w, float $h, ?S $s, bool $gelap = false): void
    {
        $b = ' x="'.round($x, 1).'" y="'.round($y, 1).'" width="'.round($w, 1).'" height="'.round($h, 1).'"';
        $this->kotak .= '<rect'.$b.' rx="4" fill="'.($gelap ? '#325399' : '#eaecf0').'"/>';
        if ($this->templat) {
            $this->kotak .= $this->teks($x + $w / 2, $y + $h / 2 + $w * .09, 'Foto', $w * .26, $gelap ? '#dfe6f4' : self::PUDAR, 400);
        } elseif ($url = $this->berkasFoto($s)) {
            $id = 'potret'.(++$this->nomor);
            $this->daftarFoto[] = [(string) $s->nama, $s->pegawai->foto_diri ?? $s->anggota->foto_path, $w, $h];
            $this->kotak .= '<clipPath id="'.$id.'"><rect'.$b.' rx="4"/></clipPath><image href="'.e($url).'"'.$b.' preserveAspectRatio="xMidYMin slice" clip-path="url(#'.$id.')"/>';
        } elseif ($s?->nama) {
            $this->kotak .= $this->teks($x + $w / 2, $y + $h / 2 + $w * .14, $this->inisial($s->nama), $w * .4, $gelap ? '#ffffff' : '#5674b4', 700);
        }
    }

    /** Inisial tanpa gelar: "Pdt. Dr. Naomi Kabes, M.Th" => NK. */
    private function inisial(string $nama): string
    {
        $kata = array_values(array_filter(preg_split('/\s+/', trim(explode(',', $nama)[0])), fn ($k) => ! preg_match('/^(pdt|pnt|dkn|dr|drs|dra|ir|prof|hj?|\(.*)\.?$/i', $k)));
        $ambil = count($kata) > 1 ? [$kata[0], $kata[count($kata) - 1]] : $kata;

        return mb_strtoupper(implode('', array_map(fn ($k) => mb_substr($k, 0, 1), $ambil)));
    }

    private function berkasFoto(?S $s): ?string
    {
        $path = $s?->pegawai->foto_diri ?? $s?->anggota->foto_path ?? null;

        return $path && Storage::disk('public')->exists($path) ? $s->foto : null;
    }

    // ------------------------------------------------------------------ teks

    private function teks(float $x, float $y, string $isi, float $ukuran, string $warna, int $tebal, string $rata = 'middle'): string
    {
        return '<text x="'.round($x, 1).'" y="'.round($y, 1).'" font-size="'.round($ukuran, 2).'" font-weight="'.$tebal.'" fill="'.$warna.'" text-anchor="'.$rata.'">'.e($isi).'</text>';
    }

    /** Ukuran huruf menurut ruang $sempit (versi berfoto), barisnya dipecah menurut ruang yang tersedia. */
    private function seragam(string $teks, float $sempit, float $ruang, float $ukuran, int $maks): array
    {
        return $this->lipat($teks, $ruang, $this->lipat($teks, $sempit, $ukuran, $maks)[1], $maks);
    }

    /** Pecah teks menjadi paling banyak $maks baris; huruf dikecilkan bila tidak muat. @return array{0:string[],1:float} */
    private function lipat(string $teks, float $ruang, float $ukuran, int $maks): array
    {
        while (true) {
            $baris = [''];
            foreach (preg_split('/\s+/', trim($teks)) as $kata) {
                $coba = trim(end($baris).' '.$kata);
                if (end($baris) !== '' && $this->lebar($coba, $ukuran) > $ruang) {
                    $baris[] = $kata;
                } else {
                    $baris[count($baris) - 1] = $coba;
                }
            }
            $muat = count($baris) <= $maks && max(array_map(fn ($b) => $this->lebar($b, $ukuran), $baris)) <= $ruang;
            if ($muat || $ukuran <= 7) {
                return [$baris, $ukuran];
            }
            $ukuran -= .5;
        }
    }

    /** Perkiraan lebar teks Arial tebal. */
    private function lebar(string $teks, float $ukuran): float
    {
        $n = 0;
        foreach (mb_str_split($teks) as $c) {
            $n += match (true) {
                str_contains(" .,'iljIt-()/", $c) => .32,
                str_contains('MWmw', $c) => .88,
                mb_strtoupper($c) === $c => .71,
                default => .58,
            };
        }

        return $n * $ukuran;
    }

    // ------------------------------------------------------------------ hasil

    /** @return array{isi:string, defs:string, lebar:float, tinggi:float, foto:Collection} */
    private function hasil(float $w, float $h): array
    {
        return [
            'isi' => $this->garis.$this->kotak,
            'defs' => '<marker id="panah" viewBox="0 0 10 10" refX="10" refY="5" markerWidth="14" markerHeight="11" markerUnits="userSpaceOnUse" preserveAspectRatio="none" orient="auto-start-reverse"><path d="M0 0 10 5 0 10z" fill="'.self::GARIS['koordinasi'][1].'"/></marker>',
            'lebar' => $w, 'tinggi' => $h, 'foto' => collect($this->daftarFoto),
        ];
    }
}
