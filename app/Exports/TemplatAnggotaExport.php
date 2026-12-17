<?php

namespace App\Exports;

use App\Support\KolomAnggota;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/** Templat impor anggota: lembar "Data" (judul + satu contoh) dan lembar "Petunjuk". */
class TemplatAnggotaExport implements WithMultipleSheets
{
    public function sheets(): array
    {
        return [new TemplatAnggotaData(), new TemplatAnggotaPetunjuk()];
    }
}

class TemplatAnggotaData implements FromArray, WithHeadings, WithTitle, ShouldAutoSize, WithStyles
{
    public function title(): string
    {
        return 'Data';
    }

    public function headings(): array
    {
        return KolomAnggota::judul();
    }

    public function array(): array
    {
        $contoh = [
            'nama_lengkap' => 'CONTOH: Yohanis Hindom (hapus baris ini)', 'nik' => '9203011507850001', 'nomor_kk' => '9203010101100001',
            'status_dalam_keluarga' => 'Kepala Keluarga', 'nama_kepala_keluarga' => 'Yohanis Hindom', 'jenis_kelamin' => 'Laki-laki',
            'tempat_lahir' => 'Fakfak', 'tanggal_lahir' => '1985-07-15', 'status_pernikahan' => 'Menikah',
            'sektor_pelayanan' => 'Sektor 1', 'unit_pelayanan' => 'Unit 1', 'tanggal_baptis' => '1986-01-12', 'tanggal_sidi' => '2002-04-07',
            'status_keanggotaan' => 'Aktif', 'kategori_keanggotaan' => 'Anggota', 'punya_smartphone' => 'Ya', 'akses_internet' => 'Ya',
        ];

        return [array_map(fn ($k) => $contoh[$k] ?? null, array_keys(KolomAnggota::KOLOM))];
    }

    public function styles(Worksheet $sheet): array
    {
        $sheet->getStyle('B:B')->getNumberFormat()->setFormatCode('@'); // NIK
        $sheet->getStyle('D:D')->getNumberFormat()->setFormatCode('@'); // No. KK
        $sheet->freezePane('B2');

        return [1 => ['font' => ['bold' => true], 'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => 'DCE6F1']]], 2 => ['font' => ['italic' => true, 'color' => ['rgb' => '808080']]]];
    }
}

class TemplatAnggotaPetunjuk implements FromArray, WithHeadings, WithTitle, ShouldAutoSize, WithStyles
{
    public function title(): string
    {
        return 'Petunjuk';
    }

    public function headings(): array
    {
        return ['Kolom', 'Wajib', 'Isian yang diterima'];
    }

    public function array(): array
    {
        $baris = [];
        foreach (KolomAnggota::KOLOM as [$judul, $keterangan, $wajib]) {
            $baris[] = [$judul, $wajib ? 'Ya' : '', $keterangan];
        }
        $baris[] = ['', '', ''];
        $baris[] = ['Catatan', '', 'Isi data mulai baris 2 di lembar "Data". Jemaat tujuan dipilih di halaman impor. Kolom kosong tidak menimpa data lama. File hasil "Ekspor Excel" dapat langsung diimpor kembali.'];

        return $baris;
    }

    public function styles(Worksheet $sheet): array
    {
        return [1 => ['font' => ['bold' => true]]];
    }
}
