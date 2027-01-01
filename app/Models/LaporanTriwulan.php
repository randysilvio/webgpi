<?php

namespace App\Models;

use App\Support\Hitungan;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

/**
 * Laporan triwulan pelayanan (PP No. 1 Pasal 8 ayat 4: Majelis Jemaat -> MPK, termasuk statistik jemaat;
 * Majelis Pekerja Klasis -> MPS setiap triwulan). Statistik diisi otomatis dari basis data.
 */
class LaporanTriwulan extends Model
{
    protected $table = 'laporan_triwulan';

    protected $fillable = ['lingkup', 'klasis_id', 'jemaat_id', 'tahun', 'triwulan', 'statistik', 'kegiatan', 'masalah', 'rencana',
        'status', 'dikirim_pada', 'diperiksa_oleh', 'diperiksa_pada', 'catatan_pemeriksa'];

    protected $casts = ['statistik' => 'array', 'dikirim_pada' => 'datetime', 'diperiksa_pada' => 'datetime'];

    public const STATUS = [
        'Draft' => 'badge-netral',
        'Dikirim' => 'badge-peringatan',
        'Diterima' => 'badge-sukses',
        'Dikembalikan' => 'badge-bahaya',
    ];

    /**
     * Batas penyerahan: tanggal 10 bulan sesudah triwulan berakhir. Tata Gereja tidak menyebut tanggal;
     * diseragamkan dengan batas laporan keuangan bulanan (PP No. 5) agar satu kebiasaan administrasi.
     */
    public const BATAS_HARI = 10;

    public const LABEL_STATISTIK = [
        'jiwa' => 'Jumlah jiwa', 'kk' => 'Jumlah KK', 'laki' => 'Laki-laki', 'perempuan' => 'Perempuan', 'sidi' => 'Anggota sidi',
        'lahir' => 'Kelahiran', 'baptis' => 'Baptisan', 'sidi_baru' => 'Peneguhan sidi', 'nikah' => 'Pernikahan', 'meninggal' => 'Meninggal',
        'masuk' => 'Atestasi masuk', 'keluar' => 'Atestasi keluar', 'penatua' => 'Penatua aktif', 'diaken' => 'Diaken aktif',
        'sektor' => 'Sektor', 'unit' => 'Unit', 'jemaat' => 'Jemaat', 'visitasi' => 'Visitasi MPK pada triwulan ini',
    ];

    protected static ?bool $ada = null;

    public static function tersedia(): bool
    {
        return static::$ada ??= Schema::hasTable('laporan_triwulan');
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

    /** Laporan satu kantor. Jemaat dikenali dari jemaatnya saja, agar tidak dibuat ganda bila jemaat dipindah klasis. */
    public function scopeMilik($q, array $milik)
    {
        return $milik['lingkup'] === 'jemaat'
            ? $q->where('lingkup', 'jemaat')->where('jemaat_id', $milik['jemaat_id'])
            : $q->where('lingkup', 'klasis')->where('klasis_id', $milik['klasis_id']);
    }

    /** Laporan jemaat-jemaat yang sekarang berada di klasis ini. */
    public function scopeJemaatKlasis($q, $klasisId)
    {
        return $q->where('lingkup', 'jemaat')->whereIn('jemaat_id', Jemaat::where('klasis_id', $klasisId)->select('id'));
    }

    /** [awal, akhir] triwulan. */
    public static function rentang(int $tahun, int $tw): array
    {
        $awal = Carbon::create($tahun, ($tw - 1) * 3 + 1, 1)->startOfDay();

        return [$awal, $awal->copy()->addMonths(3)->subDay()];
    }

    public static function batas(int $tahun, int $tw): Carbon
    {
        return static::rentang($tahun, $tw)[1]->copy()->addDay()->day(self::BATAS_HARI);
    }

    /** Triwulan terakhir yang sudah berakhir (yang wajib dilaporkan sekarang). */
    public static function wajibSekarang(?Carbon $hariIni = null): array
    {
        $d = ($hariIni ?? now())->copy()->startOfMonth()->subMonths(3);

        return [(int) $d->year, (int) ceil($d->month / 3)];
    }

    /**
     * Draf laporan dengan statistik terisi; dibuat sendiri begitu triwulan berakhir (saat kantor membuka halamannya).
     * $milik = ['lingkup' => , 'klasis_id' => , 'jemaat_id' => ].
     */
    public static function siapkan(array $milik, int $tahun, int $tw): self
    {
        $kunci = 'laporan-triwulan:'.implode(':', [$milik['lingkup'], $milik['jemaat_id'] ?? $milik['klasis_id'], $tahun, $tw]);

        return \Illuminate\Support\Facades\Cache::lock($kunci, 10)->block(8, function () use ($milik, $tahun, $tw) {
            $l = static::milik($milik)->where('tahun', $tahun)->where('triwulan', $tw)->orderByDesc('dikirim_pada')->first()
                ?? new static($milik + ['tahun' => $tahun, 'triwulan' => $tw]);
            if (! $l->exists) {
                $l->status = 'Draft';
                $l->statistik = $l->hitungStatistik();
                $l->save();
            }

            return $l;
        });
    }

    public function getNamaPeriodeAttribute(): string
    {
        [$a, $b] = static::rentang($this->tahun, $this->triwulan);

        return 'Triwulan '.['I', 'II', 'III', 'IV'][$this->triwulan - 1].' '.$this->tahun.' ('.$a->translatedFormat('F').'–'.$b->translatedFormat('F').')';
    }

    public function getKelasAttribute(): string
    {
        return self::STATUS[$this->status] ?? 'badge-netral';
    }

    public function getTerkunciAttribute(): bool
    {
        return in_array($this->status, ['Dikirim', 'Diterima'], true);
    }

    /** Hitung ulang statistik dari data jemaat. */
    public function hitungStatistik(): array
    {
        [$dari, $sampai] = static::rentang($this->tahun, $this->triwulan);
        $jemaatIds = $this->lingkup === 'jemaat'
            ? [(int) $this->jemaat_id]
            : Jemaat::where('klasis_id', $this->klasis_id)->pluck('id')->map(fn ($i) => (int) $i)->all();

        $s = array_fill_keys(['jiwa', 'kk', 'laki', 'perempuan', 'sidi'], 0);
        $per = Hitungan::perJemaat($jemaatIds ?: [0]);
        foreach (Jemaat::whereIn('id', $jemaatIds ?: [0])->get() as $j) {
            $h = $per->get($j->id) ?? Hitungan::kosong();
            $resmi = Hitungan::resmi($j, $h); // angka manual bila data anggota belum diinput
            $s['jiwa'] += $resmi->jiwa;
            $s['kk'] += $resmi->kk;
            foreach (['laki', 'perempuan', 'sidi'] as $k) {
                $s[$k] += (int) $h->{$k};
            }
        }
        $m = array_fill_keys(['lahir', 'baptis', 'sidi_baru', 'nikah', 'meninggal', 'masuk', 'keluar'], 0);
        foreach (Hitungan::mutasiWarga($jemaatIds, $this->tahun, $dari, $sampai) as $r) {
            foreach (['lahir', 'baptis', 'nikah', 'meninggal', 'masuk', 'keluar'] as $k) {
                $m[$k] += (int) $r->{$k};
            }
            $m['sidi_baru'] += (int) $r->sidi;
        }
        $pejabat = PejabatGerejawi::where('status_aktif', 'Aktif')->whereHas('anggotaJemaat', fn ($q) => $q->whereIn('jemaat_id', $jemaatIds ?: [0]))
            ->selectRaw('jabatan, count(*) n')->groupBy('jabatan')->pluck('n', 'jabatan');
        $tambahan = ['penatua' => (int) ($pejabat['Penatua'] ?? 0), 'diaken' => (int) ($pejabat['Diaken'] ?? 0)];

        if (SektorUnit::tersedia()) {
            $su = SektorUnit::whereIn('jemaat_id', $jemaatIds ?: [0])->selectRaw('jenis, count(*) n')->groupBy('jenis')->pluck('n', 'jenis');
            $tambahan += ['sektor' => (int) ($su['sektor'] ?? 0), 'unit' => (int) ($su['unit'] ?? 0)];
        }
        if ($this->lingkup === 'klasis') {
            $tambahan['jemaat'] = count($jemaatIds);
            if (Schema::hasTable('visitasi')) {
                $tambahan['visitasi'] = Visitasi::where('pelaksana', 'klasis')->where('klasis_id', $this->klasis_id)
                    ->whereBetween('tanggal', [$dari->toDateString(), $sampai->toDateString()])->count();
            }
        }

        return $s + $m + $tambahan;
    }
}
