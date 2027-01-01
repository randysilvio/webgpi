<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

/**
 * Sektor & unit pelayanan jemaat (Peraturan Pokok No. 1 Pasal 22–23).
 * Sektor paling banyak 50 KK (± 3 unit), unit ± 25 KK; dipimpin koordinator.
 * Anggota tetap menyimpan nama sektor/unit sebagai teks (sektor_pelayanan, unit_pelayanan),
 * sehingga data lama tidak berubah; tabel ini menjadi daftar baku per jemaat.
 */
class SektorUnit extends Model
{
    protected $table = 'sektor_unit';

    protected $fillable = ['jemaat_id', 'jenis', 'induk_id', 'nama', 'koordinator_id', 'rapat_terakhir', 'keterangan'];

    protected $casts = ['rapat_terakhir' => 'date'];

    public const MAKS_KK_SEKTOR = 50;

    public const MAKS_KK_UNIT = 25;

    protected static ?bool $ada = null;

    public static function tersedia(): bool
    {
        return static::$ada ??= Schema::hasTable('sektor_unit');
    }

    public static function lupakan(): void
    {
        static::$ada = null;
    }

    public function jemaat()
    {
        return $this->belongsTo(Jemaat::class, 'jemaat_id');
    }

    public function induk()
    {
        return $this->belongsTo(self::class, 'induk_id');
    }

    public function unit()
    {
        return $this->hasMany(self::class, 'induk_id')->orderBy('nama');
    }

    public function koordinator()
    {
        return $this->belongsTo(AnggotaJemaat::class, 'koordinator_id');
    }

    /** Daftar nama sektor & unit baku sebuah jemaat untuk isian (datalist). */
    public static function pilihan(?int $jemaatId): array
    {
        if (! $jemaatId || ! static::tersedia()) {
            return ['sektor' => [], 'unit' => []];
        }
        $semua = static::where('jemaat_id', $jemaatId)->orderBy('nama')->get(['jenis', 'nama']);

        return [
            'sektor' => $semua->where('jenis', 'sektor')->pluck('nama')->values()->all(),
            'unit' => $semua->where('jenis', 'unit')->pluck('nama')->unique()->values()->all(),
        ];
    }

    /**
     * Sektor beserta unitnya untuk pilihan berjenjang: daftar baku, ditambah nama yang sudah dipakai di data anggota.
     * Hasil: [ ['nama' => 'Sektor 1', 'unit' => ['Unit 1', 'Unit 2']], ... ]
     */
    public static function peta(?int $jemaatId): array
    {
        if (! $jemaatId) {
            return [];
        }
        $peta = [];
        if (static::tersedia()) {
            $semua = static::where('jemaat_id', $jemaatId)->get(['id', 'jenis', 'nama', 'induk_id']);
            foreach ($semua->where('jenis', 'sektor') as $s) {
                $peta[$s->nama] = $semua->where('jenis', 'unit')->where('induk_id', $s->id)->pluck('nama')->all();
            }
        }
        $terpakai = AnggotaJemaat::where('jemaat_id', $jemaatId)->where('sektor_pelayanan', '<>', '')
            ->distinct()->get(['sektor_pelayanan', 'unit_pelayanan']);
        foreach ($terpakai as $t) {
            $peta[$t->sektor_pelayanan] ??= [];
            if ($t->unit_pelayanan) {
                $peta[$t->sektor_pelayanan][] = $t->unit_pelayanan;
            }
        }
        ksort($peta, SORT_NATURAL);

        return collect($peta)->map(fn ($unit, $nama) => [
            'nama' => (string) $nama, 'unit' => collect($unit)->unique()->sort(SORT_NATURAL)->values()->all(),
        ])->values()->all();
    }

    /** Perbarui angka jumlah sektor/unit di data jemaat. */
    public static function segarkanJemaat(int $jemaatId): void
    {
        Jemaat::whereKey($jemaatId)->update([
            'jumlah_sektor' => static::where('jemaat_id', $jemaatId)->where('jenis', 'sektor')->count(),
            'jumlah_unit' => static::where('jemaat_id', $jemaatId)->where('jenis', 'unit')->count(),
        ]);
    }
}
