<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Foto warga (penatua/diaken/pengurus) untuk bagan struktur organisasi; disimpan sekali per orang. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('anggota_jemaat', 'foto_path')) {
            Schema::table('anggota_jemaat', fn (Blueprint $t) => $t->string('foto_path')->nullable());
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('anggota_jemaat', 'foto_path')) {
            Schema::table('anggota_jemaat', fn (Blueprint $t) => $t->dropColumn('foto_path'));
        }
    }
};
