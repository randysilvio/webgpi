<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Surat atestasi (pindah keanggotaan). Lihat migrasi 2026_12_10_000008_atestasi.
 */
class Atestasi extends Model
{
    protected $table = 'atestasi';

    protected $fillable = [
        'nomor_surat', 'jenis', 'jemaat_asal_id', 'jemaat_tujuan_id', 'gereja_tujuan', 'alamat_tujuan',
        'tanggal_surat', 'alasan', 'status', 'dibuat_oleh', 'diproses_oleh', 'diproses_pada', 'catatan_proses',
    ];

    protected $casts = [
        'tanggal_surat' => 'date',
        'diproses_pada' => 'datetime',
    ];

    public const STATUS = [
        'diajukan'   => ['Menunggu jemaat tujuan', 'badge-peringatan'],
        'diterima'   => ['Diterima', 'badge-sukses'],
        'selesai'    => ['Selesai', 'badge-sukses'],
        'ditolak'    => ['Ditolak', 'badge-bahaya'],
        'dibatalkan' => ['Dibatalkan', 'badge-netral'],
    ];

    public function anggota()
    {
        return $this->belongsToMany(AnggotaJemaat::class, 'atestasi_anggota', 'atestasi_id', 'anggota_jemaat_id')->withTrashed();
    }

    public function jemaatAsal()
    {
        return $this->belongsTo(Jemaat::class, 'jemaat_asal_id');
    }

    public function jemaatTujuan()
    {
        return $this->belongsTo(Jemaat::class, 'jemaat_tujuan_id');
    }

    public function pembuat()
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    public function pemroses()
    {
        return $this->belongsTo(User::class, 'diproses_oleh');
    }

    public function scopeTerbuka(Builder $query): Builder
    {
        return $query->where('status', 'diajukan');
    }

    public function getTujuanLabelAttribute(): string
    {
        return $this->jenis === 'antar_jemaat'
            ? 'Jemaat '.preg_replace('/^Jemaat\s+/i', '', $this->jemaatTujuan->nama_jemaat ?? '-')
            : (string) $this->gereja_tujuan;
    }

    /**
     * Nama surat menurut PP No. 1 Pasal 3: pindah ke jemaat lain dalam GPI Papua memakai
     * Surat Keterangan dari Majelis Jemaat (ayat 3); pindah ke gereja lain memakai Atestasi (ayat 4).
     */
    public function getJenisSuratAttribute(): string
    {
        return $this->jenis === 'antar_jemaat' ? 'Surat Keterangan Pindah' : 'Surat Atestasi';
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS[$this->status][0] ?? $this->status;
    }

    public function getStatusKelasAttribute(): string
    {
        return self::STATUS[$this->status][1] ?? 'badge-netral';
    }

    /** Nomor urut per jemaat asal per tahun, mis. 004/ATS/J12/XII/2026. */
    public static function nomorBaru(Jemaat $asal, \DateTimeInterface $tanggal): string
    {
        $romawi = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'][(int) $tanggal->format('n') - 1];
        $urut = static::where('jemaat_asal_id', $asal->id)->whereYear('tanggal_surat', $tanggal->format('Y'))->count() + 1;

        do {
            $nomor = sprintf('%03d/ATS/J%d/%s/%s', $urut++, $asal->id, $romawi, $tanggal->format('Y'));
        } while (static::where('nomor_surat', $nomor)->exists());

        return $nomor;
    }
}
