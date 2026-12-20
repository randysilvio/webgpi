<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Struktur organisasi (MPS, MPK, Majelis Jemaat, badan-badan) — tabel baru, aman untuk live.
 * Orang diambil dari data pegawai/pendeta atau anggota jemaat; nama manual hanya cadangan.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('struktur_organisasi')) {
            return;
        }

        Schema::create('struktur_organisasi', function (Blueprint $table) {
            $table->id();
            $table->string('lingkup', 10)->default('sinode'); // sinode | klasis | jemaat
            $table->foreignId('klasis_id')->nullable()->constrained('klasis')->cascadeOnDelete();
            $table->foreignId('jemaat_id')->nullable()->constrained('jemaat')->cascadeOnDelete();
            $table->string('badan', 60);                         // MPS, MPK, Majelis Jemaat, Badan Pertimbangan, BPP
            $table->string('jabatan', 80);                       // Ketua, Wakil Ketua I, Sekretaris, Anggota, ...
            $table->string('bidang', 120)->nullable();           // mis. Bidang Pelayanan dan Pendidikan
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->foreignId('pegawai_id')->nullable()->constrained('pegawai')->nullOnDelete();
            $table->foreignId('anggota_jemaat_id')->nullable()->constrained('anggota_jemaat')->nullOnDelete();
            $table->string('nama_manual', 150)->nullable();
            $table->unsignedSmallInteger('periode_mulai')->nullable();
            $table->unsignedSmallInteger('periode_selesai')->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamps();

            $table->index(['lingkup', 'klasis_id', 'jemaat_id', 'aktif']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('struktur_organisasi');
    }
};
