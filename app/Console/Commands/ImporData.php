<?php

namespace App\Console\Commands;

use App\Imports\AnggotaJemaatImport;
use App\Imports\JemaatImport;
use App\Imports\KlasisImport;
use App\Imports\PegawaiImport;
use App\Models\Jemaat;
use App\Support\Aktivitas;
use App\Support\CocokAnggota;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\Finder\Finder;

/**
 * Impor seluruh folder data bersih sekaligus, memakai aturan impor yang sama dengan halaman web:
 * 01 klasis, 02 jemaat (lalu data peta), 03 pegawai, kemudian satu berkas anggota per jemaat.
 * Aman diulang: orang yang sudah terdaftar dikenali dan hanya kolom kosongnya yang dilengkapi.
 */
class ImporData extends Command
{
    protected $signature = 'data:impor
        {folder? : Folder berisi berkas impor (bawaan: storage/app/impor)}
        {--lihat : Hanya tampilkan berkas yang akan diimpor}
        {--anggota : Hanya anggota jemaat; klasis, jemaat, dan pegawai dilewati}
        {--klasis= : Hanya anggota jemaat dari kode klasis ini, misalnya FFK}
        {--ya : Jalankan tanpa bertanya}';

    protected $description = 'Impor klasis, jemaat, pegawai, dan semua anggota jemaat dari satu folder';

    private array $catatan = [];

    public function handle(): int
    {
        $folder = $this->argument('folder') ?: storage_path('app/impor');
        if (! is_dir($folder)) {
            $this->error("Folder tidak ditemukan: $folder");

            return self::FAILURE;
        }

        [$dasar, $anggota] = $this->berkas($folder);
        $kode = strtoupper(trim((string) $this->option('klasis')));
        if ($kode !== '') {
            $anggota = array_filter($anggota, fn ($k) => str_starts_with($k, $kode.'-'), ARRAY_FILTER_USE_KEY);
        }
        if ($kode !== '' || $this->option('anggota')) {
            $dasar = [];
        }
        if (! $dasar && ! $anggota) {
            $this->error('Tidak ada berkas impor di folder itu. Nama berkas harus tetap seperti aslinya, misalnya "FFK-05 JEMAAT EDEN WERI.xlsx".');

            return self::FAILURE;
        }

        $db = DB::connection();
        $this->line('Database: '.$db->getDatabaseName().' di '.$db->getConfig('host').' ('.config('app.url').')');
        foreach ($dasar as $b) {
            $this->line('  '.basename($b));
        }
        $this->line('  '.count($anggota).' berkas anggota jemaat');
        $this->line('Sekarang tercatat: '.DB::table('klasis')->count().' klasis, '.DB::table('jemaat')->count().' jemaat, '.DB::table('pegawai')->count().' pegawai, '.DB::table('anggota_jemaat')->count().' anggota.');
        if ($this->option('lihat')) {
            return self::SUCCESS;
        }
        if (! $this->option('ya') && ! $this->confirm('Impor ke database ini?')) {
            $this->info('Dibatalkan. Tidak ada yang diubah.');

            return self::FAILURE;
        }

        @set_time_limit(0);
        foreach ($dasar as $nomor => $b) {
            try {
                $this->dasar($nomor, $b);
            } catch (\Throwable $e) {
                report($e);
                $this->error(basename($b).' gagal, impor dihentikan: '.mb_substr($e->getMessage(), 0, 300));

                return self::FAILURE;
            }
        }

        [$baru, $lama, $gagal] = $this->anggota($anggota);

        $this->newLine();
        $this->info("Selesai: $baru anggota baru, $lama sudah terdaftar. Sekarang tercatat ".DB::table('jemaat')->count().' jemaat, '.DB::table('pegawai')->count().' pegawai, '.DB::table('anggota_jemaat')->whereNull('deleted_at')->count().' anggota.');
        if ($this->catatan) {
            $tujuan = storage_path('app/catatan-impor-'.date('Ymd-His').'.txt');
            file_put_contents($tujuan, implode("\n", $this->catatan)."\n");
            $this->warn(count($this->catatan).' catatan untuk diperiksa: '.$tujuan);
        }
        if ($gagal) {
            $this->error("$gagal berkas anggota belum masuk (lihat baris bertanda GAGAL). Setelah diperbaiki, ulangi dengan --anggota; yang sudah masuk tidak digandakan.");

            return self::FAILURE;
        }
        $this->line('Berkas impor berisi data pribadi warga. Hapus dari server setelah datanya diperiksa.');

        return self::SUCCESS;
    }

    /** @return array{0: array<int, string>, 1: array<string, string>} berkas 01-03 menurut nomornya dan berkas anggota menurut kode jemaat */
    private function berkas(string $folder): array
    {
        $dasar = $anggota = [];
        foreach ((new Finder)->files()->in($folder)->exclude('JANGAN DIIMPOR (hanya bahan bacaan)')->name('*.xlsx')->notName('~*')->sortByName() as $f) {
            if (preg_match('/^0([123]) IMPOR /i', $f->getFilename(), $m)) {
                $dasar[(int) $m[1]] = $f->getRealPath();
            } elseif (preg_match('/^([A-Z]{3}-\d+) /', $f->getFilename(), $m)) {
                $anggota[$m[1]] = $f->getRealPath();
            }
        }
        ksort($dasar);
        ksort($anggota);

        return [$dasar, $anggota];
    }

    private function dasar(int $nomor, string $berkas): void
    {
        $impor = match ($nomor) {
            1 => new KlasisImport,
            2 => new JemaatImport,
            3 => new PegawaiImport,
        };
        Aktivitas::impor([1 => 'Klasis', 'Jemaat', 'Pegawai & Pendeta'][$nomor], null, $impor, fn () => DB::transaction(fn () => Excel::import($impor, $berkas)));
        $this->info(basename($berkas).": {$impor->baru} baru, {$impor->diperbarui} sudah ada.");
        $this->catat(basename($berkas), $impor->dilewati);

        if ($nomor === 2) {
            $this->callSilent('db:seed', ['--class' => 'DataPublikSeeder', '--force' => true]);
            $this->info('Wilayah klasis di peta dan alamat kantor sinode dilengkapi.');
        }
    }

    /** @return array{0: int, 1: int, 2: int} baru, sudah terdaftar, berkas gagal */
    private function anggota(array $berkas): array
    {
        $baru = $lama = $gagal = $ke = 0;
        $rata = fn (string $s) => preg_replace('/[^A-Z0-9]/', '', strtoupper($s));
        foreach ($berkas as $kode => $b) {
            $awal = sprintf('[%d/%d] %s', ++$ke, count($berkas), pathinfo($b, PATHINFO_FILENAME));
            $jemaat = Jemaat::where('kode_jemaat', $kode)->first();
            // Kode lama di web bisa menunjuk jemaat lain: namanya harus sama dengan nama berkas.
            $sebab = ! $jemaat ? "kode $kode belum ada di web"
                : ($rata($jemaat->nama_jemaat) !== $rata(substr(pathinfo($b, PATHINFO_FILENAME), strlen($kode))) ? "kode $kode di web bernama {$jemaat->nama_jemaat}" : null);
            if (! $sebab) {
                try {
                    $impor = new AnggotaJemaatImport($jemaat->id, true);
                    CocokAnggota::bergiliran($jemaat->id, fn () => Aktivitas::impor('Anggota Jemaat', $jemaat->nama_jemaat, $impor, fn () => Excel::import($impor, $b)), 300);
                    $baru += $impor->baru;
                    $lama += $impor->diperbarui;
                    $this->line("$awal: {$impor->baru} baru, {$impor->diperbarui} sudah ada".($impor->dilewati ? ', '.count($impor->dilewati).' catatan' : ''));
                    $this->catat(basename($b), $impor->dilewati);

                    continue;
                } catch (\Throwable $e) {
                    report($e);
                    $sebab = mb_substr($e->getMessage(), 0, 300);
                }
            }
            $gagal++;
            $this->error("$awal: GAGAL, $sebab");
            $this->catat(basename($b), ["GAGAL: $sebab"]);
        }

        return [$baru, $lama, $gagal];
    }

    private function catat(string $berkas, array $isi): void
    {
        foreach ($isi as $s) {
            $this->catatan[] = "$berkas: $s";
        }
    }
}
