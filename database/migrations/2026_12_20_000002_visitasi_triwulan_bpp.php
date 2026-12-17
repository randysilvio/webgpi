<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * - Laporan triwulan pelayanan: Majelis Jemaat -> MPK, MPK -> MPS (PP No. 1 Pasal 8 ayat 4; PP Klasis ayat 4).
 * - Visitasi: MPK ke jemaat (hasil tertulis ke MPS), MPS ke klasis/jemaat.
 * - Pemeriksaan BPP & tindak lanjut temuan (Peraturan Khusus No. 3).
 * Hanya menambah tabel baru; down() tidak menghapus data.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('laporan_triwulan')) {
            Schema::create('laporan_triwulan', function (Blueprint $table) {
                $table->id();
                $table->string('lingkup', 10); // jemaat | klasis
                $table->unsignedBigInteger('klasis_id')->nullable()->index();
                $table->unsignedBigInteger('jemaat_id')->nullable()->index();
                $table->unsignedSmallInteger('tahun');
                $table->unsignedTinyInteger('triwulan');
                $table->json('statistik')->nullable();
                $table->text('kegiatan')->nullable();
                $table->text('masalah')->nullable();
                $table->text('rencana')->nullable();
                $table->string('status', 15)->default('Draft');
                $table->timestamp('dikirim_pada')->nullable();
                $table->unsignedBigInteger('diperiksa_oleh')->nullable();
                $table->timestamp('diperiksa_pada')->nullable();
                $table->text('catatan_pemeriksa')->nullable();
                $table->timestamps();
                $table->index(['tahun', 'triwulan']);
            });
        }

        if (! Schema::hasTable('visitasi')) {
            Schema::create('visitasi', function (Blueprint $table) {
                $table->id();
                $table->string('pelaksana', 10); // klasis | sinode
                $table->unsignedBigInteger('klasis_id')->nullable()->index();
                $table->unsignedBigInteger('jemaat_id')->nullable()->index();
                $table->date('tanggal');
                $table->string('tim', 500)->nullable();
                $table->text('temuan')->nullable();
                $table->text('rekomendasi')->nullable();
                $table->text('tindak_lanjut')->nullable();
                $table->date('dilaporkan_pada')->nullable();
                $table->unsignedBigInteger('dibuat_oleh')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('pemeriksaan_bpp')) {
            Schema::create('pemeriksaan_bpp', function (Blueprint $table) {
                $table->id();
                $table->string('lingkup', 10); // sinode | klasis | jemaat
                $table->unsignedBigInteger('klasis_id')->nullable()->index();
                $table->unsignedBigInteger('jemaat_id')->nullable()->index();
                $table->string('alasan', 30);
                $table->date('diminta_pada');
                $table->string('nomor_surat_tugas', 100)->nullable();
                $table->date('periode_dari');
                $table->date('periode_sampai');
                $table->date('tanggal_periksa')->nullable();
                $table->string('pemeriksa', 500)->nullable();
                $table->decimal('saldo_buku', 18, 2)->nullable();
                $table->decimal('kas_fisik', 18, 2)->nullable();
                $table->text('kesimpulan')->nullable();
                $table->string('status', 15)->default('Diminta');
                $table->date('disampaikan_pada')->nullable();
                $table->unsignedBigInteger('dibuat_oleh')->nullable();
                $table->json('riwayat')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('temuan_bpp')) {
            Schema::create('temuan_bpp', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('pemeriksaan_id')->index();
                $table->text('uraian');
                $table->text('rekomendasi')->nullable();
                $table->decimal('nilai', 18, 2)->nullable();
                $table->string('status', 10)->default('Belum');
                $table->text('tanggapan')->nullable();
                $table->date('selesai_pada')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        // Sengaja kosong: arsip laporan dan pemeriksaan tidak boleh hilang saat rollback.
    }
};
