<?php

namespace App\Imports;

use App\Exports\KlasisExport;
use App\Models\Klasis;
use App\Models\Pegawai;
use App\Support\KolomAnggota;
use App\Support\PetaWilayah;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

/**
 * Impor klasis. Klasis yang sudah ada (kode atau nama sama) diperbarui; kolom kosong tidak menimpa.
 */
class KlasisImport implements ToCollection, WithHeadingRow, WithMultipleSheets
{
    public int $baru = 0;

    public int $diperbarui = 0;

    public array $dilewati = [];

    public function sheets(): array
    {
        return [0 => $this];
    }

    public function collection(Collection $baris): void
    {
        foreach ($baris as $i => $row) {
            $row = $row->toArray();
            $nama = trim((string) ($row['nama_klasis'] ?? $row['nama_klasis_wajib'] ?? ''));
            $kode = trim((string) ($row['kode_klasis'] ?? $row['kode_klasis_unik_opsional'] ?? ''));
            if ($nama === '' || str_starts_with(strtoupper($nama), 'CONTOH:')) {
                continue;
            }

            try {
                $klasis = ($kode !== '' ? Klasis::where('kode_klasis', $kode)->first() : null)
                    ?? Klasis::where('nama_klasis', $nama)->first()
                    ?? new Klasis();
                $baru = ! $klasis->exists;
                $klasis->nama_klasis = $nama;
                if ($kode !== '') {
                    $klasis->kode_klasis = $kode;
                }
                foreach (array_keys(KlasisExport::KOLOM) as $k) {
                    if (in_array($k, ['nama_klasis', 'kode_klasis', 'nipg_ketua_mpk', 'nama_ketua_mpk', 'latitude', 'longitude', 'titik_perkiraan'], true)) {
                        continue;
                    }
                    $v = $row[$k] ?? null;
                    if ($v === null || (is_string($v) && trim($v) === '')) {
                        continue;
                    }
                    $klasis->{$k} = $k === 'tanggal_pembentukan' ? KolomAnggota::tanggal($v) : (is_string($v) ? trim($v) : $v);
                }
                if (! $this->isiTitik($klasis, $row)) {
                    $this->dilewati[] = 'Baris '.($i + 2)." ($nama): Latitude dan Longitude harus angka koordinat. Contoh: -2.9262 dan 132.2929.";
                    continue;
                }
                $nipg = trim((string) ($row['nipg_ketua_mpk'] ?? ''));
                // Ketua yang sudah ditetapkan di Struktur Organisasi tidak ditimpa impor (satu sumber).
                $diStruktur = ! $baru && \App\Models\StrukturOrganisasi::lingkup('klasis', $klasis->id)->where('badan', 'MPK')->where('jabatan', 'Ketua')
                    ->where('aktif', true)->where(fn ($q) => $q->whereNotNull('pegawai_id')->orWhereNotNull('anggota_jemaat_id'))->exists();
                if ($nipg !== '' && ! $diStruktur && ($p = Pegawai::where('nipg', $nipg)->first())) {
                    $klasis->ketua_mpk_pendeta_id = $p->id;
                }
                $klasis->save();
                $baru ? $this->baru++ : $this->diperbarui++;
            } catch (\Throwable $e) {
                $this->dilewati[] = 'Baris '.($i + 2)." ($nama): ".(str_contains($e->getMessage(), 'Duplicate') ? 'kode atau email klasis sudah dipakai.' : 'data tidak dapat disimpan.');
            }
        }
    }

    /** Titik kantor di peta. Titik perkiraan dari berkas tidak menggeser titik yang sudah ada. False bila tidak terbaca. */
    private function isiTitik(Klasis $klasis, array $row): bool
    {
        [$lat, $lng] = [trim((string) ($row['latitude'] ?? '')), trim((string) ($row['longitude'] ?? ''))];
        if ($lat === '' && $lng === '') {
            return true;
        }
        if (! $titik = PetaWilayah::titik("$lat; $lng")) {
            return false;
        }

        $perkiraan = in_array(strtolower(trim((string) ($row['titik_perkiraan'] ?? ''))), ['ya', 'y', '1'], true);
        if ($perkiraan && filled($klasis->latitude) && filled($klasis->longitude)) {
            return true;
        }
        [$klasis->latitude, $klasis->longitude] = $titik;
        if (PetaWilayah::adaKolomPerkiraan('klasis')) {
            $klasis->titik_perkiraan = $perkiraan;
        }

        return true;
    }
}
