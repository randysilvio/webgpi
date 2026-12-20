<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Proses nikah lama menyimpan status "Kawin", sedangkan formulir anggota memakai
 * "Menikah". Seragamkan agar formulir edit tidak kehilangan nilai status.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('anggota_jemaat')->where('status_pernikahan', 'Kawin')->update(['status_pernikahan' => 'Menikah']);
    }

    public function down(): void
    {
        // Tidak dikembalikan: "Menikah" adalah nilai baku formulir.
    }
};
