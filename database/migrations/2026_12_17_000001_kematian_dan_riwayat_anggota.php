<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Aman untuk database live: hanya menambah kolom/tabel baru bila belum ada,
 * tidak mengubah atau menghapus data yang sudah ada.
 *
 *  - anggota_jemaat.tanggal_meninggal & tempat_pemakaman : catatan kematian warga.
 *  - riwayat_anggota : jejak siapa mengubah data anggota, kapan, dan apa yang berubah.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('anggota_jemaat')) {
            Schema::table('anggota_jemaat', function (Blueprint $table) {
                if (! Schema::hasColumn('anggota_jemaat', 'tanggal_meninggal')) {
                    $table->date('tanggal_meninggal')->nullable();
                }
                if (! Schema::hasColumn('anggota_jemaat', 'tempat_pemakaman')) {
                    $table->string('tempat_pemakaman', 150)->nullable();
                }
            });
        }

        if (! Schema::hasTable('riwayat_anggota')) {
            Schema::create('riwayat_anggota', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('anggota_jemaat_id')->index();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->string('aksi', 20);
                $table->json('perubahan')->nullable();
                $table->timestamp('created_at')->nullable()->index();
            });
        }
    }

    public function down(): void
    {
        // Kolom kematian berisi data warga: tidak dihapus. Tabel riwayat adalah tabel baru.
        Schema::dropIfExists('riwayat_anggota');
    }
};
