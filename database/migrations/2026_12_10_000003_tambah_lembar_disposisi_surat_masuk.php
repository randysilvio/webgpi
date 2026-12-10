<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lembar disposisi digital (tujuan, instruksi, oleh siapa, kapan) + sifat surat (Biasa/Penting/Segera/Rahasia).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('surat_masuk', function (Blueprint $table) {
            if (! Schema::hasColumn('surat_masuk', 'disposisi_kepada')) {
                $table->string('disposisi_kepada')->nullable()->after('status_disposisi');
                $table->text('disposisi_catatan')->nullable()->after('disposisi_kepada');
                $table->foreignId('disposisi_oleh')->nullable()->after('disposisi_catatan')->constrained('users')->nullOnDelete();
                $table->timestamp('disposisi_at')->nullable()->after('disposisi_oleh');
            }
            if (! Schema::hasColumn('surat_masuk', 'sifat_surat')) {
                $table->string('sifat_surat', 20)->default('Biasa')->after('perihal');
            }
        });

        Schema::table('surat_keluar', function (Blueprint $table) {
            if (! Schema::hasColumn('surat_keluar', 'sifat_surat')) {
                $table->string('sifat_surat', 20)->default('Biasa')->after('perihal');
            }
        });

        // Nomor surat keluar cukup unik per kantor (sinode/klasis/jemaat), bukan global:
        // dua jemaat boleh sama-sama memakai "001/SK/2026". Divalidasi di controller.
        $adaIndex = collect(\Illuminate\Support\Facades\DB::select("SHOW INDEX FROM surat_keluar WHERE Key_name = 'surat_keluar_no_surat_unique'"))->isNotEmpty();
        if ($adaIndex) {
            Schema::table('surat_keluar', fn (Blueprint $table) => $table->dropUnique('surat_keluar_no_surat_unique'));
        }
    }

    public function down(): void
    {
        Schema::table('surat_masuk', function (Blueprint $table) {
            $table->dropConstrainedForeignId('disposisi_oleh');
            $table->dropColumn(['disposisi_kepada', 'disposisi_catatan', 'disposisi_at', 'sifat_surat']);
        });
        Schema::table('surat_keluar', fn (Blueprint $table) => $table->dropColumn('sifat_surat'));
    }
};
