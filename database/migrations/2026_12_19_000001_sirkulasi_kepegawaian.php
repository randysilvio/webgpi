<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sirkulasi kepegawaian (Peraturan Pokok No. 4 Pasal 10 Tata Gereja GPI Papua):
 *  - mutasi_pendeta: alasan mutasi khusus + tautan ke usulan;
 *  - usulan_mutasi : usulan Majelis Pekerja Klasis kepada Majelis Pekerja Sinode (PP No. 2: MPK mengusulkan,
 *                    PP No. 3: MPS mengatur dan menetapkan mutasi).
 * Hanya menambah; aman untuk database live (tidak mengubah atau menghapus data lama).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('mutasi_pendeta')) {
            Schema::table('mutasi_pendeta', function (Blueprint $table) {
                if (! Schema::hasColumn('mutasi_pendeta', 'alasan_khusus')) {
                    $table->string('alasan_khusus', 100)->nullable();
                }
                if (! Schema::hasColumn('mutasi_pendeta', 'usulan_mutasi_id')) {
                    $table->unsignedBigInteger('usulan_mutasi_id')->nullable()->index();
                }
            });
        }

        if (! Schema::hasTable('usulan_mutasi')) {
            Schema::create('usulan_mutasi', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('pegawai_id')->index();
                $table->string('jenis', 30);                      // Reguler | Khusus
                $table->string('alasan_khusus', 100)->nullable();
                $table->unsignedBigInteger('asal_klasis_id')->nullable();
                $table->unsignedBigInteger('asal_jemaat_id')->nullable();
                $table->unsignedBigInteger('tujuan_klasis_id')->nullable();
                $table->unsignedBigInteger('tujuan_jemaat_id')->nullable();
                $table->date('rencana_tmt')->nullable();
                $table->text('pertimbangan')->nullable();
                $table->string('status', 20)->default('Diusulkan'); // Diusulkan | Ditetapkan | Ditolak | Dibatalkan
                $table->unsignedBigInteger('diusulkan_oleh')->nullable();
                $table->unsignedBigInteger('klasis_pengusul_id')->nullable()->index();
                $table->unsignedBigInteger('diputuskan_oleh')->nullable();
                $table->timestamp('diputuskan_pada')->nullable();
                $table->text('catatan_keputusan')->nullable();
                $table->unsignedBigInteger('mutasi_id')->nullable();
                $table->timestamps();
                $table->index('status');
            });
        }
    }

    public function down(): void
    {
        // Sengaja tidak menghapus apa pun: tabel dan kolom ini bisa sudah berisi data usulan/SK.
    }
};
