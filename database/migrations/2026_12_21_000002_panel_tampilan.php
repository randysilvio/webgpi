<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Panel Tampilan: isi kop surat resmi, tema musiman situs (Natal, Paskah, ...),
 * dan popup pengumuman bergilir. Hanya menambah kolom; aman untuk data live.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('settings')) {
            Schema::table('settings', function (Blueprint $table) {
                if (! Schema::hasColumn('settings', 'kop')) {
                    $table->text('kop')->nullable();
                }
                if (! Schema::hasColumn('settings', 'tampilan')) {
                    $table->text('tampilan')->nullable();
                }
            });
        }

        if (Schema::hasTable('popup_ads')) {
            Schema::table('popup_ads', function (Blueprint $table) {
                if (! Schema::hasColumn('popup_ads', 'tautan')) {
                    $table->string('tautan', 500)->nullable();
                }
                if (! Schema::hasColumn('popup_ads', 'tampil_di')) {
                    $table->string('tampil_di', 20)->default('semua'); // semua | publik | admin
                }
            });
        }
    }

    public function down(): void
    {
        // Sengaja tidak menghapus kolom: pengaturan yang sudah diisi tidak boleh hilang.
    }
};
