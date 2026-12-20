<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class JurnalPelayanan extends Model
{
    use HasFactory;

    protected $table = 'jurnal_pelayanans';

    protected $fillable = [
        'jemaat_id',
        'pegawai_id',
        'anggota_jemaat_id',
        'rahasia',
        'kategori',
        'tanggal_kegiatan',
        'konteks_situasi',
        'tindak_lanjut',
    ];

    protected $casts = [
        'tanggal_kegiatan' => 'date',
        'rahasia' => 'boolean',
    ];

    /** Kategori umum jurnal pelayanan. */
    public const KATEGORI = [
        'Diakonia & Sosial' => 'Diakonia & Sosial',
        'Resolusi Konflik' => 'Resolusi Konflik',
        'Pembangunan Fisik' => 'Pembangunan Fisik / Aset',
        'Pembinaan Teologi' => 'Pembinaan Teologi / Katekisasi',
        'Evaluasi Umum' => 'Evaluasi Jemaat Umum',
    ];

    /** Bentuk penggembalaan (PK 1 Pasal 3 ayat 3) — selalu rahasia. */
    public const PENGGEMBALAAN = [
        'Penggembalaan: Perkunjungan' => 'Perkunjungan untuk mendengar yang bersangkutan',
        'Penggembalaan: Percakapan Pastoral' => 'Percakapan pastoral (tatap muka / daring)',
        'Penggembalaan: Tindakan Administratif' => 'Tindakan administratif pengamanan pelayanan',
    ];

    protected static ?bool $kolomAnggota = null;

    public static function adaKolomAnggota(): bool
    {
        return static::$kolomAnggota ??= Schema::hasColumn('jurnal_pelayanans', 'anggota_jemaat_id');
    }

    public static function lupakan(): void
    {
        static::$kolomAnggota = null;
    }

    public static function semuaKategori(): array
    {
        return self::KATEGORI + self::PENGGEMBALAAN;
    }

    public static function kategoriPenggembalaan(?string $kategori): bool
    {
        return $kategori !== null && array_key_exists($kategori, self::PENGGEMBALAAN);
    }

    // Relasi ke Jemaat (Pemilik Data)
    public function jemaat()
    {
        return $this->belongsTo(Jemaat::class, 'jemaat_id');
    }

    // Relasi ke Pegawai/Pendeta (Penulis)
    public function pendeta()
    {
        return $this->belongsTo(Pegawai::class, 'pegawai_id');
    }

    /** Anggota yang digembalakan (opsional). */
    public function anggota()
    {
        return $this->belongsTo(AnggotaJemaat::class, 'anggota_jemaat_id');
    }

    /**
     * Isi catatan rahasia hanya dibaca pendeta yang sedang melayani jemaat tersebut
     * (termasuk pendeta pengganti, demi kesinambungan penggembalaan). PK 1 Pasal 3 ayat 3b.
     */
    public function bolehDibaca($user = null): bool
    {
        if (! $this->rahasia) {
            return true;
        }
        $user ??= Auth::user();

        return $user && $user->hasRole('Pendeta') && $user->pegawai && (int) $user->pegawai->jemaat_id === (int) $this->jemaat_id;
    }
}
