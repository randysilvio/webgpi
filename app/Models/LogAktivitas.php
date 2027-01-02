<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Satu baris log aktivitas. Diisi hanya lewat App\Support\Aktivitas. */
class LogAktivitas extends Model
{
    protected $table = 'log_aktivitas';

    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'nama_akun', 'penyamar_id', 'aksi', 'bagian', 'keterangan', 'kolom'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function penyamar()
    {
        return $this->belongsTo(User::class, 'penyamar_id');
    }
}
