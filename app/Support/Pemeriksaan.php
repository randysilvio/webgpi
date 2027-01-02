<?php

namespace App\Support;

use App\Models\StrukturOrganisasi;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Pemeriksaan sistem untuk Super Admin: satu tombol per bagian.
 *
 * Hanya MEMBACA data sehingga aman dijalankan di server. Berkas di folder tests/ sengaja tidak dijalankan dari web:
 * tes otomatis mengosongkan database yang dipakainya.
 */
class Pemeriksaan
{
    /** kode => [judul, yang diperiksa] */
    public const DAFTAR = [
        'server' => ['Server', 'Versi PHP, ekstensi, OPcache, izin tulis folder, sisa ruang, dan batas unggah.'],
        'basisdata' => ['Database', 'Sambungan dan pembaruan tabel (migrasi) yang belum dijalankan.'],
        'keamanan' => ['Keamanan', 'Pengaturan server, kata sandi lemah, akun contoh, dan berkas yang terbuka. Dapat memakan waktu satu menit.'],
        'galat' => ['Catatan galat', 'Galat yang tercatat di server selama 7 hari terakhir.'],
        'pengguna' => ['Akun pengguna', 'Akun tanpa peran, atau belum dihubungkan ke klasis, jemaat, atau wadahnya.'],
        'anggota' => ['Anggota jemaat', 'Orang yang tercatat dua kali, kepala keluarga ganda, dan tanggal yang tidak masuk akal.'],
        'sakramen' => ['Sakramen', 'Catatan ganda dan tanggal sebelum kelahiran.'],
        'struktur' => ['Struktur organisasi', 'Jabatan ganda, orang dengan jabatan ganda, Ketua MPK yang tidak sama, dan Ketua Majelis Jemaat yang bertugas di tempat lain.'],
        'pegawai' => ['Kepegawaian', 'NIK ganda dan pegawai aktif yang melewati tanggal pensiun.'],
        'keuangan' => ['Keuangan', 'Saldo kas jemaat minus, nominal nol, dan tanggal di masa depan.'],
        'surat' => ['Persuratan', 'Nomor agenda ganda dan disposisi yang tidak lengkap.'],
        'berkas' => ['Berkas unggahan', 'Lampiran dan foto yang tercatat tetapi berkasnya tidak ada.'],
        'cetak' => ['PDF dan bagan', 'Pembuatan PDF dan gambar bagan struktur.'],
    ];

    /** [tabel, kolom berkas, nama] */
    private const BERKAS = [
        ['surat_masuk', 'file_path', 'Lampiran surat masuk'], ['surat_keluar', 'file_path', 'Lampiran surat keluar'],
        ['risalah_sidang', 'file_risalah', 'Risalah sidang'], ['transaksi_induk', 'file_bukti_path', 'Bukti transaksi'],
        ['aset_gereja', 'file_dokumen_path', 'Dokumen aset'], ['aset_gereja', 'foto_aset_path', 'Foto aset'],
        ['riwayat_sk_pegawai', 'file_sk', 'SK pegawai'], ['pegawai', 'foto_diri', 'Foto pegawai'], ['anggota_jemaat', 'foto_path', 'Foto warga'],
        ['klasis', 'foto_kantor_path', 'Foto kantor klasis'], ['jemaat', 'foto_gereja_path', 'Foto gereja'], ['posts', 'image_path', 'Foto berita'],
    ];

    /** @var array<int, array{status:string, teks:string, saran:string}> */
    private array $hasil = [];

    /** @return array<int, array{status:string, teks:string, saran:string}> */
    public static function jalankan(string $kode): array
    {
        $p = new self;
        try {
            $p->{'periksa'.ucfirst($kode)}();
        } catch (\Throwable $e) {
            report($e);
            $p->catat('galat', 'Pemeriksaan berhenti: '.Str::limit($e->getMessage(), 200), 'Kirimkan pesan ini kepada pengelola aplikasi.');
        }

        return $p->hasil;
    }

    /**
     * Halaman yang dibuka satu per satu oleh peramban, dikelompokkan seperti menu.
     *
     * @return array<string, array<int, array{0:string, 1:string}>> judul => [[nama, alamat], ...]
     */
    public static function halaman(): array
    {
        $hasil = ['Situs umum' => []];
        foreach (Route::getRoutes() as $r) {
            if (in_array('GET', $r->methods(), true) && $r->getName() && ! str_contains($r->uri(), '{') && in_array('web', $r->gatherMiddleware(), true)
                && ! preg_match('#^(admin|api|_ignition|sanctum|storage)|login|logout|register|password|verify|unduh|download#', $r->uri())) {
                $hasil['Situs umum'][] = ['/'.ltrim($r->uri(), '/'), url($r->uri())];
            }
        }
        foreach (Menu::untukPengguna() as $grup) {
            foreach (Menu::halaman($grup['item']) as $item) {
                $hasil['Menu '.($grup['asal'] ?? 'utama')][] = [$item['label'], route($item['route'])];
            }
        }

        return array_filter($hasil);
    }

    // ------------------------------------------------------------------ pemeriksaan

    private function periksaServer(): void
    {
        $this->cek(version_compare(PHP_VERSION, '8.1', '>='), 'PHP '.PHP_VERSION, 'Aplikasi memerlukan PHP 8.1 atau lebih baru.');
        $kurang = array_filter(['pdo_mysql', 'mbstring', 'gd', 'zip', 'fileinfo', 'dom', 'openssl', 'curl'], fn ($e) => ! extension_loaded($e));
        $this->cek(! $kurang, 'Ekstensi PHP lengkap', 'Aktifkan di panel hosting: '.implode(', ', $kurang).'.');
        $this->periksaOpcache();
        foreach (['storage/app', 'storage/logs', 'storage/framework/views', 'storage/framework/cache', 'bootstrap/cache'] as $f) {
            $this->cek(is_writable(base_path($f)), "Folder $f dapat ditulisi", 'Ubah izin folder menjadi 775.');
        }
        $this->cek(file_exists(public_path('storage')), 'Tautan folder unggahan (public/storage) ada', 'Jalankan php artisan storage:link.');
        $sisa = function_exists('disk_free_space') ? @disk_free_space(base_path()) : false;
        if ($sisa !== false) {
            $this->cek($sisa > 500 * 1048576, 'Sisa ruang '.number_format($sisa / 1073741824, 1, ',', '.').' GB', 'Ruang hampir habis. Hapus berkas lama atau tambah kapasitas.', 'awas');
        }
        $unggah = min($this->bita(ini_get('upload_max_filesize')), $this->bita(ini_get('post_max_size')));
        $this->cek($unggah >= 5 * 1048576, 'Batas unggah '.round($unggah / 1048576).' MB', 'Lampiran surat boleh 5 MB. Naikkan upload_max_filesize dan post_max_size.', 'awas');
    }

    /** Dibaca dari permintaan web ini, jadi yang dinilai PHP situs, bukan PHP terminal. */
    private function periksaOpcache(): void
    {
        $aktif = extension_loaded('Zend OPcache') && filter_var(ini_get(PHP_SAPI === 'cli' ? 'opcache.enable_cli' : 'opcache.enable'), FILTER_VALIDATE_BOOL);
        $this->cek($aktif, $aktif ? 'OPcache aktif' : 'OPcache belum aktif', 'Halaman dapat dibuka lebih cepat bila OPcache menyala. Di hPanel: Lanjutan → Konfigurasi PHP → Ekstensi PHP → centang opcache → Simpan.', 'awas');
        $status = $aktif && function_exists('opcache_get_status') ? @opcache_get_status(false) : false;
        if (is_array($status) && ! empty($status['cache_full'])) {
            $this->catat('awas', 'Memori OPcache penuh', 'Naikkan opcache.memory_consumption menjadi 128 atau lebih di Opsi PHP.');
        }
    }

    private function periksaBasisdata(): void
    {
        DB::select('select 1');
        $this->catat('ok', 'Database tersambung');
        $migrator = app('migrator');
        $belum = array_diff(array_keys($migrator->getMigrationFiles([database_path('migrations'), ...$migrator->paths()])), $migrator->getRepository()->getRan());
        $this->cek(! $belum, 'Semua pembaruan tabel sudah dijalankan', count($belum).' belum dijalankan. Jalankan php artisan migrate --force. ('.implode(', ', array_slice($belum, 0, 5)).')');
    }

    private function periksaKeamanan(): void
    {
        @set_time_limit(180);
        Artisan::call('keamanan:periksa');
        // Keluaran perintah: "  OK    nama", "  AWAS  nama" lalu baris saran, "  ?  pesan".
        foreach (explode("\n", str_replace("\r", '', Artisan::output())) as $baris) {
            if (preg_match('/^  OK\s+(.+)$/u', $baris, $m)) {
                $this->catat('ok', $m[1]);
            } elseif (preg_match('/^  AWAS\s+(.+)$/u', $baris, $m)) {
                $this->catat('galat', 'Belum terpenuhi: '.$m[1]);
            } elseif (preg_match('/^  \?\s+(.+)$/u', $baris, $m)) {
                $this->catat('awas', $m[1]);
            } elseif (preg_match('/^ {8}(\S.*)$/u', $baris, $m) && $this->hasil) {
                $this->hasil[count($this->hasil) - 1]['saran'] = $m[1];
            }
        }
    }

    private function periksaGalat(): void
    {
        $berkas = collect(glob(storage_path('logs/*.log')) ?: [])->sortByDesc(fn ($f) => filemtime($f))->take(7);
        $sejak = now()->subDays(7)->format('Y-m-d H:i:s');
        $jumlah = [];
        foreach ($berkas as $f) {
            // Cukup bagian akhir: berkas catatan bisa sangat besar.
            $isi = (string) file_get_contents($f, false, null, max(0, filesize($f) - 2 * 1048576));
            preg_match_all('/^\[(\d{4}-\d\d-\d\d)[ T](\d\d:\d\d:\d\d)[^\]]*\] \S+\.(?:ERROR|CRITICAL|ALERT|EMERGENCY): (.*)$/m', $isi, $cocok, PREG_SET_ORDER);
            foreach ($cocok as [, $tgl, $jam, $pesan]) {
                if ("$tgl $jam" < $sejak) {
                    continue;
                }
                // Isian SQL dan rincian tidak ditampilkan karena dapat memuat data pribadi.
                $pesan = Str::limit(trim(preg_replace('/ \((?:Connection|SQL):.*| \{".*/', '', $pesan)), 180);
                $jumlah[$pesan] = [($jumlah[$pesan][0] ?? 0) + 1, max($jumlah[$pesan][1] ?? '', "$tgl $jam")];
            }
        }
        if (! $jumlah) {
            $this->catat('ok', 'Tidak ada galat dalam 7 hari terakhir');

            return;
        }
        uasort($jumlah, fn ($a, $b) => $b[1] <=> $a[1]);
        foreach (array_slice($jumlah, 0, 15, true) as $pesan => [$n, $akhir]) {
            $this->catat('awas', $pesan, "$n kali, terakhir $akhir.");
        }
    }

    private function periksaPengguna(): void
    {
        $akun = User::with('roles')->get();
        $peran = fn (array $p) => $akun->filter(fn ($u) => $u->roles->pluck('name')->intersect($p)->isNotEmpty());
        $this->nihil($akun->filter(fn ($u) => $u->roles->isEmpty())->pluck('email'), 'Semua akun punya peran', 'akun tanpa peran', 'Beri peran di menu Pengguna.');
        $this->nihil($peran(['Admin Klasis', 'Pengurus Wadah Klasis'])->whereNull('klasis_id')->pluck('email'), 'Akun klasis terhubung ke klasisnya', 'akun klasis tanpa klasis', 'Pilih klasis di menu Pengguna.');
        $this->nihil($peran(['Admin Jemaat', 'Pengurus Wadah Jemaat'])->whereNull('jemaat_id')->pluck('email'), 'Akun jemaat terhubung ke jemaatnya', 'akun jemaat tanpa jemaat', 'Pilih jemaat di menu Pengguna.');
        $this->nihil($peran(Akses::PENGURUS_WADAH)->whereNull('jenis_wadah_id')->pluck('email'), 'Akun pengurus wadah terhubung ke wadahnya', 'akun pengurus tanpa jenis wadah', 'Pilih jenis wadah di menu Pengguna.');
    }

    private function periksaAnggota(): void
    {
        $a = fn () => DB::table('anggota_jemaat')->whereNull('deleted_at');
        // NIK kembar sudah ditolak database; yang lolos adalah orang yang sama dengan NIK kosong atau salah ketik.
        $kembar = $a()->where('status_keanggotaan', 'Aktif')->whereNotNull('tanggal_lahir')->groupBy('nama_lengkap', 'tanggal_lahir')->havingRaw('count(*) > 1')->pluck('nama_lengkap');
        $this->nihil($kembar, 'Tidak ada anggota yang tercatat dua kali', 'nama dan tanggal lahir yang sama', 'Periksa apakah orangnya tercatat dua kali.', 'awas');
        $kk = $a()->where('status_keanggotaan', 'Aktif')->where('status_dalam_keluarga', 'Kepala Keluarga')->whereNotNull('nomor_kk')->where('nomor_kk', '!=', '')
            ->groupBy('nomor_kk', 'jemaat_id')->havingRaw('count(*) > 1')->selectRaw('min(nama_lengkap) as nama')->pluck('nama');
        $this->nihil($kk, 'Setiap keluarga punya satu kepala keluarga', 'keluarga dengan kepala keluarga ganda', 'Perbaiki status keluarga pada data anggota.');
        $tanpa = $a()->whereRaw("COALESCE(NULLIF(nomor_kk, ''), NULLIF(kode_keluarga_internal, '')) IS NOT NULL")
            ->groupByRaw("jemaat_id, COALESCE(NULLIF(nomor_kk, ''), kode_keluarga_internal)")
            ->havingRaw("SUM(status_keanggotaan = 'Aktif') > 0 AND COALESCE(SUM(status_keanggotaan = 'Aktif' AND status_dalam_keluarga = 'Kepala Keluarga'), 0) = 0")
            ->selectRaw("MIN(CASE WHEN status_keanggotaan = 'Aktif' THEN nama_lengkap END) as nama")->pluck('nama');
        $this->nihil($tanpa, 'Setiap keluarga aktif punya kepala keluarga aktif', 'keluarga yang KK-nya tidak terhitung', 'Pilih kepala keluarga di halaman Sensus jemaatnya.', 'awas');
        $this->nihil($a()->where('tanggal_lahir', '>', today())->pluck('nama_lengkap'), 'Tanggal lahir masuk akal', 'anggota dengan tanggal lahir di masa depan', 'Perbaiki tanggal lahirnya.');
        $this->nihil($a()->where('status_keanggotaan', 'Aktif')->whereNotNull('tanggal_meninggal')->pluck('nama_lengkap'), 'Anggota yang meninggal tidak berstatus aktif', 'anggota meninggal masih aktif', 'Ubah status keanggotaannya.');
    }

    private function periksaSakramen(): void
    {
        foreach (['sakramen_baptis' => ['baptis', 'tanggal_baptis'], 'sakramen_sidi' => ['sidi', 'tanggal_sidi']] as $t => [$nama, $kolom]) {
            $q = fn () => DB::table($t)->join('anggota_jemaat as a', 'a.id', '=', "$t.anggota_jemaat_id");
            $this->nihil($q()->groupBy('a.id', 'a.nama_lengkap')->havingRaw('count(*) > 1')->pluck('a.nama_lengkap'), "Tidak ada catatan $nama ganda", "anggota dengan catatan $nama ganda", 'Hapus salah satu catatannya.');
            $this->nihil($q()->whereColumn("$t.$kolom", '<', 'a.tanggal_lahir')->pluck('a.nama_lengkap'), "Tanggal $nama sesudah kelahiran", "anggota dengan tanggal $nama sebelum lahir", 'Periksa tanggal lahir dan tanggal sakramennya.');
        }
        $this->cek(! DB::table('sakramen_nikah')->whereColumn('suami_id', 'istri_id')->exists(), 'Catatan nikah memuat dua orang berbeda', 'Ada catatan nikah dengan suami dan istri orang yang sama.');
    }

    private function periksaStruktur(): void
    {
        $aktif = StrukturOrganisasi::with(['pegawai', 'anggota'])->where('aktif', true)->get();
        $tempat = fn ($s) => $s->lingkup.'|'.($s->lingkup === 'sinode' ? '' : ($s->jemaat_id ?: $s->klasis_id));
        $jabatan = $aktif->reject(fn ($s) => in_array($s->jabatan, StrukturOrganisasi::JABATAN_JAMAK, true))
            ->groupBy(fn ($s) => implode('|', [$tempat($s), $s->badan, $s->jabatan, $s->badan === StrukturOrganisasi::BADAN_KANTOR ? $s->bidang : '']))
            ->filter(fn ($g) => $g->count() > 1)->map(fn ($g) => $g->first()->sebutan())->values();
        $this->nihil($jabatan, 'Tidak ada jabatan ganda', 'jabatan diisi lebih dari satu baris', 'Nonaktifkan salah satunya di Struktur Organisasi.');

        // Satu orang satu jabatan; boleh merangkap satu bidang/sub bidang.
        $orang = $aktif->filter(fn ($s) => $s->pegawai_id || $s->anggota_jemaat_id)
            ->groupBy(fn ($s) => $tempat($s).'|'.(($p = $s->pegawai_id ?: $s->anggota?->pegawai_id) ? "p$p" : 'a'.$s->anggota_jemaat_id))
            ->filter(fn ($g) => $g->where('badan', StrukturOrganisasi::BADAN_BIDANG)->count() > 1 || $g->where('badan', '!=', StrukturOrganisasi::BADAN_BIDANG)->count() > 1)
            ->map(fn ($g) => (string) $g->first()->nama)->values();
        $this->nihil($orang, 'Tidak ada orang dengan jabatan ganda', 'orang memegang jabatan ganda', 'Nonaktifkan jabatan yang tidak berlaku lagi.');

        $ketua = $aktif->where('badan', 'MPK')->where('jabatan', 'Ketua')->whereNotNull('pegawai_id')->pluck('pegawai_id', 'klasis_id');
        $beda = DB::table('klasis')->whereIn('id', $ketua->keys())->get(['id', 'nama_klasis', 'ketua_mpk_pendeta_id'])
            ->filter(fn ($k) => (int) $k->ketua_mpk_pendeta_id !== (int) $ketua[$k->id])->pluck('nama_klasis');
        $this->nihil($beda, 'Ketua MPK sama dengan data klasis', 'klasis dengan Ketua MPK berbeda', 'Buka jabatan Ketua di Struktur Organisasi lalu simpan ulang.');

        // KMJ menandatangani surat jemaat, jadi pendeta yang sudah pindah tugas tidak boleh tertinggal di bagan.
        $kmj = $aktif->where('badan', 'Majelis Jemaat')->where('jabatan', 'Ketua')->filter(fn ($s) => $s->pegawai && (int) $s->pegawai->jemaat_id !== (int) $s->jemaat_id);
        $jemaat = DB::table('jemaat')->whereIn('id', $kmj->pluck('jemaat_id'))->pluck('nama_jemaat', 'id');
        $this->nihil($kmj->map(fn ($s) => $s->nama.' ('.($jemaat[$s->jemaat_id] ?? '-').')')->values(), 'Ketua Majelis Jemaat bertugas di jemaatnya', 'Ketua Majelis Jemaat yang tempat tugasnya bukan jemaat itu',
            'Bila ia sudah pindah, pilih penggantinya di Struktur Organisasi. Bila memang bertugas di sana, lengkapi tempat tugasnya di data pegawai atau lewat SK Mutasi.', 'awas');
    }

    private function periksaPegawai(): void
    {
        $p = fn () => DB::table('pegawai')->whereNull('deleted_at');
        $kembar = $p()->whereNotNull('nik_ktp')->where('nik_ktp', '!=', '')->groupBy('nik_ktp')->havingRaw('count(*) > 1')->pluck('nik_ktp');
        $this->nihil($p()->whereIn('nik_ktp', $kembar)->pluck('nama_lengkap'), 'Tidak ada NIK pegawai ganda', 'pegawai dengan NIK yang sama', 'Periksa apakah orangnya tercatat dua kali.');
        $this->nihil($p()->where('status_aktif', 'Aktif')->where('tanggal_pensiun', '<', today())->pluck('nama_lengkap'), 'Tidak ada pegawai aktif yang melewati pensiun', 'pegawai aktif melewati tanggal pensiun', 'Perbarui status kepegawaiannya.', 'awas');
    }

    private function periksaKeuangan(): void
    {
        $minus = DB::table('transaksi_jemaat as t')->join('jemaat as j', 'j.id', '=', 't.jemaat_id')->groupBy('j.id', 'j.nama_jemaat', 't.kategori_kas')
            ->havingRaw("sum(case when t.jenis_transaksi = 'Pemasukan' then t.nominal else -t.nominal end) < 0")
            ->selectRaw("concat(j.nama_jemaat, ' (', t.kategori_kas, ')') as nama")->pluck('nama');
        $this->nihil($minus, 'Saldo kas jemaat tidak ada yang minus', 'kas jemaat bersaldo minus', 'Periksa penerimaan yang belum dicatat.', 'awas');
        foreach (['transaksi_jemaat' => ['Kas jemaat', 'tanggal', false], 'transaksi_induk' => ['Buku kas sinode/klasis', 'tanggal_transaksi', true]] as $t => [$nama, $tgl, $sampah]) {
            $q = fn () => DB::table($t)->when($sampah, fn ($q) => $q->whereNull('deleted_at'));
            $n = $q()->where('nominal', '<=', 0)->count();
            $this->cek(! $n, "$nama: semua nominal terisi", "$n transaksi bernominal nol atau minus.");
            $n = $q()->where($tgl, '>', today())->count();
            $this->cek(! $n, "$nama: tidak ada tanggal di masa depan", "$n transaksi bertanggal sesudah hari ini.", 'awas');
        }
    }

    private function periksaSurat(): void
    {
        $this->nihil(DB::table('surat_masuk')->groupBy('no_agenda')->havingRaw('count(*) > 1')->pluck('no_agenda'), 'Tidak ada nomor agenda ganda', 'nomor agenda ganda', 'Hapus atau catat ulang salah satu suratnya.');
        $this->nihil(DB::table('surat_masuk')->where('status_disposisi', 'Sudah')->where(fn ($q) => $q->whereNull('disposisi_kepada')->orWhere('disposisi_kepada', ''))->pluck('no_agenda'),
            'Disposisi lengkap dengan tujuannya', 'surat didisposisi tanpa tujuan', 'Isi ulang disposisinya.');
        $this->nihil(DB::table('surat_masuk')->where('status_disposisi', '!=', 'Sudah')->where('tanggal_terima', '<', today()->subDays(14))->pluck('no_agenda'),
            'Tidak ada surat menunggu lebih dari 14 hari', 'surat menunggu disposisi lebih dari 14 hari', 'Ingatkan kantor penerimanya.', 'awas');
    }

    private function periksaBerkas(): void
    {
        foreach (self::BERKAS as [$tabel, $kolom, $nama]) {
            if (! Schema::hasColumn($tabel, $kolom)) {
                continue;
            }
            $hilang = DB::table($tabel)->whereNotNull($kolom)->where($kolom, '!=', '')->distinct()->pluck($kolom)
                ->reject(fn ($f) => preg_match('#^https?://#', $f) || BerkasPrivat::disk($f) || is_file(public_path($f)));
            $this->nihil($hilang->map(fn ($f) => basename($f)), $nama.' lengkap', 'berkas hilang ('.mb_strtolower($nama).')', 'Unggah ulang, atau pulihkan folder storage dari cadangan.', 'awas');
        }
    }

    private function periksaCetak(): void
    {
        $this->cek(str_starts_with(Pdf::loadHTML('<p>Uji cetak</p>')->output(), '%PDF'), 'PDF dapat dibuat', 'Pembuatan PDF gagal.');
        foreach (StrukturOrganisasi::LINGKUP as $lingkup => $nama) {
            $lembar = LembarBagan::buat('a3', Kop::untuk(null, null), 'Uji', fn (float $r) => BaganStruktur::majelis(StrukturOrganisasi::genapi(collect(), $lingkup), $lingkup, true, $r));
            $this->cek(@simplexml_load_string($lembar->svg()) !== false, "Bagan struktur $nama dapat digambar", 'Gambar bagan rusak.');
        }
        $this->cek(! in_array('Logo gereja', $lembar->kurangTajam(), true), 'Logo cukup tajam untuk cetak A3', 'Ganti logo dengan berkas yang lebih besar di Pengaturan.', 'awas');
    }

    // ------------------------------------------------------------------ pembantu

    private function catat(string $status, string $teks, string $saran = ''): void
    {
        $this->hasil[] = ['status' => $status, 'teks' => $teks, 'saran' => $saran];
    }

    private function cek(bool $lulus, string $teks, string $saran, string $bila = 'galat'): void
    {
        $this->catat($lulus ? 'ok' : $bila, $teks, $lulus ? '' : $saran);
    }

    /** Lulus bila daftar kosong; bila tidak, sebutkan jumlah dan paling banyak lima contohnya. */
    private function nihil(Collection $temuan, string $lulus, string $masalah, string $saran, string $bila = 'galat'): void
    {
        if ($temuan->isEmpty()) {
            $this->catat('ok', $lulus);

            return;
        }
        $contoh = $temuan->unique()->take(5)->implode(', ').($temuan->unique()->count() > 5 ? ', …' : '');
        $this->catat($bila, $temuan->count().' '.$masalah.': '.$contoh, $saran);
    }

    /** "8M" => byte; 0 atau kosong berarti tanpa batas. */
    private function bita(string|false $nilai): int
    {
        $n = (int) $nilai;
        if ($n <= 0) {
            return PHP_INT_MAX;
        }

        return $n * match (strtoupper(substr((string) $nilai, -1))) {
            'G' => 1073741824, 'M' => 1048576, 'K' => 1024, default => 1,
        };
    }
}
