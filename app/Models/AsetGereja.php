<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class AsetGereja extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'aset_gereja';

    protected $fillable = [
        'klasis_id',
        'jemaat_id',
        'nama_aset',
        'kode_aset',
        'kategori',
        'tanggal_perolehan',
        'nilai_perolehan',
        'sumber_perolehan',
        'kondisi',
        'status_kepemilikan',
        'lokasi_fisik',
        'nomor_dokumen',
        'file_dokumen_path',
        'foto_aset_path',
        'catatan',
    ];

    protected $casts = [
        'tanggal_perolehan' => 'date',
        'nilai_perolehan' => 'decimal:2',
    ];

    /**
     * Kode aset berurutan per kantor: AST-SINODE-0001, AST-<kode klasis>-0001, AST-<kode jemaat>-0001.
     * Nomor aset yang sudah dihapus tidak dipakai ulang karena labelnya mungkin masih tertempel.
     */
    public static function kodeBaru(?int $klasisId, ?int $jemaatId): string
    {
        $kantor = match (true) {
            (bool) $jemaatId => Jemaat::whereKey($jemaatId)->value('kode_jemaat') ?: 'J'.$jemaatId,
            (bool) $klasisId => Klasis::whereKey($klasisId)->value('kode_klasis') ?: 'K'.$klasisId,
            default => 'SINODE',
        };
        $awalan = 'AST-'.mb_strtoupper(mb_substr(trim(preg_replace('/[^A-Za-z0-9]+/', '-', $kantor), '-'), 0, 30)).'-';
        $akhir = static::withTrashed()->where('kode_aset', 'like', $awalan.'%')->pluck('kode_aset')
            ->map(fn ($k) => substr($k, strlen($awalan)))->filter(fn ($n) => ctype_digit($n))->max(fn ($n) => (int) $n);

        return $awalan.sprintf('%04d', (int) $akhir + 1);
    }

    /**
     * Relasi ke Klasis (Lokasi aset di tingkat Klasis)
     */
    public function klasis()
    {
        return $this->belongsTo(Klasis::class, 'klasis_id');
    }

    /**
     * Relasi ke Jemaat (Lokasi aset di tingkat Jemaat)
     */
    public function jemaat()
    {
        return $this->belongsTo(Jemaat::class, 'jemaat_id');
    }

    /**
     * Accessor untuk format Rupiah nilai perolehan
     */
    public function getFormatNilaiAttribute()
    {
        return 'Rp ' . number_format($this->nilai_perolehan, 0, ',', '.');
    }
}