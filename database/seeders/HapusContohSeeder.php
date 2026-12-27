<?php

namespace Database\Seeders;

use App\Models\AnggotaJemaat;
use App\Models\Jemaat;
use App\Models\Klasis;
use App\Models\Pegawai;
use App\Models\Post;
use App\Models\StrukturOrganisasi;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Menghapus data dari DataContohSeeder dan TampilanContohSeeder berdasarkan penandanya.
 * Bila ada data asli yang terhubung ke data contoh, seluruh penghapusan dibatalkan.
 *   php artisan db:seed --class=HapusContohSeeder
 */
class HapusContohSeeder extends Seeder
{
    public function run(): void
    {
        $klasis = Klasis::where('kode_klasis', 'like', 'CTH-%')->pluck('id');
        $jemaat = Jemaat::where('kode_jemaat', 'like', 'CTH-%')->pluck('id');
        $asli = AnggotaJemaat::withTrashed()->whereIn('jemaat_id', $jemaat)->where(fn ($q) => $q->whereNull('nik')->orWhere('nik', 'not like', 'CTH%'))->count()
            + Jemaat::whereIn('klasis_id', $klasis)->whereNotIn('id', $jemaat)->count();
        if ($asli) {
            $this->command?->error("Dibatalkan: ada {$asli} data asli di dalam klasis atau jemaat contoh. Pindahkan dulu.");

            return;
        }

        $foto = Post::where('slug', 'like', TampilanContohSeeder::BERITA.'%')->where('image_path', 'like', 'posts/'.TampilanContohSeeder::BERITA.'%')->pluck('image_path');
        DB::transaction(function () use ($klasis, $jemaat) {
            Post::where('slug', 'like', TampilanContohSeeder::BERITA.'%')->delete();
            User::where('email', 'like', '%'.TampilanContohSeeder::DOMAIN)->get()->each(fn ($u) => $u->syncRoles([]) && $u->delete());
            StrukturOrganisasi::where('nama_manual', 'like', '% (Contoh)')->delete();
            $anggota = AnggotaJemaat::withTrashed()->where('nik', 'like', 'CTH%')->pluck('id');
            foreach (['sakramen_baptis', 'sakramen_sidi', 'riwayat_anggota'] as $t) {
                if (DB::getSchemaBuilder()->hasTable($t)) {
                    DB::table($t)->whereIn('anggota_jemaat_id', $anggota)->delete();
                }
            }
            AnggotaJemaat::withTrashed()->whereIn('id', $anggota)->forceDelete();
            Pegawai::withTrashed()->where('nipg', 'like', 'CTH-%')->forceDelete();
            Jemaat::whereIn('id', $jemaat)->delete();
            Klasis::whereIn('id', $klasis)->delete();
        });
        Storage::disk('public')->delete($foto->unique()->all());
        foreach (['statistik', 'wadah', 'wilayah', 'peta'] as $k) {
            Cache::forget('beranda.'.$k);
        }
        $this->command?->info('Data contoh dihapus.');
    }
}
