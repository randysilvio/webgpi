<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/** Link rahasia pembaruan data untuk satu keluarga, dikirim lewat WhatsApp. */
class TautanKeluarga extends Model
{
    protected $table = 'tautan_keluarga';

    public const MASA_HARI = 30;

    protected $fillable = ['jemaat_id', 'anggota_jemaat_id', 'token', 'dibuat_oleh', 'kedaluwarsa_pada', 'dibuka_pada', 'dikirim_pada'];

    protected $casts = ['kedaluwarsa_pada' => 'datetime', 'dibuka_pada' => 'datetime', 'dikirim_pada' => 'datetime'];

    private static ?bool $tersedia = null;

    public function jemaat()
    {
        return $this->belongsTo(Jemaat::class);
    }

    public function anggota()
    {
        return $this->belongsTo(AnggotaJemaat::class, 'anggota_jemaat_id');
    }

    public function berlaku(): bool
    {
        return $this->kedaluwarsa_pada->isFuture() && $this->anggota !== null;
    }

    public function url(): string
    {
        return route('perbarui-data.show', $this->token);
    }

    /** Link yang masih berlaku untuk keluarga anggota ini, atau link baru. */
    public static function untuk(AnggotaJemaat $kepala, ?int $userId): self
    {
        $ada = static::where('anggota_jemaat_id', $kepala->id)->where('kedaluwarsa_pada', '>', now()->addDays(3))->latest('id')->first();

        return $ada ?? static::create([
            'jemaat_id' => $kepala->jemaat_id,
            'anggota_jemaat_id' => $kepala->id,
            'token' => Str::random(40),
            'dibuat_oleh' => $userId,
            'kedaluwarsa_pada' => now()->addDays(self::MASA_HARI),
        ]);
    }

    public static function tersedia(): bool
    {
        return static::$tersedia ??= Schema::hasTable('tautan_keluarga') && Schema::hasTable('usulan_perubahan');
    }

    public static function lupakan(): void
    {
        static::$tersedia = null;
    }
}
