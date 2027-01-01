<?php

namespace Database\Seeders;

use App\Models\Jemaat;
use App\Models\Klasis;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Menghapus daftar klasis/jemaat awal yang keliru, sebelum daftar resmi diimpor lewat menu Impor Klasis dan Impor Jemaat.
 *
 *   php artisan db:seed --class=BersihkanWilayahSeeder
 *
 * Yang dihapus hanya yang berkode bawaan (K-001, J-2025-ABCD) atau tanpa kode DAN belum dipakai data apa pun
 * (anggota, akun, kas, dan lain-lain). Yang sudah dipakai dibiarkan dan disebutkan di akhir.
 * Klasis/jemaat dari berkas resmi (FFK, FFK-01) tidak tersentuh. Cadangkan database sebelum menjalankannya.
 */
class BersihkanWilayahSeeder extends Seeder
{
    /** Klasis baru, jemaatnya ditata kemudian. */
    private const DIPERTAHANKAN = ['Klasis Anim-Ha'];

    public function run(): void
    {
        DB::transaction(function () {
            // Jemaat lebih dulu, supaya klasis yang jemaatnya habis ikut bersih.
            $this->bersihkan(Jemaat::query(), 'jemaat', '^J-[0-9]{4}-[A-Z0-9]{4}$');
            $this->bersihkan(Klasis::whereNotIn('nama_klasis', self::DIPERTAHANKAN), 'klasis', '^K-[0-9]{3}$');
        });
    }

    private function bersihkan($query, string $tabel, string $polaKode): void
    {
        $pemakai = $this->kolomPemakai($tabel);
        $dihapus = 0;

        foreach ($query->where(fn ($q) => $q->whereNull("kode_$tabel")->orWhere("kode_$tabel", '')->orWhereRaw("kode_$tabel regexp ?", [$polaKode]))->get() as $r) {
            $dipakai = array_keys(array_filter($pemakai, fn ($k) => DB::table($k[0])->where($k[1], $r->id)->exists()));
            if ($dipakai) {
                $this->command?->warn($r->{"nama_$tabel"}." (id {$r->id}) sudah dipakai, tidak dihapus: ".implode(', ', $dipakai));
            } else {
                $r->delete();
                $dihapus++;
            }
        }
        $this->command?->info(ucfirst($tabel)." dihapus: $dihapus");
    }

    /** Semua kolom di database yang menunjuk ke tabel ini, dengan atau tanpa foreign key. */
    private function kolomPemakai(string $tabel): array
    {
        $kolom = DB::select(
            "select c.table_name t, c.column_name k from information_schema.columns c
             join information_schema.tables b on b.table_schema = c.table_schema and b.table_name = c.table_name and b.table_type = 'BASE TABLE'
             where c.table_schema = database() and c.column_name like ? and c.column_name not like '%anggota\\_jemaat\\_id'
             union select table_name, column_name from information_schema.key_column_usage
             where table_schema = database() and referenced_table_name = ?",
            ["%{$tabel}%id", $tabel]
        );

        return collect($kolom)->mapWithKeys(fn ($k) => ["{$k->t}.{$k->k}" => [$k->t, $k->k]])->all();
    }
}
