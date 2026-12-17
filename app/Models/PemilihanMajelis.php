<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

/**
 * Pemilihan Penatua & Diaken (Peraturan Khusus No. 5).
 * Tahap: dps -> dpt_diajukan -> pencalonan -> calon -> pemungutan -> selesai -> ditahbiskan.
 */
class PemilihanMajelis extends Model
{
    protected $table = 'pemilihan_majelis';

    protected $fillable = [
        'jemaat_id', 'klasis_id', 'tahun', 'tahap', 'kuota_penatua', 'kuota_diaken',
        'dps_diumumkan', 'dpt_ditetapkan', 'dpt_disahkan', 'dpt_disahkan_oleh', 'panitia_dilantik',
        'calon_diumumkan', 'tanggal_pemilihan', 'tempat_pemilihan', 'tanggal_pentahbisan', 'panitia',
        'surat_suara_sah', 'surat_suara_batal', 'catatan', 'riwayat',
    ];

    protected $casts = [
        'dps_diumumkan' => 'date', 'dpt_ditetapkan' => 'date', 'dpt_disahkan' => 'date', 'panitia_dilantik' => 'date',
        'calon_diumumkan' => 'date', 'tanggal_pemilihan' => 'date', 'tanggal_pentahbisan' => 'date',
        'panitia' => 'array', 'riwayat' => 'array',
    ];

    public const TAHAP = [
        'dps' => ['Daftar Pemilih Sementara', 'badge-netral'],
        'dpt_diajukan' => ['DPT menunggu pengesahan MPK', 'badge-peringatan'],
        'pencalonan' => ['Pencalonan', 'badge-brand'],
        'calon' => ['Calon diumumkan · orientasi', 'badge-brand'],
        'pemungutan' => ['Siap pemungutan suara', 'badge-emas'],
        'selesai' => ['Hasil ditetapkan', 'badge-sukses'],
        'ditahbiskan' => ['Ditahbiskan', 'badge-sukses'],
    ];

    public const URUTAN = ['dps', 'dpt_diajukan', 'pencalonan', 'calon', 'pemungutan', 'selesai', 'ditahbiskan'];

    /** Masa pengumuman/keberatan (Pasal 4 ayat 2-3, Pasal 7 ayat 10). */
    public const HARI_KEBERATAN = 14;

    public const MAKS_PANITIA = 10;

    protected static ?bool $ada = null;

    public static function tersedia(): bool
    {
        return static::$ada ??= Schema::hasTable('pemilihan_majelis');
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

    public function pemilih()
    {
        return $this->hasMany(PemilihanPemilih::class, 'pemilihan_id');
    }

    public function calon()
    {
        return $this->hasMany(PemilihanCalon::class, 'pemilihan_id');
    }

    public function getLabelAttribute(): string
    {
        return self::TAHAP[$this->tahap][0] ?? $this->tahap;
    }

    public function getKelasAttribute(): string
    {
        return self::TAHAP[$this->tahap][1] ?? 'badge-netral';
    }

    public function sudah(string $tahap): bool
    {
        return array_search($this->tahap, self::URUTAN, true) >= array_search($tahap, self::URUTAN, true);
    }

    /** Jumlah tanda tangan pengusul minimal (Pasal 7 ayat 3). */
    public function minimalPengusul(): int
    {
        return $this->pemilih()->where('memenuhi', true)->count() < 100 ? 10 : 20;
    }

    /** Jadwal baku tahun pemilihan menurut PK 5. */
    public function jadwal(): array
    {
        $t = (int) $this->tahun;
        $mingguKe = function (int $bulan, int $ke) use ($t) {
            $d = Carbon::create($t, $bulan, 1)->startOfDay();
            $minggu = $d->isSunday() ? $d : $d->copy()->next(Carbon::SUNDAY);

            return $minggu->addWeeks($ke - 1);
        };

        return [
            ['Daftar pemilih sementara diumumkan', 'Minggu I Januari (Pasal 4 ayat 1)', $mingguKe(1, 1), $this->dps_diumumkan],
            ['Daftar pemilih tetap disahkan MPK', 'setelah 14 hari pengumuman (Pasal 4 ayat 4)', $mingguKe(1, 1)->addDays(self::HARI_KEBERATAN), $this->dpt_disahkan],
            ['Pelantikan panitia pemilihan', 'Minggu II Maret (Pasal 6 ayat 5)', $mingguKe(3, 2), $this->panitia_dilantik],
            ['Nama calon diumumkan', '2 Minggu berturut-turut (Pasal 7 ayat 8)', null, $this->calon_diumumkan],
            ['Pemilihan dalam Sidang Jemaat Luar Biasa', 'diumumkan 3 Minggu sebelumnya (Pasal 8)', null, $this->tanggal_pemilihan],
            ['Pentahbisan Penatua & Diaken', 'Minggu III Mei (Pasal 11 ayat 3)', $mingguKe(5, 3), $this->tanggal_pentahbisan],
        ];
    }

    public function catat(string $aksi, ?string $ket = null): void
    {
        $r = (array) $this->riwayat;
        $r[] = ['pada' => now()->toDateTimeString(), 'oleh' => optional(Auth::user())->name, 'aksi' => $aksi, 'ket' => $ket];
        $this->riwayat = array_slice($r, -60);
    }
}
