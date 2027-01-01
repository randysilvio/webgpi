<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Support\Kertas;
use App\Support\Kop;
use App\Support\Panduan;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;

/**
 * Buku panduan pengguna per peran (sinode, klasis, jemaat): dibaca di layar atau diunduh sebagai PDF F4.
 * Yang dapat dibuka mengikuti jenjang akun (Panduan::terlihat): sinode semua, klasis klasis+jemaat, jemaat jemaat saja.
 */
class PanduanController extends Controller
{
    private const MERAH = [0.49, 0.075, 0.141];
    private const EMAS = [0.788, 0.635, 0.302];
    private const ABU = [0.47, 0.45, 0.50];
    private const GARIS = [0.85, 0.82, 0.84];

    public function index()
    {
        $milik = Auth::user()->getRoleNames()->filter(fn ($r) => isset(Panduan::PERAN[$r]))->values();

        return view('admin.panduan.index', [
            'perJenjang' => Panduan::terlihat(Auth::user()),
            'milik' => $milik,
            'impor' => $milik->map(fn ($r) => Panduan::impor($r))->sortByDesc(fn ($l) => count($l))->first() ?? [],
        ]);
    }

    public function lihat(string $peran)
    {
        return view('admin.panduan.lihat', ['buku' => Panduan::untuk($this->peran($peran))]);
    }

    public function unduh(string $peran)
    {
        $nama = $this->peran($peran);

        return $this->unduhan([Panduan::untuk($nama)], 'Panduan-'.Panduan::slug($nama));
    }

    /** Satu berkas berisi semua panduan yang boleh dibuka akun ini, berurutan dari jenjang teratas. */
    public function unduhSemua()
    {
        $terlihat = Panduan::terlihat(Auth::user());
        abort_if($terlihat === [], 403);
        $buku = collect($terlihat)->flatten()->map(fn ($p) => Panduan::untuk($p))->all();

        return $this->unduhan($buku, count($terlihat) === count(Panduan::JENJANG) ? 'Panduan-Semua-Peran' : 'Panduan-'.implode('-', array_keys($terlihat)));
    }

    /**
     * PDF disimpan di storage/app/panduan dan dipakai ulang selama isi, kop, templat, dan tanggal edisinya
     * sama (gabungan semua peran ±280 halaman butuh puluhan detik; unduhan berikutnya instan).
     */
    private function unduhan(array $buku, string $berkas)
    {
        $kunci = md5(serialize($buku).serialize(Kop::data()).now()->toDateString()
            .filemtime(resource_path('views/admin/panduan/pdf.blade.php')).filemtime(__FILE__));
        $folder = storage_path('app/panduan');
        $path = "$folder/$berkas-$kunci.pdf";

        if (! is_file($path)) {
            @set_time_limit(300);
            $isi = $this->berkasPdf($buku);
            File::ensureDirectoryExists($folder);
            foreach (glob("$folder/$berkas-*.pdf") ?: [] as $lama) {
                @unlink($lama);
            }
            file_put_contents($path, $isi);
        }

        return response(file_get_contents($path), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$berkas.'.pdf"',
        ]);
    }

    /**
     * Susun PDF dua lintasan: lintasan pertama mencatat halaman setiap bab/subbab untuk daftar isi,
     * lintasan kedua mencetak daftar isi dengan nomor halaman yang benar (tata letaknya sama persis).
     */
    public function berkasPdf(array $buku): string
    {
        $data = [
            'daftarBuku' => $buku,
            'setting' => Setting::first(),
            'kop' => Kop::data(),
            'tanggal' => now()->translatedFormat('d F Y'),
            'halaman' => [],
        ];

        [, $sampul, $toc] = $this->render($data);
        foreach ($toc as $id => $mutlak) {
            $data['halaman'][$id] = $mutlak - $this->awalBuku($sampul, $mutlak) + 1;
        }

        [$pdf] = $this->render($data);

        // Langsung dari Dompdf: pembungkus barryvdh akan merender ulang bila output() dipanggil padanya.
        return $pdf->getDomPDF()->output();
    }

    /** @return array{0:\Barryvdh\DomPDF\PDF, 1:array<int,string>, 2:array<string,int>} */
    private function render(array $data): array
    {
        $sampul = [];   // halaman mutlak => nama peran (halaman sampul tiap buku)
        $awal = [];     // halaman => judul bab pertama yang dimulai di halaman itu
        $akhir = [];    // halaman => judul bab terakhir yang dimulai di halaman itu
        $toc = [];      // id daftar isi => halaman mutlak
        $kaki = $data['kop']['gereja'].' · '.$data['kop']['badan'];

        $pdf = Pdf::loadView('admin.panduan.pdf', $data)->setPaper(Kertas::F4, 'portrait');
        $pdf->getDomPDF()->setCallbacks([
            ['event' => 'begin_frame', 'f' => function ($frame, $canvas) use (&$sampul, &$awal, &$akhir, &$toc) {
                $node = $frame->get_node();
                if (! $node instanceof \DOMElement) {
                    return;
                }
                $p = $canvas->get_page_number();
                if ($node->hasAttribute('data-sampul')) {
                    $sampul[$p] = $node->getAttribute('data-sampul');
                }
                if ($node->hasAttribute('data-judul')) {
                    $awal[$p] ??= $node->getAttribute('data-judul');
                    $akhir[$p] = $node->getAttribute('data-judul');
                }
                if ($node->hasAttribute('data-toc')) {
                    $toc[$node->getAttribute('data-toc')] ??= $p;
                }
            }],
            // Header & footer berjalan, digambar langsung di kanvas (sampul dilewati).
            ['event' => 'end_document', 'f' => function ($p, $n, $canvas, $fm) use (&$sampul, &$awal, &$akhir, $kaki) {
                if (isset($sampul[$p]) || ! $sampul) {
                    return;
                }
                $mulai = $this->awalBuku($sampul, $p);
                $berikut = collect(array_keys($sampul))->first(fn ($s) => $s > $p) ?? $n + 1;

                $bab = '';
                for ($i = $p; $i >= $mulai; $i--) {
                    $j = $i === $p ? ($awal[$i] ?? null) : ($akhir[$i] ?? null);
                    if ($j !== null) {
                        $bab = $j;
                        break;
                    }
                }

                $w = $canvas->get_width();
                $h = $canvas->get_height();
                $kiri = 113.39;           // margin kiri 4 cm
                $kanan = $w - 85.04;      // margin kanan 3 cm
                $biasa = $fm->getFont('DejaVu Sans', 'normal');
                $tebal = $fm->getFont('DejaVu Sans', 'bold');

                $judul = mb_strtoupper('Buku Panduan Pengguna · '.($sampul[$mulai] ?? ''));
                $canvas->text($kiri, 52, $judul, $tebal, 6.8, self::MERAH, 0, 0.6);
                $canvas->text($kanan - $fm->getTextWidth($bab, $biasa, 7.5), 51.5, $bab, $biasa, 7.5, self::ABU);
                $canvas->line($kiri, 66, $kanan, 66, self::EMAS, 0.7);

                $canvas->line($kiri, $h - 66, $kanan, $h - 66, self::GARIS, 0.5);
                $canvas->text($kiri, $h - 59, $kaki, $biasa, 7, self::ABU);
                $nomor = 'Halaman '.($p - $mulai + 1).' dari '.($berikut - $mulai);
                $canvas->text($kanan - $fm->getTextWidth($nomor, $tebal, 7.5), $h - 59.5, $nomor, $tebal, 7.5, self::MERAH);
            }],
        ]);
        $pdf->getDomPDF()->render();

        return [$pdf, $sampul, $toc];
    }

    /** Halaman sampul buku yang memuat halaman $p. */
    private function awalBuku(array $sampul, int $p): int
    {
        return collect(array_keys($sampul))->filter(fn ($s) => $s <= $p)->max() ?? 1;
    }

    private function peran(string $slug): string
    {
        $peran = Panduan::dariSlug($slug) ?? abort(404);
        abort_unless(collect(Panduan::terlihat(Auth::user()))->flatten()->contains($peran), 403, 'Panduan ini bukan untuk jenjang akun Anda.');

        return $peran;
    }
}
