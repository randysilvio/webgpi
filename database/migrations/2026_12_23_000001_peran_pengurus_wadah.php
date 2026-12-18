<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Peran pengurus wadah kategorial per jenjang (PP No. 6): sinode, klasis, jemaat.
 * Hanya menambah peran yang belum ada; akun dan peran lama tidak diubah.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('roles')) {
            return;
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        foreach (['Pengurus Wadah Sinode', 'Pengurus Wadah Klasis', 'Pengurus Wadah Jemaat'] as $nama) {
            Role::firstOrCreate(['name' => $nama, 'guard_name' => 'web']);
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // Peran tidak dihapus agar akun yang sudah memakainya tidak kehilangan akses.
    }
};
