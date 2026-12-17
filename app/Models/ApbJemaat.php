<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

/**
 * APB Jemaat satu tahun anggaran.
 *  - Tata Gereja Pasal 21     : Rapat Kerja Jemaat mengevaluasi APBJ berjalan dan menetapkan APBJ tahun berikut.
 *  - PP No. 5 Pasal 2 ayat 2–5: rancangan disusun Majelis Jemaat, ditetapkan Raker, dilaksanakan setelah disahkan MPK.
 *  - Pasal 2 ayat 6–7         : sebelum disahkan berlaku APBJ tahun lalu; lewat 2 bulan, APBJ yang ditetapkan dapat dilaksanakan.
 *  - Pasal 3 ayat 4–5         : perubahan anggaran disertai alasan dan disahkan kembali.
 */
class ApbJemaat extends Model
{
    protected $table = 'apb_jemaat';

    protected $fillable = ['jemaat_id', 'tahun', 'status', 'raker_nomor', 'raker_tanggal', 'diajukan_oleh', 'diajukan_pada', 'diputuskan_oleh', 'diputuskan_pada', 'catatan', 'riwayat'];

    protected $casts = ['raker_tanggal' => 'date', 'diajukan_pada' => 'datetime', 'diputuskan_pada' => 'datetime', 'riwayat' => 'array'];

    /** status => [label, kelas lencana] */
    public const STATUS = [
        'Rancangan'    => ['Rancangan (belum ditetapkan Raker)', 'badge-netral'],
        'Diajukan'     => ['Ditetapkan Raker · menunggu pengesahan MPK', 'badge-peringatan'],
        'Dikembalikan' => ['Dikembalikan MPK untuk diperbaiki', 'badge-bahaya'],
        'Disahkan'     => ['Disahkan MPK', 'badge-sukses'],
    ];

    private static ?bool $tersedia = null;

    public static function tersedia(): bool
    {
        return self::$tersedia ??= Schema::hasTable('apb_jemaat') && Schema::hasTable('apb_jemaat_pos');
    }

    public static function lupakan(): void
    {
        self::$tersedia = null;
    }

    /** APBJ jemaat & tahun (belum tersimpan bila belum pernah disusun). */
    public static function untuk(int $jemaatId, int $tahun): self
    {
        if (! static::tersedia()) {
            return new static(['jemaat_id' => $jemaatId, 'tahun' => $tahun, 'status' => 'Rancangan']);
        }

        return static::query()->where('jemaat_id', $jemaatId)->where('tahun', $tahun)->first()
            ?? new static(['jemaat_id' => $jemaatId, 'tahun' => $tahun, 'status' => 'Rancangan']);
    }

    public function pos()
    {
        return $this->hasMany(ApbJemaatPos::class)->orderBy('urutan')->orderBy('id');
    }

    public function jemaat()
    {
        return $this->belongsTo(Jemaat::class);
    }

    public function getLabelAttribute(): string
    {
        return self::STATUS[$this->status][0] ?? (string) $this->status;
    }

    public function getKelasAttribute(): string
    {
        return self::STATUS[$this->status][1] ?? 'badge-netral';
    }

    /** Sudah ditetapkan Rapat Kerja Jemaat (nomor keputusan tercatat dan sudah diajukan/disahkan). */
    public function getDitetapkanAttribute(): bool
    {
        return in_array($this->status, ['Diajukan', 'Disahkan'], true) && filled($this->raker_nomor);
    }

    public function catat(string $aksi, ?string $keterangan = null): void
    {
        $riwayat = $this->riwayat ?? [];
        $riwayat[] = ['aksi' => $aksi, 'oleh' => auth()->user()?->name, 'pada' => now()->toDateTimeString(), 'keterangan' => $keterangan];
        $this->riwayat = array_slice($riwayat, -30);
    }

    /**
     * Boleh dijadikan dasar pelaksanaan (Pasal 2 ayat 5 & 7): disahkan MPK, atau sudah ditetapkan
     * Raker dan lewat masa tenggang 2 bulan sejak awal tahun anggaran tanpa keputusan MPK.
     */
    public function bolehDilaksanakan(): bool
    {
        if (! $this->exists) {
            return false;
        }
        if ($this->status === 'Disahkan') {
            return true;
        }

        return $this->status === 'Diajukan'
            && now()->gte(Carbon::create($this->tahun, 1, 1)->addMonths((int) config('perbendaharaan.tenggang_pengesahan_bulan', 2)));
    }
}
