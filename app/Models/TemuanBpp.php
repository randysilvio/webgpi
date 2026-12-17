<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Temuan pemeriksaan BPP beserta tindak lanjutnya. */
class TemuanBpp extends Model
{
    protected $table = 'temuan_bpp';

    protected $fillable = ['pemeriksaan_id', 'uraian', 'rekomendasi', 'nilai', 'status', 'tanggapan', 'selesai_pada'];

    protected $casts = ['nilai' => 'float', 'selesai_pada' => 'date'];

    public const STATUS = ['Belum' => 'badge-bahaya', 'Proses' => 'badge-peringatan', 'Selesai' => 'badge-sukses'];

    public function pemeriksaan()
    {
        return $this->belongsTo(PemeriksaanBpp::class, 'pemeriksaan_id');
    }
}
