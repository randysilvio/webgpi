<?php

namespace App\Support;

use App\Models\AnggotaJemaat;
use App\Models\Jemaat;
use App\Models\JenisWadahKategorial;
use App\Models\Klasis;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * Aturan bersama modul wadah kategorial.
 *
 * Anggota wadah ditentukan dari data anggota jemaat (tidak diinput ulang):
 * status Aktif, usia dalam rentang wadah, dan jenis kelamin bila wadah dikhususkan.
 * Jemaat tamu dan keluarga pendeta ikut dilayani dalam wadah, tetapi statistik resmi
 * hanya menghitung kategori "Anggota" (sama dengan App\Support\Hitungan).
 */
class Wadah
{
    private const LAKI = ['Laki-laki', 'L', 'l', 'Pria', '1'];
    private const PEREMPUAN = ['Perempuan', 'P', 'p', 'Wanita', '2'];

    /**
     * Jenis wadah yang menjadi batas akun pengurus wadah, atau null bila akun tidak dibatasi
     * (kantor sinode/klasis/jemaat). Akun pengurus tanpa jenis wadah bernilai 0 (tidak melihat apa pun).
     */
    public static function wadahPengguna(): ?int
    {
        return Wilayah::pengurusWadah() ? (int) Wilayah::user()->jenis_wadah_id : null;
    }

    /** Batasi query pada jenis wadah pengurus (tanpa efek bagi akun kantor). */
    public static function batasi(Builder $query, string $kolom = 'jenis_wadah_id'): Builder
    {
        $id = static::wadahPengguna();

        return $id === null ? $query : $query->where($query->qualifyColumn($kolom), $id);
    }

    /** Batas wilayah + batas jenis wadah untuk rekaman bertingkat. */
    public static function cakupan(Builder $query): Builder
    {
        return static::batasi(Wilayah::scopeKolom($query));
    }

    /** Jenis wadah yang boleh dipilih/dilihat pengguna. */
    public static function daftarJenis(?int $sertakan = null, bool $termasukNonaktif = false)
    {
        if (($id = static::wadahPengguna()) !== null) {
            return JenisWadahKategorial::query()->whereKey($id)->get();
        }
        if ($termasukNonaktif) {
            return JenisWadahKategorial::orderBy('urutan')->orderBy('nama_wadah')->get();
        }

        return JenisWadahKategorial::tampil()->when($sertakan, fn ($q) => $q->orWhere('id', $sertakan))->get();
    }

    /** Boleh melihat rekaman wadah ini (wilayah + jenis wadah)? */
    public static function bolehLihat($model): bool
    {
        $id = static::wadahPengguna();

        return Wilayah::bolehRekaman($model->klasis_id ? (int) $model->klasis_id : null, $model->jemaat_id ? (int) $model->jemaat_id : null)
            && ($id === null || (int) $model->jenis_wadah_id === $id);
    }

    /**
     * Boleh mengubah rekaman ini? Kantor mengikuti aturan wilayah biasa; pengurus wadah
     * hanya mengubah rekaman unitnya sendiri (jenjang di bawahnya cukup dibaca).
     */
    public static function bolehUbahRekaman($model): bool
    {
        if (! Akses::bolehUbah('wadah') || ! static::bolehLihat($model)) {
            return false;
        }
        if (! Wilayah::pengurusWadah()) {
            return true;
        }
        $unit = static::unitPengguna();

        return $model->tingkat === $unit['tingkat']
            && (int) $model->klasis_id === (int) $unit['klasis_id']
            && (int) $model->jemaat_id === (int) $unit['jemaat_id'];
    }

    public static function pastikanLihat($model): void
    {
        Wilayah::pastikan(static::bolehLihat($model));
    }

    public static function pastikanUbah($model): void
    {
        Wilayah::pastikan(static::bolehUbahRekaman($model), Wilayah::pengurusWadah()
            ? 'Pengurus wadah hanya dapat mengubah data unitnya sendiri; data jenjang lain cukup dibaca.'
            : Wilayah::PESAN_TOLAK);
    }

    /**
     * Rapikan data baru: tingkat/wilayah dikunci menurut wewenang (Wilayah::rapikanTingkat),
     * dan untuk pengurus wadah dikunci juga ke jenis wadah & unitnya sendiri.
     */
    public static function rapikan(array $data): array
    {
        if (($id = static::wadahPengguna()) !== null) {
            abort_unless($id > 0 && Wilayah::level() !== 'none', 403, 'Akun pengurus wadah belum dihubungkan ke jenis wadah dan wilayahnya.');
            $data = array_merge($data, static::unitPengguna(), ['jenis_wadah_id' => $id]);
        }

        return Wilayah::rapikanTingkat($data);
    }

    /** Query anggota sebuah wadah dalam wilayah tertentu. */
    public static function anggota(JenisWadahKategorial $wadah, ?int $klasisId = null, ?int $jemaatId = null, bool $dihitungSaja = false): Builder
    {
        $q = AnggotaJemaat::query()->where('status_keanggotaan', 'Aktif');
        if ($dihitungSaja) {
            $q->where('kategori_keanggotaan', AnggotaJemaat::KATEGORI_DIHITUNG);
        }

        if ($jemaatId) {
            $q->where('jemaat_id', $jemaatId);
        } elseif ($klasisId) {
            $q->whereIn('jemaat_id', Jemaat::select('id')->where('klasis_id', $klasisId));
        }

        // Usia per hari ini: min <= usia <= max.
        $hariIni = Carbon::today();
        $q->whereNotNull('tanggal_lahir')
          ->whereDate('tanggal_lahir', '<=', $hariIni->copy()->subYears((int) $wadah->rentang_usia_min))
          ->whereDate('tanggal_lahir', '>', $hariIni->copy()->subYears((int) $wadah->rentang_usia_max + 1));

        if ($wadah->jenis_kelamin === 'Laki-laki') {
            $q->whereIn('jenis_kelamin', self::LAKI);
        } elseif ($wadah->jenis_kelamin === 'Perempuan') {
            $q->whereIn('jenis_kelamin', self::PEREMPUAN);
        }

        return $q;
    }

    /** Statistik satu wadah: total dihitung, laki, perempuan, sidi, dan yang dilayani di luar hitungan. */
    public static function statistik(JenisWadahKategorial $wadah, ?int $klasisId, ?int $jemaatId): array
    {
        $baris = static::anggota($wadah, $klasisId, $jemaatId)
            ->selectRaw("
                SUM(kategori_keanggotaan = 'Anggota') AS total,
                SUM(kategori_keanggotaan = 'Anggota' AND jenis_kelamin IN ('".implode("','", self::LAKI)."')) AS laki,
                SUM(kategori_keanggotaan = 'Anggota' AND jenis_kelamin IN ('".implode("','", self::PEREMPUAN)."')) AS perempuan,
                SUM(kategori_keanggotaan = 'Anggota' AND tanggal_sidi IS NOT NULL) AS sidi,
                SUM(kategori_keanggotaan <> 'Anggota') AS dilayani_lain")
            ->first();

        $total = (int) ($baris->total ?? 0);

        return [
            'total' => $total,
            'laki' => (int) ($baris->laki ?? 0),
            'perempuan' => (int) ($baris->perempuan ?? 0),
            'sidi' => (int) ($baris->sidi ?? 0),
            'belum_sidi' => $total - (int) ($baris->sidi ?? 0),
            'dilayani_lain' => (int) ($baris->dilayani_lain ?? 0),
        ];
    }

    /**
     * Wilayah efektif yang boleh dilihat pengguna dari filter request: [klasisId, jemaatId].
     * Jemaat selalu jemaatnya sendiri; klasis selalu klasisnya; sinode bebas memilih.
     */
    public static function wilayahDariRequest(Request $request): array
    {
        $jemaatId = $request->filled('jemaat_id') ? (int) $request->jemaat_id : null;
        $klasisId = $request->filled('klasis_id') ? (int) $request->klasis_id : null;

        switch (Wilayah::level()) {
            case 'jemaat':
                return [Wilayah::klasisId(), Wilayah::jemaatId()];
            case 'klasis':
                if ($jemaatId && ! Wilayah::bolehJemaat($jemaatId)) {
                    abort(403, Wilayah::PESAN_TOLAK);
                }

                return [Wilayah::klasisId(), $jemaatId];
            case 'sinode':
                if ($jemaatId && ! $klasisId) {
                    $klasisId = Wilayah::klasisDariJemaat($jemaatId);
                }

                return [$klasisId, $jemaatId];
            default:
                abort(403, Wilayah::PESAN_TOLAK);
        }
    }

    /** Nama wilayah untuk judul laporan. */
    public static function namaWilayah(?int $klasisId, ?int $jemaatId): string
    {
        if ($jemaatId) {
            return 'Jemaat '.preg_replace('/^Jemaat\s+/i', '', Jemaat::whereKey($jemaatId)->value('nama_jemaat') ?? '-');
        }
        if ($klasisId) {
            return 'Klasis '.preg_replace('/^Klasis\s+/i', '', Klasis::whereKey($klasisId)->value('nama_klasis') ?? '-');
        }

        return 'Seluruh wilayah';
    }

    /**
     * Batasi query rekaman bertingkat (pengurus/program/anggaran/kegiatan) pada wilayah terpilih.
     * Wilayah pengguna tetap dijaga oleh Wilayah::scopeKolom.
     */
    public static function saring(Builder $query, ?int $klasisId, ?int $jemaatId): Builder
    {
        static::cakupan($query);
        if ($jemaatId) {
            $query->where('jemaat_id', $jemaatId);
        } elseif ($klasisId) {
            $query->where('klasis_id', $klasisId);
        }

        return $query;
    }

    /** Warna penanda wadah untuk grafik (berdasarkan urutan, palet stola). */
    public static function warna(JenisWadahKategorial $wadah): string
    {
        $palet = ['#23479a', '#c8102e', '#db2777', '#141218', '#b45309', '#0f766e', '#7c3aed'];

        return $palet[max(0, ((int) $wadah->urutan ?: $wadah->id) - 1) % count($palet)];
    }

    /** Kode buku kas wadah untuk tutup buku: per wadah per unit, mis. "wadah:1:jemaat:12". */
    public static function kodeBuku(int $jenisWadahId, string $tingkat, ?int $klasisId, ?int $jemaatId): string
    {
        return 'wadah:'.$jenisWadahId.':'.match ($tingkat) {
            'jemaat' => 'jemaat:'.(int) $jemaatId,
            'klasis' => 'klasis:'.(int) $klasisId,
            default => 'sinode',
        };
    }

    public const POLA_BUKU = '/^wadah:(\d+):(sinode|klasis:(\d+)|jemaat:(\d+))$/';

    /** Kode buku untuk pos anggaran wadah. */
    public static function bukuAnggaran($anggaran): string
    {
        return static::kodeBuku((int) $anggaran->jenis_wadah_id, (string) $anggaran->tingkat,
            $anggaran->klasis_id ? (int) $anggaran->klasis_id : null, $anggaran->jemaat_id ? (int) $anggaran->jemaat_id : null);
    }

    /**
     * Boleh menutup buku kas wadah ini? Hanya kantor pemilik unit:
     * sinode = pengelola wadah tingkat sinode, klasis/jemaat = kantor klasis/jemaat itu sendiri.
     */
    public static function bolehTutupBuku(string $buku): bool
    {
        if (! preg_match(self::POLA_BUKU, $buku, $m) || ! Akses::bolehUbah('wadah')) {
            return false;
        }
        if (Wilayah::user()?->hasRole('Super Admin')) {
            return true;
        }
        if (($id = static::wadahPengguna()) !== null && (int) $m[1] !== $id) {
            return false;
        }
        if ($m[2] === 'sinode') {
            return Wilayah::level() === 'sinode';
        }
        if (! empty($m[4])) {
            return Wilayah::level() === 'jemaat' && (int) $m[4] === Wilayah::jemaatId();
        }

        return Wilayah::level() === 'klasis' && (int) $m[3] === Wilayah::klasisId();
    }

    /** Unit kantor pengguna sendiri: ['tingkat', 'klasis_id', 'jemaat_id']. */
    public static function unitPengguna(): array
    {
        return match (Wilayah::level()) {
            'jemaat' => ['tingkat' => 'jemaat', 'klasis_id' => Wilayah::klasisId(), 'jemaat_id' => Wilayah::jemaatId()],
            'klasis' => ['tingkat' => 'klasis', 'klasis_id' => Wilayah::klasisId(), 'jemaat_id' => null],
            default => ['tingkat' => 'sinode', 'klasis_id' => null, 'jemaat_id' => null],
        };
    }
}
