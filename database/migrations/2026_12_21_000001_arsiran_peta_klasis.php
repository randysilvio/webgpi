<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Wilayah pelayanan klasis yang diarsir di peta (GeoJSON: kabupaten yang dipilih
 * dan/atau bidang yang digambar sendiri). Hanya menambah kolom; aman untuk data live.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('klasis') && ! Schema::hasColumn('klasis', 'arsiran_peta')) {
            Schema::table('klasis', function (Blueprint $table) {
                $table->longText('arsiran_peta')->nullable()->after('warna_peta');
            });
        }
    }

    public function down(): void
    {
        // Sengaja tidak menghapus kolom: arsiran yang sudah digambar pengguna tidak boleh hilang.
    }
};
