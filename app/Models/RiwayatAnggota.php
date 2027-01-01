<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

/** Jejak perubahan data anggota jemaat (siapa, kapan, apa). */
class RiwayatAnggota extends Model
{
    protected $table = 'riwayat_anggota';

    public const UPDATED_AT = null;

    protected $fillable = ['anggota_jemaat_id', 'user_id', 'aksi', 'perubahan'];

    protected $casts = ['perubahan' => 'array', 'created_at' => 'datetime'];

    /** Kolom teknis yang tidak perlu dicatat. */
    private const ABAIKAN = ['updated_at', 'created_at', 'kategori_diubah_oleh', 'kategori_diubah_pada'];

    /** Nama kolom yang lebih mudah dibaca. */
    public const LABEL = [
        'nama_lengkap' => 'Nama', 'nik' => 'NIK', 'jemaat_id' => 'Jemaat', 'nomor_buku_induk' => 'No. buku induk',
        'nomor_kk' => 'No. KK', 'kode_keluarga_internal' => 'Kode keluarga', 'status_dalam_keluarga' => 'Status dalam keluarga',
        'nama_kepala_keluarga' => 'Kepala keluarga', 'tanggal_lahir' => 'Tanggal lahir', 'tempat_lahir' => 'Tempat lahir',
        'jenis_kelamin' => 'Jenis kelamin', 'status_pernikahan' => 'Status pernikahan', 'status_keanggotaan' => 'Status keanggotaan',
        'alasan_tidak_aktif' => 'Alasan tidak aktif', 'tempat_rantau' => 'Tempat merantau',
        'kategori_keanggotaan' => 'Kategori', 'sektor_pelayanan' => 'Sektor', 'unit_pelayanan' => 'Unit',
        'tanggal_baptis' => 'Tanggal baptis', 'tanggal_sidi' => 'Tanggal sidi', 'tanggal_masuk_jemaat' => 'Tanggal masuk',
        'tanggal_meninggal' => 'Tanggal meninggal', 'tempat_pemakaman' => 'Tempat pemakaman', 'alamat_lengkap' => 'Alamat',
        'telepon' => 'Telepon', 'pegawai_id' => 'Pendeta (keluarga pendeta)', 'nomor_atestasi' => 'No. atestasi',
    ];

    private static ?bool $tersedia = null;

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /** Tabel sudah dimigrasi? (kode bisa tiba di server sebelum `php artisan migrate`). */
    public static function tersedia(): bool
    {
        return self::$tersedia ??= Schema::hasTable('riwayat_anggota');
    }

    public static function catat(AnggotaJemaat $anggota, string $aksi): void
    {
        if (! self::tersedia()) {
            return;
        }

        $perubahan = null;
        if ($aksi === 'diubah') {
            $perubahan = [];
            foreach ($anggota->getChanges() as $kolom => $baru) {
                if (in_array($kolom, self::ABAIKAN, true)) {
                    continue;
                }
                $lama = $anggota->getOriginal($kolom);
                $lama = $lama instanceof \DateTimeInterface ? $lama->format('Y-m-d') : $lama;
                $baru = $baru instanceof \DateTimeInterface ? $baru->format('Y-m-d') : $baru;
                if ((string) $lama === (string) $baru) {
                    continue;
                }
                $perubahan[$kolom] = [self::ringkas($lama), self::ringkas($baru)];
            }
            if (! $perubahan) {
                return;
            }
        }

        try {
            static::create([
                'anggota_jemaat_id' => $anggota->getKey(),
                'user_id' => Auth::id(),
                'aksi' => $aksi,
                'perubahan' => $perubahan,
            ]);
        } catch (\Throwable $e) {
            // Riwayat tidak boleh menggagalkan penyimpanan data anggota.
            report($e);
        }
    }

    private static function ringkas($nilai): ?string
    {
        if ($nilai === null || $nilai === '') {
            return null;
        }

        return mb_strimwidth((string) $nilai, 0, 120, '…');
    }

    public static function label(string $kolom): string
    {
        return self::LABEL[$kolom] ?? ucfirst(str_replace('_', ' ', $kolom));
    }

    /** Untuk test. */
    public static function lupakan(): void
    {
        self::$tersedia = null;
    }
}
