<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

/**
 * Pemeriksaan Badan Pengawas Perbendaharaan (Peraturan Khusus No. 3).
 * Atas permintaan Majelis Jemaat / MPK / MPS (Pasal 9–10); hasil diserahkan kepada pimpinan untuk ditindaklanjuti.
 */
class PemeriksaanBpp extends Model
{
    protected $table = 'pemeriksaan_bpp';

    protected $fillable = ['lingkup', 'klasis_id', 'jemaat_id', 'alasan', 'diminta_pada', 'nomor_surat_tugas', 'periode_dari', 'periode_sampai',
        'tanggal_periksa', 'pemeriksa', 'saldo_buku', 'kas_fisik', 'kesimpulan', 'status', 'disampaikan_pada', 'dibuat_oleh', 'riwayat'];

    protected $casts = [
        'diminta_pada' => 'date', 'periode_dari' => 'date', 'periode_sampai' => 'date', 'tanggal_periksa' => 'date',
        'disampaikan_pada' => 'date', 'riwayat' => 'array', 'saldo_buku' => 'float', 'kas_fisik' => 'float',
    ];

    /** Pasal 9 ayat 2. */
    public const ALASAN = [
        'sidang' => 'Sebelum sidang/rapat gereja',
        'pergantian_badan' => 'Sebelum pergantian badan pelayanan (Majelis/MPK/MPS/pengurus wadah)',
        'pergantian_pimpinan' => 'Sebelum pergantian pimpinan lembaga/yayasan',
        'mutasi' => 'Sebelum mutasi unsur pimpinan/pengelola perbendaharaan',
        'lainnya' => 'Permintaan lain pimpinan gereja',
    ];

    public const STATUS = [
        'Diminta' => 'badge-netral',
        'Diperiksa' => 'badge-peringatan',
        'Disampaikan' => 'badge-brand',
        'Selesai' => 'badge-sukses',
    ];

    protected static ?bool $ada = null;

    public static function tersedia(): bool
    {
        return static::$ada ??= Schema::hasTable('pemeriksaan_bpp');
    }

    public static function lupakan(): void
    {
        static::$ada = null;
    }

    public function temuan()
    {
        return $this->hasMany(TemuanBpp::class, 'pemeriksaan_id')->orderBy('id');
    }

    public function jemaat()
    {
        return $this->belongsTo(Jemaat::class, 'jemaat_id');
    }

    public function klasis()
    {
        return $this->belongsTo(Klasis::class, 'klasis_id');
    }

    public function getKelasAttribute(): string
    {
        return self::STATUS[$this->status] ?? 'badge-netral';
    }

    public function getSelisihAttribute(): ?float
    {
        return $this->kas_fisik !== null && $this->saldo_buku !== null ? round($this->kas_fisik - $this->saldo_buku, 2) : null;
    }

    public function getNamaWilayahAttribute(): string
    {
        return match ($this->lingkup) {
            'jemaat' => $this->jemaat->nama_jemaat ?? '-',
            'klasis' => $this->klasis->nama_klasis ?? '-',
            default => 'Sinode GPI Papua',
        };
    }

    public function catat(string $aksi, ?string $ket = null): void
    {
        $r = (array) $this->riwayat;
        $r[] = ['pada' => now()->toDateTimeString(), 'oleh' => optional(Auth::user())->name, 'aksi' => $aksi, 'ket' => $ket];
        $this->riwayat = array_slice($r, -40);
    }
}
