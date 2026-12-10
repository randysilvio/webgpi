<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JenisWadahKategorial extends Model
{
    use HasFactory;

    protected $table = 'jenis_wadah_kategorial';

    protected $fillable = [
        'nama_wadah',
        'nama_lengkap',
        'rentang_usia_min',
        'rentang_usia_max',
        'jenis_kelamin',
        'urutan',
        'aktif',
        'deskripsi',
    ];

    protected $casts = [
        'aktif' => 'boolean',
        'rentang_usia_min' => 'integer',
        'rentang_usia_max' => 'integer',
    ];

    /** Wadah aktif, urut sesuai tampilan. */
    public function scopeTampil($query)
    {
        return $query->where('aktif', true)->orderBy('urutan')->orderBy('nama_wadah');
    }

    public function getLabelAttribute(): string
    {
        return $this->nama_lengkap ? $this->nama_wadah.' · '.$this->nama_lengkap : $this->nama_wadah;
    }

    /** Keterangan keanggotaan, mis. "Perempuan, 31-54 tahun". */
    public function getSyaratAttribute(): string
    {
        $usia = $this->rentang_usia_max >= 120 ? $this->rentang_usia_min.' tahun ke atas' : $this->rentang_usia_min.'-'.$this->rentang_usia_max.' tahun';

        return ($this->jenis_kelamin ? $this->jenis_kelamin.', ' : '').$usia;
    }

    /**
     * Relasi ke Pengurus Wadah.
     * Satu jenis wadah (misal: PAR) memiliki banyak pengurus di berbagai tingkatan.
     */
    public function pengurus(): HasMany
    {
        return $this->hasMany(WadahKategorialPengurus::class, 'jenis_wadah_id');
    }

    // Relasi untuk Program Kerja dan Anggaran akan ditambahkan di Fase selanjutnya.
}