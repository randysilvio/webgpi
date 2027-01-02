<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Builder;

class AnggotaJemaat extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'anggota_jemaat';

    /**
     * Daftar kolom yang bisa diisi secara massal (Mass Assignment).
     * Update: Ditambahkan field analisis Renstra (Kondisi Rumah, Ekonomi, Digital).
     */
    /**
     * Kategori keanggotaan. Hanya "Anggota" berstatus Aktif yang DIHITUNG dalam statistik resmi
     * jemaat (dasar kewajiban sentralisasi). Jemaat tamu dan keluarga pendeta tercatat dan
     * dilayani, tetapi tidak dihitung.
     */
    public const KATEGORI = ['Anggota', 'Jemaat Tamu', 'Keluarga Pendeta'];

    /** Warga dari gereja lain dicatat dan didata sebagai anggota paling lama 6 bulan (PP 1 Pasal 3 ayat 6). */
    public const BATAS_TAMU_BULAN = 6;
    public const KATEGORI_DIHITUNG = 'Anggota';

    /** Sebab seseorang tercatat Tidak Aktif (tidak dihitung, termasuk untuk sentralisasi). */
    public const ALASAN_TIDAK_AKTIF = ['Merantau', 'Beda agama'];

    protected $fillable = [
        // Identitas & Kontak
        'nama_lengkap', 'nik', 'tempat_lahir', 'tanggal_lahir', 'jenis_kelamin',
        'golongan_darah', 'disabilitas', 'status_pernikahan', 
        'alamat_lengkap', 'telepon', 'email',
        
        // Data Gerejawi
        'nomor_buku_induk', 'jemaat_id', 
        'sektor_pelayanan', 'unit_pelayanan',
        'tanggal_baptis', 'tempat_baptis', 'tanggal_sidi', 'tempat_sidi',
        'tanggal_masuk_jemaat', 'status_keanggotaan', 'alasan_tidak_aktif', 'tempat_rantau', 'tanggal_pernyataan_keluar', 'tanggal_diumumkan_keluar', 'asal_gereja_sebelumnya',
        'kategori_keanggotaan', 'pegawai_id', 'keterangan_kategori',
        'nomor_atestasi', 'jabatan_pelayan_khusus', 'wadah_kategorial', 'keterlibatan_lain',
        'tanggal_meninggal', 'tempat_pemakaman',
        
        // Keluarga
        'nomor_kk', 'kode_keluarga_internal', 
        'status_dalam_keluarga', 'nama_kepala_keluarga',
        'ayah_id', 'ibu_id', 'nama_ayah', 'nama_ibu',
        
        // Ekonomi & Kesejahteraan (Renstra & Statistik)
        'pendidikan_terakhir', 'pekerjaan_utama', 
        'status_pekerjaan_kk', 'sektor_pekerjaan_kk', 
        'status_kepemilikan_rumah', 'kondisi_rumah', // Update
        'sumber_penerangan', 'sumber_air_minum', 
        'perkiraan_pendapatan_keluarga', 'rentang_pengeluaran', // Update
        'aset_ekonomi', // Update (Disimpan sebagai string/text)
        
        // Digital (Renstra)
        'punya_smartphone', 'akses_internet', // Update
        
        'catatan'
    ];

    // --- RELASI KE WILAYAH ---
    /** Surat atestasi yang memuat anggota ini (terbaru lebih dulu). */
    public function atestasi()
    {
        return $this->belongsToMany(Atestasi::class, 'atestasi_anggota', 'anggota_jemaat_id', 'atestasi_id')->latest('atestasi.id');
    }

    public function jemaat()
    {
        return $this->belongsTo(Jemaat::class, 'jemaat_id');
    }

    // --- RELASI POHON KELUARGA (Orang Tua & Anak) ---
    public function ayah()
    {
        return $this->belongsTo(AnggotaJemaat::class, 'ayah_id');
    }

    public function ibu()
    {
        return $this->belongsTo(AnggotaJemaat::class, 'ibu_id');
    }

    public function anak()
    {
        return $this->hasMany(AnggotaJemaat::class, 'ayah_id')->orWhere('ibu_id', $this->id);
    }

    // --- LOGIKA KELUARGA (KK & Anggota) ---
    
    /**
     * Mengambil seluruh anggota keluarga dalam satu KK yang sama.
     * Prioritas: Kode Keluarga Internal -> Nomor KK Sipil.
     */
    public function keluarga()
    {
        // 1. Cek Kode Internal (Prioritas Utama untuk sinkronisasi)
        if (!empty($this->kode_keluarga_internal)) {
            return $this->hasMany(AnggotaJemaat::class, 'kode_keluarga_internal', 'kode_keluarga_internal')
                        ->where('id', '!=', $this->id) // Jangan ambil diri sendiri
                        ->orderByRaw("CASE 
                                        WHEN status_dalam_keluarga = 'Kepala Keluarga' THEN 1
                                        WHEN status_dalam_keluarga = 'Istri' THEN 2
                                        WHEN status_dalam_keluarga = 'Anak' THEN 3
                                        ELSE 4
                                     END")
                        ->orderBy('tanggal_lahir', 'asc');
        }

        // 2. Cek Nomor KK Sipil (Fallback)
        if (!empty($this->nomor_kk)) {
            return $this->hasMany(AnggotaJemaat::class, 'nomor_kk', 'nomor_kk')
                        ->where('id', '!=', $this->id)
                        ->orderByRaw("CASE 
                                        WHEN status_dalam_keluarga = 'Kepala Keluarga' THEN 1
                                        WHEN status_dalam_keluarga = 'Istri' THEN 2
                                        WHEN status_dalam_keluarga = 'Anak' THEN 3
                                        ELSE 4
                                     END");
        }

        // Jika tidak punya KK, kembalikan relasi kosong
        return $this->hasMany(AnggotaJemaat::class, 'id', 'id')->whereRaw('1 = 0');
    }

    /**
     * Mengambil data Kepala Keluarga dari anggota ini.
     */
    public function kepalaKeluarga()
    {
        if (!empty($this->kode_keluarga_internal)) {
            return $this->hasOne(AnggotaJemaat::class, 'kode_keluarga_internal', 'kode_keluarga_internal')
                         ->where('status_dalam_keluarga', 'Kepala Keluarga')
                         ->orderByRaw("status_keanggotaan <> 'Aktif'");
        }

        if (!empty($this->nomor_kk)) {
            return $this->hasOne(AnggotaJemaat::class, 'nomor_kk', 'nomor_kk')
                         ->where('status_dalam_keluarga', 'Kepala Keluarga')
                         ->orderByRaw("status_keanggotaan <> 'Aktif'");
        }
        
        return $this->hasOne(AnggotaJemaat::class, 'id', 'id')->whereRaw('1 = 0');
    }

    protected static function booted(): void
    {
        // Jejak perubahan kategori (pengecualian dari hitungan diawasi sinode).
        static::saving(function (AnggotaJemaat $anggota) {
            static::lepasNomorTerhapus($anggota);
            $anggota->kategori_keanggotaan = $anggota->kategori_keanggotaan ?: self::KATEGORI_DIHITUNG;
            if ($anggota->kategori_keanggotaan !== 'Keluarga Pendeta') {
                $anggota->pegawai_id = null;
            }
            if ($anggota->kategori_keanggotaan === self::KATEGORI_DIHITUNG) {
                $anggota->keterangan_kategori = null;
            }
            // Alasan hanya berlaku selama berstatus Tidak Aktif.
            if ($anggota->status_keanggotaan !== 'Tidak Aktif' && $anggota->alasan_tidak_aktif) {
                $anggota->alasan_tidak_aktif = null;
            }
            if ($anggota->alasan_tidak_aktif !== 'Merantau' && $anggota->tempat_rantau) {
                $anggota->tempat_rantau = null;
            }
            if ($anggota->isDirty('kategori_keanggotaan') && ($anggota->exists || $anggota->kategori_keanggotaan !== self::KATEGORI_DIHITUNG)) {
                $anggota->kategori_diubah_oleh = \Illuminate\Support\Facades\Auth::id();
                $anggota->kategori_diubah_pada = now();
            }
        });

        // Tanggal baptis/sidi dari formulir atau impor dijadikan catatan sakramen (lihat SakramenSinkron).
        static::saved(fn (AnggotaJemaat $anggota) => \App\Support\SakramenSinkron::dariAnggota($anggota));

        // Riwayat perubahan: siapa mengubah apa dan kapan.
        static::created(fn (AnggotaJemaat $anggota) => RiwayatAnggota::catat($anggota, 'dibuat'));
        static::updated(fn (AnggotaJemaat $anggota) => RiwayatAnggota::catat($anggota, 'diubah'));
        // Jabatan dan status pasangan mengikuti warga yang meninggal atau pindah.
        static::updated(fn (AnggotaJemaat $anggota) => \App\Support\JabatanOtomatis::dariAnggota($anggota));
        static::deleted(fn (AnggotaJemaat $anggota) => RiwayatAnggota::catat($anggota, 'dihapus'));
    }

    /** NIK dan nomor induk orang yang sudah dihapus boleh dipakai lagi; nomornya dipindahkan ke catatan arsipnya. */
    private static function lepasNomorTerhapus(AnggotaJemaat $anggota): void
    {
        foreach (['nik' => 'NIK', 'nomor_buku_induk' => 'Nomor induk'] as $kolom => $label) {
            if (! $anggota->{$kolom} || ! $anggota->isDirty($kolom)) {
                continue;
            }
            $arsip = static::onlyTrashed()->where($kolom, $anggota->{$kolom})->when($anggota->exists, fn ($q) => $q->whereKeyNot($anggota->getKey()))->first();
            if ($arsip) {
                static::onlyTrashed()->whereKey($arsip->getKey())->update([$kolom => null, 'catatan' => trim($arsip->catatan."\n$label sebelum dihapus: ".$arsip->{$kolom})]);
            }
        }
    }

    // --- RELASI SAKRAMEN ---
    public function dataBaptis()
    {
        return $this->hasOne(SakramenBaptis::class, 'anggota_jemaat_id');
    }

    public function dataSidi()
    {
        return $this->hasOne(SakramenSidi::class, 'anggota_jemaat_id');
    }

    // --- SCOPES ---
    /** Anggota yang masuk hitungan resmi jemaat: status Aktif dan kategori "Anggota". */
    public function scopeDihitung(Builder $query): void
    {
        $query->where('status_keanggotaan', 'Aktif')->where('kategori_keanggotaan', self::KATEGORI_DIHITUNG);
    }

    /** Pendeta yang keluarganya diwakili anggota ini (kategori Keluarga Pendeta). */
    public function pendeta()
    {
        return $this->belongsTo(Pegawai::class, 'pegawai_id');
    }

    public function getDihitungAttribute(): bool
    {
        return $this->status_keanggotaan === 'Aktif' && ($this->kategori_keanggotaan ?? self::KATEGORI_DIHITUNG) === self::KATEGORI_DIHITUNG;
    }

    /** Alasan status Tidak Aktif untuk ditampilkan, mis. "Merantau: Makassar". */
    public function getKeteranganStatusAttribute(): ?string
    {
        return $this->alasan_tidak_aktif ? $this->alasan_tidak_aktif.($this->tempat_rantau ? ': '.$this->tempat_rantau : '') : null;
    }

    public function scopeAktif(Builder $query): void
    {
        $query->where('status_keanggotaan', 'Aktif');
    }
}