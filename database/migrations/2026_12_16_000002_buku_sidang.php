<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Buku hasil sidang/rapat kerja klasis (Rakersis): dokumen per bagian yang sudah disahkan
 * diunggah, lalu disusun menjadi satu buku cetak (F4) dengan daftar isi dan nomor halaman.
 *
 * Aman untuk database live: hanya membuat tabel baru bila belum ada; tabel lama tidak disentuh.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('buku_sidang')) {
            Schema::create('buku_sidang', function (Blueprint $table) {
                $table->id();
                $table->foreignId('klasis_id')->constrained('klasis')->cascadeOnDelete();
                $table->string('jenis', 50)->default('Rakersis');
                $table->string('ke', 20)->nullable();              // ke-IV
                $table->unsignedSmallInteger('tahun');             // tahun pelaksanaan
                $table->unsignedSmallInteger('tahun_program');     // tahun program & anggaran yang ditetapkan
                $table->string('tema')->nullable();
                $table->string('subtema')->nullable();
                $table->string('tempat')->nullable();
                $table->date('tanggal_mulai')->nullable();
                $table->date('tanggal_selesai')->nullable();
                $table->string('ditetapkan_di')->nullable();
                $table->string('nama_ketua')->nullable();
                $table->string('nipg_ketua', 30)->nullable();
                $table->string('nama_sekretaris')->nullable();
                $table->string('nipg_sekretaris', 30)->nullable();
                $table->string('status', 20)->default('draft');    // draft | final
                $table->string('file_buku')->nullable();           // hasil susun (privat)
                $table->unsignedInteger('jumlah_halaman_buku')->nullable();
                $table->timestamp('disusun_pada')->nullable();
                $table->foreignId('risalah_sidang_id')->nullable()->constrained('risalah_sidang')->nullOnDelete();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('buku_sidang_bagian')) {
            Schema::create('buku_sidang_bagian', function (Blueprint $table) {
                $table->id();
                $table->foreignId('buku_sidang_id')->constrained('buku_sidang')->cascadeOnDelete();
                $table->unsignedSmallInteger('urutan')->default(0);
                $table->string('judul');                          // tampil di daftar isi
                $table->string('kelompok', 10)->default('isi');   // sampul | depan | isi
                $table->boolean('sub')->default(false);           // menjorok di daftar isi (lampiran)
                $table->string('kode_template', 40)->nullable();  // templat Word yang tersedia
                $table->boolean('daftar_isi')->default(false);    // halaman daftar isi dibuat sistem
                $table->string('file_pdf')->nullable();
                $table->string('nama_file_asli')->nullable();
                $table->unsignedInteger('jumlah_halaman')->nullable();
                $table->string('catatan_ukuran')->nullable();     // peringatan ukuran kertas bukan F4
                $table->foreignId('diunggah_oleh')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('diunggah_pada')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('buku_sidang_bagian');
        Schema::dropIfExists('buku_sidang');
    }
};
