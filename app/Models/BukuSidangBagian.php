<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Satu bagian buku sidang (kata pengantar, sambutan, ketetapan, lampiran, ...). */
class BukuSidangBagian extends Model
{
    protected $table = 'buku_sidang_bagian';

    protected $fillable = [
        'buku_sidang_id', 'urutan', 'judul', 'kelompok', 'sub', 'kode_template', 'daftar_isi',
        'file_pdf', 'nama_file_asli', 'jumlah_halaman', 'catatan_ukuran', 'diunggah_oleh', 'diunggah_pada',
    ];

    protected $casts = [
        'sub' => 'boolean',
        'daftar_isi' => 'boolean',
        'diunggah_pada' => 'datetime',
    ];

    public const KELOMPOK = [
        'sampul' => 'Sampul (tanpa nomor)',
        'depan' => 'Bagian awal (i, ii, iii)',
        'isi' => 'Isi (1, 2, 3)',
    ];

    public function buku(): BelongsTo
    {
        return $this->belongsTo(BukuSidang::class, 'buku_sidang_id');
    }

    /** Sudah siap disusun? (Daftar isi dibuat sistem, tidak perlu unggahan.) */
    public function getSiapAttribute(): bool
    {
        return $this->daftar_isi || $this->file_pdf !== null;
    }
}
