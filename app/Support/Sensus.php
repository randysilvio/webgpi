<?php

namespace App\Support;

use App\Models\AnggotaJemaat;
use App\Models\UsulanPerubahan;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Logika sensus: menerapkan usulan warga, menandai keluarga terverifikasi, dan menghitung progres.
 */
class Sensus
{
    private static ?bool $kolomVerifikasi = null;

    private static ?bool $kolomAlasan = null;

    public static function adaKolomVerifikasi(): bool
    {
        return static::$kolomVerifikasi ??= Schema::hasColumn('anggota_jemaat', 'terakhir_diverifikasi');
    }

    public static function lupakan(): void
    {
        static::$kolomVerifikasi = null;
        static::$kolomAlasan = null;
    }

    /** Kolom alasan_tidak_aktif sudah ada? (kode bisa tiba di server sebelum migrate). */
    public static function adaKolomAlasan(): bool
    {
        return static::$kolomAlasan ??= Schema::hasColumn('anggota_jemaat', 'alasan_tidak_aktif');
    }

    /** Tandai seluruh keluarga anggota ini sudah diverifikasi hari ini. */
    public static function tandaiKeluarga(AnggotaJemaat $a): int
    {
        if (! static::adaKolomVerifikasi()) {
            return 0;
        }
        $ids = Keluarga::anggota($a)->pluck('id');

        // Langsung lewat query: tanggal verifikasi bukan perubahan biodata, jadi tidak dicatat di riwayat.
        return AnggotaJemaat::whereKey($ids)->update(['terakhir_diverifikasi' => now()->toDateString()]);
    }

    /**
     * Terapkan satu usulan. $kolomDipilih = kolom yang disetujui (null = semua).
     * Mengembalikan daftar catatan (mis. NIK dipakai orang lain sehingga dilewati). Usulan anggota baru yang mirip
     * dengan orang terdaftar tetap menunggu sampai petugas memastikan ($orangBaru).
     */
    public static function terapkan(UsulanPerubahan $u, ?array $kolomDipilih, ?int $userId, bool $orangBaru = false): array
    {
        return CocokAnggota::bergiliran((int) $u->jemaat_id, fn () => static::kerjakan($u, $kolomDipilih, $userId, $orangBaru));
    }

    /** Nama orang terdaftar yang mungkin sama dengan anggota baru pada usulan ini. */
    public static function mungkinSama(UsulanPerubahan $u): array
    {
        $hasil = static::cocokkan($u, $u->data['ubah'] ?? []);

        return AnggotaJemaat::whereKey($hasil['id'] ? [$hasil['id']] : $hasil['calon'])->pluck('nama_lengkap')->all();
    }

    private static function cocokkan(UsulanPerubahan $u, array $ubah): array
    {
        return (new CocokAnggota((int) $u->jemaat_id))->satu($ubah, $u->kepala ? Keluarga::anggota($u->kepala)->pluck('id')->all() : []);
    }

    private static function kerjakan(UsulanPerubahan $u, ?array $kolomDipilih, ?int $userId, bool $orangBaru): array
    {
        $catatan = [];

        DB::transaction(function () use ($u, $kolomDipilih, $userId, $orangBaru, &$catatan) {
            // Dua petugas menekan Setujui bersamaan: hanya yang pertama yang diterapkan.
            if (UsulanPerubahan::whereKey($u->id)->lockForUpdate()->value('status') !== 'menunggu') {
                $catatan[] = 'Usulan ini sudah diproses pengguna lain.';

                return;
            }
            $data = $u->data ?? [];
            $ubah = collect($data['ubah'] ?? [])->only(array_keys(KolomSensus::KOLOM));
            $keluargaUbah = collect($data['keluarga'] ?? [])->only(array_keys(KolomSensus::KOLOM_KELUARGA));
            if ($kolomDipilih !== null) {
                $ubah = $ubah->only($kolomDipilih);
                $keluargaUbah = $keluargaUbah->only($kolomDipilih);
            }

            $anggota = $u->anggota;
            $kepala = $u->kepala ?? $anggota;

            // Disetujui sekaligus: kolom yang sudah dikoreksi kantor setelah warga mengirim tidak dibalik.
            if ($kolomDipilih === null && $anggota) {
                $lama = $data['lama'] ?? [];
                $sudahBerubah = $ubah->filter(fn ($v, $k) => array_key_exists($k, $lama) && ! KolomSensus::sama($k, $anggota->{$k}, $lama[$k]) && ! KolomSensus::sama($k, $anggota->{$k}, $v));
                if ($sudahBerubah->isNotEmpty()) {
                    $catatan[] = "{$anggota->nama_lengkap}: ".$sudahBerubah->keys()->map(fn ($k) => KolomSensus::label($k))->implode(', ').' sudah diubah kantor setelah warga mengirim, jadi tidak diganti.';
                    $ubah = $ubah->except($sudahBerubah->keys());
                }
            }
            // Anggota baru yang ternyata sudah tercatat (mis. lewat pindai KK): dilengkapi, tidak dibuat lagi.
            if (! $anggota && ! $orangBaru && $ubah->get('nama_lengkap')) {
                $cocok = static::cocokkan($u, $ubah->all());
                if ($cocok['calon']) {
                    $catatan[] = $ubah['nama_lengkap'].' belum ditambahkan: mungkin sama dengan '.AnggotaJemaat::whereKey($cocok['calon'])->pluck('nama_lengkap')->unique()->implode(', ').'. Periksa, lalu centang “orang baru” atau tolak usulannya.';

                    return;
                }
                if ($cocok['id']) {
                    $anggota = AnggotaJemaat::find($cocok['id']);
                    $ubah = $ubah->filter(fn ($v, $k) => $anggota->{$k} === null || $anggota->{$k} === '');
                    $catatan[] = "{$anggota->nama_lengkap} sudah terdaftar, jadi datanya dilengkapi dan tidak dibuat baru.";
                    $u->anggota_jemaat_id = $anggota->id;
                }
            }

            if (isset($ubah['nik']) && $ubah['nik']) {
                $pemilik = AnggotaJemaat::where('nik', $ubah['nik'])->when($anggota, fn ($q) => $q->whereKeyNot($anggota->id))->first();
                if ($pemilik) {
                    $catatan[] = 'NIK '.$ubah['nik'].' sudah dipakai '.$pemilik->nama_lengkap.'; NIK tidak diubah.';
                    $ubah->forget('nik');
                }
            }

            if ($u->laporan === 'meninggal' && $anggota) {
                $isi = ['status_keanggotaan' => 'Meninggal'];
                if (Schema::hasColumn('anggota_jemaat', 'tanggal_meninggal')) {
                    $isi['tanggal_meninggal'] = $data['tanggal_meninggal'] ?? now()->toDateString();
                    $isi['tempat_pemakaman'] = $data['tempat_pemakaman'] ?? null;
                }
                $anggota->update($isi);
                array_push($catatan, ...JabatanOtomatis::ambilCatatan());
                if ($perlu = Keluarga::perluKepala($anggota)) {
                    $catatan[] = $perlu;
                }
            } elseif ($anggota) {
                if ($ubah->isNotEmpty()) {
                    $anggota->update($ubah->all());
                }
            } elseif ($ubah->get('nama_lengkap')) {
                // Anggota keluarga baru: ikut KK, alamat, dan sektor kepala keluarga.
                if ($kepala && ! $kepala->nomor_kk && ! $kepala->kode_keluarga_internal) {
                    $kepala->update(['kode_keluarga_internal' => Keluarga::kodeBaru()]);
                }
                $anggota = AnggotaJemaat::create(array_merge([
                    'jemaat_id' => $u->jemaat_id,
                    'status_keanggotaan' => 'Aktif',
                    'kategori_keanggotaan' => AnggotaJemaat::KATEGORI_DIHITUNG,
                    'status_dalam_keluarga' => 'Anak',
                    'nomor_kk' => $kepala?->nomor_kk,
                    'kode_keluarga_internal' => $kepala?->kode_keluarga_internal,
                    'alamat_lengkap' => $kepala?->alamat_lengkap,
                    'sektor_pelayanan' => $kepala?->sektor_pelayanan,
                    'unit_pelayanan' => $kepala?->unit_pelayanan,
                    'tanggal_masuk_jemaat' => now()->toDateString(),
                ], $ubah->filter(fn ($v) => $v !== null)->all()));
                $u->anggota_jemaat_id = $anggota->id;
            }

            if ($keluargaUbah->isNotEmpty() && $kepala) {
                foreach (Keluarga::anggota($kepala) as $orang) {
                    $orang->update($keluargaUbah->all());
                }
            }

            if ($anggota && static::adaKolomVerifikasi()) {
                AnggotaJemaat::whereKey($anggota->id)->update(['terakhir_diverifikasi' => now()->toDateString()]);
            }

            $u->forceFill(['status' => 'disetujui', 'diproses_oleh' => $userId, 'diproses_pada' => now()])->save();
        });

        return $catatan;
    }

    /**
     * Progres sensus tahun berjalan: jumlah KK (kepala keluarga aktif) dan yang sudah diverifikasi.
     * $kelompok: 'sektor' | 'jemaat' | 'klasis'.
     */
    public static function progres(array $jemaatIds, string $kelompok): Collection
    {
        if (! $jemaatIds) {
            return collect();
        }
        $awalTahun = now()->startOfYear()->toDateString();
        $sudah = static::adaKolomVerifikasi() ? "SUM(CASE WHEN a.terakhir_diverifikasi >= '$awalTahun' THEN 1 ELSE 0 END)" : '0';

        [$kolom, $join] = match ($kelompok) {
            'klasis' => ['k.nama_klasis', 'JOIN jemaat j ON j.id = a.jemaat_id JOIN klasis k ON k.id = j.klasis_id'],
            'jemaat' => ['j.nama_jemaat', 'JOIN jemaat j ON j.id = a.jemaat_id'],
            default => ["COALESCE(NULLIF(a.sektor_pelayanan, ''), '(tanpa sektor)')", ''],
        };

        $baris = DB::select(
            "SELECT $kolom AS nama, COUNT(*) AS kk, $sudah AS sudah FROM anggota_jemaat a $join
             WHERE a.deleted_at IS NULL AND a.status_keanggotaan = 'Aktif' AND a.status_dalam_keluarga = 'Kepala Keluarga'
             AND a.jemaat_id IN (".implode(',', array_map('intval', $jemaatIds)).")
             GROUP BY nama ORDER BY nama"
        );

        return collect($baris)->map(fn ($b) => (object) [
            'nama' => $b->nama, 'kk' => (int) $b->kk, 'sudah' => (int) $b->sudah,
            'persen' => $b->kk ? round($b->sudah * 100 / $b->kk) : 0,
        ]);
    }
}
