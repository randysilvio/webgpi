<?php

namespace Database\Seeders;

use App\Models\Jemaat;
use App\Models\Klasis;
use App\Models\Setting;
use App\Support\PetaWilayah;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Data publik GPI Papua: wilayah dan titik kantor klasis, titik dan alamat jemaat, alamat kantor sinode.
 * Jalankan setelah Impor Klasis dan Impor Jemaat (dicocokkan lewat kode, misalnya FFK dan FFK-01).
 *
 *   php artisan db:seed --class=DataPublikSeeder
 *
 * Hanya mengisi kolom yang masih kosong, sehingga aman diulang dan tidak menimpa isian petugas.
 * Pengecualian: alamat kantor sinode diperbaiki bila belum menyebut Jalan Imam Bonjol.
 */
class DataPublikSeeder extends Seeder
{
    private const ALAMAT_SINODE = 'Jl. Imam Bonjol, Wagom Utara, Distrik Fakfak, Kabupaten Fakfak, Papua Barat 98651';

    private const VISI_MISI = <<<'TEKS'
        Visi
        Menjadi sebuah institusi yang tersusun rapih, sebuah persekutuan yang utuh, yang setia beribadah, bersaksi dan melayani, serta kehadirannya senantiasa menjadi berkat.

        Misi
        1. Memperkuat kapasitas kelembagaan.
        2. Penguatan komitmen untuk melayani dalam semangat kebersamaan yang saling mendukung dan menguatkan.
        3. Mengangkat harkat dan martabat masyarakat di tanah Papua.
        4. Berupaya menjadikan tanah Papua zona damai dan rumah Tuhan bagi semua yang berdiam di dalamnya.
        5. Senantiasa menjadi berkat bagi manusia, alam lingkungannya dengan segala isinya, kapan dan di mana pun GPI Papua berada.
        TEKS;

    public function run(): void
    {
        $data = json_decode((string) file_get_contents(database_path('data/wilayah-pelayanan.json')), true, 512, JSON_THROW_ON_ERROR);

        DB::transaction(function () use ($data) {
            $this->klasis($data['klasis']);
            $this->jemaat($data['jemaat']);
            $this->pengaturan();
        });
    }

    private function klasis(array $data): void
    {
        $diisi = 0;
        foreach (Klasis::whereIn('kode_klasis', array_keys($data))->get() as $k) {
            $d = $data[$k->kode_klasis];
            $isi = $this->yangKosong($k, ['pusat_klasis' => $d['pusat'], 'kabupaten_kota' => $d['kabupaten']]);
            if (blank($k->latitude) && blank($k->longitude)) {
                $isi += ['latitude' => $d['lat'], 'longitude' => $d['lng']] + $this->perkiraan('klasis', true);
            }
            if (PetaWilayah::adaKolomArsiran() && blank($k->arsiran_peta)) {
                $isi['arsiran_peta'] = PetaWilayah::bersihkan(json_encode(['type' => 'MultiPolygon', 'coordinates' => $d['wilayah']]));
            }
            if ($isi) {
                $k->update($isi);
                $diisi++;
            }
        }
        $this->command?->info("Klasis dilengkapi: $diisi.");
    }

    private function jemaat(array $data): void
    {
        $diisi = 0;
        foreach (Jemaat::whereIn('kode_jemaat', array_keys($data))->get() as $j) {
            $d = $data[$j->kode_jemaat];
            $isi = $this->yangKosong($j, ['alamat_gereja' => $d['alamat']]);
            if (blank($j->koordinat_gps)) {
                $isi += ['koordinat_gps' => $d['lat'].', '.$d['lng']] + $this->perkiraan('jemaat', ! $d['tepat']);
            }
            if ($isi) {
                $j->update($isi);
                $diisi++;
            }
        }
        $this->command?->info("Jemaat dilengkapi: $diisi.");

        $tanpaTitik = Jemaat::where(fn ($q) => $q->whereNull('koordinat_gps')->orWhere('koordinat_gps', ''))->orderBy('kode_jemaat')->pluck('nama_jemaat', 'kode_jemaat');
        if ($tanpaTitik->isNotEmpty()) {
            $this->command?->warn('Belum bertitik di peta, tandai lewat menu Jemaat > Ubah: '.$tanpaTitik->take(20)->map(fn ($n, $k) => "$k $n")->implode(', ')
                .($tanpaTitik->count() > 20 ? ', dan '.($tanpaTitik->count() - 20).' lainnya' : '').'.');
        }
    }

    private function pengaturan(): void
    {
        $s = Setting::utama();
        $isi = $this->yangKosong($s, ['vision' => self::VISI_MISI]);
        if (! str_contains(mb_strtolower((string) $s->contact_address), 'imam bonjol')) {
            $isi['contact_address'] = self::ALAMAT_SINODE;
            if (filled($s->contact_address)) {
                $this->command?->warn('Alamat kantor sinode sebelumnya: '.preg_replace('/\s+/', ' ', $s->contact_address));
            }
        }
        if ($isi) {
            $s->update($isi);
            $this->command?->info('Pengaturan situs dilengkapi: '.implode(', ', array_keys($isi)).'.');
        }
    }

    private function yangKosong($model, array $nilai): array
    {
        return array_filter($nilai, fn ($v, $kolom) => blank($model->$kolom), ARRAY_FILTER_USE_BOTH);
    }

    private function perkiraan(string $tabel, bool $ya): array
    {
        return PetaWilayah::adaKolomPerkiraan($tabel) ? ['titik_perkiraan' => $ya] : [];
    }
}
