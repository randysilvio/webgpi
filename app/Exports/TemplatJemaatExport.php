<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/** Templat impor jemaat: lembar Data + Petunjuk. */
class TemplatJemaatExport implements WithMultipleSheets
{
    public function sheets(): array
    {
        $data = new class implements FromArray, WithHeadings, WithTitle, ShouldAutoSize, WithStyles {
            public function title(): string { return 'Data'; }
            public function headings(): array { return array_column(JemaatExport::KOLOM, 0); }
            public function array(): array
            {
                $contoh = ['nama_klasis' => 'Fakfak', 'nama_jemaat' => 'CONTOH: Jemaat Bethel (hapus baris ini)', 'status_jemaat' => 'Mandiri', 'jenis_jemaat' => 'Umum'];

                return [array_map(fn ($k) => $contoh[$k] ?? null, array_keys(JemaatExport::KOLOM))];
            }
            public function styles(Worksheet $sheet): array { return [1 => ['font' => ['bold' => true]], 2 => ['font' => ['italic' => true, 'color' => ['rgb' => '808080']]]]; }
        };
        $petunjuk = new class implements FromArray, WithHeadings, WithTitle, ShouldAutoSize {
            public function title(): string { return 'Petunjuk'; }
            public function headings(): array { return ['Kolom', 'Wajib', 'Isian yang diterima']; }
            public function array(): array
            {
                return array_map(fn ($k) => [$k[0], $k[2] ? 'Ya' : '', $k[1]], array_values(JemaatExport::KOLOM));
            }
        };

        return [$data, $petunjuk];
    }
}
