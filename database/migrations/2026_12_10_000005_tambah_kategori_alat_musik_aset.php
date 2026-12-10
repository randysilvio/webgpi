<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Form aset menyediakan kategori "Alat Musik", tetapi kolom enum belum memuatnya
 * sehingga penyimpanan gagal. Tambahkan nilainya ke enum.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('aset_gereja') && DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE aset_gereja MODIFY kategori ENUM('Tanah','Gedung','Kendaraan','Peralatan Elektronik','Meubelair','Alat Musik','Lainnya') NOT NULL");
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('aset_gereja') && DB::getDriverName() === 'mysql') {
            DB::table('aset_gereja')->where('kategori', 'Alat Musik')->update(['kategori' => 'Lainnya']);
            DB::statement("ALTER TABLE aset_gereja MODIFY kategori ENUM('Tanah','Gedung','Kendaraan','Peralatan Elektronik','Meubelair','Lainnya') NOT NULL");
        }
    }
};
