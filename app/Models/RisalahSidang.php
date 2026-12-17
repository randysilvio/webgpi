<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;

/**
 * Sidang & Keputusan gerejawi (tabel lama: risalah_sidang).
 *
 * Tata Gereja:
 *  - Persidangan Jemaat/Klasis/Sinode sekali dalam 5 tahun; Persidangan Jemaat Luar Biasa untuk
 *    memilih Penatua & Diaken; Rapat Kerja sekali setahun (PP 1 Pasal 16–21; PP 2 Pasal 3; PP 3).
 *  - Hasil Persidangan & Rapat Kerja Jemaat disahkan MPK (PP 2 Pasal 7 ayat 14).
 *  - Hasil Persidangan & Rapat Kerja Klasis disampaikan ke MPS paling lambat 1 bulan sesudah sidang
 *    untuk disahkan; sebelum disahkan belum dapat dilaksanakan (kecuali mendesak); bila 3 bulan belum
 *    disahkan, keputusan dapat dilaksanakan (PP 2 Pasal 3 ayat 11–13; PP 3: MPS mengesahkan).
 *  - Persidangan Sinode adalah lembaga tertinggi: keputusannya berlaku tanpa pengesahan.
 */
class RisalahSidang extends Model
{
    use HasFactory;

    protected $table = 'risalah_sidang';

    protected $fillable = [
        'judul_sidang', 'tanggal_sidang', 'tingkat_sidang', 'jenis_sidang', 'nomor_keputusan', 'tempat_sidang',
        'ringkasan_keputusan', 'file_risalah', 'klasis_id', 'jemaat_id',
        'status_pengesahan', 'diajukan_pada', 'diputuskan_oleh', 'diputuskan_pada', 'catatan_pengesahan',
    ];

    protected $casts = [
        'tanggal_sidang' => 'date',
        'diajukan_pada' => 'datetime',
        'diputuskan_pada' => 'datetime',
    ];

    public const TINGKAT = ['Jemaat', 'Klasis', 'Sinode'];

    public const JENIS = [
        'Persidangan' => 'Persidangan (5 tahunan)',
        'Persidangan Luar Biasa' => 'Persidangan Luar Biasa',
        'Rapat Kerja' => 'Rapat Kerja (tahunan)',
    ];

    public const STATUS = [
        'Dicatat' => 'Belum diajukan',
        'Diajukan' => 'Menunggu pengesahan',
        'Dikembalikan' => 'Dikembalikan untuk diperbaiki',
        'Disahkan' => 'Disahkan',
        'Berlaku' => 'Berlaku (Sidang Sinode)',
    ];

    /** Batas penyampaian hasil sidang klasis ke MPS (PP 2 Pasal 3 ayat 11). */
    public const BATAS_AJUKAN_BULAN = 1;

    /** Sesudah diajukan, keputusan klasis dapat dilaksanakan bila belum disahkan (PP 2 Pasal 3 ayat 13). */
    public const TENGGANG_KLASIS_BULAN = 3;

    protected static ?bool $lengkap = null;

    public function klasis()
    {
        return $this->belongsTo(Klasis::class);
    }

    public function jemaat()
    {
        return $this->belongsTo(Jemaat::class);
    }

    public function pemutus()
    {
        return $this->belongsTo(User::class, 'diputuskan_oleh');
    }

    /** Kolom pengesahan sudah dimigrasi? (aman dipanggil sebelum migrate di server) */
    public static function lengkap(): bool
    {
        return static::$lengkap ??= Schema::hasColumn('risalah_sidang', 'status_pengesahan');
    }

    public static function lupakan(): void
    {
        static::$lengkap = null;
    }

    /** Lembaga yang mengesahkan: MPK untuk jemaat, MPS untuk klasis, tidak ada untuk sinode. */
    public static function pengesahUntuk(string $tingkat): ?string
    {
        return ['Jemaat' => 'MPK', 'Klasis' => 'MPS'][$tingkat] ?? null;
    }

    public function getPengesahAttribute(): ?string
    {
        return static::pengesahUntuk((string) $this->tingkat_sidang);
    }

    /** Nama lengkap, mis. "Rapat Kerja Klasis" atau "Persidangan Jemaat Luar Biasa". */
    public function getNamaJenisAttribute(): string
    {
        $jenis = $this->jenis_sidang;
        if (! $jenis) {
            return 'Sidang '.$this->tingkat_sidang;
        }
        if ($jenis === 'Persidangan Luar Biasa') {
            return 'Persidangan '.$this->tingkat_sidang.' Luar Biasa';
        }

        return $jenis.' '.$this->tingkat_sidang;
    }

    public function getLabelStatusAttribute(): string
    {
        return $this->status_pengesahan ? (self::STATUS[$this->status_pengesahan] ?? $this->status_pengesahan) : 'Arsip';
    }

    public function getKelasStatusAttribute(): string
    {
        return match ($this->status_pengesahan) {
            'Disahkan', 'Berlaku' => 'badge-sukses',
            'Diajukan' => 'badge-peringatan',
            'Dikembalikan' => 'badge-bahaya',
            'Dicatat' => 'badge-brand',
            default => 'badge-netral',
        };
    }

    /** Batas akhir penyampaian ke MPS (hanya klasis). */
    public function getBatasAjukanAttribute(): ?Carbon
    {
        return $this->tingkat_sidang === 'Klasis' && $this->tanggal_sidang
            ? $this->tanggal_sidang->copy()->addMonthsNoOverflow(self::BATAS_AJUKAN_BULAN)
            : null;
    }

    public function getTerlambatAjukanAttribute(): bool
    {
        return in_array($this->status_pengesahan, ['Dicatat', 'Dikembalikan'], true)
            && $this->batas_ajukan && now()->startOfDay()->gt($this->batas_ajukan);
    }

    /** Keputusan sudah boleh dijalankan? */
    public function getBolehDilaksanakanAttribute(): bool
    {
        if (in_array($this->status_pengesahan, ['Disahkan', 'Berlaku', null], true)) {
            return true; // null = arsip lama
        }

        return $this->status_pengesahan === 'Diajukan' && $this->tingkat_sidang === 'Klasis' && $this->diajukan_pada
            && now()->gte($this->diajukan_pada->copy()->addMonthsNoOverflow(self::TENGGANG_KLASIS_BULAN));
    }

    /** Keterangan singkat keadaan pelaksanaan untuk ditampilkan. */
    public function getKeteranganPelaksanaanAttribute(): ?string
    {
        if ($this->status_pengesahan === 'Diajukan') {
            if ($this->boleh_dilaksanakan) {
                return 'Sudah '.self::TENGGANG_KLASIS_BULAN.' bulan belum disahkan MPS: keputusan dapat dilaksanakan (PP 2 Pasal 3 ayat 13).';
            }

            return $this->tingkat_sidang === 'Klasis'
                ? 'Belum dapat dilaksanakan sampai disahkan MPS, kecuali hal mendesak yang tidak melewati kewenangan MPS. Dapat dilaksanakan mulai '
                    .$this->diajukan_pada?->copy()->addMonthsNoOverflow(self::TENGGANG_KLASIS_BULAN)->translatedFormat('d F Y').' bila belum disahkan.'
                : 'Belum dapat dilaksanakan sampai disahkan MPK.';
        }
        if ($this->terlambat_ajukan) {
            return 'Melewati batas penyampaian ke MPS ('.$this->batas_ajukan->translatedFormat('d F Y').'; PP 2 Pasal 3 ayat 11).';
        }

        return null;
    }
}
