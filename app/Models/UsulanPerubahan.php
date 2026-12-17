<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Usulan perubahan data warga yang menunggu verifikasi kantor jemaat.
 * anggota_jemaat_id kosong = usulan anggota keluarga baru.
 * laporan: null | 'meninggal' | 'pindah'.
 */
class UsulanPerubahan extends Model
{
    protected $table = 'usulan_perubahan';

    protected $fillable = ['tautan_keluarga_id', 'jemaat_id', 'anggota_jemaat_id', 'kepala_id', 'data', 'laporan', 'catatan', 'status', 'diproses_oleh', 'diproses_pada'];

    protected $casts = ['data' => 'array', 'diproses_pada' => 'datetime'];

    public function anggota()
    {
        return $this->belongsTo(AnggotaJemaat::class, 'anggota_jemaat_id');
    }

    public function kepala()
    {
        return $this->belongsTo(AnggotaJemaat::class, 'kepala_id');
    }

    public function jemaat()
    {
        return $this->belongsTo(Jemaat::class);
    }

    public function scopeMenunggu($q)
    {
        return $q->where('status', 'menunggu');
    }
}
