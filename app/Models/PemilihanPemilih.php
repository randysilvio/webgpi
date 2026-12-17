<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Baris daftar pemilih (PK 5 Pasal 2 & 4). memenuhi = false berarti tercatat tetapi tidak berhak memilih. */
class PemilihanPemilih extends Model
{
    protected $table = 'pemilihan_pemilih';

    protected $fillable = ['pemilihan_id', 'anggota_jemaat_id', 'nama', 'sektor', 'memenuhi', 'alasan', 'hadir'];

    protected $casts = ['memenuhi' => 'boolean', 'hadir' => 'boolean'];

    public function anggota()
    {
        return $this->belongsTo(AnggotaJemaat::class, 'anggota_jemaat_id');
    }
}
