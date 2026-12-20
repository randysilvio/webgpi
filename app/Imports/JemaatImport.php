<?php

namespace App\Imports;

use App\Exports\JemaatExport;
use App\Models\Jemaat;
use App\Models\Klasis;
use App\Support\KolomAnggota;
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
                $jemaat = Jemaat::firstOrNew(['nama_jemaat' => $nama, 'klasis_id' => $klasisId]);
                $baru = ! $jemaat->exists;
                foreach (array_keys(JemaatExport::KOLOM) as $k) {
                    if (in_array($k, ['nama_klasis', 'nama_jemaat'], true)) {
                        continue;
                    }
                    $v = $row[$k] ?? ($k === 'jumlah_total_jiwa' ? ($row['jumlah_jiwa'] ?? null) : null);
                    if ($v === null || (is_string($v) && trim($v) === '')) {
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

    private function kunciKlasis(string $nama): string
    {
        return strtolower(trim(preg_replace('/^klasis\s+/i', '', $nama)));
    }
}
