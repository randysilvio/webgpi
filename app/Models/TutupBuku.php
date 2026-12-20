<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Satu tindakan tutup / buka kembali pada sebuah buku kas. Lihat App\Support\Periode. */
class TutupBuku extends Model
{
    protected $table = 'tutup_buku';

    protected $fillable = ['buku', 'aksi', 'sampai_tanggal', 'catatan', 'user_id'];

    protected $casts = ['sampai_tanggal' => 'date'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
