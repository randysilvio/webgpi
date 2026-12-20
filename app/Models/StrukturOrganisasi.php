<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

/**
 * Struktur organisasi gereja per lingkup (Tata Gereja GPI Papua 2022):
 *  - Sinode : Majelis Pekerja Sinode (PP 3 Ps. 5) — Ketua, Wakil Ketua I/II/III, Sekretaris, Wakil Sekretaris, Anggota.
 *             Ketua & Sekretaris harus Pendeta; usia maks. 54 tahun saat dipilih; masa 5 tahun, maks. 2 periode.
 *  - Klasis : Majelis Pekerja Klasis (PP 2 Ps. 6) — Ketua, Wakil-wakil Ketua, Sekretaris, Wakil Sekretaris, 3 Anggota.
 *  - Jemaat : Majelis Jemaat (PP 1 Ps. 7) — Ketua, Wakil-wakil Ketua, Sekretaris, Anggota.
 */
class StrukturOrganisasi extends Model
{
    protected $table = 'struktur_organisasi';

    protected $fillable = [
        'lingkup', 'klasis_id', 'jemaat_id', 'badan', 'jabatan', 'bidang', 'urutan',
        'pegawai_id', 'anggota_jemaat_id', 'nama_manual', 'periode_mulai', 'periode_selesai', 'aktif',
    ];

    protected $casts = ['aktif' => 'boolean'];

    public const LINGKUP = ['sinode' => 'Sinode', 'klasis' => 'Klasis', 'jemaat' => 'Jemaat'];

    public const BADAN = [
        'sinode' => ['MPS' => 'Majelis Pekerja Sinode', 'Badan Pertimbangan' => 'Badan Pertimbangan', 'BPP' => 'Badan Pengawas Perbendaharaan', 'Bendahara' => 'Bendahara Sinode'],
        'klasis' => ['MPK' => 'Majelis Pekerja Klasis', 'BPP' => 'Badan Pengawas Perbendaharaan Klasis', 'Bendahara' => 'Bendahara Klasis'],
        'jemaat' => ['Majelis Jemaat' => 'Majelis Jemaat', 'BPP' => 'Badan Pengawas Perbendaharaan Jemaat', 'Bendahara' => 'Bendahara Jemaat'],
    ];

    /**
     * Bendahara bukan unsur Majelis Jemaat/MPK/MPS (PP 1 Pasal 7; PP 2 Pasal 6; PP 3), melainkan pegawai yang
     * ditunjuk untuk pengurusan khusus perbendaharaan dan ditetapkan dengan SK (PP 5 Pasal 1 ayat 5–9 + Penjelasan).
     */
    public const BADAN_BENDAHARA = 'Bendahara';

    /** Susunan baku menurut Tata Gereja: [jabatan, bidang]. */
    public const SUSUNAN_BAKU = [
        'sinode' => [
            ['Ketua', null],
            ['Wakil Ketua I', 'Bidang Pelayanan dan Pendidikan'],
            ['Wakil Ketua II', 'Bidang Keuangan, Pembangunan dan Perbendaharaan'],
            ['Wakil Ketua III', 'Bidang Organisasi'],
            ['Sekretaris', null],
            ['Wakil Sekretaris', 'Bidang KOMINFO'],
            ['Anggota', null],
        ],
        'klasis' => [
            ['Ketua', null], ['Wakil Ketua I', null], ['Wakil Ketua II', null],
            ['Sekretaris', null], ['Wakil Sekretaris', null],
            ['Anggota', null], ['Anggota', null], ['Anggota', null],
        ],
        'jemaat' => [
            // PP 1 Pasal 7: Ketua, Wakil-wakil Ketua, Sekretaris, Anggota; Wakil Sekretaris bila diperlukan (Penjelasan ayat 2).
            ['Ketua', null], ['Wakil Ketua I', null], ['Wakil Ketua II', null], ['Sekretaris', null], ['Wakil Sekretaris', null], ['Anggota', null],
        ],
    ];

    /** Jabatan yang menurut Tata Gereja wajib dijabat Pendeta (MPS). */
    public const WAJIB_PENDETA = ['sinode' => ['Ketua', 'Sekretaris']];

    public const MASA = 5;

    public const USIA_MAKS = 54;

    private static ?bool $tersedia = null;

    public function pegawai()
    {
        return $this->belongsTo(Pegawai::class);
    }

    public function anggota()
    {
        return $this->belongsTo(AnggotaJemaat::class, 'anggota_jemaat_id');
    }

    public function klasis()
    {
        return $this->belongsTo(Klasis::class);
    }

    public function jemaat()
    {
        return $this->belongsTo(Jemaat::class);
    }

    public static function tersedia(): bool
    {
        return self::$tersedia ??= Schema::hasTable('struktur_organisasi');
    }

    public static function lupakan(): void
    {
        self::$tersedia = null;
    }

    public function scopeLingkup(Builder $q, string $lingkup, $klasisId = null, $jemaatId = null): Builder
    {
        $q->where('lingkup', $lingkup);
        if ($lingkup === 'klasis') {
            $q->where('klasis_id', $klasisId);
        } elseif ($lingkup === 'jemaat') {
            $q->where('jemaat_id', $jemaatId);
        }

        return $q;
    }

    /** Nama lengkap dengan gelar (pegawai), nama anggota, atau nama manual. */
    public function getNamaAttribute(): ?string
    {
        if ($this->pegawai) {
            return self::namaPegawai($this->pegawai);
        }
        if ($this->anggota) {
            return $this->anggota->nama_lengkap;
        }

        return $this->nama_manual ?: null;
    }

    public function getNipgAttribute(): ?string
    {
        return $this->pegawai->nipg ?? null;
    }

    public function getFotoAttribute(): ?string
    {
        $path = $this->pegawai->foto_diri ?? null;

        return $path ? asset('storage/'.$path) : null;
    }

    public static function namaPegawai(?Pegawai $p): ?string
    {
        if (! $p) {
            return null;
        }

        return trim(($p->gelar_depan ? $p->gelar_depan.' ' : '').$p->nama_lengkap.($p->gelar_belakang ? ', '.$p->gelar_belakang : ''));
    }

    public function getPeriodeAttribute(): ?string
    {
        if (! $this->periode_mulai) {
            return null;
        }

        return $this->periode_mulai.'–'.($this->periode_selesai ?: '…');
    }
}
