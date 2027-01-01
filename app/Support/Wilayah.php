<?php

namespace App\Support;

use App\Models\Jemaat;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

/**
 * Satu sumber aturan pembatasan data per wilayah pelayanan.
 *
 * Tingkat akses pengguna:
 *  - sinode : Super Admin, Admin Sinode, Admin Bidang 1-4 (melihat semua wilayah)
 *  - klasis : Admin Klasis (hanya klasis miliknya, termasuk jemaat di dalamnya)
 *  - jemaat : Admin Jemaat dan Pendeta (hanya jemaat tempat bertugas)
 *  - none   : akun wilayah yang belum dihubungkan ke klasis/jemaat (tidak melihat apa pun)
 */
class Wilayah
{
    public const ROLE_SINODE = ['Super Admin', 'Admin Sinode', 'Admin Bidang 1', 'Admin Bidang 2', 'Admin Bidang 3', 'Admin Bidang 4'];

    /**
     * Pengurus wadah kategorial per jenjang (PP No. 6): hanya membuka modul wadah,
     * terbatas pada satu jenis wadah (users.jenis_wadah_id) dan wilayahnya.
     */
    public const ROLE_WADAH = [
        'Pengurus Wadah Sinode' => 'sinode',
        'Pengurus Wadah Klasis' => 'klasis',
        'Pengurus Wadah Jemaat' => 'jemaat',
    ];

    /** Peran kantor/pelayan; bila salah satunya dimiliki, pembatasan pengurus wadah tidak berlaku. */
    private const ROLE_KANTOR = ['Super Admin', 'Admin Sinode', 'Admin Bidang 1', 'Admin Bidang 2', 'Admin Bidang 3', 'Admin Bidang 4', 'Admin Klasis', 'Admin Jemaat', 'Pendeta'];

    public const PESAN_TOLAK = 'Data ini berada di luar wilayah pelayanan Anda.';

    protected static array $cache = [];

    public static function user(): ?User
    {
        return Auth::user();
    }

    /** Tingkat akses: sinode | klasis | jemaat | none */
    public static function level(?User $user = null): string
    {
        $user ??= static::user();
        if (! $user) {
            return 'none';
        }

        $key = 'level:'.$user->id;
        if (isset(static::$cache[$key])) {
            return static::$cache[$key];
        }

        if ($user->hasAnyRole(self::ROLE_SINODE)) {
            $level = 'sinode';
        } elseif ($user->hasRole('Admin Klasis')) {
            $level = $user->klasis_id ? 'klasis' : 'none';
        } elseif ($user->hasRole('Admin Jemaat') || $user->hasRole('Pendeta')) {
            $level = static::jemaatId($user) ? 'jemaat' : 'none';
        } elseif ($jenjang = static::jenjangWadah($user)) {
            // Akun pengurus wadah wajib terhubung ke jenis wadah dan wilayahnya.
            $level = match (true) {
                ! $user->jenis_wadah_id => 'none',
                $jenjang === 'sinode' => 'sinode',
                $jenjang === 'klasis' => $user->klasis_id ? 'klasis' : 'none',
                default => static::jemaatId($user) ? 'jemaat' : 'none',
            };
        } else {
            $level = 'none';
        }

        return static::$cache[$key] = $level;
    }

    /**
     * Jenjang pengurus wadah (sinode|klasis|jemaat) bila akun ini HANYA pengurus wadah, selain itu null.
     * Peran tertinggi yang dimiliki dipakai bila akun memegang lebih dari satu jenjang.
     */
    public static function jenjangWadah(?User $user = null): ?string
    {
        $user ??= static::user();
        if (! $user) {
            return null;
        }

        $key = 'wadah:'.$user->id;
        if (! array_key_exists($key, static::$cache)) {
            $jenjang = null;
            if (! $user->hasAnyRole(self::ROLE_KANTOR)) {
                foreach (self::ROLE_WADAH as $peran => $tingkat) {
                    if ($user->hasRole($peran)) {
                        $jenjang = $tingkat;
                        break;
                    }
                }
            }
            static::$cache[$key] = $jenjang;
        }

        return static::$cache[$key];
    }

    public static function pengurusWadah(?User $user = null): bool
    {
        return static::jenjangWadah($user) !== null;
    }

    public static function isSinode(?User $user = null): bool
    {
        return static::level($user) === 'sinode';
    }

    /** Jemaat tempat pengguna bertugas (Admin Jemaat / Pendeta). */
    public static function jemaatId(?User $user = null): ?int
    {
        $user ??= static::user();
        if (! $user) {
            return null;
        }

        $id = $user->jemaat_id ?: optional($user->pegawai)->jemaat_id;

        return $id ? (int) $id : null;
    }

    /** Klasis pengguna (Admin Klasis langsung, Admin Jemaat/Pendeta melalui jemaatnya). */
    public static function klasisId(?User $user = null): ?int
    {
        $user ??= static::user();
        if (! $user) {
            return null;
        }

        if (($user->hasRole('Admin Klasis') || static::jenjangWadah($user) === 'klasis') && $user->klasis_id) {
            return (int) $user->klasis_id;
        }

        $jemaatId = static::jemaatId($user);
        if ($jemaatId) {
            return static::klasisDariJemaat($jemaatId);
        }

        return $user->klasis_id ? (int) $user->klasis_id : null;
    }

    public static function klasisDariJemaat(?int $jemaatId): ?int
    {
        if (! $jemaatId) {
            return null;
        }
        $key = 'jk:'.$jemaatId;
        if (! array_key_exists($key, static::$cache)) {
            $value = Jemaat::whereKey($jemaatId)->value('klasis_id');
            static::$cache[$key] = $value ? (int) $value : null;
        }

        return static::$cache[$key];
    }

    /**
     * Batasi query tabel yang memiliki kolom jemaat_id dan/atau klasis_id langsung.
     * Bila tabel hanya punya jemaat_id, berikan $kolomKlasis = null.
     */
    public static function scopeKolom(Builder $query, ?string $kolomJemaat = 'jemaat_id', ?string $kolomKlasis = 'klasis_id'): Builder
    {
        switch (static::level()) {
            case 'sinode':
                return $query;
            case 'klasis':
                $klasisId = static::klasisId();
                return $query->where(function (Builder $q) use ($kolomJemaat, $kolomKlasis, $klasisId) {
                    if ($kolomKlasis) {
                        $q->where($kolomKlasis, $klasisId);
                    }
                    if ($kolomJemaat) {
                        $method = $kolomKlasis ? 'orWhereIn' : 'whereIn';
                        $q->{$method}($kolomJemaat, Jemaat::select('id')->where('klasis_id', $klasisId));
                    }
                });
            case 'jemaat':
                if (! $kolomJemaat) {
                    return $query->whereRaw('1 = 0');
                }
                return $query->where($kolomJemaat, static::jemaatId());
            default:
                return $query->whereRaw('1 = 0');
        }
    }

    /** Batasi query melalui relasi ke AnggotaJemaat (atau model lain yang punya jemaat_id). */
    public static function scopeRelasi(Builder $query, string $relasi = 'anggotaJemaat'): Builder
    {
        switch (static::level()) {
            case 'sinode':
                return $query;
            case 'klasis':
                $klasisId = static::klasisId();
                return $query->whereHas($relasi, fn ($q) => $q->whereIn('jemaat_id', Jemaat::select('id')->where('klasis_id', $klasisId)));
            case 'jemaat':
                $jemaatId = static::jemaatId();
                return $query->whereHas($relasi, fn ($q) => $q->where('jemaat_id', $jemaatId));
            default:
                return $query->whereRaw('1 = 0');
        }
    }

    /** Apakah pengguna berwenang atas jemaat tertentu. */
    public static function bolehJemaat($jemaatId): bool
    {
        $jemaatId = $jemaatId ? (int) $jemaatId : null;

        switch (static::level()) {
            case 'sinode':
                return true;
            case 'klasis':
                return $jemaatId !== null && static::klasisDariJemaat($jemaatId) === static::klasisId();
            case 'jemaat':
                return $jemaatId !== null && $jemaatId === static::jemaatId();
            default:
                return false;
        }
    }

    /** Apakah pengguna berwenang atas klasis tertentu (data tingkat klasis). */
    public static function bolehKlasis($klasisId): bool
    {
        $klasisId = $klasisId ? (int) $klasisId : null;

        return match (static::level()) {
            'sinode' => true,
            'klasis' => $klasisId !== null && $klasisId === static::klasisId(),
            default => false,
        };
    }

    /** Wewenang atas sebuah rekaman yang memiliki klasis_id / jemaat_id. */
    public static function bolehRekaman(?int $klasisId, ?int $jemaatId): bool
    {
        if (static::isSinode()) {
            return true;
        }
        if ($jemaatId) {
            return static::bolehJemaat($jemaatId);
        }
        if ($klasisId) {
            return static::bolehKlasis($klasisId);
        }

        // Rekaman tingkat sinode hanya untuk pengguna tingkat sinode.
        return false;
    }

    public static function pastikan(bool $boleh, string $pesan = self::PESAN_TOLAK): void
    {
        abort_unless($boleh, 403, $pesan);
    }

    public static function pastikanRekaman($model, string $kolomKlasis = 'klasis_id', string $kolomJemaat = 'jemaat_id'): void
    {
        static::pastikan(static::bolehRekaman(
            $model->{$kolomKlasis} ? (int) $model->{$kolomKlasis} : null,
            $model->{$kolomJemaat} ? (int) $model->{$kolomJemaat} : null
        ));
    }

    public static function pastikanJemaat($jemaatId): void
    {
        static::pastikan(static::bolehJemaat($jemaatId));
    }

    /**
     * Wilayah yang dipakai saat pengguna menyimpan data baru.
     * Mengembalikan ['klasis_id' => ?, 'jemaat_id' => ?].
     */
    public static function wilayahPencatat(): array
    {
        return match (static::level()) {
            'klasis' => ['klasis_id' => static::klasisId(), 'jemaat_id' => null],
            'jemaat' => ['klasis_id' => static::klasisId(), 'jemaat_id' => static::jemaatId()],
            default => ['klasis_id' => null, 'jemaat_id' => null],
        };
    }

    /**
     * Rapikan & kunci tingkat/klasis/jemaat untuk rekaman bertingkat (wadah, program, dsb).
     * - Pengguna jemaat: selalu tingkat jemaat miliknya.
     * - Pengguna klasis: tingkat klasis (klasisnya) atau jemaat di dalam klasisnya.
     * - Pengguna sinode: bebas, tetapi klasis_id jemaat selalu diturunkan dari data jemaat.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public static function rapikanTingkat(array $data): array
    {
        $level = static::level();
        $tingkat = $data['tingkat'] ?? null;

        if ($level === 'jemaat') {
            $tingkat = 'jemaat';
            $data['jemaat_id'] = static::jemaatId();
        } elseif ($level === 'klasis') {
            $tingkat = $tingkat === 'jemaat' ? 'jemaat' : 'klasis';
            $data['klasis_id'] = static::klasisId();
        } elseif ($level !== 'sinode') {
            abort(403, self::PESAN_TOLAK);
        }

        $data['tingkat'] = $tingkat;

        if ($tingkat === 'sinode') {
            $data['klasis_id'] = null;
            $data['jemaat_id'] = null;
        } elseif ($tingkat === 'klasis') {
            $data['jemaat_id'] = null;
            if (empty($data['klasis_id'])) {
                throw \Illuminate\Validation\ValidationException::withMessages(['klasis_id' => 'Klasis wajib dipilih untuk tingkat klasis.']);
            }
        } elseif ($tingkat === 'jemaat') {
            if (empty($data['jemaat_id'])) {
                throw \Illuminate\Validation\ValidationException::withMessages(['jemaat_id' => 'Jemaat wajib dipilih untuk tingkat jemaat.']);
            }
            if (! static::bolehJemaat($data['jemaat_id'])) {
                throw \Illuminate\Validation\ValidationException::withMessages(['jemaat_id' => self::PESAN_TOLAK]);
            }
            $data['klasis_id'] = static::klasisDariJemaat((int) $data['jemaat_id']);
        } else {
            throw \Illuminate\Validation\ValidationException::withMessages(['tingkat' => 'Tingkat tidak valid.']);
        }

        return $data;
    }

    /**
     * Rekaman milik kantor pengguna sendiri (untuk ubah/hapus pembukuan & inventaris).
     * Super Admin boleh semua; selain itu kantor pencatat harus sama persis.
     */
    public static function milikKantor($klasisId, $jemaatId): bool
    {
        $user = static::user();
        if ($user && $user->hasRole('Super Admin')) {
            return true;
        }
        if (static::level() === 'none') {
            return false;
        }

        $w = static::wilayahPencatat();
        if (static::level() === 'jemaat') {
            return (int) $jemaatId === (int) $w['jemaat_id'];
        }

        return (int) $klasisId === (int) $w['klasis_id'] && ! $jemaatId;
    }

    /** Pilihan tingkat yang boleh dipakai pengguna saat mencatat data bertingkat. */
    public static function tingkatPilihan(): array
    {
        // Pengurus wadah hanya mencatat untuk unitnya sendiri.
        if (($jenjang = static::jenjangWadah()) && static::level() !== 'none') {
            return [$jenjang => ucfirst($jenjang)];
        }

        return match (static::level()) {
            'sinode' => ['sinode' => 'Sinode', 'klasis' => 'Klasis', 'jemaat' => 'Jemaat'],
            'klasis' => ['klasis' => 'Klasis', 'jemaat' => 'Jemaat'],
            'jemaat' => ['jemaat' => 'Jemaat'],
            default => [],
        };
    }

    /** Daftar klasis & jemaat untuk dropdown, sudah dibatasi wilayah. */
    public static function daftarKlasis()
    {
        $q = \App\Models\Klasis::query();
        if (static::level() === 'jemaat') {
            $q->whereKey(static::klasisId());
        } else {
            static::scopeKolom($q, null, 'id');
        }

        return $q->orderBy('nama_klasis')->get();
    }

    public static function daftarJemaat()
    {
        return static::scopeKolom(Jemaat::query(), 'id', 'klasis_id')->orderBy('nama_jemaat')->get();
    }

    /** Untuk dipakai di test / long-running process. */
    public static function reset(): void
    {
        static::$cache = [];
    }

    /**
     * Kunci pembanding nama klasis/jemaat: tanpa kata Klasis/Jemaat/GPI Papua, spasi, tanda baca, dan beda huruf besar.
     * Nama klasis di belakang nama jemaat juga diabaikan: "Pniel Kapaurtutin Fakfak" = "Pniel Kapaurtutin".
     */
    public static function kunciNama(string $nama, string $klasis = ''): string
    {
        $nama = preg_replace('/\b(klasis|bakal jemaat|pos pelayanan|jemaat|gpi papua|gpi)\b/i', ' ', $nama);
        $nama = preg_replace('/[^a-z0-9]/', '', strtolower($nama));
        $akhiran = $klasis === '' ? '' : self::kunciNama($klasis);

        return $akhiran !== '' && $nama !== $akhiran && str_ends_with($nama, $akhiran) ? substr($nama, 0, -strlen($akhiran)) : $nama;
    }
}
