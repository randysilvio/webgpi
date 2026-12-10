<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WadahKategorialTransaksi extends Model
{
    use HasFactory;

    protected $table = 'wadah_kategorial_transaksi';

    protected $fillable = [
        'anggaran_id',
        'tanggal_transaksi',
        'jenis_transaksi', // 'masuk' atau 'keluar'
        'jumlah',
        'uraian',
        'bukti_transaksi',
        'dicatat_oleh_user_id',
    ];

    protected $casts = [
        'tanggal_transaksi' => 'date',
        'jumlah' => 'decimal:2',
    ];

    protected static function booted()
    {
        // Tutup buku: transaksi pada periode yang sudah ditutup tidak boleh ditambah, diubah, atau dihapus.
        $buku = fn ($anggaranId) => ($pos = WadahKategorialAnggaran::find($anggaranId)) ? \App\Support\Wadah::bukuAnggaran($pos) : null;
        $jaga = function ($anggaranId, $tanggal) use ($buku) {
            if ($kode = $buku($anggaranId)) {
                \App\Support\Periode::pastikanTerbuka($kode, $tanggal, 'tanggal_transaksi');
            }
        };

        static::saving(function ($trx) use ($jaga) {
            $jaga($trx->anggaran_id, $trx->tanggal_transaksi);
            if ($trx->exists) {
                $jaga($trx->getOriginal('anggaran_id'), $trx->getOriginal('tanggal_transaksi'));
            }
        });
        static::deleting(fn ($trx) => $jaga($trx->getOriginal('anggaran_id'), $trx->getOriginal('tanggal_transaksi')));
    }

    public function anggaran(): BelongsTo
    {
        return $this->belongsTo(WadahKategorialAnggaran::class, 'anggaran_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dicatat_oleh_user_id');
    }
}