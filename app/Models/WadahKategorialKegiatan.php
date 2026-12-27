<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Laporan pelaksanaan kegiatan wadah kategorial. */
class WadahKategorialKegiatan extends Model
{
    protected $table = 'wadah_kategorial_kegiatan';

    protected $fillable = [
        'jenis_wadah_id', 'tingkat', 'klasis_id', 'jemaat_id', 'program_kerja_id',
        'nama_kegiatan', 'tanggal_mulai', 'tanggal_selesai', 'tempat', 'jumlah_peserta',
        'ringkasan', 'dokumen_path', 'dicatat_oleh',
    ];

    protected $casts = [
        'tanggal_mulai' => 'date',
        'tanggal_selesai' => 'date',
        'jumlah_peserta' => 'integer',
    ];

    public function jenisWadah()
    {
        return $this->belongsTo(JenisWadahKategorial::class, 'jenis_wadah_id');
    }

    public function programKerja()
    {
        return $this->belongsTo(WadahKategorialProgramKerja::class, 'program_kerja_id');
    }

    public function klasis()
    {
        return $this->belongsTo(Klasis::class);
    }

    public function jemaat()
    {
        return $this->belongsTo(Jemaat::class);
    }

    public function pencatat()
    {
        return $this->belongsTo(User::class, 'dicatat_oleh');
    }

    public function getUnitAttribute(): string
    {
        return match ($this->tingkat) {
            'jemaat' => 'Jemaat '.preg_replace('/^Jemaat\s+/i', '', $this->jemaat->nama_jemaat ?? '-'),
            'klasis' => 'Klasis '.preg_replace('/^Klasis\s+/i', '', $this->klasis->nama_klasis ?? '-'),
            default => 'Sinode',
        };
    }
}
