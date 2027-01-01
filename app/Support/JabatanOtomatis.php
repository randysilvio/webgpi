<?php

namespace App\Support;

use App\Models\AnggotaJemaat;
use App\Models\DisiplinGereja;
use App\Models\Pegawai;
use App\Models\PejabatGerejawi;
use App\Models\SakramenNikah;
use App\Models\SektorUnit;
use App\Models\StrukturOrganisasi;
use App\Models\WadahKategorialPengurus;

/**
 * Penyesuaian yang mengikuti perubahan status warga, supaya tidak diubah satu per satu:
 *  - meninggal, pindah, keluar, atau berpindah jemaat: pejabat gerejawi, pengurus wadah,
 *    dan koordinator sektor/unit dinonaktifkan;
 *  - meninggal: status pernikahan pasangannya menjadi "Cerai Mati".
 *  - disiplin "dibebaskan dari pelayanan dalam jabatan" dikukuhkan MPS: jabatannya dihentikan.
 * Bagan struktur organisasi dikelola manual; di sini hanya diberitahukan.
 */
class JabatanOtomatis
{
    public const STATUS_BERAKHIR = ['Meninggal', 'Pindah', 'Keluar'];

    /** @var array<string> */
    private static array $catatan = [];

    /** Dipanggil setiap data anggota berubah. */
    public static function dariAnggota(AnggotaJemaat $a): void
    {
        $berakhir = $a->wasChanged('status_keanggotaan') && in_array($a->status_keanggotaan, self::STATUS_BERAKHIR, true);
        $pindahJemaat = $a->wasChanged('jemaat_id');
        if (! $berakhir && ! $pindahJemaat) {
            return;
        }

        $jabatan = static::hentikan($a, $berakhir);
        if ($jabatan) {
            self::$catatan[] = $a->nama_lengkap.' tidak lagi menjabat '.implode(', ', $jabatan).' (dinonaktifkan otomatis).';
        }
        if (StrukturOrganisasi::tersedia()) {
            static::catatBagan($a->nama_lengkap, StrukturOrganisasi::where('anggota_jemaat_id', $a->id)
                ->when(! $berakhir, fn ($q) => static::diTempatLama($q, $a, 'lingkup')));
        }
        if ($berakhir && $a->status_keanggotaan === 'Meninggal' && ($pasangan = static::pasangan($a))) {
            $pasangan->update(['status_pernikahan' => 'Cerai Mati']);
            self::$catatan[] = 'Status pernikahan '.$pasangan->nama_lengkap.' menjadi Cerai Mati.';
        }
    }

    /** Pegawai berhenti melayani atau pindah tugas: ingatkan bila namanya masih di bagan (tempat lama). */
    public static function dariPegawai(Pegawai $p): void
    {
        if (! StrukturOrganisasi::tersedia()) {
            return;
        }
        if ($p->wasChanged('status_aktif') && $p->sudahNonaktif()) {
            static::catatBagan($p->nama_lengkap, StrukturOrganisasi::where('pegawai_id', $p->id));
        } elseif ($p->wasChanged(['jemaat_id', 'klasis_id'])) {
            [$jemaat, $klasis] = [$p->getOriginal('jemaat_id'), $p->getOriginal('klasis_id')];
            static::catatBagan($p->nama_lengkap, StrukturOrganisasi::where('pegawai_id', $p->id)->where(fn ($q) => $q
                ->where(fn ($j) => $j->where('lingkup', 'jemaat')->where('jemaat_id', $p->wasChanged('jemaat_id') ? $jemaat : 0))
                ->orWhere(fn ($k) => $k->where('lingkup', 'klasis')->where('klasis_id', $p->wasChanged('klasis_id') ? $klasis : 0))));
        }
    }

    /**
     * Keputusan MPS mengukuhkan disiplin huruf d (dibebaskan dari pelayanan dalam jabatan).
     * Pemulihan jabatan tidak otomatis: posisinya mungkin sudah diisi orang lain.
     *
     * @return array<string> nama jabatan yang dihentikan
     */
    public static function dariDisiplin(DisiplinGereja $d): array
    {
        if ($d->status !== 'dikukuhkan' || ! in_array('d', (array) $d->bentuk, true) || $d->selesai?->lt(today())) {
            return [];
        }
        $jabatan = $d->subjek === 'anggota' && $d->anggota ? static::hentikan($d->anggota, true) : [];
        if (StrukturOrganisasi::tersedia() && ($id = $d->subjek === 'anggota' ? $d->anggota_jemaat_id : $d->pegawai_id)) {
            static::catatBagan($d->nama, StrukturOrganisasi::where($d->subjek === 'anggota' ? 'anggota_jemaat_id' : 'pegawai_id', $id));
        }

        return $jabatan;
    }

    private static function catatBagan(string $nama, $query): void
    {
        $bagan = $query->where('aktif', true)->get()->map->sebutan()->all();
        if ($bagan) {
            self::$catatan[] = $nama.' masih ada di bagan struktur sebagai '.implode(', ', $bagan).'; pilih penggantinya di menu Struktur Organisasi.';
        }
    }

    /** Ambil lalu kosongkan pemberitahuan untuk ditampilkan kepada petugas. */
    public static function ambilCatatan(): array
    {
        [$c, self::$catatan] = [self::$catatan, []];

        return $c;
    }

    /** @return array<string> nama jabatan yang dihentikan */
    private static function hentikan(AnggotaJemaat $a, bool $berakhir): array
    {
        $nama = [];
        // Penatua dan Diaken melayani satu jemaat; Pengajar diangkat MPS sehingga tetap bila hanya berpindah jemaat.
        $pejabat = PejabatGerejawi::where('anggota_jemaat_id', $a->id)->where('status_aktif', 'Aktif')
            ->when(! $berakhir, fn ($q) => $q->whereIn('jabatan', ['Penatua', 'Diaken']))->get();
        foreach ($pejabat as $p) {
            $p->update(['status_aktif' => 'Non-Aktif']);
            $nama[] = $p->jabatan;
        }

        $pengurus = WadahKategorialPengurus::with('jenisWadah')->where('anggota_jemaat_id', $a->id)->where('is_active', true)
            ->when(! $berakhir, fn ($q) => static::diTempatLama($q, $a, 'tingkat'))->get();
        foreach ($pengurus as $p) {
            $p->update(['is_active' => false]);
            $nama[] = trim($p->jabatan.' '.($p->jenisWadah->nama_wadah ?? 'wadah'));
        }

        if (SektorUnit::tersedia()) {
            foreach (SektorUnit::where('koordinator_id', $a->id)->get() as $s) {
                $s->update(['koordinator_id' => null]);
                $nama[] = 'koordinator '.$s->nama;
            }
        }

        return $nama;
    }

    /** Hanya jabatan di jemaat (dan klasis) yang ditinggalkan; jabatan tingkat sinode tetap. */
    private static function diTempatLama($q, AnggotaJemaat $a, string $kolom): void
    {
        $klasis = $a->jemaat()->value('klasis_id');
        $q->where(fn ($w) => $w
            ->where(fn ($j) => $j->where($kolom, 'jemaat')->where('jemaat_id', '<>', $a->jemaat_id))
            ->orWhere(fn ($k) => $k->where($kolom, 'klasis')->where('klasis_id', '<>', $klasis)));
    }

    /** Suami/istri yang masih tercatat "Menikah": dari catatan nikah, atau dari KK bila catatannya belum ada. */
    private static function pasangan(AnggotaJemaat $a): ?AnggotaJemaat
    {
        $nikah = fn (int $id) => SakramenNikah::where(fn ($q) => $q->where('suami_id', $id)->orWhere('istri_id', $id))->latest('tanggal_nikah')->latest('id')->first();
        if ($n = $nikah($a->id)) {
            $pasangan = (int) $n->suami_id === $a->id ? $n->istri : $n->suami;

            // Pasangan yang sudah menikah lagi dengan orang lain tidak diubah.
            return $pasangan && $pasangan->status_pernikahan === 'Menikah' && $nikah($pasangan->id)?->id === $n->id ? $pasangan : null;
        }
        if ($a->status_pernikahan !== 'Menikah' || ! in_array($a->status_dalam_keluarga, ['Kepala Keluarga', 'Istri'], true)) {
            return null;
        }
        $serumah = Keluarga::anggota($a)->where('id', '<>', $a->id);
        $calon = $serumah->where('status_dalam_keluarga', $a->status_dalam_keluarga === 'Istri' ? 'Kepala Keluarga' : 'Istri');
        $p = $calon->count() === 1 ? $calon->first() : null;

        return $p && $p->status_pernikahan === 'Menikah' && $p->jenis_kelamin !== $a->jenis_kelamin && ! $nikah($p->id) ? $p : null;
    }
}
