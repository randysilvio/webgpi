<?php

namespace App\Support;

use App\Models\AnggotaJemaat;
use Illuminate\Support\Collection;

/**
 * Hitungan resmi warga jemaat (satu rumus untuk seluruh sistem).
 *
 * DIHITUNG  : status Aktif dan kategori "Anggota" -> dasar statistik dan kewajiban sentralisasi.
 * TERCATAT  : jemaat tamu dan keluarga pendeta berstatus Aktif -> dilayani, tidak dihitung.
 * KK        : anggota dihitung dengan status dalam keluarga "Kepala Keluarga".
 */
class Hitungan
{
    /**
     * Ringkasan per jemaat, dikunci dengan jemaat_id.
     * Kolom: jiwa, kk, laki, perempuan, sidi, tamu, keluarga_pendeta, pendeta (jumlah keluarga pendeta).
     *
     * @param  array<int>|null  $jemaatIds  null = semua jemaat
     */
    public static function perJemaat(?array $jemaatIds = null): Collection
    {
        $q = AnggotaJemaat::query()
            ->where('status_keanggotaan', 'Aktif')
            ->selectRaw("jemaat_id,
                SUM(kategori_keanggotaan = 'Anggota') AS jiwa,
                SUM(kategori_keanggotaan = 'Anggota' AND status_dalam_keluarga = 'Kepala Keluarga') AS kk,
                SUM(kategori_keanggotaan = 'Anggota' AND jenis_kelamin = 'Laki-laki') AS laki,
                SUM(kategori_keanggotaan = 'Anggota' AND jenis_kelamin = 'Perempuan') AS perempuan,
                SUM(kategori_keanggotaan = 'Anggota' AND tanggal_sidi IS NOT NULL) AS sidi,
                SUM(kategori_keanggotaan = 'Jemaat Tamu') AS tamu,
                SUM(kategori_keanggotaan = 'Keluarga Pendeta') AS keluarga_pendeta,
                COUNT(DISTINCT CASE WHEN kategori_keanggotaan = 'Keluarga Pendeta' THEN pegawai_id END) AS pendeta")
            ->groupBy('jemaat_id');

        if ($jemaatIds !== null) {
            $q->whereIn('jemaat_id', $jemaatIds ?: [0]);
        }

        return $q->get()->keyBy('jemaat_id')->map(fn ($r) => (object) [
            'jiwa' => (int) $r->jiwa, 'kk' => (int) $r->kk, 'laki' => (int) $r->laki, 'perempuan' => (int) $r->perempuan,
            'sidi' => (int) $r->sidi, 'tamu' => (int) $r->tamu, 'keluarga_pendeta' => (int) $r->keluarga_pendeta, 'pendeta' => (int) $r->pendeta,
        ]);
    }

    /** Ringkasan satu jemaat (nol semua bila belum ada data). */
    public static function jemaat(int $jemaatId): object
    {
        return static::perJemaat([$jemaatId])->get($jemaatId) ?? static::kosong();
    }

    /** Batas PP No. 1 Pasal 22: satu sektor paling banyak 50 KK, satu unit paling banyak 25 KK. */
    public const MAKS_KK_SEKTOR = 50;
    public const MAKS_KK_UNIT = 25;

    /**
     * Peringatan batas KK per sektor/unit. Dimatikan sementara atas permintaan pengguna:
     * di lapangan ada sektor yang berisi lebih dari 50 KK. Ubah ke true untuk menyalakan lagi.
     */
    public const PERIKSA_BATAS_KK = false;

    /**
     * KK (rumus resmi) per sektor dan per unit pelayanan dalam satu jemaat.
     * Hasil: [ ['sektor' => 'Sektor 1', 'kk' => 40, 'lebih' => false, 'unit' => [ ['unit' => 'Unit A', 'kk' => 20, 'lebih' => false], ... ]], ... ]
     */
    public static function kkPerSektor(int $jemaatId): array
    {
        $baris = AnggotaJemaat::query()
            ->where('jemaat_id', $jemaatId)
            ->where('status_keanggotaan', 'Aktif')
            ->where('kategori_keanggotaan', 'Anggota')
            ->where('status_dalam_keluarga', 'Kepala Keluarga')
            ->selectRaw("COALESCE(NULLIF(TRIM(sektor_pelayanan), ''), '(Belum diisi)') AS sektor,
                COALESCE(NULLIF(TRIM(unit_pelayanan), ''), '(Belum diisi)') AS unit, COUNT(*) AS kk")
            ->groupBy('sektor', 'unit')
            ->get();

        return $baris->groupBy('sektor')->map(function ($unit, $sektor) {
            $kk = (int) $unit->sum('kk');

            return [
                'sektor' => $sektor,
                'kk' => $kk,
                'lebih' => self::PERIKSA_BATAS_KK && $sektor !== '(Belum diisi)' && $kk > self::MAKS_KK_SEKTOR,
                'unit' => $unit->map(fn ($u) => [
                    'unit' => $u->unit,
                    'kk' => (int) $u->kk,
                    'lebih' => self::PERIKSA_BATAS_KK && $u->unit !== '(Belum diisi)' && $u->kk > self::MAKS_KK_UNIT,
                ])->sortBy('unit', SORT_NATURAL)->values()->all(),
            ];
        })->sortBy('sektor', SORT_NATURAL)->values()->all();
    }

    /**
     * Satu aturan untuk semua halaman: jemaat yang belum punya data anggota sama sekali
     * memakai angka isian manual (jumlah_total_jiwa / jumlah_kk) di data jemaat.
     */
    public static function pakaiManual(object $h, $jemaat): bool
    {
        return $h->jiwa === 0 && $h->tamu === 0 && $h->keluarga_pendeta === 0 && (int) ($jemaat->jumlah_total_jiwa ?? 0) > 0;
    }

    /** Jiwa & KK resmi satu jemaat: ['jiwa' => , 'kk' => , 'manual' => bool]. */
    public static function resmi($jemaat, ?object $h = null): object
    {
        $h ??= static::jemaat((int) $jemaat->id);
        $manual = static::pakaiManual($h, $jemaat);

        return (object) [
            'jiwa' => $manual ? (int) $jemaat->jumlah_total_jiwa : $h->jiwa,
            'kk' => $manual ? (int) $jemaat->jumlah_kk : $h->kk,
            'manual' => $manual,
        ];
    }

    /**
     * Jiwa & KK resmi untuk sekumpulan jemaat (query Jemaat yang sudah dibatasi wilayah/filter).
     * Dipakai beranda, daftar jemaat, dan laporan jiwa sehingga angkanya selalu sama.
     */
    public static function totalJemaat(\Illuminate\Database\Eloquent\Builder $jemaatQuery): object
    {
        $jemaats = (clone $jemaatQuery)->setEagerLoads([])->reorder()->get(['jemaat.id', 'jemaat.jumlah_kk', 'jemaat.jumlah_total_jiwa']);
        $hitung = static::perJemaat($jemaats->pluck('id')->all());

        $jiwa = $kk = 0;
        foreach ($jemaats as $j) {
            $r = static::resmi($j, $hitung->get($j->id) ?? static::kosong());
            $jiwa += $r->jiwa;
            $kk += $r->kk;
        }

        return (object) compact('jiwa', 'kk');
    }

    /**
     * Mutasi warga dalam satu tahun, per jemaat (dikunci jemaat_id).
     * lahir, baptis, sidi, nikah (pasangan), meninggal, masuk (atestasi diterima),
     * keluar (atestasi antar jemaat diterima + atestasi keluar GPI Papua).
     *
     * @param  array<int>  $jemaatIds
     */
    public static function mutasiWarga(array $jemaatIds, int $tahun, ?\Carbon\Carbon $dari = null, ?\Carbon\Carbon $sampai = null): Collection
    {
        $ids = $jemaatIds ?: [0];
        // Tanpa rentang: satu tahun penuh. Dengan rentang (mis. triwulan): dari..sampai.
        $periode = fn ($q, string $kolom) => $dari
            ? $q->whereBetween($kolom, [$dari->copy()->startOfDay()->toDateTimeString(), ($sampai ?? $dari)->copy()->endOfDay()->toDateTimeString()])
            : $q->whereYear($kolom, $tahun);
        $kosong = fn () => (object) array_fill_keys(['lahir', 'baptis', 'sidi', 'nikah', 'meninggal', 'masuk', 'keluar'], 0);
        $hasil = collect($jemaatIds)->mapWithKeys(fn ($id) => [(int) $id => $kosong()]);
        $isi = function (string $kunci, $baris) use ($hasil, $kosong) {
            foreach ($baris as $id => $n) {
                $id = (int) $id;
                if (! $hasil->has($id)) {
                    $hasil->put($id, $kosong());
                }
                $hasil->get($id)->{$kunci} += (int) $n;
            }
        };

        $isi('lahir', AnggotaJemaat::whereIn('jemaat_id', $ids)->where('kategori_keanggotaan', 'Anggota')
            ->where(fn ($q) => $periode($q, 'tanggal_lahir'))->groupBy('jemaat_id')->selectRaw('jemaat_id, COUNT(*) n')->pluck('n', 'jemaat_id'));

        foreach (['baptis' => ['sakramen_baptis', 'tanggal_baptis'], 'sidi' => ['sakramen_sidi', 'tanggal_sidi']] as $kunci => [$tabel, $kolom]) {
            $isi($kunci, \Illuminate\Support\Facades\DB::table($tabel)
                ->join('anggota_jemaat', 'anggota_jemaat.id', '=', $tabel.'.anggota_jemaat_id')
                ->whereIn('anggota_jemaat.jemaat_id', $ids)->where(fn ($q) => $periode($q, $tabel.'.'.$kolom))
                ->when(\Illuminate\Support\Facades\Schema::hasColumn($tabel, 'deleted_at'), fn ($q) => $q->whereNull($tabel.'.deleted_at'))
                ->groupBy('anggota_jemaat.jemaat_id')->selectRaw('anggota_jemaat.jemaat_id, COUNT(*) n')->pluck('n', 'jemaat_id'));
        }

        // Nikah dihitung di jemaat suami (istri bergabung dalam keluarga suami).
        $isi('nikah', \Illuminate\Support\Facades\DB::table('sakramen_nikah')
            ->join('anggota_jemaat', 'anggota_jemaat.id', '=', 'sakramen_nikah.suami_id')
            ->whereIn('anggota_jemaat.jemaat_id', $ids)->where(fn ($q) => $periode($q, 'sakramen_nikah.tanggal_nikah'))
            ->when(\Illuminate\Support\Facades\Schema::hasColumn('sakramen_nikah', 'deleted_at'), fn ($q) => $q->whereNull('sakramen_nikah.deleted_at'))
            ->groupBy('anggota_jemaat.jemaat_id')->selectRaw('anggota_jemaat.jemaat_id, COUNT(*) n')->pluck('n', 'jemaat_id'));

        if (\Illuminate\Support\Facades\Schema::hasColumn('anggota_jemaat', 'tanggal_meninggal')) {
            $isi('meninggal', AnggotaJemaat::whereIn('jemaat_id', $ids)->where('status_keanggotaan', 'Meninggal')
                ->where(fn ($q) => $periode($q, 'tanggal_meninggal'))->groupBy('jemaat_id')->selectRaw('jemaat_id, COUNT(*) n')->pluck('n', 'jemaat_id'));
        }

        $atestasi = fn () => \Illuminate\Support\Facades\DB::table('atestasi_anggota')
            ->join('atestasi', 'atestasi.id', '=', 'atestasi_anggota.atestasi_id');

        $isi('masuk', $atestasi()->where('atestasi.status', 'diterima')->whereIn('atestasi.jemaat_tujuan_id', $ids)
            ->where(fn ($q) => $periode($q, 'atestasi.diproses_pada'))
            ->groupBy('atestasi.jemaat_tujuan_id')->selectRaw('atestasi.jemaat_tujuan_id AS jemaat_id, COUNT(*) n')->pluck('n', 'jemaat_id'));

        $isi('keluar', $atestasi()->whereIn('atestasi.jemaat_asal_id', $ids)
            ->where(fn ($q) => $q->where(fn ($a) => $periode($a->where('atestasi.status', 'diterima'), 'atestasi.diproses_pada'))
                ->orWhere(fn ($k) => $k->where('atestasi.jenis', 'keluar_gpi')->where('atestasi.status', 'selesai')->where(fn ($q) => $periode($q, 'atestasi.tanggal_surat'))))
            ->groupBy('atestasi.jemaat_asal_id')->selectRaw('atestasi.jemaat_asal_id AS jemaat_id, COUNT(*) n')->pluck('n', 'jemaat_id'));

        return $hasil;
    }

    public static function kosong(): object
    {
        return (object) ['jiwa' => 0, 'kk' => 0, 'laki' => 0, 'perempuan' => 0, 'sidi' => 0, 'tamu' => 0, 'keluarga_pendeta' => 0, 'pendeta' => 0];
    }
}
