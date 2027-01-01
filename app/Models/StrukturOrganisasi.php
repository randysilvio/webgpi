<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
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
        'sinode' => ['MPS' => 'Majelis Pekerja Sinode', 'Bendahara' => 'Bendahara Sinode', 'Bidang' => 'Bidang, Sub Bidang, dan Staf Sinode', 'Badan Pertimbangan' => 'Badan Pertimbangan', 'BPP' => 'Badan Pengawas Perbendaharaan', 'Kantor Perwakilan' => 'Kantor Perwakilan Sinode Wilayah'],
        'klasis' => ['MPK' => 'Majelis Pekerja Klasis', 'Bendahara' => 'Bendahara Klasis', 'Bidang' => 'Bidang, Sub Bidang, dan Staf Klasis', 'BPP' => 'Badan Pengawas Perbendaharaan Klasis'],
        'jemaat' => ['Majelis Jemaat' => 'Majelis Jemaat', 'Bendahara' => 'Bendahara Jemaat', 'Bidang' => 'Bidang, Sub Bidang, dan Staf Jemaat', 'BPP' => 'Badan Pengawas Perbendaharaan Jemaat'],
    ];

    /** Badan majelis (pimpinan) per lingkup. */
    public const MAJELIS = ['sinode' => 'MPS', 'klasis' => 'MPK', 'jemaat' => 'Majelis Jemaat'];

    public const BADAN_BIDANG = 'Bidang';

    /** Kolom `bidang` memuat nama wilayah kantor. */
    public const BADAN_KANTOR = 'Kantor Perwakilan';

    /** Jabatan yang boleh dijabat lebih dari satu orang dalam satu badan. */
    public const JABATAN_JAMAK = ['Anggota', 'Staf', 'Staf Tata Usaha'];

    /**
     * Bidang => [wakil ketua pembina, sub bidang] (PP 2 Ps. 5, PP 3 Ps. 4, Petunjuk Teknis & bagan hal. 187-189).
     * KOMINFO dibina Wakil Ketua III bersama Bidang Organisasi.
     */
    public const BIDANG = [
        'Bidang Pelayanan dan Pendidikan' => ['Wakil Ketua I', ['Sub Bidang Pelayanan Kategorial', 'Sub Bidang Iman, Ajaran dan Ibadah', 'Sub Bidang Pembinaan dan Pendidikan']],
        'Bidang Keuangan, Pembangunan dan Perbendaharaan' => ['Wakil Ketua II', ['Sub Bidang Ekonomi, Keuangan dan Pembangunan', 'Sub Bidang Kerumahtanggaan']],
        'Bidang Organisasi' => ['Wakil Ketua III', ['Sub Bidang Ortal-Litbang', 'Sub Bidang Gereja dan Masyarakat', 'Sub Bidang Advokasi Hukum dan HAM']],
        'Bidang Komunikasi dan Informasi' => ['Wakil Ketua III', ['Sub Bidang Multi Media', 'Sub Bidang Pengelolaan Data', 'Sub Bidang Inventarisasi Data Digital', 'Sub Bidang Dokumen Lembaga']],
    ];

    public const BIDANG_WAKIL = [
        'Wakil Ketua I' => 'Bidang Pelayanan dan Pendidikan',
        'Wakil Ketua II' => 'Bidang Keuangan, Pembangunan dan Perbendaharaan',
        'Wakil Ketua III' => 'Bidang Organisasi serta Komunikasi dan Informasi',
    ];

    /**
     * Bendahara bukan unsur Majelis Jemaat/MPK/MPS (PP 1 Pasal 7; PP 2 Pasal 6; PP 3), melainkan pegawai yang
     * ditunjuk untuk pengurusan khusus perbendaharaan dan ditetapkan dengan SK (PP 5 Pasal 1 ayat 5–9 + Penjelasan).
     */
    public const BADAN_BENDAHARA = 'Bendahara';

    /** Susunan baku majelis menurut Tata Gereja: [jabatan, bidang]. */
    public const SUSUNAN_BAKU = [
        'sinode' => [
            // PP 3 Pasal 5 dan Penjelasan ayat 4: anggota 5 orang.
            ['Ketua', null],
            ['Wakil Ketua I', self::BIDANG_WAKIL['Wakil Ketua I']],
            ['Wakil Ketua II', self::BIDANG_WAKIL['Wakil Ketua II']],
            ['Wakil Ketua III', self::BIDANG_WAKIL['Wakil Ketua III']],
            ['Sekretaris', null], ['Wakil Sekretaris', null],
            ['Anggota', null], ['Anggota', null], ['Anggota', null], ['Anggota', null], ['Anggota', null],
        ],
        'klasis' => [
            // PP 2 Pasal 6 ayat 1: 3 anggota; wakil ketua 3 orang atau sesuai kebutuhan (Penjelasan).
            ['Ketua', null],
            ['Wakil Ketua I', self::BIDANG_WAKIL['Wakil Ketua I']],
            ['Wakil Ketua II', self::BIDANG_WAKIL['Wakil Ketua II']],
            ['Wakil Ketua III', self::BIDANG_WAKIL['Wakil Ketua III']],
            ['Sekretaris', null], ['Wakil Sekretaris', null],
            ['Anggota', null], ['Anggota', null], ['Anggota', null],
        ],
        'jemaat' => [
            // PP 1 Pasal 7; Wakil Sekretaris bila diperlukan (Penjelasan ayat 2); Penghentar Jemaat: Petunjuk Teknis.
            ['Ketua', null], ['Penghentar Jemaat', null],
            ['Wakil Ketua I', self::BIDANG_WAKIL['Wakil Ketua I']],
            ['Wakil Ketua II', self::BIDANG_WAKIL['Wakil Ketua II']],
            ['Wakil Ketua III', self::BIDANG_WAKIL['Wakil Ketua III']],
            ['Sekretaris', null], ['Wakil Sekretaris', null], ['Anggota', null],
        ],
    ];

    public const SUSUNAN_KANTOR = ['Kepala Kantor Perwakilan', 'Sekretaris', 'Bendahara', 'Staf'];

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
        $path = $this->pegawai->foto_diri ?? $this->anggota->foto_path ?? null;

        return $path ? asset('storage/'.$path) : null;
    }

    protected static function booted(): void
    {
        static::saved(fn (self $s) => $s->samakanKetuaKlasis());
        static::deleted(fn (self $s) => $s->samakanKetuaKlasis(true));
    }

    /** Ketua MPK hanya diisi di Struktur Organisasi; kolom di data klasis mengikuti (tidak diinput dua kali). */
    private function samakanKetuaKlasis(bool $dihapus = false): void
    {
        $ketua = fn ($badan, $jabatan) => $badan === 'MPK' && $jabatan === 'Ketua';
        if (! $this->klasis_id || (! $ketua($this->badan, $this->jabatan) && ! $ketua($this->getOriginal('badan'), $this->getOriginal('jabatan')))) {
            return;
        }
        $klasis = Klasis::find($this->klasis_id);
        if (! $klasis) {
            return;
        }
        $kini = self::lingkup('klasis', $this->klasis_id)->where('badan', 'MPK')->where('jabatan', 'Ketua')->where('aktif', true)
            ->where(fn ($q) => $q->whereNotNull('pegawai_id')->orWhereNotNull('anggota_jemaat_id'))->orderBy('urutan')->first();
        $lama = $dihapus ? $this->pegawai_id : $this->getOriginal('pegawai_id');
        // Baris kosong yang baru disiapkan tidak menghapus Ketua yang sudah tercatat di data klasis.
        if ($kini || ($lama && (int) $klasis->ketua_mpk_pendeta_id === (int) $lama)) {
            $klasis->forceFill(['ketua_mpk_pendeta_id' => $kini?->pegawai_id])->save();
        }
    }

    /** Daftar jabatan yang sah per badan. */
    public static function pilihanJabatan(string $lingkup, string $badan): array
    {
        return match ($badan) {
            self::BADAN_BENDAHARA => ['Bendahara', 'Wakil Bendahara'],
            self::BADAN_KANTOR => self::SUSUNAN_KANTOR,
            self::BADAN_BIDANG => array_merge(array_column(self::unit($lingkup), 0), ['Staf Tata Usaha']),
            'BPP', 'Badan Pertimbangan' => ['Ketua', 'Wakil Ketua', 'Sekretaris', 'Anggota'],
            default => array_values(array_unique(array_column(self::SUSUNAN_BAKU[$lingkup], 0))),
        };
    }

    /** Bidang dan sub bidang: [jabatan, bidang induk]. Litbang hanya di sinode (Penjelasan PP 2 Pasal 6). */
    public static function unit(string $lingkup): array
    {
        $hasil = [];
        foreach (self::BIDANG as $bidang => [, $sub]) {
            $hasil[] = [$bidang, null];
            foreach ($sub as $s) {
                $hasil[] = [$lingkup !== 'sinode' && $s === 'Sub Bidang Ortal-Litbang' ? 'Sub Bidang Ortal' : $s, $bidang];
            }
        }

        return $hasil;
    }

    /** Susunan lengkap satu lingkup: badan => [[jabatan, bidang], ...] (Kantor Perwakilan dibuat per wilayah). */
    public static function susunanLengkap(string $lingkup): array
    {
        $pengawas = [['Ketua', null], ['Sekretaris', null], ['Anggota', null], ['Anggota', null], ['Anggota', null]];
        $hasil = [
            self::MAJELIS[$lingkup] => self::SUSUNAN_BAKU[$lingkup],
            self::BADAN_BENDAHARA => [['Bendahara', null]],
            self::BADAN_BIDANG => self::unit($lingkup),
            'BPP' => $pengawas,
        ];

        return $lingkup === 'sinode' ? $hasil + ['Badan Pertimbangan' => $pengawas] : $hasil;
    }

    /**
     * Lengkapi baris satu badan dengan jabatan baku yang belum ada, hanya untuk ditampilkan (tidak disimpan),
     * sehingga bagan selalu utuh walau susunannya belum disiapkan.
     */
    public static function genapi(Collection $baris, string $lingkup, ?Klasis $klasis = null, ?string $kantor = null): Collection
    {
        $susunan = $kantor !== null
            ? [self::BADAN_KANTOR => array_map(fn ($j) => [$j, $kantor], self::SUSUNAN_KANTOR)]
            : self::susunanLengkap($lingkup);
        $majelis = $baris->where('badan', self::MAJELIS[$lingkup]);
        $hasil = $baris->whereNotIn('badan', array_keys($susunan))->values();

        foreach ($susunan as $badan => $baku) {
            $ada = $baris->where('badan', $badan)->values();
            $sisa = $ada->countBy('jabatan')->all();
            $kurang = collect();
            foreach ($baku as $i => [$jabatan, $bidang]) {
                if (($sisa[$jabatan] ?? 0) > 0) {
                    $sisa[$jabatan]--;

                    continue;
                }
                // Data lama: Bendahara masih tercatat di bawah majelis.
                if ($badan === self::BADAN_BENDAHARA && $majelis->contains('jabatan', 'Bendahara')) {
                    continue;
                }
                $baru = ['lingkup' => $lingkup, 'klasis_id' => $klasis?->id, 'badan' => $badan, 'jabatan' => $jabatan, 'bidang' => $bidang, 'urutan' => ($i + 1) * 10, 'aktif' => true];
                // Ketua MPK yang sudah tercatat di data klasis tetap tampil.
                if ($badan === 'MPK' && $jabatan === 'Ketua' && $klasis?->ketua_mpk_pendeta_id && ! self::bentrok($baru + ['pegawai_id' => $klasis->ketua_mpk_pendeta_id])) {
                    $baru['pegawai_id'] = $klasis->ketua_mpk_pendeta_id;
                }
                $kurang->push(new self($baru));
            }
            if ($kurang->isNotEmpty()) {
                $urut = array_flip(self::pilihanJabatan($lingkup, $badan));
                $ada = $ada->concat($kurang)->sortBy(fn ($s) => $urut[$s->jabatan] ?? 999)->values();
            }
            $hasil = $hasil->concat($ada);
        }

        return $hasil;
    }

    /** Baris aktif milik orang yang sama (pegawai, atau warga yang terhubung ke pegawai itu). */
    public static function milikOrang(?int $pegawaiId, ?int $anggotaId): Builder
    {
        $pegawaiId = $pegawaiId ?: ($anggotaId ? AnggotaJemaat::whereKey($anggotaId)->value('pegawai_id') : null);

        return self::query()->where('aktif', true)->where(function ($q) use ($pegawaiId, $anggotaId) {
            $q->whereRaw('1 = 0');
            if ($pegawaiId) {
                $q->orWhere('pegawai_id', $pegawaiId)->orWhereIn('anggota_jemaat_id', AnggotaJemaat::where('pegawai_id', $pegawaiId)->select('id'));
            }
            if ($anggotaId) {
                $q->orWhere('anggota_jemaat_id', $anggotaId);
            }
        });
    }

    /**
     * Cegah jabatan ganda dalam satu lingkup. Mengembalikan [kolom => pesan] bila bentrok.
     *  1. Satu jabatan hanya satu baris aktif per badan (kecuali JABATAN_JAMAK); kantor perwakilan per wilayah.
     *  2. Satu orang satu jabatan; anggota majelis/bendahara hanya boleh merangkap satu bidang/sub bidang.
     */
    public static function bentrok(array $d, ?int $kecuali = null): array
    {
        if (! ($d['aktif'] ?? true)) {
            return [];
        }
        $selingkup = fn () => self::with(['pegawai', 'anggota'])->lingkup($d['lingkup'], $d['klasis_id'] ?? null, $d['jemaat_id'] ?? null)
            ->where('aktif', true)->when($kecuali, fn ($q) => $q->whereKeyNot($kecuali));

        if ($d['jabatan'] === 'Bendahara' && $d['badan'] === self::MAJELIS[$d['lingkup']]) {
            return ['jabatan' => 'Bendahara bukan unsur majelis. Catat hanya pada bagian Bendahara (PP No. 5) agar tidak ganda.'];
        }

        if (! in_array($d['jabatan'], self::JABATAN_JAMAK, true)) {
            $ada = $selingkup()->where('badan', $d['badan'])->where('jabatan', $d['jabatan'])
                ->when($d['badan'] === self::BADAN_KANTOR, fn ($q) => $q->where('bidang', $d['bidang'] ?? null))->first();
            if ($ada) {
                return ['jabatan' => 'Jabatan '.$d['jabatan'].' sudah ada ('.($ada->nama ?: 'nama belum dipilih').'). Ubah baris yang ada atau nonaktifkan dahulu.'];
            }
        }

        $pegawai = $d['pegawai_id'] ?? null;
        $anggota = $d['anggota_jemaat_id'] ?? null;
        if ($pegawai || $anggota) {
            $boleh = [self::MAJELIS[$d['lingkup']], self::BADAN_BENDAHARA];
            $lain = $selingkup()->whereIn('id', self::milikOrang($pegawai, $anggota)->select('id'))->get()
                ->first(fn ($s) => ! (($d['badan'] === self::BADAN_BIDANG && in_array($s->badan, $boleh, true))
                    || ($s->badan === self::BADAN_BIDANG && in_array($d['badan'], $boleh, true))));
            if ($lain) {
                return [$pegawai ? 'pegawai_id' : 'anggota_jemaat_id' => $lain->nama.' sudah tercatat sebagai '.$lain->sebutan().'. Satu orang tidak boleh memegang jabatan ganda; kosongkan atau nonaktifkan jabatan itu dahulu.'];
            }
        }

        return [];
    }

    /** "Ketua Majelis Pekerja Sinode", "Sub Bidang Multi Media", ... */
    public function sebutan(): string
    {
        return $this->badan === self::BADAN_BIDANG || $this->badan === self::BADAN_BENDAHARA
            ? $this->jabatan
            : $this->jabatan.' '.(self::BADAN[$this->lingkup][$this->badan] ?? $this->badan);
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
