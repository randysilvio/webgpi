<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Catatan sakramen menjadi satu-satunya sumber data baptis, sidi, dan nikah.
 *
 * - Kolom `sumber`: "baru" (dilayani & dicatat lewat sistem) atau "historis"
 *   (data lama hasil pendataan awal; nomor akta, tempat, dan pendeta boleh kosong).
 * - Anggota yang sudah memiliki tanggal baptis/sidi tetapi belum punya catatan
 *   dibuatkan catatan historis, sehingga tidak ada lagi dua sumber data.
 * - Kolom lama `anggota_id` (duplikat dari `anggota_jemaat_id`) dihapus.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['sakramen_baptis', 'sakramen_sidi'] as $tabel) {
            if (Schema::hasColumn($tabel, 'anggota_id')) {
                if (DB::getDriverName() === 'mysql') {
                    $fk = DB::selectOne(
                        'SELECT CONSTRAINT_NAME AS nama FROM information_schema.KEY_COLUMN_USAGE
                         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? AND REFERENCED_TABLE_NAME IS NOT NULL',
                        [$tabel, 'anggota_id']
                    );
                    if ($fk) {
                        DB::statement("ALTER TABLE `{$tabel}` DROP FOREIGN KEY `{$fk->nama}`");
                    }
                }
                Schema::table($tabel, fn (Blueprint $table) => $table->dropColumn('anggota_id'));
            }
        }

        $kolom = [
            'sakramen_baptis' => ['no_akta_baptis', 'tempat_baptis', 'pendeta_pelayan', 'anggota_jemaat_id'],
            'sakramen_sidi'   => ['no_akta_sidi', 'tempat_sidi', 'pendeta_pelayan', 'anggota_jemaat_id'],
            'sakramen_nikah'  => ['no_akta_nikah', 'tempat_nikah', 'pendeta_pelayan', 'istri_id'],
        ];

        foreach ($kolom as $tabel => [$akta, $tempat, $pendeta, $setelah]) {
            if (DB::getDriverName() === 'mysql') {
                DB::statement("ALTER TABLE `{$tabel}` MODIFY `{$akta}` VARCHAR(255) NULL, MODIFY `{$tempat}` VARCHAR(255) NULL, MODIFY `{$pendeta}` VARCHAR(255) NULL");
            }
            if (! Schema::hasColumn($tabel, 'sumber')) {
                Schema::table($tabel, function (Blueprint $table) use ($setelah) {
                    $table->string('sumber', 10)->default('baru')->after($setelah)->index();
                });
            }
        }

        // Isi catatan historis dari data anggota yang sudah ada.
        $sekarang = now();
        DB::table('anggota_jemaat')
            ->whereNotNull('tanggal_baptis')
            ->whereNull('deleted_at')
            ->whereNotExists(fn ($q) => $q->select(DB::raw(1))->from('sakramen_baptis')->whereColumn('sakramen_baptis.anggota_jemaat_id', 'anggota_jemaat.id'))
            ->orderBy('id')
            ->chunk(500, function ($baris) use ($sekarang) {
                DB::table('sakramen_baptis')->insert($baris->map(fn ($a) => [
                    'anggota_jemaat_id' => $a->id,
                    'tanggal_baptis'    => $a->tanggal_baptis,
                    'tempat_baptis'     => $a->tempat_baptis ?: null,
                    'sumber'            => 'historis',
                    'created_at'        => $sekarang,
                    'updated_at'        => $sekarang,
                ])->all());
            });

        DB::table('anggota_jemaat')
            ->whereNotNull('tanggal_sidi')
            ->whereNull('deleted_at')
            ->whereNotExists(fn ($q) => $q->select(DB::raw(1))->from('sakramen_sidi')->whereColumn('sakramen_sidi.anggota_jemaat_id', 'anggota_jemaat.id'))
            ->orderBy('id')
            ->chunk(500, function ($baris) use ($sekarang) {
                DB::table('sakramen_sidi')->insert($baris->map(fn ($a) => [
                    'anggota_jemaat_id' => $a->id,
                    'tanggal_sidi'      => $a->tanggal_sidi,
                    'tempat_sidi'       => $a->tempat_sidi ?: null,
                    'sumber'            => 'historis',
                    'created_at'        => $sekarang,
                    'updated_at'        => $sekarang,
                ])->all());
            });
    }

    public function down(): void
    {
        DB::table('sakramen_baptis')->where('sumber', 'historis')->whereNull('no_akta_baptis')->delete();
        DB::table('sakramen_sidi')->where('sumber', 'historis')->whereNull('no_akta_sidi')->delete();

        foreach (['sakramen_baptis', 'sakramen_sidi', 'sakramen_nikah'] as $tabel) {
            if (Schema::hasColumn($tabel, 'sumber')) {
                Schema::table($tabel, fn (Blueprint $table) => $table->dropColumn('sumber'));
            }
        }
    }
};
