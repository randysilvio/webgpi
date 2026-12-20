<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Sebelumnya realisasi pos anggaran wadah dihitung dua kali (controller + observer).
 * Hitung ulang realisasi dari transaksi yang benar-benar tercatat.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('wadah_kategorial_anggaran') || ! Schema::hasTable('wadah_kategorial_transaksi')) {
            return;
        }

        DB::statement('
            UPDATE wadah_kategorial_anggaran
            SET jumlah_realisasi = (
                SELECT COALESCE(SUM(t.jumlah), 0)
                FROM wadah_kategorial_transaksi t
                WHERE t.anggaran_id = wadah_kategorial_anggaran.id
            )
        ');
    }

    public function down(): void
    {
        // Tidak dapat dikembalikan (koreksi data).
    }
};
