<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * APB Jemaat (PP No. 5 Tata Gereja GPI Papua, Pasal 2–4; Tata Gereja Pasal 21):
 * rancangan disusun Majelis Jemaat, ditetapkan Rapat Kerja Jemaat, disahkan MPK.
 * Hanya menambah tabel baru — aman untuk database live.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('apb_jemaat')) {
            Schema::create('apb_jemaat', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('jemaat_id')->index();
                $table->unsignedSmallInteger('tahun');
                $table->string('status', 20)->default('Rancangan');
                $table->string('raker_nomor', 150)->nullable();
                $table->date('raker_tanggal')->nullable();
                $table->unsignedBigInteger('diajukan_oleh')->nullable();
                $table->timestamp('diajukan_pada')->nullable();
                $table->unsignedBigInteger('diputuskan_oleh')->nullable();
                $table->timestamp('diputuskan_pada')->nullable();
                $table->text('catatan')->nullable();
                $table->longText('riwayat')->nullable();
                $table->timestamps();
                $table->unique(['jemaat_id', 'tahun']);
            });
        }

        if (! Schema::hasTable('apb_jemaat_pos')) {
            Schema::create('apb_jemaat_pos', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('apb_jemaat_id')->index();
                $table->string('jenis', 12);
                $table->string('kode', 30);
                $table->string('uraian', 255);
                $table->decimal('jumlah', 15, 2)->default(0);
                $table->string('keterangan', 500)->nullable();
                $table->unsignedInteger('urutan')->default(0);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        // Sengaja kosong: tidak menghapus data anggaran jemaat.
    }
};
