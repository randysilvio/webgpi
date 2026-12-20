<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Melengkapi peran yang dirujuk kode tetapi belum ada di database:
 *  - "Pegawai"      : dipakai saat mendaftarkan pegawai non-pendeta (sebelumnya membuat proses gagal).
 *  - "Admin Sinode" : sekretariat umum sinode, akses baca lintas wilayah.
 */
return new class extends Migration
{
    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Role::firstOrCreate(['name' => 'Pegawai', 'guard_name' => 'web']);

        $adminSinode = Role::firstOrCreate(['name' => 'Admin Sinode', 'guard_name' => 'web']);
        $izinBaca = collect(['view klasis', 'view jemaat', 'view anggota jemaat', 'view pendeta', 'export anggota jemaat', 'export jemaat'])
            ->map(fn ($nama) => Permission::firstOrCreate(['name' => $nama, 'guard_name' => 'web']));
        $adminSinode->givePermissionTo($izinBaca);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // Peran tidak dihapus agar akun yang sudah memakainya tidak kehilangan akses.
    }
};
