<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

/**
 * Status APB satu buku (Sinode / Klasis) untuk satu tahun anggaran.
 *  - PP No. 5 Pasal 2 ayat 4–5 : APB ditetapkan persidangan/rapat kerja, lalu APB Klasis disahkan Majelis Pekerja Sinode.
 *  - Pasal 2 ayat 6–7          : sebelum disahkan berlaku APB tahun lalu; lewat 2 bulan, APB yang ditetapkan dapat dilaksanakan.
 *  - Pasal 3 ayat 4–5          : perubahan anggaran disertai alasan dan disahkan kembali.
 */
class PengesahanApb extends Model
{
    protected $table = 'pengesahan_apb';

    protected $fillable = ['klasis_id', 'tahun', 'status', 'diajukan_oleh', 'diajukan_pada', 'diputuskan_oleh', 'diputuskan_pada', 'dasar', 'catatan', 'riwayat'];

    protected $casts = ['diajukan_pada' => 'datetime', 'diputuskan_pada' => 'datetime', 'riwayat' => 'array'];

    /** status => [label, kelas lencana] */
    public const STATUS = [
        'Draft'        => ['Belum diajukan', 'badge-netral'],
        'Diajukan'     => ['Menunggu pengesahan MPS', 'badge-peringatan'],
        'Dikembalikan' => ['Dikembalikan untuk diperbaiki', 'badge-bahaya'],
        'Disahkan'     => ['Disahkan', 'badge-sukses'],
    ];

    private static ?bool $tersedia = null;

    public static function tersedia(): bool
    {
        return self::$tersedia ??= Schema::hasTable('pengesahan_apb');
    }

    public static function lupakan(): void
    {
        self::$tersedia = null;
    }

    /** Catatan status untuk buku & tahun (belum tersimpan bila belum pernah ada). */
    public static function untuk(?int $klasisId, int $tahun): self
    {
        if (! static::tersedia()) {
            return new static(['klasis_id' => $klasisId, 'tahun' => $tahun, 'status' => 'Draft']);
        }

        return static::query()->where('tahun', $tahun)
            ->when($klasisId, fn ($q) => $q->where('klasis_id', $klasisId), fn ($q) => $q->whereNull('klasis_id'))
            ->first() ?? new static(['klasis_id' => $klasisId, 'tahun' => $tahun, 'status' => 'Draft']);
    }

    public function klasis()
    {
        return $this->belongsTo(Klasis::class);
    }

    public function pengaju()
    {
        return $this->belongsTo(User::class, 'diajukan_oleh');
    }

    public function pemutus()
    {
        return $this->belongsTo(User::class, 'diputuskan_oleh');
    }

    public function getLabelAttribute(): string
    {
        if ($this->status === 'Disahkan' && ! $this->klasis_id) {
            return 'Ditetapkan';
        }

        return self::STATUS[$this->status][0] ?? $this->status;
    }

    public function getKelasAttribute(): string
    {
        return self::STATUS[$this->status][1] ?? 'badge-netral';
    }

    public function catat(string $aksi, ?string $keterangan = null): void
    {
        $riwayat = $this->riwayat ?? [];
        $riwayat[] = ['aksi' => $aksi, 'oleh' => auth()->user()?->name, 'pada' => now()->toDateTimeString(), 'keterangan' => $keterangan];
        $this->riwayat = array_slice($riwayat, -30);
    }

    /**
     * Apakah APB tahun ini boleh dijadikan dasar pelaksanaan (Pasal 2 ayat 5–7):
     * sudah disahkan, atau sudah lewat masa tenggang 2 bulan sejak awal tahun anggaran.
     */
    public function bolehDilaksanakan(): bool
    {
        if ($this->status === 'Disahkan') {
            return true;
        }

        return now()->gte(\Carbon\Carbon::create($this->tahun, 1, 1)->addMonths((int) config('perbendaharaan.tenggang_pengesahan_bulan', 2)));
    }
}
