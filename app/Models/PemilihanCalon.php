<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Calon Penatua/Diaken (PK 5 Pasal 7). */
class PemilihanCalon extends Model
{
    protected $table = 'pemilihan_calon';

    protected $fillable = ['pemilihan_id', 'anggota_jemaat_id', 'nama', 'jabatan', 'sektor', 'jumlah_pengusul', 'bersedia', 'orientasi', 'status', 'alasan', 'suara'];

    protected $casts = ['bersedia' => 'boolean', 'orientasi' => 'boolean'];

    public const STATUS = [
        'diajukan' => ['Diajukan', 'badge-netral'],
        'ditolak' => ['Ditolak panitia', 'badge-bahaya'],
        'tetap' => ['Calon tetap', 'badge-brand'],
        'gugur' => ['Gugur (orientasi)', 'badge-bahaya'],
        'terpilih' => ['Terpilih', 'badge-sukses'],
        'tidak_terpilih' => ['Tidak terpilih', 'badge-netral'],
    ];

    public function anggota()
    {
        return $this->belongsTo(AnggotaJemaat::class, 'anggota_jemaat_id');
    }

    public function getLabelAttribute(): string
    {
        return self::STATUS[$this->status][0] ?? $this->status;
    }

    public function getKelasAttribute(): string
    {
        return self::STATUS[$this->status][1] ?? 'badge-netral';
    }
}
