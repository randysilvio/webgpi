<?php

namespace App\Imports;

use App\Exports\JemaatExport;
use App\Models\Jemaat;
use App\Models\Klasis;
use App\Support\KolomAnggota;
use App\Support\PetaWilayah;
use App\Support\Wilayah;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

/**
 * Impor jemaat dari templat resmi (kolom: lihat JemaatExport::KOLOM).
 * Pengguna klasis selalu mengimpor ke klasisnya; pengguna sinode menyebut nama klasis per baris.
 * Jemaat yang sudah ada (nama sama dalam klasis yang sama) diperbarui; kolom kosong tidak menimpa.
 */
class JemaatImport implements ToCollection, WithHeadingRow, WithMultipleSheets
{
    public int $baru = 0;

    public int $diperbarui = 0;

    public array $dilewati = [];

    public function __construct(private ?int $klasisTetap = null)
    {
    }

    public function sheets(): array
    {
        return [0 => $this];
    }

    public function collection(Collection $baris): void
    {
        $klasis = Klasis::pluck('id', 'nama_klasis')->mapWithKeys(fn ($id, $nama) => [$this->kunciKlasis($nama) => $id]);

        foreach ($baris as $i => $row) {
            $no = $i + 2;
            $row = $row->toArray();
            $nama = trim((string) ($row['nama_jemaat'] ?? $row['nama_jemaat_wajib'] ?? ''));
            if ($nama === '' || str_starts_with(strtoupper($nama), 'CONTOH:')) {
                continue;
            }

            $klasisId = $this->klasisTetap;
            if (! $klasisId) {
                $id = $row['id_klasis'] ?? $row['id_klasis_wajib'] ?? null;
                $namaKlasis = $row['nama_klasis'] ?? $row['klasis'] ?? $row['klasis_lama'] ?? $row['nama_klasis_readonly'] ?? null;
                $klasisId = ($id && Klasis::whereKey((int) $id)->exists()) ? (int) $id : ($klasis[$this->kunciKlasis((string) $namaKlasis)] ?? null);
            }
            if (! $klasisId) {
                $this->dilewati[] = "Baris $no ($nama): klasis tidak ditemukan.";
                continue;
            }

            try {
                // Jemaat yang sama: kodenya sama, atau namanya sama walau beda penulisan. Nama mengikuti berkas.
                $jemaat = $this->cari($klasisId, $nama, trim((string) ($row['kode_jemaat'] ?? '')));
                $jemaat->nama_jemaat = $nama;
                $baru = ! $jemaat->exists;
                $perkiraan = $this->perkiraan($row);
                foreach (array_keys(JemaatExport::KOLOM) as $k) {
                    if (in_array($k, ['nama_klasis', 'nama_jemaat', 'koordinat_gps', 'titik_perkiraan'], true)) {
                        continue;
                    }
                    $v = $row[$k] ?? ($k === 'jumlah_total_jiwa' ? ($row['jumlah_jiwa'] ?? null) : null);
                    if ($v === null || (is_string($v) && trim($v) === '')) {
                        continue;
                    }
                    if ($k === 'alamat_gereja' && $perkiraan && filled($jemaat->alamat_gereja)) {
                        continue;
                    }
                    $jemaat->{$k} = match ($k) {
                        'tanggal_berdiri' => KolomAnggota::tanggal($v),
                        'jumlah_kk', 'jumlah_total_jiwa' => max(0, (int) $v),
                        'status_jemaat' => collect(['Mandiri', 'Bakal Jemaat', 'Pos Pelayanan'])->first(fn ($s) => strtolower($s) === strtolower(trim($v))) ?? 'Mandiri',
                        'jenis_jemaat' => collect(['Umum', 'Kategorial'])->first(fn ($s) => strtolower($s) === strtolower(trim($v))) ?? 'Umum',
                        default => is_string($v) ? trim($v) : $v,
                    };
                }
                if (! $this->isiTitik($jemaat, $row)) {
                    $this->dilewati[] = "Baris $no ($nama): Koordinat GPS harus lintang, bujur. Contoh: -2.9262, 132.2929.";
                    continue;
                }
                if ($baru) {
                    $jemaat->kode_jemaat ??= 'J-'.date('Y').'-'.strtoupper(Str::random(4));
                    $jemaat->status_jemaat ??= 'Mandiri';
                    $jemaat->jenis_jemaat ??= 'Umum';
                    $jemaat->jumlah_kk ??= 0;
                    $jemaat->jumlah_total_jiwa ??= 0;
                }
                $jemaat->save();
                $baru ? $this->baru++ : $this->diperbarui++;
            } catch (\Throwable $e) {
                $this->dilewati[] = "Baris $no ($nama): ".(str_contains($e->getMessage(), 'Duplicate') ? 'kode atau email jemaat sudah dipakai.' : 'data tidak dapat disimpan.');
            }
        }
    }

    private function perkiraan(array $row): bool
    {
        return in_array(strtolower(trim((string) ($row['titik_perkiraan'] ?? ''))), ['ya', 'y', '1'], true);
    }

    /** Titik peta. Titik (dan alamat) perkiraan dari berkas tidak mengganti yang sudah ada di sistem. False bila tidak terbaca. */
    private function isiTitik(Jemaat $jemaat, array $row): bool
    {
        $isian = trim((string) ($row['koordinat_gps'] ?? ''));
        if ($isian === '') {
            return true;
        }
        if (! $titik = PetaWilayah::titik($isian)) {
            return false;
        }

        $perkiraan = $this->perkiraan($row);
        if ($perkiraan && filled($jemaat->koordinat_gps)) {
            return true;
        }
        $jemaat->koordinat_gps = implode(', ', $titik);
        if (PetaWilayah::adaKolomPerkiraan('jemaat')) {
            $jemaat->titik_perkiraan = $perkiraan;
        }

        return true;
    }

    private function cari(int $klasisId, string $nama, string $kode): Jemaat
    {
        $ada = Jemaat::where('klasis_id', $klasisId)->orderBy('id')->get();
        $namaKlasis = (string) Klasis::whereKey($klasisId)->value('nama_klasis');
        $kunci = Wilayah::kunciNama($nama, $namaKlasis);

        return ($kode !== '' ? $ada->first(fn ($j) => strcasecmp((string) $j->kode_jemaat, $kode) === 0) : null)
            ?? $ada->first(fn ($j) => strcasecmp($j->nama_jemaat, $nama) === 0)
            ?? $ada->first(fn ($j) => Wilayah::kunciNama($j->nama_jemaat, $namaKlasis) === $kunci)
            ?? new Jemaat(['klasis_id' => $klasisId]);
    }

    private function kunciKlasis(string $nama): string
    {
        return strtolower(trim(preg_replace('/^klasis\s+/i', '', $nama)));
    }
}
