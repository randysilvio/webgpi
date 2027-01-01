<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Penanda bahwa titik di peta baru perkiraan (kampung/kota), belum dipastikan petugas. */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['klasis' => 'longitude', 'jemaat' => 'koordinat_gps'] as $tabel => $setelah) {
            if (! Schema::hasColumn($tabel, 'titik_perkiraan')) {
                Schema::table($tabel, fn (Blueprint $t) => $t->boolean('titik_perkiraan')->default(false)->after($setelah));
                $this->tandaiYangTerlanjur($tabel);
            }
        }
    }

    /** Titik perkiraan dari berkas data publik yang masuk sebelum kolom ini ada ditandai sekarang. */
    private function tandaiYangTerlanjur(string $tabel): void
    {
        $data = json_decode((string) @file_get_contents(database_path('data/wilayah-pelayanan.json')), true)[$tabel] ?? [];
        foreach ($data as $kode => $d) {
            if ($d['tepat'] ?? false) {
                continue;
            }
            $titik = $tabel === 'jemaat'
                ? ['koordinat_gps' => $d['lat'].', '.$d['lng']]
                : ['latitude' => (string) $d['lat'], 'longitude' => (string) $d['lng']];
            DB::table($tabel)->where("kode_$tabel", $kode)->where($titik)->update(['titik_perkiraan' => true]);
        }
    }

    public function down(): void
    {
        foreach (['klasis', 'jemaat'] as $tabel) {
            if (Schema::hasColumn($tabel, 'titik_perkiraan')) {
                Schema::table($tabel, fn (Blueprint $t) => $t->dropColumn('titik_perkiraan'));
            }
        }
    }
};
