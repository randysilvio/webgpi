<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Perbaikan Bidang 1:
 *  - sakramen_nikah.keadaan_sebelum: status pernikahan & susunan keluarga kedua mempelai
 *    sebelum pemberkatan, agar pembatalan akta (salah input) memulihkannya dengan tepat.
 *  - risalah_sidang.ringkasan_keputusan: opsional di formulir, tetapi wajib di database
 *    (menyimpan tanpa ringkasan gagal).
 *  - pejabat_gerejawi: jabatan "Pengajar" dan status "Non-Aktif" disediakan formulir,
 *    tetapi tidak diterima enum database.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('sakramen_nikah', 'keadaan_sebelum')) {
            Schema::table('sakramen_nikah', function (Blueprint $table) {
                $table->json('keadaan_sebelum')->nullable()->after('sumber');
            });
        }

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE risalah_sidang MODIFY ringkasan_keputusan TEXT NULL');
            DB::statement("ALTER TABLE pejabat_gerejawi MODIFY jabatan VARCHAR(30) NOT NULL");
            DB::statement("ALTER TABLE pejabat_gerejawi MODIFY status_aktif VARCHAR(30) NOT NULL DEFAULT 'Aktif'");
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('sakramen_nikah', 'keadaan_sebelum')) {
            Schema::table('sakramen_nikah', function (Blueprint $table) {
                $table->dropColumn('keadaan_sebelum');
            });
        }

        // Kolom dibiarkan longgar: mengembalikan enum dapat menolak data Pengajar/Non-Aktif yang sudah tersimpan.
    }
};
