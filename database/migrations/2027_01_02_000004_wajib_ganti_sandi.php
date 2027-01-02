<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Akun yang dibuat sekaligus memakai kata sandi awal; pemiliknya harus menggantinya saat pertama masuk. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'wajib_ganti_sandi')) {
            Schema::table('users', fn (Blueprint $t) => $t->boolean('wajib_ganti_sandi')->default(false));
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'wajib_ganti_sandi')) {
            Schema::table('users', fn (Blueprint $t) => $t->dropColumn('wajib_ganti_sandi'));
        }
    }
};
