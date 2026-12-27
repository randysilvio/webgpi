<?php

namespace Tests\Feature;

use App\Support\Tema;
use Carbon\Carbon;
use Tests\TestCase;

/** Tampilan tidak bergantung pada server luar, dan ikon yang dipakai benar-benar ikut dibangun. */
class AsetLokalTest extends TestCase
{
    public function test_tampilan_tidak_memuat_gaya_atau_pustaka_dari_luar(): void
    {
        $luar = [];
        foreach ($this->tampilan() as $berkas) {
            // Pembaca teks KK/KTP tetap dari luar: berkasnya besar dan hanya dimuat di halaman itu.
            if (preg_match('#(cdn\.|unpkg\.com|fonts\.g|code\.jquery)#', file_get_contents($berkas)) && ! str_contains(str_replace('\\', '/', $berkas), 'admin/sensus/pindai')) {
                $luar[] = $berkas;
            }
        }
        $this->assertSame([], $luar);
    }

    public function test_berkas_aset_yang_dirujuk_ada(): void
    {
        foreach ($this->tampilan() as $berkas) {
            preg_match_all("#(?:asset\('aset/|Aset::url\(')([^']+)'#", file_get_contents($berkas), $cocok);
            foreach ($cocok[1] as $aset) {
                $this->assertFileExists(public_path('aset/'.$aset), $berkas);
            }
        }
    }

    public function test_tahun_gerejawi_utuh_dan_berurutan(): void
    {
        foreach (['2026-11-28', '2026-11-29', '2026-12-26', '2027-06-01'] as $tgl) {
            $masa = Tema::tahunGerejawi(Carbon::parse($tgl));
            $this->assertCount(1, array_filter($masa, fn ($m) => $m['kini']), $tgl);
            $this->assertContains(array_sum(array_column($masa, 'hari')), [364, 371]);
            $this->assertSame('Minggu-minggu Advent', $masa[0]['nama']);
            foreach (array_slice($masa, 1) as $i => $m) {
                $this->assertTrue($m['mulai']->equalTo($masa[$i]['selesai']->copy()->addDay()));
            }
        }
    }

    private function tampilan(): array
    {
        $hasil = [];
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('views'), \FilesystemIterator::SKIP_DOTS)) as $f) {
            if ($f->getExtension() === 'php') {
                $hasil[] = $f->getPathname();
            }
        }

        return $hasil;
    }
}
