<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** SK mutasi bertanggal nanti (menunggu berlaku) serta akibatnya pada jabatan di bagan dan tempat beribadah. */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('mutasi_pendeta', 'menunggu')) {
            return;
        }
        Schema::table('mutasi_pendeta', function (Blueprint $t) {
            $t->boolean('menunggu')->default(false)->index();
            $t->boolean('akhiri_jabatan')->default(false);
            $t->boolean('jadikan_kmj')->default(false);
            $t->foreignId('jemaat_ibadah_id')->nullable()->constrained('jemaat')->nullOnDelete();
            $t->json('dampak')->nullable(); // yang berubah saat berlaku, untuk dikembalikan bila SK dibatalkan
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('mutasi_pendeta', 'menunggu')) {
            Schema::table('mutasi_pendeta', function (Blueprint $t) {
                $t->dropConstrainedForeignId('jemaat_ibadah_id');
                $t->dropColumn(['menunggu', 'akhiri_jabatan', 'jadikan_kmj', 'dampak']);
            });
        }
    }
};
