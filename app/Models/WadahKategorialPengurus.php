<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WadahKategorialPengurus extends Model
{
    use HasFactory;

    protected $table = 'wadah_kategorial_pengurus';

    protected $fillable = [
        'jenis_wadah_id',
        'tingkat',           // 'sinode', 'klasis', 'jemaat'
        'klasis_id',         // nullable, terisi jika tingkat = klasis
        'jemaat_id',         // nullable, terisi jika tingkat = jemaat
        'anggota_jemaat_id', // nullable, jika pengurus diambil dari database anggota
        'user_id',           // nullable, jika pengurus memiliki akses login sistem
        'jabatan',
        'nomor_sk',
        'periode_mulai',
        'periode_selesai',
        'is_active',
    ];

    /**
     * Casting tipe data.
     */
    protected $casts = [
        'periode_mulai' => 'date',
        'periode_selesai' => 'date',
        'is_active' => 'boolean',
    ];

    /** Pengurus inti wadah di setiap lingkup, paling banyak 5 orang (PP No. 6 Pasal 4 ayat 1b, 2b, 3b). */
    public const JABATAN_INTI = ['Ketua', 'Wakil Ketua', 'Sekretaris', 'Wakil Sekretaris', 'Bendahara'];

    /** Masa pelayanan pengurus: jemaat 3 tahun, klasis & sinode 5 tahun (PP No. 6 Pasal 4 ayat 1c, 2c, 3c). */
    public const MASA_TAHUN = ['jemaat' => 3, 'klasis' => 5, 'sinode' => 5];

    /** Sebutan kepengurusan: Badan Pengurus (jemaat), Komisi Pelayanan/KOMPEL (klasis & sinode). */
    public static function sebutan(?string $tingkat): string
    {
        return match ($tingkat) {
            'klasis' => 'Komisi Pelayanan (KOMPEL) Klasis',
            'sinode' => 'Komisi Pelayanan (KOMPEL) Sinode',
            default => 'Badan Pengurus Jemaat',
        };
    }

    /** Nama baku jabatan inti bila jabatan termasuk pengurus inti; "Ketua Umum" dianggap Ketua. */
    public static function jabatanInti(?string $jabatan): ?string
    {
        $j = mb_strtolower(preg_replace('/\s+/', ' ', trim((string) $jabatan)));
        if ($j === 'ketua umum') {
            return 'Ketua';
        }
        foreach (self::JABATAN_INTI as $inti) {
            if ($j === mb_strtolower($inti)) {
                return $inti;
            }
        }

        return null;
    }

    /** Jabatan "Ketua" / "Ketua Umum" (bukan wakil ketua / ketua seksi). */
    public static function jabatanKetua(?string $jabatan): bool
    {
        return (bool) preg_match('/^\s*ketua(\s+umum)?\s*$/i', (string) $jabatan);
    }

    /** Masih aktif tetapi periode SK sudah berakhir. */
    public function getKedaluwarsaAttribute(): bool
    {
        return $this->is_active && $this->periode_selesai && $this->periode_selesai->lt(today());
    }

    /**
     * Scope untuk mengambil hanya pengurus yang aktif.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Relasi ke Jenis Wadah (PAR, PAM, dll).
     */
    public function jenisWadah(): BelongsTo
    {
        return $this->belongsTo(JenisWadahKategorial::class, 'jenis_wadah_id');
    }

    /**
     * Relasi ke Klasis (jika tingkat = klasis).
     */
    public function klasis(): BelongsTo
    {
        return $this->belongsTo(Klasis::class, 'klasis_id');
    }

    /**
     * Relasi ke Jemaat (jika tingkat = jemaat).
     */
    public function jemaat(): BelongsTo
    {
        return $this->belongsTo(Jemaat::class, 'jemaat_id');
    }

    /**
     * Relasi ke data personil Anggota Jemaat.
     */
    public function anggotaJemaat(): BelongsTo
    {
        return $this->belongsTo(AnggotaJemaat::class, 'anggota_jemaat_id');
    }

    /**
     * Relasi ke User Login.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}