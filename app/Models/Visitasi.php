<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

/**
 * Visitasi: MPK ke jemaat-jemaat dalam klasis (hasilnya dilaporkan tertulis ke MPS),
 * MPS ke klasis-klasis/jemaat (PP Klasis & PP Sinode; Peraturan MPS tentang tugas anggota).
 */
class Visitasi extends Model
{
    protected $table = 'visitasi';

    protected $fillable = ['pelaksana', 'klasis_id', 'jemaat_id', 'tanggal', 'tim', 'temuan', 'rekomendasi', 'tindak_lanjut', 'dilaporkan_pada', 'dibuat_oleh'];

    protected $casts = ['tanggal' => 'date', 'dilaporkan_pada' => 'date'];

    protected static ?bool $ada = null;

    public static function tersedia(): bool
    {
        return static::$ada ??= Schema::hasTable('visitasi');
    }

    public static function lupakan(): void
    {
        static::$ada = null;
    }

    public function jemaat()
    {
        return $this->belongsTo(Jemaat::class, 'jemaat_id');
    }

    public function klasis()
    {
        return $this->belongsTo(Klasis::class, 'klasis_id');
    }

    public function getStatusAttribute(): array
    {
        if ($this->tanggal && $this->tanggal->isFuture()) {
            return ['Direncanakan', 'badge-netral'];
        }
        if ($this->pelaksana === 'klasis' && ! $this->dilaporkan_pada) {
            return ['Belum dilaporkan ke MPS', 'badge-peringatan'];
        }

        return [$this->pelaksana === 'klasis' ? 'Dilaporkan ke MPS' : 'Selesai', 'badge-sukses'];
    }

    public function getSasaranAttribute(): string
    {
        return $this->jemaat ? $this->jemaat->nama_jemaat : ($this->klasis->nama_klasis ?? '-');
    }
}
