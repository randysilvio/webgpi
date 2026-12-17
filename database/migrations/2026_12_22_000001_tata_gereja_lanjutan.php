<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Penyelarasan lanjutan dengan Tata Gereja (aman untuk database live: hanya menambah kolom).
 *
 *  - risalah_sidang -> "Sidang & Keputusan": jenis sidang (Persidangan / Luar Biasa / Rapat Kerja),
 *    nomor keputusan, tempat, dan alur pengesahan berjenjang:
 *    hasil sidang/raker Jemaat disahkan MPK (PP 2 Pasal 7 ayat 14),
 *    hasil sidang/raker Klasis disahkan MPS (PP 2 Pasal 3 ayat 11–13; PP 3).
 *    Data lama tetap ada (status kosong = arsip sebelum aturan pengesahan).
 *  - anggota_jemaat: tanggal pernyataan tertulis & tanggal diumumkan dalam Ibadah Minggu
 *    bagi anggota yang keluar atas kemauan sendiri (PP 1 Pasal 2 ayat 2b, Pasal 3 ayat 5).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('risalah_sidang')) {
            Schema::table('risalah_sidang', function (Blueprint $table) {
                if (! Schema::hasColumn('risalah_sidang', 'jenis_sidang')) {
                    $table->string('jenis_sidang', 40)->nullable()->after('tingkat_sidang');
                }
                if (! Schema::hasColumn('risalah_sidang', 'nomor_keputusan')) {
                    $table->string('nomor_keputusan', 150)->nullable()->after('jenis_sidang');
                }
                if (! Schema::hasColumn('risalah_sidang', 'tempat_sidang')) {
                    $table->string('tempat_sidang', 150)->nullable()->after('nomor_keputusan');
                }
                if (! Schema::hasColumn('risalah_sidang', 'status_pengesahan')) {
                    $table->string('status_pengesahan', 20)->nullable()->index();
                }
                if (! Schema::hasColumn('risalah_sidang', 'diajukan_pada')) {
                    $table->dateTime('diajukan_pada')->nullable();
                }
                if (! Schema::hasColumn('risalah_sidang', 'diputuskan_oleh')) {
                    $table->unsignedBigInteger('diputuskan_oleh')->nullable();
                }
                if (! Schema::hasColumn('risalah_sidang', 'diputuskan_pada')) {
                    $table->dateTime('diputuskan_pada')->nullable();
                }
                if (! Schema::hasColumn('risalah_sidang', 'catatan_pengesahan')) {
                    $table->text('catatan_pengesahan')->nullable();
                }
            });
        }

        if (Schema::hasTable('anggota_jemaat')) {
            Schema::table('anggota_jemaat', function (Blueprint $table) {
                if (! Schema::hasColumn('anggota_jemaat', 'tanggal_pernyataan_keluar')) {
                    $table->date('tanggal_pernyataan_keluar')->nullable();
                }
                if (! Schema::hasColumn('anggota_jemaat', 'tanggal_diumumkan_keluar')) {
                    $table->date('tanggal_diumumkan_keluar')->nullable();
                }
            });
        }
    }

    /** Sengaja kosong: kolom berisi data jemaat tidak dihapus saat rollback. */
    public function down(): void
    {
    }
};
