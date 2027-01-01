<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Sebab status "Tidak Aktif" (Merantau / Beda agama) dan kota tempat tinggal perantau. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('anggota_jemaat', 'alasan_tidak_aktif')) {
            Schema::table('anggota_jemaat', function (Blueprint $t) {
                $t->string('alasan_tidak_aktif', 30)->nullable()->after('status_keanggotaan');
                $t->string('tempat_rantau', 100)->nullable()->after('alasan_tidak_aktif');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('anggota_jemaat', 'alasan_tidak_aktif')) {
            Schema::table('anggota_jemaat', fn (Blueprint $t) => $t->dropColumn(['alasan_tidak_aktif', 'tempat_rantau']));
        }
    }
};
