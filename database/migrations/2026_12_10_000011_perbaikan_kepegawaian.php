<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Perbaikan modul kepegawaian:
 *  - keluarga_pegawai.hubungan: enum (Suami/Istri/Anak) tidak menerima "Lainnya" yang disediakan form.
 *  - mutasi_pendeta.status_aktif_sebelum: agar pembatalan mutasi (Emeritus/Keluar/dst.)
 *    dapat memulihkan status aktif pegawai.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE keluarga_pegawai MODIFY hubungan VARCHAR(20) NOT NULL");
        }

        if (! Schema::hasColumn('mutasi_pendeta', 'status_aktif_sebelum')) {
            Schema::table('mutasi_pendeta', function (Blueprint $table) {
                $table->string('status_aktif_sebelum', 50)->nullable()->after('keterangan');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('mutasi_pendeta', 'status_aktif_sebelum')) {
            Schema::table('mutasi_pendeta', function (Blueprint $table) {
                $table->dropColumn('status_aktif_sebelum');
            });
        }

        if (DB::getDriverName() === 'mysql') {
            DB::table('keluarga_pegawai')->whereNotIn('hubungan', ['Suami', 'Istri', 'Anak'])->update(['hubungan' => 'Anak']);
            DB::statement("ALTER TABLE keluarga_pegawai MODIFY hubungan ENUM('Suami','Istri','Anak') NOT NULL");
        }
    }
};
