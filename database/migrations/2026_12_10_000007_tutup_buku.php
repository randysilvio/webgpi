<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tutup buku (penguncian periode) untuk buku kas.
 * Setiap baris adalah satu tindakan (tutup / buka kembali); keadaan terkini sebuah buku
 * diambil dari baris terakhirnya, sehingga riwayat penutupan dan pembukaan tetap terekam.
 *
 * Kode buku: "induk:sinode", "induk:klasis:{id}", "jemaat:{id}".
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tutup_buku', function (Blueprint $table) {
            $table->id();
            $table->string('buku', 40)->index();
            $table->enum('aksi', ['tutup', 'buka']);
            $table->date('sampai_tanggal')->nullable(); // null = tidak ada periode yang terkunci
            $table->string('catatan', 255)->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tutup_buku');
    }
};
