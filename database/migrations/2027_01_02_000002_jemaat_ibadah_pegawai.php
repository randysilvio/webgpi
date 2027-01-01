<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Jemaat tempat pendeta/pegawai beribadah, terpisah dari jemaat tempat tugasnya (jemaat_id). */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('pegawai', 'jemaat_ibadah_id')) {
            Schema::table('pegawai', fn (Blueprint $t) => $t->foreignId('jemaat_ibadah_id')->nullable()->after('jemaat_id')->constrained('jemaat')->nullOnDelete());
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('pegawai', 'jemaat_ibadah_id')) {
            Schema::table('pegawai', fn (Blueprint $t) => $t->dropConstrainedForeignId('jemaat_ibadah_id'));
        }
    }
};
