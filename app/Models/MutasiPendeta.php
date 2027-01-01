<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MutasiPendeta extends Model
{
    use HasFactory;

    protected $table = 'mutasi_pendeta'; 

    protected $fillable = [
        'pegawai_id', // <-- GANTI: Dulu pendeta_id
        'tanggal_sk',
        'nomor_sk',
        'jenis_mutasi', // Penempatan Awal, Pindah Tugas, Emeritus, dll
        
        'asal_klasis_id',
        'asal_jemaat_id',
        
        'tujuan_klasis_id',
        'tujuan_jemaat_id',
        
        'tanggal_efektif',
        'keterangan',
        'status_aktif_sebelum', // untuk memulihkan status bila mutasi dibatalkan
        'alasan_khusus',        // wajib untuk mutasi khusus (Penjelasan Pasal 10 ayat 4)
        'usulan_mutasi_id',     // usulan MPK yang ditetapkan menjadi SK ini
        // Akibat SK (App\Support\Penempatan)
        'menunggu',             // tanggal berlakunya belum tiba
        'akhiri_jabatan', 'jadikan_kmj', 'jemaat_ibadah_id', 'dampak',
    ];

    /**
     * Jenis mutasi yang dapat dipilih (Pasal 10 PP No. 4). Nilai lama "Rutin" dibaca sebagai Reguler.
     * Keluar layanan (Emeritus/Pensiun/Keluar/Meninggal) ditambahkan sesuai jenis pegawai.
     */
    public const JENIS = [
        'Reguler'         => 'Mutasi Reguler (setiap 2–4 tahun kerja)',
        'Khusus'          => 'Mutasi Khusus (sewaktu-waktu, dengan alasan)',
        'Penempatan Awal' => 'Penempatan Awal (pegawai/calon pegawai baru)',
        'Struktural'      => 'Mutasi Jabatan Struktural',
    ];

    public function labelJenis(): string
    {
        return $this->jenis_mutasi === 'Rutin' ? 'Reguler' : (string) $this->jenis_mutasi;
    }

    public function usulan()
    {
        return $this->belongsTo(UsulanMutasi::class, 'usulan_mutasi_id');
    }

    protected $casts = [
        'tanggal_sk' => 'date',
        'tanggal_efektif' => 'date',
        'menunggu' => 'boolean',
        'akhiri_jabatan' => 'boolean',
        'jadikan_kmj' => 'boolean',
        'dampak' => 'array',
    ];

    /** Jenis mutasi yang mengakhiri masa tugas (tanpa tujuan penempatan). */
    public const JENIS_KELUAR_LAYANAN = ['Emeritus', 'Pensiun', 'Keluar', 'Meninggal', 'Diberhentikan'];

    public function keluarLayanan(): bool
    {
        return in_array(ucfirst(strtolower((string) $this->jenis_mutasi)), self::JENIS_KELUAR_LAYANAN, true);
    }

    public function penempatanAsal(): string
    {
        return self::teksPenempatan($this->asalJemaat?->nama_jemaat, $this->asalKlasis?->nama_klasis);
    }

    public function penempatanTujuan(): string
    {
        if ($this->keluarLayanan()) {
            return 'Selesai bertugas ('.$this->jenis_mutasi.')';
        }
        return self::teksPenempatan($this->tujuanJemaat?->nama_jemaat, $this->tujuanKlasis?->nama_klasis);
    }

    private static function teksPenempatan(?string $jemaat, ?string $klasis): string
    {
        if ($jemaat) {
            return $jemaat.($klasis ? ' (Klasis '.preg_replace('/^Klasis\s+/i', '', $klasis).')' : '');
        }
        return $klasis ? 'Klasis '.preg_replace('/^Klasis\s+/i', '', $klasis) : 'Kantor Sinode (Pusat)';
    }

    /**
     * Relasi ke Pegawai (Pendeta) yang dimutasi.
     * Sekarang mengarah ke model Pegawai.
     */
    public function pegawai()
    {
        return $this->belongsTo(Pegawai::class, 'pegawai_id');
    }

    // Alias untuk backward compatibility (jika ada kode lama yang panggil ->pendeta)
    // Sebaiknya perlahan diganti jadi ->pegawai di controller/view
    public function pendeta()
    {
        return $this->belongsTo(Pegawai::class, 'pegawai_id');
    }

    /**
     * Relasi ke Klasis Asal.
     */
    public function asalKlasis()
    {
        return $this->belongsTo(Klasis::class, 'asal_klasis_id');
    }

    /**
     * Relasi ke Jemaat Asal.
     */
    public function asalJemaat()
    {
        return $this->belongsTo(Jemaat::class, 'asal_jemaat_id');
    }

    /**
     * Relasi ke Klasis Tujuan.
     */
    public function tujuanKlasis()
    {
        return $this->belongsTo(Klasis::class, 'tujuan_klasis_id');
    }

    /**
     * Relasi ke Jemaat Tujuan.
     */
    public function tujuanJemaat()
    {
        return $this->belongsTo(Jemaat::class, 'tujuan_jemaat_id');
    }
}