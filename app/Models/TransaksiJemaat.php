<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TransaksiJemaat extends Model
{
    protected $table = 'transaksi_jemaat';
    protected $guarded = [];
    protected $casts = ['tanggal' => 'date'];

    protected static function booted()
    {
        // Tutup buku: transaksi pada periode yang sudah ditutup tidak boleh ditambah, diubah, atau dihapus.
        static::saving(function ($trx) {
            \App\Support\Periode::pastikanTerbuka(\App\Support\Periode::bukuJemaat($trx->jemaat_id), $trx->tanggal);
            if ($trx->exists) {
                \App\Support\Periode::pastikanTerbuka(\App\Support\Periode::bukuJemaat($trx->getOriginal('jemaat_id')), $trx->getOriginal('tanggal'));
            }
        });
        static::deleting(function ($trx) {
            \App\Support\Periode::pastikanTerbuka(\App\Support\Periode::bukuJemaat($trx->getOriginal('jemaat_id')), $trx->getOriginal('tanggal'));
        });
    }

    public function jemaat() { return $this->belongsTo(Jemaat::class); }
    public function pembuat() { return $this->belongsTo(User::class, 'created_by'); }
}