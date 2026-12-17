<?php

namespace App\Imports;

use App\Models\AnggotaJemaat;
use App\Support\KolomAnggota;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

/**
 * Impor anggota jemaat dari templat resmi (lihat App\Support\KolomAnggota).
 *
 * - Hanya lembar pertama yang dibaca (lembar "Petunjuk" diabaikan).
 * - Pencocokan data lama: NIK, lalu nomor buku induk, lalu nama + tanggal lahir, lalu nama (dalam jemaat yang sama).
 * - Kolom kosong tidak menimpa data lama.
 * - Baris yang gagal tidak menghentikan impor; ringkasannya dilaporkan.
 */
class AnggotaJemaatImport implements ToCollection, WithHeadingRow, WithMultipleSheets
{
    public int $baru = 0;

    public int $diperbarui = 0;

    /** @var array<int, string> */
    public array $dilewati = [];

    private bool $adaKolomMeninggal;

    public function __construct(private int $jemaatId)
    {
        $this->adaKolomMeninggal = Schema::hasColumn('anggota_jemaat', 'tanggal_meninggal');
    }

    public function sheets(): array
    {
        return [0 => $this];
    }

    public function collection(Collection $baris): void
    {
        foreach ($baris as $i => $row) {
            $nomorBaris = $i + 2; // baris 1 = judul kolom
            $row = $row->toArray();

            $nama = trim((string) KolomAnggota::ambil($row, 'nama_lengkap'));
            if (str_starts_with(strtoupper($nama), 'CONTOH:')) {
                continue; // baris contoh dari templat
            }
            if ($nama === '') {
                if (array_filter($row, fn ($v) => $v !== null && $v !== '')) {
                    $this->dilewati[] = "Baris $nomorBaris: Nama Lengkap kosong.";
                }
                continue;
            }

            try {
                $anggota = $this->cari($row, $nama);
                $baru = ! $anggota->exists;
                $this->isi($anggota, $row, $nama);
                $anggota->save();
                $baru ? $this->baru++ : $this->diperbarui++;
            } catch (\Throwable $e) {
                $pesan = str_contains($e->getMessage(), 'Duplicate') ? 'NIK, nomor buku induk, atau email sudah dipakai anggota lain.' : 'data tidak dapat disimpan.';
                $this->dilewati[] = "Baris $nomorBaris ($nama): $pesan";
            }
        }
    }

    private function cari(array $row, string $nama): AnggotaJemaat
    {
        $dasar = fn () => AnggotaJemaat::where('jemaat_id', $this->jemaatId);

        $nik = trim((string) KolomAnggota::ambil($row, 'nik'));
        if ($nik !== '' && ($a = AnggotaJemaat::where('nik', $nik)->where('jemaat_id', $this->jemaatId)->first())) {
            return $a;
        }
        $induk = trim((string) KolomAnggota::ambil($row, 'nomor_buku_induk'));
        if ($induk !== '' && ($a = $dasar()->where('nomor_buku_induk', $induk)->first())) {
            return $a;
        }
        $lahir = KolomAnggota::tanggal(KolomAnggota::ambil($row, 'tanggal_lahir'));
        if ($lahir && ($a = $dasar()->where('nama_lengkap', $nama)->whereDate('tanggal_lahir', $lahir)->first())) {
            return $a;
        }
        if ($a = $dasar()->where('nama_lengkap', $nama)->when($lahir, fn ($q) => $q->whereNull('tanggal_lahir'))->first()) {
            return $a;
        }

        return new AnggotaJemaat(['jemaat_id' => $this->jemaatId, 'nama_lengkap' => $nama]);
    }

    private function isi(AnggotaJemaat $a, array $row, string $nama): void
    {
        $a->nama_lengkap = $nama;
        $a->jemaat_id = $this->jemaatId;

        foreach (array_keys(KolomAnggota::KOLOM) as $kunci) {
            if ($kunci === 'nama_lengkap' || ($kunci === 'tanggal_meninggal' && ! $this->adaKolomMeninggal)) {
                continue;
            }
            $mentah = KolomAnggota::ambil($row, $kunci);
            if ($mentah === null || (is_string($mentah) && trim($mentah) === '')) {
                continue; // kosong: data lama tidak ditimpa
            }

            if (in_array($kunci, KolomAnggota::TANGGAL, true)) {
                $nilai = KolomAnggota::tanggal($mentah);
            } elseif (isset(KolomAnggota::PILIHAN[$kunci])) {
                $nilai = KolomAnggota::pilihan($kunci, $mentah);
            } elseif (in_array($kunci, ['punya_smartphone', 'akses_internet'], true)) {
                $nilai = KolomAnggota::yaTidak($mentah);
            } else {
                $nilai = is_string($mentah) ? trim($mentah) : $mentah;
                if (in_array($kunci, ['nik', 'nomor_kk', 'telepon', 'nomor_buku_induk'], true)) {
                    $nilai = preg_replace('/\.0$/', '', (string) $nilai); // angka panjang dari Excel
                }
            }

            if ($nilai !== null) {
                $a->{$kunci} = $nilai;
            }
        }

        // Jemaat tamu wajib keterangan gereja asal; tanpa itu tetap dicatat sebagai Anggota.
        if ($a->kategori_keanggotaan === 'Jemaat Tamu' && ! $a->keterangan_kategori) {
            $a->kategori_keanggotaan = 'Anggota';
        }

        if (! $a->exists) {
            $a->status_keanggotaan ??= 'Aktif';
            $a->kategori_keanggotaan ??= 'Anggota';
        }
        if ($a->status_keanggotaan !== 'Meninggal' && $this->adaKolomMeninggal) {
            $a->tanggal_meninggal = null;
        }
    }
}
