<?php

namespace Database\Seeders;

use App\Models\Pegawai;
use App\Models\StrukturOrganisasi;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Membetulkan pegawai yang diimpor sebelum tempat tugas dan tempat ibadah dipisah: jemaatnya dipindah
 * dari kolom tempat tugas ke kolom tempat beribadah. Cukup dijalankan sekali sesudah impor lama.
 *
 *   php artisan db:seed --class=PisahkanTempatIbadahSeeder
 *
 * Yang penempatannya berdasar tidak disentuh: ada jabatan, riwayat mutasi, akun login, atau tercatat di Struktur Organisasi jemaat itu.
 */
class PisahkanTempatIbadahSeeder extends Seeder
{
    public function run(): void
    {
        if (! Pegawai::adaKolomIbadah()) {
            $this->command?->error('Jalankan dulu: php artisan migrate');

            return;
        }

        $n = Pegawai::whereNotNull('jemaat_id')->whereNull('user_id')
            ->where(fn ($q) => $q->whereNull('jemaat_ibadah_id')->orWhereColumn('jemaat_ibadah_id', 'jemaat_id'))
            ->where(fn ($q) => $q->whereNull('jabatan_terakhir')->orWhere('jabatan_terakhir', ''))
            ->whereDoesntHave('mutasiHistory')
            ->when(StrukturOrganisasi::tersedia(), fn ($q) => $q->whereNotExists(fn ($s) => $s->from('struktur_organisasi')
                ->whereColumn('struktur_organisasi.pegawai_id', 'pegawai.id')->whereColumn('struktur_organisasi.jemaat_id', 'pegawai.jemaat_id')))
            ->toBase()->update(['jemaat_ibadah_id' => DB::raw('jemaat_id'), 'jemaat_id' => null]);

        $this->command?->info("Dipindah ke tempat beribadah: $n orang. Masih tercatat bertugas di jemaat: ".Pegawai::whereNotNull('jemaat_id')->count().'.');
    }
}
