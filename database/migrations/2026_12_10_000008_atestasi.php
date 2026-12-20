<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Surat atestasi (pindah keanggotaan).
 *  - antar_jemaat : ke jemaat lain di GPI Papua. Anggota baru berpindah setelah jemaat tujuan menerima.
 *  - keluar_gpi   : ke gereja di luar GPI Papua. Status anggota langsung menjadi "Pindah".
 * Satu surat dapat memuat beberapa anggota (satu keluarga).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('atestasi', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_surat', 60)->unique();
            $table->enum('jenis', ['antar_jemaat', 'keluar_gpi']);
            $table->foreignId('jemaat_asal_id')->constrained('jemaat');
            $table->foreignId('jemaat_tujuan_id')->nullable()->constrained('jemaat');
            $table->string('gereja_tujuan', 200)->nullable();
            $table->string('alamat_tujuan', 255)->nullable();
            $table->date('tanggal_surat');
            $table->text('alasan')->nullable();
            $table->enum('status', ['diajukan', 'diterima', 'ditolak', 'dibatalkan', 'selesai'])->default('diajukan')->index();
            $table->foreignId('dibuat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('diproses_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('diproses_pada')->nullable();
            $table->text('catatan_proses')->nullable();
            $table->timestamps();
        });

        Schema::create('atestasi_anggota', function (Blueprint $table) {
            $table->id();
            $table->foreignId('atestasi_id')->constrained('atestasi')->cascadeOnDelete();
            $table->foreignId('anggota_jemaat_id')->constrained('anggota_jemaat')->cascadeOnDelete();
            $table->unique(['atestasi_id', 'anggota_jemaat_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('atestasi_anggota');
        Schema::dropIfExists('atestasi');
    }
};
