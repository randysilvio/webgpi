<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Satu pos (Ayat pendapatan / Pasal belanja) dalam APB Jemaat. */
class ApbJemaatPos extends Model
{
    protected $table = 'apb_jemaat_pos';

    protected $fillable = ['apb_jemaat_id', 'jenis', 'kode', 'uraian', 'jumlah', 'keterangan', 'urutan'];

    protected $casts = ['jumlah' => 'float'];

    public function apb()
    {
        return $this->belongsTo(ApbJemaat::class, 'apb_jemaat_id');
    }
}
