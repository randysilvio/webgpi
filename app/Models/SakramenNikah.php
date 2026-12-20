<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SakramenNikah extends Model
{
    use HasFactory;

    protected $table = 'sakramen_nikah';

    protected $casts = [
        'tanggal_nikah' => 'date',
        'keadaan_sebelum' => 'array',
    ];

    /** Data lama hasil pendataan awal (bukan dilayani lewat sistem). */
    public function getDataLamaAttribute(): bool
    {
        return $this->sumber === 'historis';
    }

    /** Tanpa nomor akta, dokumen yang dicetak berupa Surat Keterangan. */
    public function getTanpaAktaAttribute(): bool
    {
        return blank($this->no_akta_nikah);
    }

    protected $fillable = [
        'suami_id',
        'istri_id',
        'no_akta_nikah',
        'tanggal_nikah',
        'tempat_nikah',
        'pendeta_pelayan',
        'sumber',
        'keadaan_sebelum', // status & susunan keluarga mempelai sebelum pemberkatan (untuk pembatalan)
    ];

    public function suami()
    {
        return $this->belongsTo(AnggotaJemaat::class, 'suami_id');
    }

    public function istri()
    {
        return $this->belongsTo(AnggotaJemaat::class, 'istri_id');
    }
}