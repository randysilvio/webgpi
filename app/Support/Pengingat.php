<?php

namespace App\Support;

use App\Models\AnggotaJemaat;
use App\Models\SakramenNikah;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Pengingat pelayanan untuk kantor jemaat/klasis, diambil dari data yang sudah ada.
 * Setiap pengingat punya kode yang juga dipakai sebagai filter daftar anggota
 * (?perlu=kode), sehingga satu klik langsung membuka warga yang dimaksud.
 */
class Pengingat
{
    public const HARI = 7;

    public const USIA_SIDI = 17;

    /** kode => [label, ikon] */
    public const JENIS = [
        'ultah'         => ['Ulang tahun 7 hari ke depan', 'cake'],
        'belum_sidi'    => ['Warga 17 tahun ke atas belum sidi (calon katekisasi)', 'book-open-check'],
        'belum_baptis'  => ['Warga belum tercatat baptis', 'droplet'],
        'tanpa_sektor'  => ['Warga belum punya sektor/unit pelayanan', 'map-pin-off'],
        'belum_lengkap' => ['Data warga belum lengkap (tanggal lahir / jenis kelamin)', 'file-warning'],
        'nik_salah'     => ['NIK tidak cocok dengan tanggal lahir / jenis kelamin, atau bukan 16 angka', 'id-card'],
    ];

    /** Tanggal (bulan-hari) dalam rentang pengingat, mulai hari ini. */
    public static function tanggalMendatang(): array
    {
        $hasil = [];
        for ($i = 0; $i < self::HARI; $i++) {
            $hasil[] = now()->addDays($i)->format('m-d');
        }

        return $hasil;
    }

    /** Terapkan filter pengingat pada query anggota. */
    public static function terapkan(Builder $q, string $kode): Builder
    {
        $dewasa = now()->subYears(self::USIA_SIDI)->toDateString();

        return match ($kode) {
            'ultah' => $q->aktif()->whereNotNull('tanggal_lahir')
                ->whereRaw("DATE_FORMAT(tanggal_lahir, '%m-%d') IN (".implode(',', array_fill(0, self::HARI, '?')).')', static::tanggalMendatang()),
            'belum_sidi' => $q->dihitung()->whereNull('tanggal_sidi')->whereNotNull('tanggal_lahir')->where('tanggal_lahir', '<=', $dewasa),
            'belum_baptis' => $q->dihitung()->whereNull('tanggal_baptis'),
            'tanpa_sektor' => $q->aktif()->where(fn ($w) => $w->whereNull('sektor_pelayanan')->orWhere('sektor_pelayanan', '')
                ->orWhereNull('unit_pelayanan')->orWhere('unit_pelayanan', '')),
            'belum_lengkap' => $q->aktif()->where(fn ($w) => $w->whereNull('tanggal_lahir')->orWhereNull('jenis_kelamin')->orWhere('jenis_kelamin', '')),
            'nik_salah' => $q->aktif()->whereRaw(Nik::sqlBermasalah()),
            default => $q,
        };
    }

    /** Jumlah per pengingat di wilayah pengguna (hanya yang ada isinya). */
    public static function ringkasan(): Collection
    {
        if (! in_array(Wilayah::level(), ['jemaat', 'klasis'], true) || ! Akses::boleh('anggota')) {
            return collect();
        }

        return collect(self::JENIS)->map(function ($info, $kode) {
            $n = static::terapkan(Wilayah::scopeKolom(AnggotaJemaat::query(), 'jemaat_id', null), $kode)->count();

            return ['kode' => $kode, 'label' => $info[0], 'ikon' => $info[1], 'jumlah' => $n,
                'url' => route('admin.anggota-jemaat.index', ['perlu' => $kode])];
        })->filter(fn ($p) => $p['jumlah'] > 0)->values()
            ->when(Akses::bolehUbah('sensus') && \App\Models\TautanKeluarga::tersedia(), function ($daftar) {
                $n = Wilayah::scopeKolom(\App\Models\UsulanPerubahan::menunggu(), 'jemaat_id', null)->count();

                return $n ? $daftar->prepend(['kode' => 'antrean', 'label' => 'Usulan perubahan data dari warga menunggu verifikasi', 'ikon' => 'inbox',
                    'jumlah' => $n, 'url' => route('admin.sensus.antrean')]) : $daftar;
            });
    }

    /** Warga yang berulang tahun dalam 7 hari ke depan (nama untuk kartu beranda). */
    public static function ulangTahun(int $batas = 8): Collection
    {
        if (! in_array(Wilayah::level(), ['jemaat', 'klasis'], true) || ! Akses::boleh('anggota')) {
            return collect();
        }

        $urut = array_flip(static::tanggalMendatang());

        return static::terapkan(Wilayah::scopeKolom(AnggotaJemaat::query(), 'jemaat_id', null), 'ultah')
            ->get(['id', 'nama_lengkap', 'tanggal_lahir', 'telepon'])
            ->sortBy(fn ($a) => $urut[\Carbon\Carbon::parse($a->tanggal_lahir)->format('m-d')] ?? 99)
            ->take($batas)
            ->map(function ($a) {
                $lahir = \Carbon\Carbon::parse($a->tanggal_lahir);
                $a->hari = $lahir->copy()->year(now()->year)->lt(now()->startOfDay()) ? $lahir->copy()->year(now()->year + 1) : $lahir->copy()->year(now()->year);
                $a->usia_baru = $a->hari->year - $lahir->year;

                return $a;
            })->values();
    }

    /** Pasangan yang merayakan HUT pernikahan dalam 7 hari ke depan. */
    public static function hutNikah(int $batas = 5): Collection
    {
        if (! in_array(Wilayah::level(), ['jemaat', 'klasis'], true) || ! Akses::boleh('anggota')) {
            return collect();
        }

        $tanggal = static::tanggalMendatang();

        return SakramenNikah::with(['suami:id,nama_lengkap,jemaat_id,status_keanggotaan', 'istri:id,nama_lengkap,jemaat_id,status_keanggotaan'])
            ->whereRaw("DATE_FORMAT(tanggal_nikah, '%m-%d') IN (".implode(',', array_fill(0, count($tanggal), '?')).')', $tanggal)
            ->whereYear('tanggal_nikah', '<', now()->year)
            ->where(fn ($q) => $q->whereHas('suami', fn ($s) => Wilayah::scopeKolom($s->aktif(), 'jemaat_id', null))
                ->orWhereHas('istri', fn ($i) => Wilayah::scopeKolom($i->aktif(), 'jemaat_id', null)))
            ->get()
            ->sortBy(fn ($n) => array_search($n->tanggal_nikah->format('m-d'), $tanggal, true))
            ->take($batas)
            ->map(function ($n) {
                $n->tahun_ke = now()->year - $n->tanggal_nikah->year + ($n->tanggal_nikah->format('m-d') < now()->format('m-d') ? 1 : 0);

                return $n;
            })->values();
    }
}
