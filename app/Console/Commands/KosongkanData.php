<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\Process\Process;

/**
 * Mulai dari awal sebelum impor data resmi: database dicadangkan, lalu data gereja dikosongkan.
 * Akun, peran, pengaturan, berita, jenis wadah, mata anggaran, dan log aktivitas tetap ada.
 */
class KosongkanData extends Command
{
    protected $signature = 'data:kosongkan
        {--lihat : Hanya tampilkan yang akan dihapus}
        {--mysqldump= : Lokasi program mysqldump bila tidak ditemukan}
        {--sudah-dicadangkan : Lewati pencadangan karena sudah dilakukan sendiri}';

    protected $description = 'Cadangkan database, lalu kosongkan data klasis, jemaat, anggota, pegawai, dan semua catatannya';

    private const DIKOSONGKAN = [
        'klasis', 'jemaat', 'anggota_jemaat', 'pegawai', 'pendeta',
        'keluarga_pegawai', 'riwayat_pendidikan_pegawai', 'riwayat_sk_pegawai', 'mutasi_pendeta', 'usulan_mutasi',
        'sektor_unit', 'riwayat_anggota', 'tautan_keluarga', 'usulan_perubahan', 'atestasi', 'atestasi_anggota',
        'sakramen_baptis', 'sakramen_sidi', 'sakramen_nikah', 'disiplin_gereja',
        'struktur_organisasi', 'pejabat_gerejawi', 'pemilihan_majelis', 'pemilihan_calon', 'pemilihan_pemilih',
        'anggaran_induk', 'transaksi_induk', 'apb_jemaat', 'apb_jemaat_pos', 'transaksi_jemaat', 'pengesahan_apb', 'tutup_buku',
        'pemeriksaan_bpp', 'temuan_bpp', 'aset_gereja', 'surat_masuk', 'surat_keluar', 'risalah_sidang', 'buku_sidang', 'buku_sidang_bagian',
        'jurnal_pelayanans', 'laporan_triwulan', 'visitasi', 'transaksi_materis',
        'wadah_kategorial_pengurus', 'wadah_kategorial_program_kerja', 'wadah_kategorial_anggaran', 'wadah_kategorial_kegiatan', 'wadah_kategorial_transaksi',
    ];

    /** Tabel yang tetap ada, tetapi kaitannya ke data yang dihapus dilepas. */
    private const DILEPAS = ['users' => ['klasis_id', 'jemaat_id', 'pegawai_id'], 'posts' => ['klasis_id', 'jemaat_id']];

    /** Klasis baru yang belum ada di berkas impor. */
    private const KLASIS_TETAP = ['Klasis Anim-Ha'];

    public function handle(): int
    {
        $tabel = array_values(array_filter(self::DIKOSONGKAN, fn ($t) => Schema::hasTable($t)));
        if ($asing = $this->tabelBelumDikenal()) {
            $this->error('Dibatalkan: tabel '.implode(', ', $asing).' terkait klasis/jemaat/pegawai tetapi belum diatur di perintah ini.');

            return self::FAILURE;
        }

        $db = DB::connection();
        $this->line('Database: '.$db->getDatabaseName().' di '.$db->getConfig('host').':'.$db->getConfig('port').' ('.config('app.url').')');
        $isi = array_filter(array_combine($tabel, array_map(fn ($t) => DB::table($t)->count(), $tabel)));
        $this->table(['Akan dikosongkan', 'Jumlah'], array_map(null, array_keys($isi), $isi));
        $akun = DB::table('users')->where(fn ($q) => $q->whereNotNull('klasis_id')->orWhereNotNull('jemaat_id')->orWhereNotNull('pegawai_id'))->pluck('email');
        $this->line('Tetap ada: akun, peran, pengaturan, berita, jenis wadah, mata anggaran, dan '.implode(', ', self::KLASIS_TETAP).'.');
        if ($akun->isNotEmpty()) {
            $this->warn('Akun yang harus dihubungkan lagi ke klasis/jemaat/pegawainya: '.$akun->implode(', '));
        }
        if ($this->option('lihat')) {
            return self::SUCCESS;
        }

        if ($this->ask('Ketik KOSONGKAN untuk melanjutkan') !== 'KOSONGKAN') {
            $this->info('Dibatalkan. Tidak ada yang diubah.');

            return self::FAILURE;
        }
        if (! $this->option('sudah-dicadangkan') && ! $this->cadangkan()) {
            return self::FAILURE;
        }

        Schema::withoutForeignKeyConstraints(fn () => DB::transaction(function () use ($tabel) {
            foreach ($tabel as $t) {
                DB::table($t)->when($t === 'klasis', fn ($q) => $q->whereNotIn('nama_klasis', self::KLASIS_TETAP))->delete();
            }
            DB::table('klasis')->update(['ketua_mpk_pendeta_id' => null]);
            foreach (self::DILEPAS as $t => $kolom) {
                $ada = array_filter($kolom, fn ($k) => Schema::hasColumn($t, $k));
                DB::table($t)->update(array_fill_keys($ada, null));
            }
        }));
        Artisan::call('cache:clear');
        \App\Support\Aktivitas::catat('hapus', 'Semua Data', 'Data klasis, jemaat, anggota, dan pegawai dikosongkan');
        $this->info('Selesai. Data sudah kosong; lanjutkan dengan impor klasis, jemaat, pegawai, lalu anggota.');

        return self::SUCCESS;
    }

    /** Tabel baru yang menunjuk ke data gereja harus diputuskan dulu: dikosongkan atau dilepas. */
    private function tabelBelumDikenal(): array
    {
        return DB::table('information_schema.columns')->where('table_schema', DB::connection()->getDatabaseName())
            ->whereIn('column_name', ['klasis_id', 'jemaat_id', 'pegawai_id', 'anggota_jemaat_id'])
            ->whereNotIn('table_name', array_merge(self::DIKOSONGKAN, array_keys(self::DILEPAS)))
            ->selectRaw('distinct table_name as nama')->pluck('nama')->all();
    }

    private function cadangkan(): bool
    {
        $k = DB::connection()->getConfig();
        $folder = storage_path('app/cadangan');
        is_dir($folder) || mkdir($folder, 0700, true);
        $berkas = $folder.DIRECTORY_SEPARATOR.'sebelum-dikosongkan-'.date('Ymd-His').'.sql';
        $basis = rtrim((string) (DB::selectOne('select @@basedir as b')->b ?? ''), '/\\');

        $galat = '';
        foreach (array_filter([$this->option('mysqldump'), 'mysqldump', 'mariadb-dump', $basis ? $basis.'/bin/mysqldump' : null]) as $program) {
            try {
                $p = new Process([$program, '--host='.$k['host'], '--port='.$k['port'], '--user='.$k['username'], '--single-transaction', '--result-file='.$berkas, $k['database']],
                    null, ['MYSQL_PWD' => (string) $k['password']], null, 1800);
                $p->run();
                // Baris terakhir ini hanya ditulis bila cadangan selesai utuh.
                if ($p->isSuccessful() && str_contains((string) file_get_contents($berkas, false, null, max(0, filesize($berkas) - 200)), 'Dump completed')) {
                    $this->info('Cadangan: '.$berkas.' ('.round(filesize($berkas) / 1048576, 1).' MB)');

                    return true;
                }
                $galat = trim($p->getErrorOutput()) ?: $galat;
            } catch (\Throwable $e) {
                $galat = $galat ?: $e->getMessage();
            }
        }
        is_file($berkas) && unlink($berkas);
        $this->error('Dibatalkan, database belum dapat dicadangkan. '.$galat);
        $this->line('Cadangkan lewat phpMyAdmin (Ekspor), lalu jalankan: php artisan data:kosongkan --sudah-dicadangkan');

        return false;
    }
}
