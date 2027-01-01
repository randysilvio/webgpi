<?php

namespace App\Exports;

use App\Models\Klasis;
use App\Support\Wilayah;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Ekspor data klasis. Judul kolom = templat impor, sehingga file dapat diimpor kembali.
 * Jika $templat true, hanya judul + satu baris contoh.
 */
class KlasisExport implements FromQuery, WithHeadings, WithMapping, ShouldAutoSize, WithStyles
{
    /** kunci => judul */
    public const KOLOM = [
        'nama_klasis'          => 'Nama Klasis',
        'kode_klasis'          => 'Kode Klasis',
        'pusat_klasis'         => 'Pusat Klasis',
        'kabupaten_kota'       => 'Kabupaten Kota',
        'alamat_kantor'        => 'Alamat Kantor',
        'latitude'             => 'Latitude',
        'longitude'            => 'Longitude',
        'titik_perkiraan'      => 'Titik Perkiraan',
        'telepon_kantor'       => 'Telepon Kantor',
        'email_klasis'         => 'Email Klasis',
        'website_klasis'       => 'Website Klasis',
        'tanggal_pembentukan'  => 'Tanggal Pembentukan',
        'nomor_sk_pembentukan' => 'Nomor SK Pembentukan',
        'klasis_induk'         => 'Klasis Induk',
        'wilayah_pelayanan'    => 'Wilayah Pelayanan',
        'sejarah_singkat'      => 'Sejarah Singkat',
        'nipg_ketua_mpk'       => 'NIPG Ketua MPK',
        'nama_ketua_mpk'       => 'Nama Ketua MPK (info)',
    ];

    public function __construct(private bool $templat = false)
    {
    }

    public function query()
    {
        $q = Klasis::with('ketuaMp')->orderBy('nama_klasis');
        Wilayah::scopeKolom($q, null, 'id');
        if ($this->templat) {
            $q->whereRaw('1 = 0');
        }

        return $q;
    }

    public function headings(): array
    {
        return array_values(self::KOLOM);
    }

    public function map($k): array
    {
        return array_map(fn ($kunci) => match ($kunci) {
            'tanggal_pembentukan' => $k->tanggal_pembentukan?->format('Y-m-d'),
            'titik_perkiraan' => blank($k->latitude) ? null : ($k->titik_perkiraan ? 'Ya' : 'Tidak'),
            'nipg_ketua_mpk' => $k->ketuaMp->nipg ?? '',
            'nama_ketua_mpk' => $k->ketuaMp->nama_lengkap ?? '',
            default => $k->{$kunci},
        }, array_keys(self::KOLOM));
    }

    public function styles(Worksheet $sheet): array
    {
        return [1 => ['font' => ['bold' => true]]];
    }
}
