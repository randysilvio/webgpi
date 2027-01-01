<?php

namespace App\Exports;

use App\Models\Jemaat;
use App\Support\Wilayah;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Ekspor data jemaat. Judul kolom sama dengan templat impor, sehingga file ini dapat diimpor kembali.
 * Dibatasi wilayah pengguna.
 */
class JemaatExport implements FromQuery, WithHeadings, WithMapping, ShouldAutoSize, WithStyles
{
    /** kunci => [judul, keterangan, wajib] */
    public const KOLOM = [
        'nama_klasis'        => ['Nama Klasis', 'Wajib untuk pengguna sinode. Harus sama dengan nama klasis di sistem.', true],
        'nama_jemaat'        => ['Nama Jemaat', 'Wajib.', true],
        'kode_jemaat'        => ['Kode Jemaat', 'Kosongkan untuk dibuat otomatis.', false],
        'alamat_gereja'      => ['Alamat Gereja', '', false],
        'koordinat_gps'      => ['Koordinat GPS', 'Letak gereja di peta: lintang, bujur. Contoh: -2.9262, 132.2929', false],
        'titik_perkiraan'    => ['Titik Perkiraan', 'Ya = letaknya baru perkiraan (kampung/kota). Kosong atau Tidak = sudah tepat.', false],
        'status_jemaat'      => ['Status Jemaat', 'Mandiri / Bakal Jemaat / Pos Pelayanan (kosong = Mandiri)', false],
        'jenis_jemaat'       => ['Jenis Jemaat', 'Umum / Kategorial (kosong = Umum)', false],
        'tanggal_berdiri'    => ['Tanggal Berdiri', 'TTTT-BB-HH', false],
        'nomor_sk_pendirian' => ['Nomor SK Pendirian', '', false],
        'jemaat_induk'       => ['Jemaat Induk', 'Diisi bila hasil pemekaran', false],
        'jumlah_kk'          => ['Jumlah KK', 'Angka manual, dipakai selama data anggota belum diinput', false],
        'jumlah_total_jiwa'  => ['Jumlah Jiwa', 'Angka manual, dipakai selama data anggota belum diinput', false],
        'telepon_kantor'     => ['Telepon Kantor', '', false],
        'email_jemaat'       => ['Email Jemaat', '', false],
        'website_jemaat'     => ['Website Jemaat', '', false],
        'sejarah_singkat'    => ['Sejarah Singkat', '', false],
    ];

    public function __construct(protected ?int $klasisId = null)
    {
    }

    public function query()
    {
        $q = Jemaat::with('klasis:id,nama_klasis')->orderBy('klasis_id')->orderBy('nama_jemaat');
        Wilayah::scopeKolom($q, 'id', 'klasis_id');
        if ($this->klasisId) {
            $q->where('klasis_id', $this->klasisId);
        }

        return $q;
    }

    public function headings(): array
    {
        return array_column(self::KOLOM, 0);
    }

    public function map($jemaat): array
    {
        $baris = [];
        foreach (array_keys(self::KOLOM) as $k) {
            $baris[] = match ($k) {
                'nama_klasis' => $jemaat->klasis->nama_klasis ?? '',
                'tanggal_berdiri' => $jemaat->tanggal_berdiri?->format('Y-m-d'),
                'titik_perkiraan' => blank($jemaat->koordinat_gps) ? null : ($jemaat->titik_perkiraan ? 'Ya' : 'Tidak'),
                default => $jemaat->{$k},
            };
        }

        return $baris;
    }

    public function styles(Worksheet $sheet): array
    {
        return [1 => ['font' => ['bold' => true]]];
    }
}
