<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Usulan mutasi dari Majelis Pekerja Klasis kepada Majelis Pekerja Sinode
 * (PP No. 2: MPK mengusulkan penempatan dan mutasi; PP No. 3: MPS mengatur dan menetapkan mutasi).
 */
class UsulanMutasi extends Model
{
    protected $table = 'usulan_mutasi';

    protected $fillable = [
        'pegawai_id', 'jenis', 'alasan_khusus', 'asal_klasis_id', 'asal_jemaat_id', 'tujuan_klasis_id', 'tujuan_jemaat_id',
        'rencana_tmt', 'pertimbangan', 'status', 'diusulkan_oleh', 'klasis_pengusul_id', 'diputuskan_oleh', 'diputuskan_pada',
        'catatan_keputusan', 'mutasi_id',
    ];

    protected $casts = [
        'rencana_tmt' => 'date',
        'diputuskan_pada' => 'datetime',
    ];

    public const STATUS = ['Diusulkan', 'Ditetapkan', 'Ditolak', 'Dibatalkan'];

    public function scopeTerbuka(Builder $q): Builder
    {
        return $q->where('status', 'Diusulkan');
    }

    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class, 'pegawai_id')->withTrashed();
    }

    public function asalKlasis(): BelongsTo
    {
        return $this->belongsTo(Klasis::class, 'asal_klasis_id');
    }

    public function asalJemaat(): BelongsTo
    {
        return $this->belongsTo(Jemaat::class, 'asal_jemaat_id');
    }

    public function tujuanKlasis(): BelongsTo
    {
        return $this->belongsTo(Klasis::class, 'tujuan_klasis_id');
    }

    public function tujuanJemaat(): BelongsTo
    {
        return $this->belongsTo(Jemaat::class, 'tujuan_jemaat_id');
    }

    public function pengusul(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diusulkan_oleh');
    }

    public function pemutus(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diputuskan_oleh');
    }

    public function mutasi(): BelongsTo
    {
        return $this->belongsTo(MutasiPendeta::class, 'mutasi_id');
    }

    public function tujuanTeks(): string
    {
        if ($this->tujuanJemaat) {
            return $this->tujuanJemaat->nama_jemaat.($this->tujuanKlasis ? ' (Klasis '.preg_replace('/^Klasis\s+/i', '', $this->tujuanKlasis->nama_klasis).')' : '');
        }

        return $this->tujuanKlasis ? 'Klasis '.preg_replace('/^Klasis\s+/i', '', $this->tujuanKlasis->nama_klasis) : 'Kantor Sinode (Pusat)';
    }

    public function asalTeks(): string
    {
        if ($this->asalJemaat) {
            return $this->asalJemaat->nama_jemaat.($this->asalKlasis ? ' (Klasis '.preg_replace('/^Klasis\s+/i', '', $this->asalKlasis->nama_klasis).')' : '');
        }

        return $this->asalKlasis ? 'Klasis '.preg_replace('/^Klasis\s+/i', '', $this->asalKlasis->nama_klasis) : 'Kantor Sinode (Pusat)';
    }
}
