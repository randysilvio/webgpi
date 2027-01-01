<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

/**
 * Register tindakan disiplin gereja (Peraturan Khusus No. 1 Tata Gereja GPI Papua).
 *
 * Alur kewenangan (Pasal 6):
 *  - Anggota : Majelis Jemaat menetapkan disiplin sementara (setelah mendengar yang bersangkutan)
 *              -> MPK menerima/menolak -> MPS mengukuhkan/membatalkan.
 *  - Pegawai : MPK menetapkan disiplin sementara (pegawai dilarang berfungsi pada jabatannya)
 *              -> MPS mengukuhkan/membatalkan.
 * Tenggang waktu 3 bulan s.d. 3 tahun, dapat diperpanjang (Pasal 4 ayat 2-3).
 */
class DisiplinGereja extends Model
{
    protected $table = 'disiplin_gereja';

    protected $fillable = [
        'subjek', 'anggota_jemaat_id', 'pegawai_id', 'jemaat_id', 'klasis_id', 'nama',
        'pelanggaran', 'bentuk', 'didengar_pada', 'tanggal_keputusan', 'nomor_keputusan',
        'mulai', 'selesai', 'diperpanjang', 'status', 'pertimbangan', 'dibuat_oleh', 'riwayat',
    ];

    protected $casts = [
        'bentuk' => 'array',
        'riwayat' => 'array',
        'didengar_pada' => 'date',
        'tanggal_keputusan' => 'date',
        'mulai' => 'date',
        'selesai' => 'date',
    ];

    /** Pasal 4 ayat 1. */
    public const BENTUK = [
        'a' => 'Dinasihati untuk tidak mengikuti Perjamuan Kudus',
        'b' => 'Dinasihati untuk tidak menerima tanggung jawab dalam pelayanan Baptisan Kudus',
        'c' => 'Dibatasi hak-haknya sebagai anggota sidi (memilih/dipilih, hak dalam sidang)',
        'd' => 'Dibebaskan dari pelayanan dalam jabatan',
        'e' => 'Dicabut haknya sebagai anggota sidi',
        'f' => 'Dicabut haknya sebagai pegawai gereja',
    ];

    /** Penjelasan Pasal 1 ayat 3. */
    public const PELANGGARAN = [
        'moral' => 'Moral (asusila) dan pengajaran',
        'indisipliner' => 'Indisipliner pegawai gereja',
        'wewenang' => 'Penyalahgunaan tugas dan wewenang dalam jabatan',
    ];

    public const STATUS = [
        'menunggu_mpk' => ['Sementara · menunggu MPK', 'badge-peringatan'],
        'menunggu_mps' => ['Sementara · menunggu MPS', 'badge-peringatan'],
        'dikukuhkan' => ['Dikukuhkan MPS', 'badge-bahaya'],
        'ditolak_mpk' => ['Ditolak MPK', 'badge-netral'],
        'dibatalkan' => ['Dibatalkan MPS', 'badge-netral'],
        'dipulihkan' => ['Dipulihkan', 'badge-sukses'],
    ];

    /** Status yang masih membuat tindakan disiplin berjalan. */
    public const BERJALAN = ['menunggu_mpk', 'menunggu_mps', 'dikukuhkan'];

    /** Bentuk yang membatasi hak memilih & dipilih (Pasal 4 ayat 1 huruf c, e). */
    public const MEMBATASI_HAK = ['c', 'd', 'e', 'f'];

    public const MIN_BULAN = 3;

    public const MAKS_BULAN = 36;

    protected static ?bool $ada = null;

    public static function tersedia(): bool
    {
        return static::$ada ??= Schema::hasTable('disiplin_gereja');
    }

    public static function lupakan(): void
    {
        static::$ada = null;
    }

    public function anggota()
    {
        return $this->belongsTo(AnggotaJemaat::class, 'anggota_jemaat_id');
    }

    public function pegawai()
    {
        return $this->belongsTo(Pegawai::class, 'pegawai_id');
    }

    public function jemaat()
    {
        return $this->belongsTo(Jemaat::class, 'jemaat_id');
    }

    public function klasis()
    {
        return $this->belongsTo(Klasis::class, 'klasis_id');
    }

    /** Disiplin yang sedang berjalan pada tanggal tertentu (default hari ini). */
    public function scopeBerlaku(Builder $q, ?Carbon $pada = null): Builder
    {
        $pada = ($pada ?? now())->toDateString();

        return $q->whereIn('status', self::BERJALAN)->where('mulai', '<=', $pada)->where('selesai', '>=', $pada);
    }

    /** ID anggota yang hak memilih/dipilihnya sedang dibatasi. */
    public static function anggotaTerbatas(array $anggotaIds = [], ?Carbon $pada = null): array
    {
        if (! static::tersedia()) {
            return [];
        }

        return static::query()->berlaku($pada)
            ->where('subjek', 'anggota')
            ->when($anggotaIds, fn ($q) => $q->whereIn('anggota_jemaat_id', $anggotaIds))
            ->get(['anggota_jemaat_id', 'bentuk'])
            ->filter(fn ($d) => array_intersect((array) $d->bentuk, self::MEMBATASI_HAK))
            ->pluck('anggota_jemaat_id')->unique()->values()->all();
    }

    public static function untukAnggota(int $anggotaId): ?self
    {
        if (! static::tersedia()) {
            return null;
        }

        return static::query()->berlaku()->where('anggota_jemaat_id', $anggotaId)->latest('mulai')->first();
    }

    public static function untukPegawai(int $pegawaiId): ?self
    {
        if (! static::tersedia()) {
            return null;
        }

        return static::query()->berlaku()->where('pegawai_id', $pegawaiId)->latest('mulai')->first();
    }

    /**
     * Peringatan untuk surat pindah. Perkara disiplin bersifat rahasia: nama hanya ditulis bagi yang
     * berwenang; petugas lain cukup diarahkan berbicara dengan Ketua Majelis Jemaat.
     */
    public static function peringatanPindah(array $anggotaIds): ?string
    {
        if (! $anggotaIds || ! static::tersedia()) {
            return null;
        }
        $d = static::query()->berlaku()->where('subjek', 'anggota')->whereIn('anggota_jemaat_id', $anggotaIds)->get();
        if ($d->isEmpty()) {
            return null;
        }

        return \App\Support\Akses::boleh('disiplin')
            ? $d->map(fn ($x) => $x->nama.' sedang dalam penggembalaan disiplin sampai '.$x->selesai->translatedFormat('d F Y'))->implode('; ').'. Bicarakan dengan majelis jemaat asal dan tujuan sebelum surat diproses.'
            : 'Sebelum surat ini diproses, hubungi Pendeta (Ketua Majelis Jemaat) asal mengenai penggembalaan anggota dalam surat ini.';
    }

    public function getLabelAttribute(): string
    {
        return self::STATUS[$this->status][0] ?? $this->status;
    }

    public function getKelasAttribute(): string
    {
        return self::STATUS[$this->status][1] ?? 'badge-netral';
    }

    public function getBerjalanAttribute(): bool
    {
        return in_array($this->status, self::BERJALAN, true);
    }

    /** Daftar bentuk tindakan dalam kalimat. */
    public function getUraianBentukAttribute(): array
    {
        return array_values(array_map(fn ($k) => strtoupper($k).'. '.(self::BENTUK[$k] ?? $k), (array) $this->bentuk));
    }

    public function getSisaHariAttribute(): ?int
    {
        return $this->selesai ? (int) now()->startOfDay()->diffInDays($this->selesai, false) : null;
    }

    public function catat(string $aksi, ?string $ket = null): void
    {
        $riwayat = (array) $this->riwayat;
        $riwayat[] = [
            'pada' => now()->toDateTimeString(),
            'oleh' => optional(Auth::user())->name,
            'aksi' => $aksi,
            'ket' => $ket,
        ];
        $this->riwayat = array_slice($riwayat, -40);
    }
}
