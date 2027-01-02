<?php

namespace App\Console\Commands;

use App\Models\Jemaat;
use App\Models\Klasis;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Spatie\Permission\Models\Role;

/**
 * Akun kantor sekaligus: sinode dan bidang, satu Admin Klasis per klasis, satu Admin Jemaat per jemaat.
 * Yang sudah punya akun dilewati. Kata sandi awal acak ditulis ke satu berkas Excel dan wajib diganti saat pertama masuk.
 * Akun pendeta dan pengurus wadah tidak dibuat di sini: orang dan tempat tugasnya harus ditetapkan dulu.
 */
class BuatAkun extends Command
{
    protected $signature = 'akun:buat
        {folder? : Folder tempat menyimpan daftar kata sandi awal (di luar folder web)}
        {--lihat : Hanya tampilkan akun yang akan dibuat}
        {--klasis= : Hanya klasis ini beserta jemaatnya, misalnya FFK}
        {--ya : Jalankan tanpa bertanya}';

    protected $description = 'Buat akun sinode, bidang, klasis, dan jemaat yang belum ada';

    public const DOMAIN = '@gpipapua.org';

    private const SINODE = [
        'sinode' => 'Admin Sinode', 'bidang1' => 'Admin Bidang 1', 'bidang2' => 'Admin Bidang 2',
        'bidang3' => 'Admin Bidang 3', 'bidang4' => 'Admin Bidang 4',
    ];

    public function handle(): int
    {
        if (! Schema::hasColumn('users', 'wajib_ganti_sandi')) {
            $this->error('Jalankan php artisan migrate terlebih dahulu.');

            return self::FAILURE;
        }
        $kode = strtoupper(trim((string) $this->option('klasis')));
        $klasis = Klasis::with(['jemaat' => fn ($q) => $q->orderBy('kode_jemaat')])->when($kode !== '', fn ($q) => $q->where('kode_klasis', $kode))->orderBy('nama_klasis')->get();
        if ($klasis->isEmpty()) {
            $this->error($kode !== '' ? "Klasis $kode tidak ditemukan." : 'Belum ada klasis. Impor klasis dan jemaat terlebih dahulu.');

            return self::FAILURE;
        }

        [$baru, $sambung, $catatan] = $this->susun($klasis, $kode === '');

        $db = DB::connection();
        $this->line('Database: '.$db->getDatabaseName().' di '.$db->getConfig('host').' ('.config('app.url').')');
        $this->table(['Akun baru', 'Jumlah'], $baru->countBy('peran')->map(fn ($n, $p) => [$p, $n])->values()->all());
        foreach ($sambung as [$user, $jemaat]) {
            $this->line("Dihubungkan kembali: {$user->email} ke {$jemaat->nama_jemaat} ({$jemaat->kode_jemaat})");
        }
        foreach ($catatan as $c) {
            $this->warn($c);
        }
        if ($this->option('lihat')) {
            return self::SUCCESS;
        }
        if ($baru->isEmpty() && ! $sambung) {
            $this->info('Semua sudah punya akun. Tidak ada yang diubah.');

            return self::SUCCESS;
        }

        $folder = (string) $this->argument('folder');
        if ($folder === '' || ! (is_dir($folder) || @mkdir($folder, 0700, true)) || ! is_writable($folder)) {
            $this->error('Sebutkan folder penyimpanan di luar folder web, misalnya: php artisan akun:buat ~/akun-gpi');

            return self::FAILURE;
        }
        if (str_starts_with(str_replace('\\', '/', (string) realpath($folder)).'/', str_replace('\\', '/', (string) realpath(base_path())).'/')) {
            $this->error('Folder itu berada di dalam folder web. Daftar kata sandi harus disimpan di luarnya, misalnya ~/akun-gpi.');

            return self::FAILURE;
        }
        if (! $this->option('ya') && ! $this->confirm('Buat akun ini?')) {
            $this->info('Dibatalkan. Tidak ada yang diubah.');

            return self::FAILURE;
        }

        $berkas = rtrim($folder, '/\\').DIRECTORY_SEPARATOR.'AKUN GPI PAPUA '.date('Y-m-d His').'.xlsx';
        // Satu transaksi: bila daftarnya gagal ditulis, akunnya batal dibuat karena kata sandinya tidak dapat dilihat lagi.
        DB::transaction(function () use (&$baru, $sambung, $berkas) {
            foreach ($sambung as [$user, $jemaat]) {
                $user->update(['jemaat_id' => $jemaat->id, 'klasis_id' => $jemaat->klasis_id]);
            }
            $baru = $baru->map(function (array $a) {
                $a['sandi'] = self::sandi();
                $user = new User(['name' => $a['nama'], 'email' => $a['email'], 'password' => $a['sandi'], 'klasis_id' => $a['klasis_id'], 'jemaat_id' => $a['jemaat_id']]);
                $user->forceFill(['wajib_ganti_sandi' => true])->save();
                $user->assignRole($a['peran']);

                return $a;
            });
            if ($baru->isNotEmpty()) {
                $this->tulis($baru, $berkas);
            }
        });

        \App\Support\Aktivitas::catat('tambah', 'Pengguna', $baru->count().' akun dibuat sekaligus');
        $this->info($baru->count().' akun dibuat'.($sambung ? ', '.count($sambung).' akun lama dihubungkan kembali' : '').'.');
        if ($baru->isNotEmpty()) {
            $this->line("Daftar kata sandi awal: $berkas");
            $this->warn('Unduh berkas itu sekarang, lalu hapus dari server. Kata sandinya tidak dapat ditampilkan lagi.');
        }

        return self::SUCCESS;
    }

    /** @return array{0: Collection, 1: array, 2: string[]} akun baru, akun lama yang dihubungkan kembali, catatan */
    private function susun(Collection $klasis, bool $denganSinode): array
    {
        $baru = collect();
        $sambung = $catatan = [];
        $peranAda = Role::pluck('name')->all();
        $email = User::pluck('email')->map(fn ($e) => strtolower($e))->flip();
        $punya = fn (string $peran) => User::role($peran)->get();
        $tambah = function (string $lembar, string $nama, string $peran, string $awalan, ?int $klasisId = null, ?int $jemaatId = null) use (&$baru, &$catatan, $email) {
            $alamat = strtolower($awalan).self::DOMAIN;
            if ($email->has($alamat)) {
                $catatan[] = "$nama dilewati: $alamat sudah dipakai akun lain.";

                return;
            }
            $email[$alamat] = true;
            $baru->push(['lembar' => $lembar, 'nama' => $nama, 'peran' => $peran, 'email' => $alamat, 'klasis_id' => $klasisId, 'jemaat_id' => $jemaatId]);
        };

        if ($denganSinode) {
            foreach (self::SINODE as $awalan => $peran) {
                if (in_array($peran, $peranAda, true) && $punya($peran)->isEmpty()) {
                    $tambah('SINODE', $peran, $peran, $awalan);
                }
            }
        }

        $adminKlasis = $punya('Admin Klasis')->pluck('klasis_id')->filter()->flip();
        $adminJemaat = $punya('Admin Jemaat');
        $sudah = $adminJemaat->pluck('jemaat_id')->filter()->flip();
        // Akun jemaat yang terlepas saat data dikosongkan: dikenali dari nama yang sama persis dan hanya satu jemaat yang cocok.
        $rata = fn ($s) => preg_replace('/[^A-Z0-9]/', '', strtoupper((string) $s));
        $lepas = $adminJemaat->whereNull('jemaat_id')->whereNull('klasis_id');
        $namaJemaat = Jemaat::pluck('nama_jemaat')->map($rata)->countBy();
        $namaLepas = $lepas->countBy(fn ($u) => $rata($u->name));

        foreach ($klasis as $k) {
            if (! $k->kode_klasis) {
                $catatan[] = "{$k->nama_klasis} dilewati: kode klasisnya kosong.";
            } elseif (! $adminKlasis->has($k->id)) {
                $tambah($k->nama_klasis, $k->nama_klasis, 'Admin Klasis', 'klasis-'.$k->kode_klasis, $k->id);
            }
            foreach ($k->jemaat as $j) {
                if ($sudah->has($j->id)) {
                    continue;
                }
                $n = $rata($j->nama_jemaat);
                if (($namaLepas[$n] ?? 0) === 1 && $namaJemaat[$n] === 1) {
                    $sambung[] = [$lepas->first(fn ($u) => $rata($u->name) === $n), $j];
                } elseif (! $j->kode_jemaat) {
                    $catatan[] = "{$j->nama_jemaat} dilewati: kode jemaatnya kosong.";
                } else {
                    $tambah($k->nama_klasis, $j->nama_jemaat, 'Admin Jemaat', $j->kode_jemaat, $k->id, $j->id);
                }
            }
        }
        $tersambung = collect($sambung)->map(fn ($s) => $s[0]->id);
        foreach ($lepas->whereNotIn('id', $tersambung) as $u) {
            $catatan[] = "{$u->email} belum terhubung ke jemaat mana pun. Hubungkan atau hapus lewat menu Pengguna.";
        }

        return [$baru, $sambung, $catatan];
    }

    /** Mudah diketik dari kertas: tanpa huruf/angka yang mirip (l, 1, o, 0), misalnya "kabu-tire-4827". */
    private static function sandi(): string
    {
        $pilih = fn (string $s) => $s[random_int(0, strlen($s) - 1)];
        $suku = fn () => $pilih('bdghjkmnprstw').$pilih('aeiu');

        return $suku().$suku().'-'.$suku().$suku().'-'.$pilih('23456789').$pilih('23456789').$pilih('23456789').$pilih('23456789');
    }

    /** Satu lembar per klasis supaya dapat dicetak dan diserahkan ke klasis masing-masing. */
    private function tulis(Collection $akun, string $berkas): void
    {
        $buku = new Spreadsheet;
        $buku->removeSheetByIndex(0);
        foreach ($akun->groupBy('lembar') as $nama => $isi) {
            $l = $buku->createSheet();
            $l->setTitle(mb_substr(preg_replace('#[\[\]:*?/\\\\]#', ' ', $nama), 0, 31));
            $l->setCellValue('A1', 'AKUN SISTEM INFORMASI GPI PAPUA: '.$nama);
            $l->setCellValue('A2', 'Masuk di '.rtrim((string) config('app.url'), '/').'/login. Kata sandi awal wajib diganti saat pertama masuk. Jangan dibagikan di grup; serahkan langsung kepada petugasnya.');
            $l->fromArray(['No', 'Kantor', 'Peran', 'Email untuk masuk', 'Kata sandi awal'], null, 'A4');
            foreach ($isi->values() as $i => $a) {
                $b = $i + 5;
                $l->setCellValue("A$b", $i + 1);
                foreach (['B' => 'nama', 'C' => 'peran', 'D' => 'email', 'E' => 'sandi'] as $k => $v) {
                    $l->setCellValueExplicit("$k$b", $a[$v], DataType::TYPE_STRING);
                }
            }
            $akhir = $isi->count() + 4;
            foreach (['A' => 5, 'B' => 44, 'C' => 16, 'D' => 30, 'E' => 20] as $k => $lebar) {
                $l->getColumnDimension($k)->setWidth($lebar);
            }
            $l->mergeCells('A1:E1')->mergeCells('A2:E2');
            $l->getStyle('A1')->getFont()->setBold(true)->setSize(13);
            $l->getStyle('A2')->getAlignment()->setWrapText(true)->setVertical('top');
            $l->getRowDimension(2)->setRowHeight(32);
            $l->getStyle('A4:E4')->getFont()->setBold(true);
            $l->getStyle('A4:E4')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('E6EBF5');
            $l->getStyle("A4:E$akhir")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('C9D1DF');
            $l->getStyle("E5:E$akhir")->getFont()->setName('Consolas');
            $l->getStyle("A5:A$akhir")->getAlignment()->setHorizontal('center');
            $l->freezePane('A5');
            $l->getPageSetup()->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)->setPaperSize(PageSetup::PAPERSIZE_A4)->setFitToWidth(1)->setFitToHeight(0);
            $l->getPageSetup()->setRowsToRepeatAtTopByStartAndEnd(4, 4);
        }
        $buku->setActiveSheetIndex(0);
        (new Xlsx($buku))->save($berkas);
        @chmod($berkas, 0600);
    }
}
