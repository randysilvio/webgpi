<?php

namespace App\Exports;

use App\Models\AnggotaJemaat;
use App\Support\KolomAnggota;
use App\Support\Wilayah;

/**
 * Ekspor anggota jemaat. Kolom sama dengan templat impor (App\Support\KolomAnggota),
 * ditambah Jemaat & Klasis di depan sebagai keterangan (diabaikan saat impor).
 * Ditulis lewat App\Support\XlsxAlir karena seluruh sinode berisi puluhan ribu baris.
 * Selalu dibatasi wilayah pengguna; filter dari halaman daftar beririsan dengan batas itu.
 */
class AnggotaJemaatExport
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
        $q = AnggotaJemaat::query()->orderBy('jemaat_id')->orderBy('nomor_kk')->orderBy('tanggal_lahir');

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

    /** Baris berkas, diambil per 1.000 anggota supaya memori tetap kecil. */
    public function baris(): \Generator
    {
        foreach ($this->query()->orderBy('id')->pluck('id')->chunk(1000) as $ids) {
            $anggota = AnggotaJemaat::with(['jemaat:id,nama_jemaat,klasis_id', 'jemaat.klasis:id,nama_klasis'])->whereKey($ids->all())->get()->keyBy('id');
            foreach ($ids as $id) {
                if ($a = $anggota->get($id)) {
                    yield $this->map($a);
                }
            }
        }
    }
}
