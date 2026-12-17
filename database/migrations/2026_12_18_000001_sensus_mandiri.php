<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sensus & pembaruan data mandiri:
 * - anggota_jemaat.terakhir_diverifikasi : kapan data warga terakhir dipastikan benar.
 * - tautan_keluarga   : link rahasia per keluarga yang dikirim lewat WhatsApp.
 * - usulan_perubahan  : perubahan dari warga (atau hasil pindai) yang menunggu verifikasi kantor jemaat.
 * Aman untuk database live: hanya menambah, dengan pengecekan.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('anggota_jemaat') && ! Schema::hasColumn('anggota_jemaat', 'terakhir_diverifikasi')) {
            Schema::table('anggota_jemaat', function (Blueprint $table) {
                $table->date('terakhir_diverifikasi')->nullable();
            });
        }

        if (! Schema::hasTable('tautan_keluarga')) {
            Schema::create('tautan_keluarga', function (Blueprint $table) {
                $table->id();
                $table->foreignId('jemaat_id')->constrained('jemaat')->cascadeOnDelete();
                $table->foreignId('anggota_jemaat_id')->nullable()->constrained('anggota_jemaat')->nullOnDelete();
                $table->string('token', 64)->unique();
                $table->foreignId('dibuat_oleh')->nullable()->constrained('users')->nullOnDelete();
                $table->dateTime('kedaluwarsa_pada');
                $table->dateTime('dibuka_pada')->nullable();
                $table->dateTime('dikirim_pada')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('usulan_perubahan')) {
            Schema::create('usulan_perubahan', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tautan_keluarga_id')->nullable()->constrained('tautan_keluarga')->nullOnDelete();
                $table->foreignId('jemaat_id')->constrained('jemaat')->cascadeOnDelete();
                $table->foreignId('anggota_jemaat_id')->nullable()->constrained('anggota_jemaat')->cascadeOnDelete();
                $table->foreignId('kepala_id')->nullable()->constrained('anggota_jemaat')->nullOnDelete();
                $table->json('data');
                $table->string('laporan', 20)->nullable();
                $table->text('catatan')->nullable();
                $table->string('status', 15)->default('menunggu');
                $table->foreignId('diproses_oleh')->nullable()->constrained('users')->nullOnDelete();
                $table->dateTime('diproses_pada')->nullable();
                $table->timestamps();
                $table->index(['jemaat_id', 'status']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('usulan_perubahan');
        Schema::dropIfExists('tautan_keluarga');
    }
};
