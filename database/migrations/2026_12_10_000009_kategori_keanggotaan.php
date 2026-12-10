<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kategori keanggotaan: membedakan anggota yang DIHITUNG dalam statistik resmi jemaat
 * (dasar kewajiban sentralisasi) dari yang tercatat dan dilayani tetapi tidak dihitung.
 *
 *  - Anggota          : anggota tetap jemaat (dihitung bila status Aktif).
 *  - Jemaat Tamu      : beribadah/dilayani di jemaat ini, keanggotaan resmi di gereja/jemaat lain.
 *  - Keluarga Pendeta : pendeta yang ditempatkan beserta keluarganya; terhubung ke data pendeta
 *                       (pegawai_id) dan ikut pindah saat pendeta dimutasi.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('anggota_jemaat', function (Blueprint $table) {
            $table->enum('kategori_keanggotaan', ['Anggota', 'Jemaat Tamu', 'Keluarga Pendeta'])->default('Anggota')->after('status_keanggotaan')->index();
            $table->foreignId('pegawai_id')->nullable()->after('kategori_keanggotaan')->constrained('pegawai')->nullOnDelete();
            $table->string('keterangan_kategori', 255)->nullable()->after('pegawai_id');
            $table->foreignId('kategori_diubah_oleh')->nullable()->after('keterangan_kategori')->constrained('users')->nullOnDelete();
            $table->timestamp('kategori_diubah_pada')->nullable()->after('kategori_diubah_oleh');
        });
    }

    public function down(): void
    {
        Schema::table('anggota_jemaat', function (Blueprint $table) {
            $table->dropConstrainedForeignId('kategori_diubah_oleh');
            $table->dropConstrainedForeignId('pegawai_id');
            $table->dropColumn(['kategori_keanggotaan', 'keterangan_kategori', 'kategori_diubah_pada']);
        });
    }
};
