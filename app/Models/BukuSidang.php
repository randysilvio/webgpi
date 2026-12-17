<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Buku hasil sidang/rapat kerja klasis (mis. Rakersis IV 2026).
 * Bagian-bagiannya diunggah sebagai PDF yang sudah disahkan, lalu disusun di peramban
 * menjadi satu buku F4 dengan daftar isi dan nomor halaman.
 */
class BukuSidang extends Model
{
    protected $table = 'buku_sidang';

    protected $fillable = [
        'klasis_id', 'jenis', 'ke', 'tahun', 'tahun_program', 'tema', 'subtema', 'tempat',
        'tanggal_mulai', 'tanggal_selesai', 'ditetapkan_di', 'nama_ketua', 'nipg_ketua',
        'nama_sekretaris', 'nipg_sekretaris', 'status', 'file_buku', 'jumlah_halaman_buku',
        'disusun_pada', 'risalah_sidang_id', 'created_by',
    ];

    protected $casts = [
        'tanggal_mulai' => 'date',
        'tanggal_selesai' => 'date',
        'disusun_pada' => 'datetime',
    ];

    public const JENIS = [
        'Rakersis' => 'Rapat Kerja Klasis',
        'Sidang Klasis' => 'Sidang Klasis',
    ];

    /** Nama lengkap jenis, mis. "Rapat Kerja Klasis". */
    public function getNamaJenisAttribute(): string
    {
        return self::JENIS[$this->jenis] ?? $this->jenis;
    }

    /** Singkatan untuk nomor ketetapan, mis. "RAKERSIS". */
    public function getSingkatanAttribute(): string
    {
        return $this->jenis === 'Rakersis' ? 'RAKERSIS' : 'SIDANG-KLASIS';
    }

    /** Judul lengkap, mis. "Rapat Kerja Klasis ke-IV Klasis Fakfak Tahun 2026". */
    public function getJudulAttribute(): string
    {
        $klasis = $this->klasis?->nama_klasis;

        return trim($this->nama_jenis.($this->ke ? ' ke-'.$this->ke : '').($klasis ? ' Klasis '.preg_replace('/^Klasis\s+/i', '', $klasis) : '').' Tahun '.$this->tahun);
    }

    public function getFinalAttribute(): bool
    {
        return $this->status === 'final';
    }

    public function klasis(): BelongsTo
    {
        return $this->belongsTo(Klasis::class);
    }

    public function bagian(): HasMany
    {
        return $this->hasMany(BukuSidangBagian::class)->orderBy('urutan')->orderBy('id');
    }

    public function risalah(): BelongsTo
    {
        return $this->belongsTo(RisalahSidang::class, 'risalah_sidang_id');
    }

    /**
     * Susunan baku buku Rakersis (mengikuti buku hasil Rakersis IV Klasis Fakfak 2026).
     * Dipakai bila klasis belum pernah membuat buku; bila sudah, susunan buku terakhir disalin.
     *
     * @return array<int, array<string, mixed>>
     */
    public function susunanBaku(): array
    {
        $t = $this->tahun;
        $tp = $this->tahun_program;
        $s = $this->singkatan;
        $kep = fn (int $n, string $tentang) => sprintf('Ketetapan Nomor %02d-TAP/%s/%d tentang %s', $n, $s, $t, $tentang);

        return [
            ['judul' => 'Sampul', 'kelompok' => 'sampul', 'kode_template' => 'sampul'],
            ['judul' => 'Kata Pengantar', 'kelompok' => 'depan', 'kode_template' => 'kata_pengantar'],
            ['judul' => 'Sambutan Bupati', 'kelompok' => 'depan'],
            ['judul' => 'Sambutan Ketua Majelis Pekerja Sinode GPI Papua', 'kelompok' => 'depan'],
            ['judul' => 'Lembar Pengesahan', 'kelompok' => 'depan', 'kode_template' => 'pengesahan'],
            ['judul' => 'Daftar Isi', 'kelompok' => 'depan', 'daftar_isi' => true],
            ['judul' => $kep(1, 'Peserta '.$this->nama_jenis), 'kelompok' => 'isi', 'kode_template' => 'kep_peserta'],
            ['judul' => $kep(2, 'Tata Tertib '.$this->nama_jenis), 'kelompok' => 'isi', 'kode_template' => 'kep_tatib'],
            ['judul' => $kep(3, 'Jadwal Acara '.$this->nama_jenis), 'kelompok' => 'isi', 'kode_template' => 'kep_jadwal'],
            ['judul' => $kep(4, "Penerimaan Laporan Realisasi Program dan Anggaran Tahun {$t}"), 'kelompok' => 'isi', 'kode_template' => 'kep_laporan'],
            ['judul' => 'Laporan Badan Pemeriksa Perbendaharaan (BPP) Klasis', 'kelompok' => 'isi', 'sub' => true],
            ['judul' => $kep(5, 'Pembagian Komisi'), 'kelompok' => 'isi', 'kode_template' => 'kep_komisi'],
            ['judul' => $kep(6, "Program dan Anggaran Tahun {$tp}"), 'kelompok' => 'isi', 'kode_template' => 'kep_program'],
        ];
    }

    /** Isi bagian baku, atau salin susunan buku klasis ini yang terakhir (tahun diganti). */
    public function isiBagianAwal(): void
    {
        $sebelumnya = static::where('klasis_id', $this->klasis_id)
            ->where('jenis', $this->jenis)
            ->where('id', '!=', $this->id)
            ->latest('tahun')->latest('id')
            ->with('bagian')
            ->first();

        if ($sebelumnya && $sebelumnya->bagian->isNotEmpty()) {
            // Ganti tahun dalam satu langkah (strtr) agar 2026->2027 tidak ikut mengubah 2025->2026.
            $ganti = [(string) $sebelumnya->tahun_program => (string) $this->tahun_program, (string) $sebelumnya->tahun => (string) $this->tahun];
            $susunan = $sebelumnya->bagian->map(fn ($b) => [
                'judul' => strtr($b->judul, $ganti), 'kelompok' => $b->kelompok, 'sub' => $b->sub,
                'kode_template' => $b->kode_template, 'daftar_isi' => $b->daftar_isi,
            ])->all();
        } else {
            $susunan = $this->susunanBaku();
        }

        foreach (array_values($susunan) as $i => $b) {
            $this->bagian()->create($b + ['urutan' => ($i + 1) * 10]);
        }
    }
}
