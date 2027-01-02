<?php

namespace App\Support;

use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use ZipArchive;

/**
 * Menulis Excel baris demi baris supaya puluhan ribu anggota dapat diekspor tanpa menghabiskan memori server.
 * Semua isi disimpan sebagai teks: NIK/No. KK tetap 16 digit, dan isian yang diawali "=" tidak menjadi rumus.
 */
class XlsxAlir
{
    private const KEPALA = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'."\n";

    public static function unduh(string $nama, array $judul, iterable $baris): BinaryFileResponse
    {
        return response()->download(static::tulis($judul, $baris), $nama, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend();
    }

    /** Alamat berkas sementara berisi xlsx; pemanggil yang menghapusnya. */
    public static function tulis(array $judul, iterable $baris): string
    {
        $lembar = tempnam(sys_get_temp_dir(), 'gpi');
        $hasil = tempnam(sys_get_temp_dir(), 'gpi');
        try {
            $f = fopen($lembar, 'wb');
            fwrite($f, self::KEPALA.'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
                .'<sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews><cols>');
            foreach (array_values($judul) as $i => $j) {
                fwrite($f, '<col min="'.($i + 1).'" max="'.($i + 1).'" width="'.max(18, mb_strlen((string) $j) + 3).'" customWidth="1"/>');
            }
            fwrite($f, '</cols><sheetData>');
            $no = 1;
            static::baris($f, $no, $judul, 1);
            foreach ($baris as $b) {
                static::baris($f, ++$no, $b, 2);
            }
            fwrite($f, '</sheetData></worksheet>');
            fclose($f);

            $zip = new ZipArchive;
            if ($zip->open($hasil, ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('Berkas Excel tidak dapat dibuat.');
            }
            foreach (static::rangka() as $jalur => $isi) {
                $zip->addFromString($jalur, self::KEPALA.$isi);
            }
            $zip->addFile($lembar, 'xl/worksheets/sheet1.xml');
            if (! $zip->close()) {
                throw new RuntimeException('Berkas Excel tidak dapat disimpan.');
            }
        } catch (\Throwable $e) {
            @unlink($hasil);
            throw $e;
        } finally {
            @unlink($lembar);
        }

        return $hasil;
    }

    private static function baris($f, int $no, array $isi, int $gaya): void
    {
        $xml = '<row r="'.$no.'">';
        foreach (array_values($isi) as $i => $v) {
            $v = (string) $v;
            if ($v !== '') {
                // Karakter kendali tidak sah di XML dan membuat Excel menolak berkasnya.
                $v = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', mb_scrub($v));
                $xml .= '<c r="'.static::kolom($i).$no.'" t="inlineStr" s="'.$gaya.'"><is><t xml:space="preserve">'.htmlspecialchars($v, ENT_XML1 | ENT_QUOTES).'</t></is></c>';
            }
        }
        fwrite($f, $xml.'</row>');
    }

    private static function kolom(int $i): string
    {
        $h = '';
        for ($i++; $i > 0; $i = intdiv($i - 1, 26)) {
            $h = chr(65 + ($i - 1) % 26).$h;
        }

        return $h;
    }

    private static function rangka(): array
    {
        $paket = 'http://schemas.openxmlformats.org/package/2006';
        $dok = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
        $utama = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
        $jenis = 'application/vnd.openxmlformats-officedocument.spreadsheetml.';

        return [
            '[Content_Types].xml' => '<Types xmlns="'.$paket.'/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
                .'<Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="'.$jenis.'sheet.main+xml"/>'
                .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="'.$jenis.'worksheet+xml"/><Override PartName="/xl/styles.xml" ContentType="'.$jenis.'styles+xml"/></Types>',
            '_rels/.rels' => '<Relationships xmlns="'.$paket.'/relationships"><Relationship Id="rId1" Type="'.$dok.'/officeDocument" Target="xl/workbook.xml"/></Relationships>',
            'xl/workbook.xml' => '<workbook xmlns="'.$utama.'" xmlns:r="'.$dok.'"><sheets><sheet name="Data" sheetId="1" r:id="rId1"/></sheets></workbook>',
            'xl/_rels/workbook.xml.rels' => '<Relationships xmlns="'.$paket.'/relationships"><Relationship Id="rId1" Type="'.$dok.'/worksheet" Target="worksheets/sheet1.xml"/>'
                .'<Relationship Id="rId2" Type="'.$dok.'/styles" Target="styles.xml"/></Relationships>',
            // Gaya 1 = judul tebal, 2 = teks.
            'xl/styles.xml' => '<styleSheet xmlns="'.$utama.'"><fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts>'
                .'<fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills>'
                .'<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders><cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
                .'<cellXfs count="3"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/><xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
                .'<xf numFmtId="49" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/></cellXfs></styleSheet>',
        ];
    }
}
