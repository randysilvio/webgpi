<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Tata Gereja PP No. 1 Pasal 2: anggota yang pindah ke gereja/agama lain dicatat "Keluar",
 * berbeda dari "Pindah" (pindah wilayah, masih anggota GPI Papua).
 *
 * Aman untuk database live: hanya MENAMBAH satu nilai enum; data lama tidak diubah.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE anggota_jemaat MODIFY status_keanggotaan ENUM('Aktif','Tidak Aktif','Pindah','Keluar','Meninggal') NOT NULL DEFAULT 'Aktif'");
        }
    }

    public function down(): void
    {
        // Dibiarkan: menghapus nilai enum akan merusak data anggota berstatus "Keluar".
    }
};
