<?php

namespace App\Imports;

use App\Models\Jemaat;
use App\Models\Klasis;
use App\Models\KeluargaPegawai;
use App\Models\Pegawai;
use App\Support\CocokAnggota;
use App\Support\KolomAnggota;
use App\Support\KolomPegawai;
use App\Support\Wilayah;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\SkipsUnknownSheets;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

/**
 * Impor pegawai/pendeta (lembar Data) beserta suami/istri dan anak (lembar Keluarga).
 *
 * Pegawai yang sudah terdaftar dikenali dari NIPG, NIK, atau nama + tanggal lahir; yang diisi hanya
 * kolom yang masih kosong, sehingga data di web tidak tertimpa. Akun login tidak dibuat.
 */
class PegawaiImport implements WithMultipleSheets, SkipsUnknownSheets
{
    public int $baru = 0;

    public int $diperbarui = 0;

    public int $keluarga = 0;

    public int $tanpaNipg = 0;

    /** @var string[] */
    public array $dilewati = [];

    /** @var array<int, array{kunci: string, lahir: string, nama: string, hapus: bool}> */
    private array $ada = [];

    private array $jemaat = [];

    private array $klasis = [];

    private int $urutSementara;

    public function __construct()
    {
        foreach (Pegawai::withTrashed()->toBase()->get(['id', 'nama_lengkap', 'tanggal_lahir', 'deleted_at']) as $p) {
            $this->catat($p->id, $p->nama_lengkap, substr((string) $p->tanggal_lahir, 0, 10), $p->deleted_at !== null);
        }
        $namaKlasis = [];
        foreach (Klasis::toBase()->get(['id', 'nama_klasis']) as $k) {
            $namaKlasis[$k->id] = $k->nama_klasis;
            $this->klasis[Wilayah::kunciNama($k->nama_klasis)] = $k->id;
        }
        foreach (Jemaat::toBase()->get(['id', 'klasis_id', 'kode_jemaat', 'nama_jemaat']) as $j) {
            $this->jemaat['kode'][strtoupper((string) $j->kode_jemaat)] = $j;
            $this->jemaat['nama'][$j->klasis_id.'|'.Wilayah::kunciNama($j->nama_jemaat, $namaKlasis[$j->klasis_id] ?? '')] = $j;
        }
        $this->urutSementara = (int) Pegawai::withTrashed()->where('nipg', 'like', 'BELUM-%')->selectRaw('max(cast(substring(nipg, 7) as unsigned)) n')->value('n');
    }

    public function sheets(): array
    {
        return [0 => $this->lembar(fn ($r, $no) => $this->pegawai($r, $no)), 'Keluarga' => $this->lembar(fn ($r, $no) => $this->keluarga($r, $no))];
    }

    public function onUnknownSheet($sheetName): void
    {
        // Lembar Keluarga boleh tidak ada (misalnya berkas CSV).
    }

    private function lembar(\Closure $olah): object
    {
        return new class($olah) implements ToCollection, WithHeadingRow {
            public function __construct(private \Closure $olah) {}

            public function collection(Collection $baris): void
            {
                foreach ($baris as $i => $row) {
                    ($this->olah)(array_map(fn ($v) => is_string($v) ? trim(preg_replace('/\s+/u', ' ', $v)) : $v, $row->toArray()), $i + 2);
                }
            }
        };
    }

    private function pegawai(array $row, int $no): void
    {
        $nama = (string) ($row['nama_lengkap'] ?? '');
        if ($nama === '' || str_starts_with(strtoupper($nama), 'CONTOH:')) {
            return;
        }

        $data = ['nama_lengkap' => $nama];
        foreach (array_keys(KolomPegawai::DATA) as $k) {
            $v = $row[$k] ?? null;
            if ($v === null || $v === '' || in_array($k, ['nama_lengkap', 'kode_jemaat', 'nama_klasis', 'nama_jemaat', 'kode_jemaat_ibadah', 'nama_jemaat_ibadah'], true)) {
                continue;
            }
            if (in_array($k, KolomPegawai::TANGGAL, true)) {
                $v = KolomAnggota::tanggal($v);
            } elseif ($pilihan = KolomPegawai::pilihan($k)) {
                $asli = $v;
                $v = collect($pilihan)->first(fn ($p) => strcasecmp($p, (string) $v) === 0);
                if ($v === null) {
                    $this->dilewati[] = "Baris $no ($nama): \"$asli\" bukan pilihan ".KolomPegawai::DATA[$k][0].'.';

                    return;
                }
            } elseif ($k === 'jenis_kelamin') {
                $v = ['L' => 'L', 'P' => 'P'][strtoupper(substr((string) $v, 0, 1))] ?? null;
            } elseif ($k === 'nik_ktp' && ! preg_match('/^\d{16}$/', (string) $v)) {
                $this->dilewati[] = "Baris $no ($nama): NIK bukan 16 digit, dikosongkan.";
                $v = null;
            }
            if ($v !== null) {
                $data[$k] = is_string($v) ? $v : (string) $v;
            }
        }

        $kurang = array_filter(['tanggal_lahir', 'jenis_kelamin', 'jenis_pegawai', 'status_kepegawaian'], fn ($k) => empty($data[$k]));
        if ($kurang) {
            $this->dilewati[] = "Baris $no ($nama): ".implode(', ', array_map(fn ($k) => KolomPegawai::DATA[$k][0], $kurang)).' belum diisi dengan benar.';

            return;
        }
        if ($data['tanggal_lahir'] >= date('Y-m-d')) {
            $this->dilewati[] = "Baris $no ($nama): tanggal lahir tidak benar.";

            return;
        }

        [$data['klasis_id'], $data['jemaat_id']] = $this->tempat($row, "Baris $no ($nama)");

        $kodeIbadah = strtoupper((string) ($row['kode_jemaat_ibadah'] ?? ''));
        if ($kodeIbadah !== '' && Pegawai::adaKolomIbadah()) {
            $data['jemaat_ibadah_id'] = $this->jemaat['kode'][$kodeIbadah]->id ?? null;
            if (! $data['jemaat_ibadah_id']) {
                $this->dilewati[] = "Baris $no ($nama): jemaat tempat beribadah $kodeIbadah tidak ditemukan, dikosongkan.";
            }
        }

        $lama = $this->cari($data, $mirip);
        if ($mirip) {
            $this->dilewati[] = "Baris $no ($nama): tanggal lahirnya sama dan namanya mirip dengan {$mirip['nama']} yang sudah terdaftar. Periksa dulu, tidak ditambahkan.";

            return;
        }
        if ($lama && $lama->trashed()) {
            $this->dilewati[] = "Baris $no ($nama): ada di arsip pegawai yang dihapus, tidak ditambahkan.";

            return;
        }

        try {
            if ($lama) {
                // Tempat tugas diisi bersama-sama atau tidak sama sekali.
                if ($lama->klasis_id || $lama->jemaat_id) {
                    unset($data['klasis_id'], $data['jemaat_id']);
                }
                if (! empty($data['nipg']) && str_starts_with((string) $lama->nipg, 'BELUM-')) {
                    $lama->nipg = $data['nipg'];
                }
                foreach ($data as $k => $v) {
                    if (($lama->{$k} === null || $lama->{$k} === '') && $v !== null) {
                        $lama->{$k} = $v;
                    }
                }
                $lama->save();
                $this->diperbarui++;

                return;
            }

            if (empty($data['nipg'])) {
                $data['nipg'] = sprintf('BELUM-%04d', ++$this->urutSementara);
                $this->tanpaNipg++;
            }
            $p = Pegawai::create($data + [
                'status_aktif' => 'Aktif',
                'tanggal_pensiun' => Pegawai::hitungTanggalPensiun($data['tanggal_lahir'], $data['jenis_pegawai']),
            ]);
            $this->catat($p->id, $nama, $data['tanggal_lahir'], false);
            $this->baru++;
        } catch (\Illuminate\Database\QueryException $e) {
            $this->dilewati[] = "Baris $no ($nama): ".(str_contains($e->getMessage(), 'Duplicate') ? 'NIPG sudah dipakai orang lain.' : 'data tidak dapat disimpan, periksa panjang isiannya.');
        }
    }

    private function keluarga(array $row, int $no): void
    {
        $nama = (string) ($row['nama_lengkap'] ?? '');
        $pegawai = (string) ($row['nama_pegawai'] ?? '');
        if ($nama === '' || str_starts_with(strtoupper($pegawai), 'CONTOH:')) {
            return;
        }
        $lahir = KolomAnggota::tanggal($row['tanggal_lahir_pegawai'] ?? null);
        $id = $this->idPegawai($pegawai, (string) $lahir);
        $hubungan = ['suami' => 'Suami', 'istri' => 'Istri', 'anak' => 'Anak'][strtolower((string) ($row['hubungan'] ?? ''))] ?? null;
        if (! $id || ! $hubungan) {
            $this->dilewati[] = "Lembar Keluarga baris $no ($nama): ".($id ? 'hubungan harus Suami, Istri, atau Anak.' : "pegawai $pegawai tidak ditemukan.");

            return;
        }
        if (KeluargaPegawai::where('pegawai_id', $id)->pluck('nama_lengkap')->contains(fn ($n) => CocokAnggota::nama($n) === CocokAnggota::nama($nama))) {
            return;
        }
        KeluargaPegawai::create([
            'pegawai_id' => $id,
            'nama_lengkap' => $nama,
            'hubungan' => $hubungan,
            'jenis_kelamin' => ['L' => 'L', 'P' => 'P'][strtoupper(substr((string) ($row['jenis_kelamin'] ?? ''), 0, 1))] ?? null,
            'tempat_lahir' => $row['tempat_lahir'] ?? null,
            'tanggal_lahir' => KolomAnggota::tanggal($row['tanggal_lahir'] ?? null),
            'pendidikan_terakhir' => $row['pendidikan_terakhir'] ?? null,
            'pekerjaan' => $row['pekerjaan'] ?? null,
            'status_tunjangan' => false,
        ]);
        $this->keluarga++;
    }

    /** Pegawai yang sama: NIPG, NIK, atau nama + tanggal lahir. $mirip diisi bila hanya namanya yang hampir sama. */
    private function cari(array $data, ?array &$mirip): ?Pegawai
    {
        $mirip = null;
        foreach (['nipg', 'nik_ktp'] as $k) {
            if (! empty($data[$k]) && ($p = Pegawai::withTrashed()->where($k, $data[$k])->first())
                && ($k === 'nik_ktp' || CocokAnggota::nama($p->nama_lengkap) === CocokAnggota::nama($data['nama_lengkap']))) {
                return $p;
            }
        }
        if ($id = $this->idPegawai($data['nama_lengkap'], $data['tanggal_lahir'])) {
            return Pegawai::withTrashed()->find($id);
        }
        $kunci = CocokAnggota::nama($data['nama_lengkap']);
        foreach ($this->ada as $a) {
            if ($a['lahir'] === $data['tanggal_lahir']) {
                similar_text($a['kunci'], $kunci, $persen);
                if ($persen >= 80) {
                    $mirip = $a;
                }
            }
        }

        return null;
    }

    private function catat(int $id, string $nama, string $lahir, bool $hapus): void
    {
        $this->ada[$id] = ['kunci' => CocokAnggota::nama($nama), 'lahir' => $lahir, 'nama' => $nama, 'hapus' => $hapus];
    }

    private function idPegawai(string $nama, string $lahir): ?int
    {
        $kunci = CocokAnggota::nama($nama);
        foreach ($this->ada as $id => $a) {
            if ($a['kunci'] === $kunci && $a['lahir'] === $lahir) {
                return $id;
            }
        }

        return null;
    }

    /** @return array{0: ?int, 1: ?int} klasis_id, jemaat_id */
    private function tempat(array $row, string $siapa): array
    {
        $kode = strtoupper((string) ($row['kode_jemaat'] ?? ''));
        $namaKlasis = (string) ($row['nama_klasis'] ?? '');
        $namaJemaat = (string) ($row['nama_jemaat'] ?? '');
        $klasisId = $namaKlasis === '' ? null : ($this->klasis[Wilayah::kunciNama($namaKlasis)] ?? null);
        $jemaat = ($kode !== '' ? ($this->jemaat['kode'][$kode] ?? null) : null)
            ?? ($klasisId && $namaJemaat !== '' ? ($this->jemaat['nama'][$klasisId.'|'.Wilayah::kunciNama($namaJemaat, $namaKlasis)] ?? null) : null);

        if (! $jemaat && ($kode !== '' || $namaJemaat !== '' || ($namaKlasis !== '' && ! $klasisId))) {
            $this->dilewati[] = "$siapa: tempat tugas ".trim("$kode $namaJemaat $namaKlasis").' tidak ditemukan, '.($klasisId ? 'hanya klasisnya yang diisi.' : 'dikosongkan.');
        }

        return $jemaat ? [$jemaat->klasis_id, $jemaat->id] : [$klasisId, null];
    }
}
