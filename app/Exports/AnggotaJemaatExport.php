<?php

namespace App\Exports;

use App\Models\AnggotaJemaat;
use App\Support\KolomAnggota;
use App\Support\Wilayah;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Ekspor anggota jemaat. Kolom sama dengan templat impor (App\Support\KolomAnggota),
 * ditambah Jemaat & Klasis di depan sebagai keterangan (diabaikan saat impor).
 * Selalu dibatasi wilayah pengguna; filter dari halaman daftar beririsan dengan batas itu.
 */
class AnggotaJemaatExport implements FromQuery, WithHeadings, WithMapping, ShouldAutoSize, WithStyles
{
    public function __construct(
        protected ?string $search = null,
        protected ?int $klasisId = null,
        protected ?int $jemaatId = null,
        protected ?string $nomorKkFilter = null,
        protected ?string $status = null,
    ) {
    }

    public function query()
    {
        $q = AnggotaJemaat::query()->with(['jemaat:id,nama_jemaat,klasis_id', 'jemaat.klasis:id,nama_klasis'])
            ->orderBy('jemaat_id')->orderBy('nomor_kk')->orderBy('tanggal_lahir');

        Wilayah::scopeKolom($q, 'jemaat_id', null);

        if ($this->klasisId) {
            $q->whereHas('jemaat', fn ($j) => $j->where('klasis_id', $this->klasisId));
        }
        if ($this->jemaatId) {
            $q->where('jemaat_id', $this->jemaatId);
        }
        if ($this->nomorKkFilter) {
            $q->where('nomor_kk', 'like', '%'.$this->nomorKkFilter.'%');
        }
        if ($this->status) {
            $q->where('status_keanggotaan', $this->status);
        }
        if ($this->search) {
            $s = '%'.$this->search.'%';
            $q->where(fn ($w) => $w->where('nama_lengkap', 'like', $s)->orWhere('nik', 'like', $s)
                ->orWhere('nomor_buku_induk', 'like', $s)->orWhere('nomor_kk', 'like', $s));
        }

        return $q;
    }

    public function headings(): array
    {
        return array_merge(['Jemaat', 'Klasis'], KolomAnggota::judul());
    }

    public function map($anggota): array
    {
        $baris = [$anggota->jemaat->nama_jemaat ?? '', $anggota->jemaat->klasis->nama_klasis ?? ''];
        foreach (array_keys(KolomAnggota::KOLOM) as $kunci) {
            $baris[] = KolomAnggota::nilaiEkspor($anggota, $kunci);
        }

        return $baris;
    }

    public function styles(Worksheet $sheet): array
    {
        // NIK & No. KK sebagai teks agar 16 digit tidak berubah menjadi notasi ilmiah.
        $sheet->getStyle('D:D')->getNumberFormat()->setFormatCode('@');
        $sheet->getStyle('F:F')->getNumberFormat()->setFormatCode('@');

        return [1 => ['font' => ['bold' => true]]];
    }
}
