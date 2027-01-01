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
            // Catatan modul yang menunjuk ke klasis, jemaat, atau akun contoh dihapus lebih dulu (kunci asing membatasi).
            $ada = fn (string $t) => DB::getSchemaBuilder()->hasTable($t);
            foreach (['risalah_sidang', 'transaksi_induk', 'anggaran_induk', 'aset_gereja', 'surat_masuk', 'surat_keluar', 'visitasi', 'pemeriksaan_bpp', 'laporan_triwulan', 'disiplin_gereja',
                'wadah_kategorial_kegiatan', 'wadah_kategorial_anggaran', 'wadah_kategorial_program_kerja', 'wadah_kategorial_pengurus'] as $t) {
                if ($ada($t)) {
                    DB::table($t)->where(fn ($q) => $q->whereIn('klasis_id', $klasis)->orWhereIn('jemaat_id', $jemaat))->delete();
                }
            }
            foreach (['buku_sidang', 'pengesahan_apb'] as $t) {
                if ($ada($t)) {
                    DB::table($t)->whereIn('klasis_id', $klasis)->delete();
                }
            }
            foreach (['transaksi_jemaat', 'apb_jemaat', 'pemilihan_majelis', 'jurnal_pelayanans', 'sektor_unit'] as $t) {
                if ($ada($t)) {
                    DB::table($t)->whereIn('jemaat_id', $jemaat)->delete();
                }
            }
            if ($ada('atestasi')) {
                DB::table('atestasi')->where(fn ($q) => $q->whereIn('jemaat_asal_id', $jemaat)->orWhereIn('jemaat_tujuan_id', $jemaat))->delete();
            }
            if ($ada('tutup_buku')) {
                DB::table('tutup_buku')->whereIn('buku', $klasis->map(fn ($i) => "induk:klasis:$i")->merge($jemaat->map(fn ($i) => "jemaat:$i")))->delete();
            }
            if ($ada('mutasi_pendeta')) {
                DB::table('mutasi_pendeta')->where('nomor_sk', 'like', 'CTH/%')->delete();
            }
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
        Storage::disk('public')->deleteDirectory(FakfakLengkapContohSeeder::FOLDER_FOTO);
        foreach (['statistik', 'wadah', 'wilayah', 'peta'] as $k) {
            Cache::forget('beranda.'.$k);
        }
        $this->command?->info('Data contoh dihapus.');
    }
}
