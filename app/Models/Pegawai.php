<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pegawai extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'pegawai';

    protected $fillable = [
        // --- IDENTITAS DASAR (Sama untuk semua) ---
        'nipg', 
        'user_id', 
        'nama_lengkap', 
        'gelar_depan', 
        'gelar_belakang',
        'tempat_lahir', 
        'tanggal_lahir', 
        'jenis_kelamin', // 'L' atau 'P'
        'status_pernikahan',
        'golongan_darah', 
        'nik_ktp', 
        'alamat_domisili', 
        'no_hp', 
        'email',
        'foto_diri', 
        
        // --- KLASIFIKASI & STATUS ---
        'jenis_pegawai',      // 'Pendeta', 'Pengajar', 'Pegawai Kantor', 'Koster', dll
        'status_kepegawaian', // 'Organik', 'Kontrak' (Untuk Staff) ATAU 'Aktif', 'Emeritus' (Untuk Pendeta)
        'status_aktif',       // 'Aktif', 'Cuti', 'Pensiun', 'Meninggal', 'Keluar'
        
        // --- DATA KEPEGAWAIAN UMUM ---
        'golongan_terakhir', 
        'jabatan_terakhir', 
        'tmt_pegawai', 
        'tanggal_pensiun',
        'npwp', 
        'no_bpjs_kesehatan', 
        'no_bpjs_ketenagakerjaan',

        // --- LOKASI TUGAS SAAT INI ---
        'klasis_id', 
        'jemaat_id', 
        'jemaat_ibadah_id', // tempat beribadah saja, bukan penugasan

        // --- DATA KHUSUS PENDETA (Nullable untuk staff lain) ---
        'tanggal_tahbisan',
        'tempat_tahbisan',
        'nomor_sk_kependetaan',
        'pendidikan_teologi_terakhir',  // Bisa S.Th, M.Th, dll
        'institusi_pendidikan_teologi', // Nama Kampus
        'catatan_khusus'
    ];

    protected $casts = [
        'tanggal_lahir' => 'date',
        'tmt_pegawai' => 'date',
        'tanggal_pensiun' => 'date',
        'tanggal_tahbisan' => 'date',
    ];

    protected static function booted(): void
    {
        static::updated(fn (Pegawai $p) => \App\Support\JabatanOtomatis::dariPegawai($p));
    }

    /** Semua status aktif yang sah => label tampilan. Satu sumber untuk form, validasi, dan mutasi. */
    public const STATUS_AKTIF = [
        'Aktif'         => 'Aktif',
        'Tugas Belajar' => 'Tugas Belajar',
        'Cuti'          => 'Cuti di Luar Tanggungan',
        'Emeritus'      => 'Emeritus (Pendeta purnabakti)',
        'Pensiun'       => 'Pensiun (Pegawai non-pendeta)',
        'Diberhentikan' => 'Diberhentikan',
        'Keluar'        => 'Mengundurkan Diri / Keluar',
        'Meninggal'     => 'Meninggal Dunia',
    ];

    /** Status yang berarti sudah tidak bertugas: akses login dicabut. */
    public const STATUS_NONAKTIF = ['Emeritus', 'Pensiun', 'Diberhentikan', 'Keluar', 'Meninggal'];

    public const JENIS_PEGAWAI = [
        'Pendeta'        => 'Pelayan Firman (Pendeta)',
        'Pengajar'       => 'Guru Agama / Pengajar',
        'Pegawai Kantor' => 'Pegawai Kantor Sinode',
        'Staff Khusus'   => 'Staff Khusus / Honorer',
    ];

    /** Pasal 2 PP No. 4: organik (tetap) dan non-organik (honorer/kontrak); Pasal 7: calon pegawai masa percobaan. */
    public const STATUS_KEPEGAWAIAN = [
        'Organik' => 'Organik / Tetap',
        'Calon'   => 'Calon Pegawai (masa percobaan)',
        'Kontrak' => 'Kontrak / Honorer',
        'Titipan' => 'Titipan (Instansi Lain)',
    ];

    /** Usia pensiun menurut jenis pegawai (diatur di config/kepegawaian.php). */
    public static function usiaPensiun(string $jenis): int
    {
        $aturan = config('kepegawaian.usia_pensiun', []);
        return (int) ($aturan[$jenis] ?? $aturan['default'] ?? 60);
    }

    public static function hitungTanggalPensiun($tanggalLahir, string $jenis): \Carbon\Carbon
    {
        return \Carbon\Carbon::parse($tanggalLahir)->addYears(self::usiaPensiun($jenis));
    }

    /** Status purnabakti yang tepat: Emeritus untuk pendeta, Pensiun untuk lainnya. */
    public function statusPurnabakti(): string
    {
        return $this->jenis_pegawai === 'Pendeta' ? 'Emeritus' : 'Pensiun';
    }

    public function sudahNonaktif(): bool
    {
        return in_array($this->status_aktif, self::STATUS_NONAKTIF, true);
    }

    /**
     * Selaraskan peran dasar akun login dengan status & jenis pegawai.
     * Nonaktif: semua peran dicabut. Aktif kembali: peran dasar (Pendeta/Pegawai) dipulihkan.
     * Peran admin lain tidak disentuh selama pegawai masih aktif.
     */
    public function sinkronAksesLogin(?string $jenisLama = null): void
    {
        $user = $this->user;
        // Peran Super Admin hanya diatur di Manajemen Pengguna.
        if (! $user || $user->hasRole('Super Admin')) {
            return;
        }

        if ($this->sudahNonaktif()) {
            $user->syncRoles([]);
            return;
        }

        $peranDasar = $this->jenis_pegawai === 'Pendeta' ? 'Pendeta' : 'Pegawai';
        $peranLain = $peranDasar === 'Pendeta' ? 'Pegawai' : 'Pendeta';
        if ($jenisLama !== null && $jenisLama !== $this->jenis_pegawai) {
            $user->removeRole($peranLain);
        }
        if (! $user->hasRole($peranDasar)) {
            $user->assignRole($peranDasar);
        }
    }

    // --- SCOPES (Filter Cepat) ---
    
    public function scopePendeta($query) {
        return $query->where('jenis_pegawai', 'Pendeta');
    }

    public function scopeNonPendeta($query) {
        return $query->where('jenis_pegawai', '!=', 'Pendeta');
    }

    public function scopeAktif($query) {
        return $query->where('status_aktif', 'Aktif');
    }

    // --- RELASI ---

    /**
     * Relasi ke Akun Login.
     */
    public function user(): BelongsTo {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Relasi ke Wilayah Tugas (Klasis).
     */
    public function klasis(): BelongsTo {
        return $this->belongsTo(Klasis::class, 'klasis_id');
    }

    /**
     * Relasi ke Wilayah Tugas (Jemaat).
     */
    public function jemaat(): BelongsTo {
        return $this->belongsTo(Jemaat::class, 'jemaat_id');
    }

    /** Jemaat tempat beribadah (keanggotaan). Tidak menjadikannya pendeta jemaat atau Ketua Majelis Jemaat. */
    public function jemaatIbadah(): BelongsTo {
        return $this->belongsTo(Jemaat::class, 'jemaat_ibadah_id');
    }

    /** Kolom tempat beribadah sudah ada (migrasi bisa terlambat di server). */
    public static function adaKolomIbadah(): bool
    {
        static $ada = false;

        return $ada = $ada || \Illuminate\Support\Facades\Schema::hasColumn('pegawai', 'jemaat_ibadah_id');
    }

    /** Hanya tempat beribadahnya yang diketahui; penugasannya belum dicatat. */
    public function belumDitempatkan(): bool
    {
        return ! $this->jemaat_id && ! $this->jabatan_terakhir && $this->jemaat_ibadah_id;
    }

    public function scopePenempatanTercatat($query)
    {
        return self::adaKolomIbadah()
            ? $query->where(fn ($q) => $q->whereNotNull('jemaat_id')->orWhereNull('jemaat_ibadah_id')->orWhere('jabatan_terakhir', '<>', ''))
            : $query;
    }

    /**
     * Relasi ke Riwayat Mutasi (Khusus Pendeta/Pegawai yang dimutasi).
     * Menggantikan relasi lama di model Pendeta.
     */
    public function mutasiHistory(): HasMany {
        return $this->hasMany(MutasiPendeta::class, 'pegawai_id')->orderBy('tanggal_sk', 'desc');
    }
    
    /**
     * Relasi ke Data Keluarga (Suami/Istri/Anak).
     */
    public function keluarga(): HasMany {
        return $this->hasMany(KeluargaPegawai::class, 'pegawai_id');
    }
    
    /**
     * Relasi ke Riwayat Pendidikan Formal.
     */
    public function pendidikan(): HasMany {
        return $this->hasMany(RiwayatPendidikan::class, 'pegawai_id')->orderBy('tahun_lulus', 'desc');
    }
    
    /**
     * Relasi ke Riwayat SK / Kepangkatan.
     */
    public function usulanMutasi(): HasMany {
        return $this->hasMany(UsulanMutasi::class, 'pegawai_id')->latest('id');
    }

    /** Nama lengkap dengan gelar, untuk dokumen resmi. */
    public function getNamaGelarAttribute(): string
    {
        return trim(implode(' ', array_filter([$this->gelar_depan, $this->nama_lengkap]))).($this->gelar_belakang ? ', '.$this->gelar_belakang : '');
    }

    public function riwayatSk(): HasMany {
        return $this->hasMany(RiwayatSk::class, 'pegawai_id')->orderBy('tmt_sk', 'desc');
    }
}