<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SuratMasuk extends Model
{
    use HasFactory;
    protected $table = 'surat_masuk';
    protected $fillable = [
        'no_agenda', 'no_surat', 'tanggal_surat', 'tanggal_terima', 
        'asal_surat', 'perihal', 'ringkasan', 'file_path', 
        'status_disposisi', 'klasis_id', 'jemaat_id',
        'disposisi_kepada', 'disposisi_catatan', 'disposisi_oleh', 'disposisi_at', 'sifat_surat',
    ];

    protected $casts = ['disposisi_at' => 'datetime'];

    /** Kolom status_disposisi berisi 'Belum' (bawaan) atau 'Sudah', tidak pernah kosong. */
    public function scopeBelumDidisposisi($q) { return $q->where('status_disposisi', '!=', 'Sudah'); }
    public function sudahDidisposisi(): bool { return $this->status_disposisi === 'Sudah'; }

    public function klasis() { return $this->belongsTo(Klasis::class); }
    public function pendisposisi() { return $this->belongsTo(User::class, 'disposisi_oleh'); }
    public function jemaat() { return $this->belongsTo(Jemaat::class); }
}