<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class TransaksiInduk extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'transaksi_induk';

    protected $fillable = [
        'mata_anggaran_id',
        'klasis_id',
        'jemaat_id',
        'jemaat_asal_id',
        'klasis_asal_id',
        'tanggal_transaksi',
        'nomor_bukti',
        'nominal',
        'keterangan',
        'file_bukti_path',
        'created_by',
    ];

    protected $casts = [
        'tanggal_transaksi' => 'date',
        'nominal' => 'decimal:2',
    ];

    /**
     * Boot function untuk otomatis update realisasi anggaran
     */
    protected static function booted()
    {
        // Tutup buku: transaksi pada periode yang sudah ditutup tidak boleh ditambah, diubah, atau dihapus.
        static::saving(function ($transaksi) {
            \App\Support\Periode::pastikanTerbuka(\App\Support\Periode::bukuInduk($transaksi->klasis_id), $transaksi->tanggal_transaksi, 'tanggal_transaksi');
            if ($transaksi->exists) {
                \App\Support\Periode::pastikanTerbuka(\App\Support\Periode::bukuInduk($transaksi->getOriginal('klasis_id')), $transaksi->getOriginal('tanggal_transaksi'), 'tanggal_transaksi');
            }
        });
        static::deleting(function ($transaksi) {
            \App\Support\Periode::pastikanTerbuka(\App\Support\Periode::bukuInduk($transaksi->getOriginal('klasis_id')), $transaksi->getOriginal('tanggal_transaksi'), 'tanggal_transaksi');
        });

        // Setiap kali transaksi disimpan, update jumlah_realisasi di tabel anggaran_induk
        static::saved(function ($transaksi) {
            $transaksi->updateRealisasiAnggaran();

            // Bila mata anggaran, tanggal, atau buku berubah, pos lama juga dihitung ulang.
            if ($transaksi->wasChanged(['mata_anggaran_id', 'tanggal_transaksi', 'klasis_id', 'jemaat_id']) && ! $transaksi->wasRecentlyCreated) {
                $lama = (new static)->forceFill([
                    'mata_anggaran_id'  => $transaksi->getOriginal('mata_anggaran_id'),
                    'tanggal_transaksi' => $transaksi->getOriginal('tanggal_transaksi'),
                    'klasis_id'         => $transaksi->getOriginal('klasis_id'),
                    'jemaat_id'         => $transaksi->getOriginal('jemaat_id'),
                ]);
                $lama->updateRealisasiAnggaran();
            }
        });

        static::deleted(function ($transaksi) {
            $transaksi->updateRealisasiAnggaran();
        });
    }

    /**
     * Fungsi untuk sinkronisasi nilai realisasi ke tabel AnggaranInduk
     */
    public function updateRealisasiAnggaran()
    {
        $tahun = $this->tanggal_transaksi->format('Y');

        // Hitung total nominal transaksi untuk mata anggaran & wilayah yang sama di tahun tersebut
        $total = self::where('mata_anggaran_id', $this->mata_anggaran_id)
            ->whereYear('tanggal_transaksi', $tahun)
            ->where('klasis_id', $this->klasis_id)
            ->where('jemaat_id', $this->jemaat_id)
            ->sum('nominal');

        // Update ke tabel AnggaranInduk
        AnggaranInduk::where('mata_anggaran_id', $this->mata_anggaran_id)
            ->where('tahun_anggaran', $tahun)
            ->where('klasis_id', $this->klasis_id)
            ->where('jemaat_id', $this->jemaat_id)
            ->update(['jumlah_realisasi' => $total]);
    }

    /**
     * Relasi ke Mata Anggaran
     */
    public function mataAnggaran()
    {
        return $this->belongsTo(MataAnggaran::class, 'mata_anggaran_id');
    }

    /** Jemaat asal penerimaan (buku klasis). */
    public function jemaatAsal()
    {
        return $this->belongsTo(Jemaat::class, 'jemaat_asal_id');
    }

    /** Klasis asal penerimaan (buku sinode). */
    public function klasisAsal()
    {
        return $this->belongsTo(Klasis::class, 'klasis_asal_id');
    }

    /**
     * Relasi ke Pembuat Data
     */
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}