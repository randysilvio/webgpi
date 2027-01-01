<?php

namespace App\Exports;

use App\Support\KolomPegawai;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/** Templat impor pegawai: lembar Data, Keluarga, dan Petunjuk. */
class TemplatPegawaiExport implements WithMultipleSheets
{
    public function sheets(): array
    {
        $contoh = ['nama_lengkap' => 'CONTOH: Yohanes Kabes (hapus baris ini)', 'gelar_depan' => 'Pdt.', 'gelar_belakang' => 'S.Th', 'jenis_pegawai' => 'Pendeta', 'status_kepegawaian' => 'Organik', 'status_aktif' => 'Aktif', 'kode_jemaat' => 'FFK-05', 'jenis_kelamin' => 'L', 'tanggal_lahir' => '1980-05-27'];
        $keluarga = ['nama_pegawai' => 'CONTOH: Yohanes Kabes (hapus baris ini)', 'tanggal_lahir_pegawai' => '1980-05-27', 'nama_lengkap' => 'Maria Kabes', 'hubungan' => 'Istri', 'jenis_kelamin' => 'P'];
        $petunjuk = [['Lembar', 'Kolom', 'Wajib', 'Isian yang diterima']];
        foreach (KolomPegawai::DATA as $k => $d) {
            $petunjuk[] = ['Data', $d[0], $d[2] ? 'Ya' : '', KolomPegawai::keterangan($k)];
        }
        foreach (KolomPegawai::KELUARGA as $d) {
            $petunjuk[] = ['Keluarga', $d[0], $d[2] ? 'Ya' : '', $d[1]];
        }

        return [
            $this->lembar('Data', $this->isi(KolomPegawai::DATA, $contoh)),
            $this->lembar('Keluarga', $this->isi(KolomPegawai::KELUARGA, $keluarga)),
            $this->lembar('Petunjuk', $petunjuk),
        ];
    }

    private function isi(array $kolom, array $contoh): array
    {
        return [array_column($kolom, 0), array_map(fn ($k) => $contoh[$k] ?? null, array_keys($kolom))];
    }

    private function lembar(string $judul, array $isi): object
    {
        return new class($judul, $isi) implements FromArray, WithTitle, ShouldAutoSize, WithStyles {
            public function __construct(private string $judul, private array $isi) {}
            public function title(): string { return $this->judul; }
            public function array(): array { return $this->isi; }
            public function styles(Worksheet $sheet): array { return [1 => ['font' => ['bold' => true]]]; }
        };
    }
}
