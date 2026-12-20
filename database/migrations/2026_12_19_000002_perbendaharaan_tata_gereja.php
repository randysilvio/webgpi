<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Perbendaharaan menurut PP No. 5 Tata Gereja GPI Papua.
 * Hanya menambah kolom/tabel (aman untuk database live); tidak ada data yang diubah atau dihapus.
 *  - mata_anggaran.sifat        : 'silpa' (sisa lebih tahun lalu) / 'titipan' (urusan kas & perhitungan)
 *  - anggaran_induk.pro_memori  : pos dianggarkan "PM" (tanpa angka pasti)
 *  - transaksi_induk.*_asal_id  : penerimaan berasal dari jemaat / klasis mana (rincian penjelasan)
 *  - pengesahan_apb             : alur pengajuan & pengesahan APB (Pasal 2 ayat 5) dan perubahannya (Pasal 3 ayat 4–5)
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('mata_anggaran') && ! Schema::hasColumn('mata_anggaran', 'sifat')) {
            Schema::table('mata_anggaran', function (Blueprint $table) {
                $table->string('sifat', 20)->nullable()->after('kelompok');
            });
        }

        if (Schema::hasTable('anggaran_induk') && ! Schema::hasColumn('anggaran_induk', 'pro_memori')) {
            Schema::table('anggaran_induk', function (Blueprint $table) {
                $table->boolean('pro_memori')->default(false)->after('jumlah_realisasi');
            });
        }

        if (Schema::hasTable('transaksi_induk')) {
            Schema::table('transaksi_induk', function (Blueprint $table) {
                if (! Schema::hasColumn('transaksi_induk', 'jemaat_asal_id')) {
                    $table->unsignedBigInteger('jemaat_asal_id')->nullable()->index()->after('jemaat_id');
                }
                if (! Schema::hasColumn('transaksi_induk', 'klasis_asal_id')) {
                    $table->unsignedBigInteger('klasis_asal_id')->nullable()->index()->after('jemaat_id');
                }
            });
        }

        if (! Schema::hasTable('pengesahan_apb')) {
            Schema::create('pengesahan_apb', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('klasis_id')->nullable()->index(); // null = APB Sinode
                $table->unsignedSmallInteger('tahun')->index();
                $table->string('status', 20)->default('Draft');
                $table->unsignedBigInteger('diajukan_oleh')->nullable();
                $table->timestamp('diajukan_pada')->nullable();
                $table->unsignedBigInteger('diputuskan_oleh')->nullable();
                $table->timestamp('diputuskan_pada')->nullable();
                $table->string('dasar', 255)->nullable();   // mis. Keputusan Rakersis / Raker MPS
                $table->text('catatan')->nullable();        // catatan pengembalian / alasan perubahan terakhir
                $table->json('riwayat')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        // Sengaja kosong: tidak menghapus data pengguna.
    }
};
