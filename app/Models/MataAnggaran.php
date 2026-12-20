<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

/**
 * Kode akun (mata anggaran) yang seragam untuk seluruh GPI Papua (PP No. 5 Pasal 1 ayat 7).
 * Susunan kode: Bagian (1.1) -> Pos (1.1.1) -> Ayat/Pasal (1.1.1.001[.01]).
 * Kode yang punya turunan adalah JUDUL dan tidak dipakai langsung untuk transaksi/anggaran.
 */
class MataAnggaran extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'mata_anggaran';

    protected $fillable = [
        'kode',
        'nama_mata_anggaran',
        'jenis',
        'kelompok',
        'sifat',
        'deskripsi',
        'is_active',
    ];

    /** Sifat khusus kode akun. */
    public const SIFAT = [
        'silpa'   => 'Sisa lebih tahun lalu (saldo awal)',
        'titipan' => 'Urusan kas & perhitungan (dana titipan untuk disetor)',
    ];

    private static ?array $judul = null;

    private static ?bool $adaSifat = null;

    public function anggaranInduk()
    {
        return $this->hasMany(AnggaranInduk::class, 'mata_anggaran_id');
    }

    public function scopePendapatan($query)
    {
        return $query->where('jenis', 'Pendapatan');
    }

    public function scopeBelanja($query)
    {
        return $query->where('jenis', 'Belanja');
    }

    /** Sebutan baris: Ayat (pendapatan) / Pasal (belanja), sesuai kebiasaan APB GPI Papua. */
    public function getSebutanAttribute(): string
    {
        return $this->jenis === 'Belanja' ? 'Pasal' : 'Ayat';
    }

    public function getIsJudulAttribute(): bool
    {
        return isset(static::kodeJudul()[$this->kode]);
    }

    /** Kode Bagian (dua tingkat pertama), mis. 1.1.3.033 -> 1.1 */
    public static function kodeBagian(string $kode): string
    {
        return implode('.', array_slice(explode('.', $kode), 0, 2));
    }

    /** Kode Pos (tiga tingkat pertama) untuk kode 4 tingkat ke atas, selain itu null. */
    public static function kodePos(string $kode): ?string
    {
        $seg = explode('.', $kode);

        return count($seg) >= 4 ? implode('.', array_slice($seg, 0, 3)) : null;
    }

    /** Kode-kode yang menjadi judul (punya turunan). @return array<string, true> */
    public static function kodeJudul(): array
    {
        if (self::$judul === null) {
            $kode = static::query()->pluck('kode')->all();
            $judul = [];
            foreach ($kode as $k) {
                $seg = explode('.', $k);
                for ($i = 1; $i < count($seg); $i++) {
                    $judul[implode('.', array_slice($seg, 0, $i))] = true;
                }
            }
            self::$judul = array_intersect_key($judul, array_flip($kode));
        }

        return self::$judul;
    }

    /** Kode akun aktif yang dapat dipakai mengisi transaksi/anggaran (bukan judul), urut kode. */
    public static function untukIsian(?int $sertakanId = null): Collection
    {
        $judul = static::kodeJudul();

        return static::query()
            ->where(fn ($q) => $q->where('is_active', true)->when($sertakanId, fn ($w) => $w->orWhere('id', $sertakanId)))
            ->get()
            ->reject(fn ($m) => isset($judul[$m->kode]) && $m->id !== $sertakanId)
            ->sortBy('kode', SORT_NATURAL)
            ->values();
    }

    /** Nama judul (Bagian/Pos) per kode, termasuk yang dihapus lunak. @return array<string,string> */
    public static function namaJudul(): array
    {
        return static::withTrashed()->whereIn('kode', array_keys(static::kodeJudul()))->pluck('nama_mata_anggaran', 'kode')->all();
    }

    /** Label kelompok pilihan (Pos atau Bagian) untuk optgroup formulir. */
    public static function labelKelompok(string $kode, array $nama): string
    {
        $pos = static::kodePos($kode);
        $bagian = static::kodeBagian($kode);
        $k = $pos && isset($nama[$pos]) ? $pos : $bagian;

        return $k.(isset($nama[$k]) ? ' · '.$nama[$k] : '');
    }

    public static function adaKolomSifat(): bool
    {
        return self::$adaSifat ??= Schema::hasColumn('mata_anggaran', 'sifat');
    }

    public static function lupakan(): void
    {
        self::$judul = null;
        self::$adaSifat = null;
    }

    protected static function booted()
    {
        static::saved(fn () => self::$judul = null);
        static::deleted(fn () => self::$judul = null);
    }
}
