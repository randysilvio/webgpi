<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Log aktivitas: akun mana melakukan apa dan kapan. Hanya menambah tabel baru. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('log_aktivitas')) {
            Schema::create('log_aktivitas', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('user_id')->nullable()->index();
                $t->string('nama_akun', 150); // disalin supaya tetap terbaca setelah akunnya dihapus
                $t->unsignedBigInteger('penyamar_id')->nullable(); // Super Admin yang sedang memakai akun itu
                $t->string('aksi', 20);
                $t->string('bagian', 60)->nullable();
                $t->string('keterangan', 255)->nullable();
                $t->text('kolom')->nullable(); // nama kolom yang berubah, tanpa isinya
                $t->timestamp('created_at')->nullable()->index();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('log_aktivitas');
    }
};
