<?php

use App\Support\Akses;
use Illuminate\Support\Facades\Route;

// Public Controllers
use App\Http\Controllers\PostPublicController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\ProfileController;

// Admin Controllers
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\PostController as AdminPostController;
use App\Http\Controllers\Admin\ServiceController;
use App\Http\Controllers\Admin\MessageController;
use App\Http\Controllers\Admin\KlasisController;
use App\Http\Controllers\Admin\JemaatController;
use App\Http\Controllers\Admin\AnggotaJemaatController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\MutasiPendetaController;
use App\Http\Controllers\Admin\PopupAdController;
use App\Http\Controllers\Admin\LaporanRenstraController;
use App\Http\Controllers\Admin\JurnalPelayananController;
use App\Http\Controllers\Admin\MateriKhotbahController;
use App\Http\Controllers\Admin\TransaksiMateriController;

// Wadah Kategorial Controllers
use App\Http\Controllers\Admin\WadahKategorialPengurusController;
use App\Http\Controllers\Admin\WadahStatistikController;
use App\Http\Controllers\Admin\WadahProgramKerjaController;
use App\Http\Controllers\Admin\WadahAnggaranController;
use App\Http\Controllers\Admin\WadahTransaksiController;

// HRIS / Kepegawaian Controllers
use App\Http\Controllers\Admin\PegawaiController;
use App\Http\Controllers\Admin\KeluargaPegawaiController;
use App\Http\Controllers\Admin\RiwayatPendidikanController;
use App\Http\Controllers\Admin\RiwayatSkController;

// Perbendaharaan & Aset Controllers
use App\Http\Controllers\Admin\AsetController;
use App\Http\Controllers\Admin\MataAnggaranController;
use App\Http\Controllers\Admin\AnggaranIndukController;
use App\Http\Controllers\Admin\TransaksiIndukController;
use App\Http\Controllers\Admin\LaporanController;
use App\Http\Controllers\Admin\KeuanganJemaatController;

// E-Office Controllers
use App\Http\Controllers\Admin\SuratMasukController;
use App\Http\Controllers\Admin\SuratKeluarController;

// Sakramen Controllers
use App\Http\Controllers\Admin\SakramenBaptisController;
use App\Http\Controllers\Admin\SakramenNikahController;
use App\Http\Controllers\Admin\SakramenSidiController;

// Pejabat & Sidang Controllers
use App\Http\Controllers\Admin\PejabatGerejawiController;
use App\Http\Controllers\Admin\PersidanganController;
use App\Http\Controllers\Admin\BukuSidangController;
use App\Http\Controllers\Admin\DisiplinGerejaController;

// Models
use App\Models\Setting;
use App\Models\Post;
use App\Models\Service;
use App\Models\Jemaat;
use App\Models\PopupAd;

/*
|--------------------------------------------------------------------------
| HALAMAN PUBLIK
|--------------------------------------------------------------------------
*/

Route::get('/', \App\Http\Controllers\BerandaController::class)->name('home');

Route::get('/berita', [PostPublicController::class, 'index'])->name('posts.public.index');
Route::get('/struktur-organisasi', \App\Http\Controllers\StrukturPublikController::class)->name('struktur.publik');
Route::view('/pelindungan-data', 'pelindungan-data')->name('pelindungan-data');
// Aplikasi Android/Windows: halaman unduh, info versi, dan Digital Asset Links (APK layar penuh).
Route::get('/unduh-aplikasi', [\App\Http\Controllers\AplikasiController::class, 'unduh'])->name('aplikasi.unduh');
Route::get('/aplikasi/versi.json', [\App\Http\Controllers\AplikasiController::class, 'versi'])->name('aplikasi.versi');
Route::get('/.well-known/assetlinks.json', [\App\Http\Controllers\AplikasiController::class, 'assetLinks'])->name('aplikasi.assetlinks');
// Pembaruan data keluarga oleh warga (link rahasia dari WhatsApp, tanpa login).
Route::get('/perbarui-data/{token}', [\App\Http\Controllers\PerbaruiDataController::class, 'show'])->middleware('throttle:30,1')->where('token', '[A-Za-z0-9]{20,64}')->name('perbarui-data.show');
Route::post('/perbarui-data/{token}', [\App\Http\Controllers\PerbaruiDataController::class, 'store'])->middleware('throttle:10,1')->where('token', '[A-Za-z0-9]{20,64}')->name('perbarui-data.store');
Route::get('/berita/{slug}', [PostPublicController::class, 'show'])->name('posts.public.show');
// Lampiran privat (SK, surat, bukti transaksi, risalah, …): diperiksa login, peran, dan wilayahnya.
Route::get('/storage/{jalur}', \App\Http\Controllers\BerkasPrivatController::class)->middleware(['auth', 'berperan'])
    ->where('jalur', \App\Support\BerkasPrivat::pola())->name('berkas.privat');
// Batasi 5 pesan per menit per IP untuk mencegah spam formulir kontak.
Route::post('/contact', [ContactController::class, 'store'])->middleware('throttle:5,1')->name('contact.store');

/*
|--------------------------------------------------------------------------
| PANEL ADMINISTRASI
| Setiap modul dijaga matriks App\Support\Akses (role) dan pembatasan wilayah
| di dalam controller (App\Support\Wilayah).
|--------------------------------------------------------------------------
*/

// Alamat lama: /dashboard dan /home diarahkan ke panel admin.
Route::redirect('/dashboard', '/admin/dashboard');
Route::redirect('/home', '/admin/dashboard');

Route::prefix('admin')->name('admin.')->middleware(['auth', 'berperan'])->group(function () {

    Route::get('/', fn () => redirect()->route('admin.dashboard'));
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/peta-widget', [DashboardController::class, 'petaWidget'])->name('dashboard.peta_widget');

    // Aplikasi Android (mode inti): beranda pendataan, pindah mode, dan token baru untuk antrean luring.
    Route::get('/aplikasi', [\App\Http\Controllers\AplikasiController::class, 'beranda'])->name('aplikasi');
    Route::get('/aplikasi/mode/{mode}', [\App\Http\Controllers\AplikasiController::class, 'mode'])->whereIn('mode', ['inti', 'lengkap'])->name('aplikasi.mode');
    Route::get('/aplikasi/setelan', [\App\Http\Controllers\AplikasiController::class, 'setelan'])->name('aplikasi.setelan');
    Route::get('/aplikasi/token', [\App\Http\Controllers\AplikasiController::class, 'token'])->name('aplikasi.token');

    // Buku panduan pengguna per peran (semua pengguna yang sudah masuk).
    Route::prefix('panduan')->name('panduan.')->controller(\App\Http\Controllers\Admin\PanduanController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('semua/unduh', 'unduhSemua')->name('unduh-semua');
        Route::get('{peran}', 'lihat')->where('peran', '[a-z0-9-]+')->name('lihat');
        Route::get('{peran}/unduh', 'unduh')->where('peran', '[a-z0-9-]+')->name('unduh');
    });


    // ---------------- BIDANG 4: KOMINFO ----------------
    Route::middleware(Akses::role('web'))->group(function () {
        Route::get('/settings', [SettingController::class, 'edit'])->name('settings');
        Route::put('/settings', [SettingController::class, 'update'])->name('settings.update');
        Route::get('/messages', [MessageController::class, 'index'])->name('messages');
        Route::get('/messages/{message}', [MessageController::class, 'show'])->name('messages.show');
        Route::delete('/messages/{message}', [MessageController::class, 'destroy'])->name('messages.destroy');
        Route::resource('services', ServiceController::class)->except(['show']);
        Route::get('/popup-ads', [PopupAdController::class, 'index'])->name('popup.index');
        Route::post('/popup-ads', [PopupAdController::class, 'store'])->name('popup.store');
        Route::delete('/popup-ads/{popup}', [PopupAdController::class, 'destroy'])->name('popup.destroy');
        Route::patch('/popup-ads/{popup}/toggle', [PopupAdController::class, 'toggle'])->name('popup.toggle');
        Route::put('/popup-ads/{popup}', [PopupAdController::class, 'update'])->name('popup.update');
        Route::post('/popup-ads/{popup}/bening', [PopupAdController::class, 'bening'])->name('popup.bening');
        // Panel Tampilan: kop surat resmi, tema musiman situs, popup bergilir.
        Route::get('/tampilan', [\App\Http\Controllers\Admin\TampilanController::class, 'index'])->name('tampilan');
        Route::put('/tampilan/kop', [\App\Http\Controllers\Admin\TampilanController::class, 'simpanKop'])->name('tampilan.kop');
        Route::put('/tampilan/tema', [\App\Http\Controllers\Admin\TampilanController::class, 'simpanTema'])->name('tampilan.tema');
        Route::put('/tampilan/popup', [\App\Http\Controllers\Admin\TampilanController::class, 'simpanPopup'])->name('tampilan.popup');
        Route::put('/tampilan/foto', [\App\Http\Controllers\Admin\TampilanController::class, 'simpanFoto'])->name('tampilan.foto');
    });

    Route::resource('posts', AdminPostController::class)->except(['show'])->middleware(Akses::role('berita'));
    Route::post('posts/bagikan', [AdminPostController::class, 'bagikan'])->name('posts.bagikan')->middleware(Akses::role('berita'));
    Route::post('posts/{post}/terbitkan', [AdminPostController::class, 'terbitkan'])->name('posts.terbitkan')->middleware(Akses::role('berita'));

    // ---------------- TATA PERSURATAN ----------------
    Route::prefix('e-office')->name('e-office.')->middleware(Akses::role('surat'))->group(function () {
        Route::get('surat-masuk/create', fn () => redirect()->route('admin.e-office.surat-masuk.index', ['baru' => 1]))->name('surat-masuk.create');
        Route::resource('surat-masuk', SuratMasukController::class)->only(['index', 'store', 'destroy'])->parameters(['surat-masuk' => 'surat']);
        Route::post('surat-masuk/{surat}/disposisi', [SuratMasukController::class, 'disposisi'])->name('surat-masuk.disposisi');
        Route::resource('surat-keluar', SuratKeluarController::class)->only(['index', 'store', 'destroy']);
    });

    // ---------------- BIDANG 1: SAKRAMEN & TATA GEREJA ----------------
    Route::prefix('sakramen')->name('sakramen.')->middleware(Akses::role('sakramen'))->group(function () {
        foreach (['baptis' => SakramenBaptisController::class, 'sidi' => SakramenSidiController::class, 'nikah' => SakramenNikahController::class] as $jenis => $controller) {
            Route::get($jenis, [$controller, 'index'])->name("$jenis.index");
            Route::get("$jenis/create", [$controller, 'create'])->name("$jenis.create");
            Route::post($jenis, [$controller, 'store'])->name("$jenis.store");
            Route::get("$jenis/{id}/edit", [$controller, 'edit'])->whereNumber('id')->name("$jenis.edit");
            Route::put("$jenis/{id}", [$controller, 'update'])->whereNumber('id')->name("$jenis.update");
            Route::delete("$jenis/{id}", [$controller, 'destroy'])->whereNumber('id')->name("$jenis.destroy");
            Route::get("$jenis/{id}/cetak", [$controller, 'cetakSurat'])->whereNumber('id')->name("$jenis.cetak");
        }
    });

    Route::prefix('tata-gereja')->name('tata-gereja.')->middleware(Akses::role('tata_gereja'))->group(function () {
        Route::resource('pejabat', PejabatGerejawiController::class);
        Route::resource('sidang', PersidanganController::class)->only(['index', 'store', 'destroy']);
        // Pengesahan berjenjang hasil sidang: jemaat -> MPK, klasis -> MPS.
        Route::post('sidang/{sidang}/ajukan', [PersidanganController::class, 'ajukan'])->whereNumber('sidang')->name('sidang.ajukan');
        Route::post('sidang/{sidang}/putuskan', [PersidanganController::class, 'putuskan'])->whereNumber('sidang')->name('sidang.putuskan');
    });

    // Buku hasil Rakersis / Sidang Klasis: unggah per bagian, susun jadi satu buku F4 bernomor halaman.
    // Struktur organisasi MPS / MPK / Majelis Jemaat (sumber pejabat penandatangan surat).
    Route::prefix('struktur-organisasi')->name('struktur.')->middleware(Akses::role('struktur'))->controller(\App\Http\Controllers\Admin\StrukturOrganisasiController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::post('siapkan', 'siapkan')->name('siapkan');
        Route::put('periode', 'periode')->name('periode');
        Route::post('kantor', 'kantor')->name('kantor');
        Route::get('cetak', 'cetak')->name('cetak');
        Route::get('cari-warga', 'cariWarga')->name('cari-warga');
        Route::get('cari-pegawai', 'cariPegawai')->name('cari-pegawai');
        Route::put('{struktur}', 'update')->whereNumber('struktur')->name('update');
        Route::delete('{struktur}', 'destroy')->whereNumber('struktur')->name('destroy');
    });

    Route::prefix('buku-sidang')->name('buku-sidang.')->middleware(Akses::role('buku_sidang'))->controller(BukuSidangController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::get('{buku}', 'show')->name('show');
        Route::put('{buku}', 'update')->name('update');
        Route::delete('{buku}', 'destroy')->name('destroy');
        Route::post('{buku}/bagian', 'bagianStore')->name('bagian.store');
        Route::post('{buku}/susun', 'simpanBuku')->name('simpan');
        Route::get('{buku}/unduh', 'unduhBuku')->name('unduh');
        Route::post('{buku}/tetapkan', 'tetapkan')->name('tetapkan');
        Route::post('{buku}/buka', 'bukaKembali')->name('buka');
        Route::put('bagian/{bagian}', 'bagianUpdate')->name('bagian.update');
        Route::delete('bagian/{bagian}', 'bagianDestroy')->name('bagian.destroy');
        Route::post('bagian/{bagian}/geser', 'bagianGeser')->name('bagian.geser');
        Route::post('bagian/{bagian}/unggah', 'unggah')->name('bagian.unggah');
        Route::get('bagian/{bagian}/berkas', 'berkas')->name('bagian.berkas');
        Route::delete('bagian/{bagian}/berkas', 'hapusBerkas')->name('bagian.hapus-berkas');
        Route::get('bagian/{bagian}/templat', 'templat')->name('bagian.templat');
    });

    // ---------------- DATA WILAYAH (KLASIS, JEMAAT, ANGGOTA) ----------------
    Route::middleware(Akses::role('klasis_kelola'))->group(function () {
        Route::get('klasis-export', [KlasisController::class, 'export'])->name('klasis.export');
        Route::get('klasis-import', [KlasisController::class, 'showImportForm'])->name('klasis.import-form');
        Route::post('klasis-import', [KlasisController::class, 'import'])->name('klasis.import');
    });
    Route::resource('klasis', KlasisController::class)->parameter('klasis', 'klasis');

    Route::middleware(Akses::role('jemaat_tambah'))->group(function () {
        Route::get('jemaat-import', [JemaatController::class, 'showImportForm'])->name('jemaat.import-form');
        Route::post('jemaat-import', [JemaatController::class, 'import'])->name('jemaat.import');
        Route::get('jemaat-export', [JemaatController::class, 'export'])->name('jemaat.export');
    });
    Route::get('jemaat/{jemaat}/cetak', [JemaatController::class, 'cetakPdf'])->name('jemaat.cetak');
    Route::resource('jemaat', JemaatController::class);

    // Sensus & pembaruan data: progres, link WhatsApp per keluarga, antrean verifikasi, pindai KK.
    Route::controller(\App\Http\Controllers\Admin\SensusController::class)->prefix('sensus')->name('sensus.')->middleware(Akses::role('sensus'))->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('antrean', 'antrean')->name('antrean');
        Route::get('pindai-kk', 'pindai')->name('pindai');
        Route::post('pindai-kk', 'simpanPindai')->name('pindai.simpan');
        Route::post('pindai-kk/cocok', 'cocokPindai')->name('pindai.cocok');
        Route::get('pindai-ktp', [\App\Http\Controllers\Admin\PindaiKtpController::class, 'index'])->name('ktp');
        Route::get('pindai-ktp/cocok', [\App\Http\Controllers\Admin\PindaiKtpController::class, 'cocok'])->name('ktp.cocok');
        Route::get('pindai-ktp/cari-keluarga', [\App\Http\Controllers\Admin\PindaiKtpController::class, 'cariKeluarga'])->name('ktp.cari');
        Route::post('pindai-ktp', [\App\Http\Controllers\Admin\PindaiKtpController::class, 'simpan'])->name('ktp.simpan');
        Route::post('tautan/{anggota}', 'tautan')->whereNumber('anggota')->name('tautan');
        Route::post('kepala-keluarga', 'kepala')->name('kepala');
        Route::post('tandai/{anggota}', 'tandai')->whereNumber('anggota')->name('tandai');
        Route::post('usulan/setujui-semua', 'setujuiSemua')->name('usulan.setujui-semua');
        Route::post('usulan/{usulan}/setujui', 'setujui')->whereNumber('usulan')->name('usulan.setujui');
        Route::post('usulan/{usulan}/tolak', 'tolak')->whereNumber('usulan')->name('usulan.tolak');
    });

    Route::middleware(Akses::role('anggota'))->group(function () {
        Route::get('/anggota-jemaat/search', [AnggotaJemaatController::class, 'search'])->name('anggota-jemaat.search');
        // Diletakkan sebelum resource agar tidak dianggap sebagai ID.
        Route::get('/anggota-jemaat/formulir-sensus', [AnggotaJemaatController::class, 'cetakFormulirKosong'])->name('anggota-jemaat.formulir-kosong');
        Route::get('anggota-jemaat/{id}/cetak-kk', [AnggotaJemaatController::class, 'cetakKartuKeluarga'])->whereNumber('id')->name('anggota-jemaat.cetak-kk');
        Route::resource('anggota-jemaat', AnggotaJemaatController::class);

        // Sektor & Unit Pelayanan (PP 1 Pasal 22-23).
        Route::get('sektor', [\App\Http\Controllers\Admin\SektorUnitController::class, 'index'])->name('sektor.index');
        Route::post('sektor/jemaat/{jemaat}', [\App\Http\Controllers\Admin\SektorUnitController::class, 'store'])->name('sektor.store');
        Route::post('sektor/jemaat/{jemaat}/sinkron', [\App\Http\Controllers\Admin\SektorUnitController::class, 'sinkron'])->name('sektor.sinkron');
        Route::post('sektor/jemaat/{jemaat}/tempatkan', [\App\Http\Controllers\Admin\SektorUnitController::class, 'tempatkan'])->name('sektor.tempatkan');
        Route::put('sektor/{sektor}', [\App\Http\Controllers\Admin\SektorUnitController::class, 'update'])->name('sektor.update');
        Route::delete('sektor/{sektor}', [\App\Http\Controllers\Admin\SektorUnitController::class, 'destroy'])->name('sektor.destroy');
        Route::get('anggota-jemaat-export', [AnggotaJemaatController::class, 'export'])->name('anggota-jemaat.export');
        Route::get('anggota-jemaat-import', [AnggotaJemaatController::class, 'showImportForm'])->name('anggota-jemaat.import-form');
        Route::post('anggota-jemaat-import', [AnggotaJemaatController::class, 'import'])->name('anggota-jemaat.import');


        // Atestasi (pindah keanggotaan) mengikuti hak akses data anggota.
        Route::controller(\App\Http\Controllers\Admin\AtestasiController::class)->prefix('atestasi')->name('atestasi.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('{atestasi}', 'show')->whereNumber('atestasi')->name('show');
            Route::get('{atestasi}/cetak', 'cetak')->whereNumber('atestasi')->name('cetak');
            Route::post('{atestasi}/terima', 'terima')->whereNumber('atestasi')->name('terima');
            Route::post('{atestasi}/tolak', 'tolak')->whereNumber('atestasi')->name('tolak');
            Route::post('{atestasi}/batal', 'batal')->whereNumber('atestasi')->name('batal');
        });
    });

    // ---------------- PELAYANAN KATEGORIAL (WADAH) ----------------
    Route::prefix('wadah')->name('wadah.')->middleware(Akses::role('wadah'))->group(function () {
        Route::get('/', [\App\Http\Controllers\Admin\WadahRingkasanController::class, 'index'])->name('ringkasan');
        Route::get('anggota', [\App\Http\Controllers\Admin\WadahAnggotaController::class, 'index'])->name('anggota.index');
        Route::get('anggota/csv', [\App\Http\Controllers\Admin\WadahAnggotaController::class, 'csv'])->name('anggota.csv');
        Route::resource('kegiatan', \App\Http\Controllers\Admin\WadahKegiatanController::class)->except(['show']);
        Route::get('laporan', [\App\Http\Controllers\Admin\WadahLaporanController::class, 'index'])->name('laporan.index');
        Route::get('laporan/cetak', [\App\Http\Controllers\Admin\WadahLaporanController::class, 'cetak'])->name('laporan.cetak');
        // Master jenis wadah: tingkat sinode, dikelola Bidang 1.
        Route::resource('jenis', \App\Http\Controllers\Admin\JenisWadahController::class)->only(['index', 'store', 'update', 'destroy'])
            ->parameters(['jenis' => 'jenis'])->middleware('role:'.implode('|', Akses::MODUL['wadah_master']));
        Route::get('statistik/cetak', [WadahStatistikController::class, 'print'])->name('statistik.print');
        Route::get('statistik', [WadahStatistikController::class, 'index'])->name('statistik.index');
        Route::resource('pengurus', WadahKategorialPengurusController::class)->except(['show'])->parameters(['pengurus' => 'pengurus']);
        Route::get('program/get-parents', [WadahProgramKerjaController::class, 'getParentPrograms'])->name('program.get-parents');
        Route::resource('program', WadahProgramKerjaController::class)->except(['show']);
        Route::get('anggaran/get-programs', [WadahAnggaranController::class, 'getPrograms'])->name('anggaran.get-programs');
        Route::resource('anggaran', WadahAnggaranController::class);
        Route::post('transaksi', [WadahTransaksiController::class, 'store'])->name('transaksi.store');
        Route::put('transaksi/{transaksi}', [WadahTransaksiController::class, 'update'])->name('transaksi.update');
        Route::delete('transaksi/{transaksi}', [WadahTransaksiController::class, 'destroy'])->name('transaksi.destroy');
    });

    // ---------------- BIDANG 3: KEPEGAWAIAN ----------------
    Route::prefix('kepegawaian')->name('kepegawaian.')->group(function () {
        Route::middleware(Akses::role('pegawai_kelola'))->group(function () {
            Route::get('pegawai-export', [PegawaiController::class, 'export'])->name('pegawai.export');
            Route::get('pegawai-import', [PegawaiController::class, 'showImportForm'])->name('pegawai.import-form');
            Route::post('pegawai-import', [PegawaiController::class, 'import'])->name('pegawai.import');
            Route::get('pegawai/create', [PegawaiController::class, 'create'])->name('pegawai.create');
            Route::post('pegawai', [PegawaiController::class, 'store'])->name('pegawai.store');
            Route::get('pegawai/{pegawai}/edit', [PegawaiController::class, 'edit'])->name('pegawai.edit');
            Route::put('pegawai/{pegawai}', [PegawaiController::class, 'update'])->name('pegawai.update');
            Route::delete('pegawai/{pegawai}', [PegawaiController::class, 'destroy'])->name('pegawai.destroy');

            Route::post('keluarga', [KeluargaPegawaiController::class, 'store'])->name('keluarga.store');
            Route::put('keluarga/{keluarga}', [KeluargaPegawaiController::class, 'update'])->name('keluarga.update');
            Route::delete('keluarga/{keluarga}', [KeluargaPegawaiController::class, 'destroy'])->name('keluarga.destroy');
            Route::post('pendidikan', [RiwayatPendidikanController::class, 'store'])->name('pendidikan.store');
            Route::put('pendidikan/{pendidikan}', [RiwayatPendidikanController::class, 'update'])->name('pendidikan.update');
            Route::delete('pendidikan/{pendidikan}', [RiwayatPendidikanController::class, 'destroy'])->name('pendidikan.destroy');
            Route::post('sk', [RiwayatSkController::class, 'store'])->name('sk.store');
            Route::put('sk/{sk}', [RiwayatSkController::class, 'update'])->name('sk.update');
            Route::delete('sk/{sk}', [RiwayatSkController::class, 'destroy'])->name('sk.destroy');
            Route::get('pegawai/{pegawai}/mutasi/create', [MutasiPendetaController::class, 'create'])->name('pegawai.mutasi.create');
        });

        // Sirkulasi kepegawaian (PP No. 4 Pasal 7–11): peta masa tugas, Daftar Urut Golongan, usulan mutasi MPK → MPS.
        Route::middleware(Akses::role('pegawai_lihat'))->group(function () {
            Route::get('sirkulasi', [\App\Http\Controllers\Admin\SirkulasiController::class, 'index'])->name('sirkulasi');
            Route::get('sirkulasi/cetak', [\App\Http\Controllers\Admin\SirkulasiController::class, 'cetak'])->name('sirkulasi.cetak');
            Route::get('daftar-urut-golongan', [\App\Http\Controllers\Admin\SirkulasiController::class, 'dug'])->name('dug');
        });
        Route::middleware(Akses::role('mutasi_usul'))->group(function () {
            Route::get('usulan-mutasi', [\App\Http\Controllers\Admin\SirkulasiController::class, 'usulan'])->name('usulan');
            Route::get('pegawai/{pegawai}/usulan-mutasi', [\App\Http\Controllers\Admin\SirkulasiController::class, 'buatUsulan'])->name('usulan.create');
            Route::post('pegawai/{pegawai}/usulan-mutasi', [\App\Http\Controllers\Admin\SirkulasiController::class, 'simpanUsulan'])->name('usulan.store');
            Route::post('usulan-mutasi/{usulan}/batal', [\App\Http\Controllers\Admin\SirkulasiController::class, 'batalUsulan'])->name('usulan.batal');
        });
        Route::post('usulan-mutasi/{usulan}/tolak', [\App\Http\Controllers\Admin\SirkulasiController::class, 'tolakUsulan'])->middleware(Akses::role('pegawai_kelola'))->name('usulan.tolak');

        Route::middleware(Akses::role('pegawai_lihat'))->group(function () {
            Route::get('pegawai', [PegawaiController::class, 'index'])->name('pegawai.index');
            Route::get('pegawai/{pegawai}', [PegawaiController::class, 'show'])->name('pegawai.show');
            Route::get('pegawai/{pegawai}/print', [PegawaiController::class, 'print'])->name('pegawai.print');
        });
    });

    Route::middleware(Akses::role('pegawai_kelola'))->group(function () {
        Route::post('mutasi/pegawai/{pegawai}', [MutasiPendetaController::class, 'store'])->name('mutasi.store');
        Route::resource('mutasi', MutasiPendetaController::class)->except(['create', 'store']);
    });

    // ---------------- BIDANG 2: PERBENDAHARAAN & ASET ----------------
    Route::prefix('perbendaharaan')->name('perbendaharaan.')->group(function () {
        // Tutup buku: pemilik buku menutup, Bidang 2 membuka kembali (diperiksa di controller).
        Route::middleware('role:Super Admin|Admin Bidang 1|Admin Bidang 2|Admin Klasis|Admin Jemaat')->group(function () {
            Route::post('tutup-buku', [\App\Http\Controllers\Admin\TutupBukuController::class, 'tutup'])->name('tutup-buku.tutup');
            Route::post('tutup-buku/buka', [\App\Http\Controllers\Admin\TutupBukuController::class, 'buka'])->name('tutup-buku.buka');
        });
        Route::middleware(Akses::role('aset'))->group(function () {
            Route::get('aset/cetak-semua', [AsetController::class, 'cetakSemua'])->name('aset.cetak-semua');
            Route::get('aset/{aset}/cetak', [AsetController::class, 'cetakLabel'])->name('aset.cetak');
            Route::resource('aset', AsetController::class);
        });

        Route::post('mata-anggaran/templat', [MataAnggaranController::class, 'templat'])->middleware(Akses::role('mata_anggaran'))->name('mata-anggaran.templat');
        Route::resource('mata-anggaran', MataAnggaranController::class)->except(['show'])->middleware(Akses::role('mata_anggaran'));

        // Pemantauan laporan bulanan jemaat/klasis (PP No. 5 Pasal 5) — kantor sinode & klasis.
        Route::get('laporan/pemantauan', [LaporanController::class, 'pemantauan'])->middleware(Akses::role('keuangan_pantau'))->name('laporan.pemantauan');

        Route::middleware(Akses::role('keuangan_induk'))->group(function () {
            Route::post('anggaran/ajukan', [AnggaranIndukController::class, 'ajukan'])->name('anggaran.ajukan');
            Route::post('anggaran/putuskan', [AnggaranIndukController::class, 'putuskan'])->name('anggaran.putuskan');
            Route::resource('anggaran', AnggaranIndukController::class)->only(['index', 'create', 'store', 'destroy']);
            Route::resource('transaksi', TransaksiIndukController::class)->except(['show']);
            Route::get('laporan/realisasi', [LaporanController::class, 'realisasi'])->name('laporan.realisasi');
            Route::get('laporan/gabungan', [LaporanController::class, 'gabungan'])->name('laporan.gabungan');
        });
    });

    Route::resource('keuangan-jemaat', KeuanganJemaatController::class)->only(['index', 'store', 'update', 'destroy'])->middleware(Akses::role('keuangan_jemaat'));

    // APB Jemaat: disusun Majelis Jemaat, ditetapkan Raker Jemaat, disahkan MPK (PP No. 5 Pasal 2–4).
    Route::middleware(Akses::role('keuangan_jemaat'))->prefix('anggaran-jemaat')->name('anggaran-jemaat.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Admin\AnggaranJemaatController::class, 'index'])->name('index');
        Route::get('susun', [\App\Http\Controllers\Admin\AnggaranJemaatController::class, 'susun'])->name('susun');
        Route::post('susun', [\App\Http\Controllers\Admin\AnggaranJemaatController::class, 'simpan'])->name('simpan');
        Route::post('ajukan', [\App\Http\Controllers\Admin\AnggaranJemaatController::class, 'ajukan'])->name('ajukan');
        Route::get('cetak', [\App\Http\Controllers\Admin\AnggaranJemaatController::class, 'cetak'])->name('cetak');
    });
    // Pengesahan oleh MPK diletakkan di luar awalan di atas supaya tidak tersembunyi dalam "mode baca".
    Route::post('pengesahan-apbj/{apb}', [\App\Http\Controllers\Admin\AnggaranJemaatController::class, 'putuskan'])
        ->middleware(Akses::role('keuangan_induk'))->whereNumber('apb')->name('anggaran-jemaat.putuskan');

    // ---------------- MANAJEMEN PENGGUNA ----------------
    // stop-impersonate harus bisa dipanggil oleh akun yang sedang "disamar".
    Route::post('users/stop-impersonate', [UserController::class, 'stopImpersonate'])->name('users.stop_impersonate');
    Route::middleware(Akses::role('pengguna'))->group(function () {
        Route::post('users/{id}/impersonate', [UserController::class, 'impersonate'])->whereNumber('id')->name('users.impersonate');
        Route::resource('users', UserController::class);
        Route::get('log-aktivitas', [\App\Http\Controllers\Admin\LogAktivitasController::class, 'index'])->name('aktivitas.index');
        Route::get('pemeriksaan', [\App\Http\Controllers\Admin\PemeriksaanController::class, 'index'])->name('pemeriksaan.index');
        Route::post('pemeriksaan/{kode}', [\App\Http\Controllers\Admin\PemeriksaanController::class, 'jalankan'])->where('kode', '[a-z-]+')->name('pemeriksaan.jalankan');
    });

    // ---------------- PELAPORAN ----------------
    Route::prefix('laporan')->name('laporan.')->middleware(Akses::role('laporan'))->group(function () {
        Route::get('renstra', [LaporanRenstraController::class, 'index'])->name('renstra.index');
        Route::get('renstra/cetak', [LaporanRenstraController::class, 'cetakPdf'])->name('renstra.print');
        Route::get('jiwa', [\App\Http\Controllers\Admin\LaporanJiwaController::class, 'index'])->name('jiwa.index');
        Route::get('jiwa/cetak', [\App\Http\Controllers\Admin\LaporanJiwaController::class, 'cetak'])->name('jiwa.cetak');
        Route::get('jiwa/csv', [\App\Http\Controllers\Admin\LaporanJiwaController::class, 'csv'])->name('jiwa.csv');
    });

    // ---------------- PORTAL PELAYANAN (PENDETA) ----------------
    Route::resource('jurnal', JurnalPelayananController::class)->only(['index', 'create', 'store', 'show'])->middleware(Akses::role('jurnal'));

    // Pemilihan Penatua & Diaken (PK 5).
    Route::prefix('pemilihan')->name('pemilihan.')->middleware(Akses::role('pemilihan'))->controller(\App\Http\Controllers\Admin\PemilihanMajelisController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::get('{pemilihan}', 'show')->name('show');
        Route::get('{pemilihan}/cetak/{jenis}', 'cetak')->name('cetak');
        Route::post('{pemilihan}/langkah', 'langkah')->name('langkah');
        Route::post('{pemilihan}/dps', 'perbaruiDps')->name('dps');
        Route::post('{pemilihan}/pemilih/{pemilih}', 'ubahPemilih')->name('pemilih');
        Route::post('{pemilihan}/panitia', 'panitia')->name('panitia');
        Route::post('{pemilihan}/calon', 'tambahCalon')->name('calon');
        Route::post('{pemilihan}/calon/{calon}', 'ubahCalon')->name('calon.ubah');
        Route::post('{pemilihan}/suara', 'suara')->name('suara');
    });

    // Laporan triwulan pelayanan & visitasi.
    Route::prefix('triwulan')->name('triwulan.')->middleware(Akses::role('triwulan'))->controller(\App\Http\Controllers\Admin\LaporanTriwulanController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'buat')->name('buat');
        Route::get('{triwulan}', 'show')->name('show');
        Route::put('{triwulan}', 'update')->name('update');
        Route::post('{triwulan}/periksa', 'periksa')->name('periksa');
        Route::get('{triwulan}/cetak', 'cetak')->name('cetak');
    });
    Route::prefix('visitasi')->name('visitasi.')->middleware(Akses::role('visitasi'))->controller(\App\Http\Controllers\Admin\VisitasiController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::get('{visitasi}', 'show')->name('show');
        Route::put('{visitasi}', 'update')->name('update');
        Route::delete('{visitasi}', 'destroy')->name('destroy');
        Route::get('{visitasi}/cetak', 'cetak')->name('cetak');
    });
    // Pemeriksaan BPP (PK 3).
    Route::prefix('bpp')->name('bpp.')->middleware(Akses::role('bpp'))->controller(\App\Http\Controllers\Admin\PemeriksaanBppController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::get('{bpp}', 'show')->name('show');
        Route::put('{bpp}', 'update')->name('update');
        Route::delete('{bpp}', 'destroy')->name('destroy');
        Route::get('{bpp}/cetak', 'cetak')->name('cetak');
        Route::post('{bpp}/temuan', 'temuan')->name('temuan');
        Route::post('{bpp}/temuan/{temuan}', 'tindakLanjut')->name('tindak-lanjut');
    });

    // Penggembalaan & Disiplin Gereja (PK 1): kewenangan per tahap diatur di controller.
    Route::prefix('disiplin')->name('disiplin.')->middleware(Akses::role('disiplin'))->group(function () {
        Route::get('/', [DisiplinGerejaController::class, 'index'])->name('index');
        Route::get('baru', [DisiplinGerejaController::class, 'create'])->name('create');
        Route::post('/', [DisiplinGerejaController::class, 'store'])->name('store');
        Route::get('{disiplin}', [DisiplinGerejaController::class, 'show'])->name('show');
        Route::get('{disiplin}/cetak', [DisiplinGerejaController::class, 'cetak'])->name('cetak');
        Route::post('{disiplin}/putuskan', [DisiplinGerejaController::class, 'putuskan'])->name('putuskan');
        Route::post('{disiplin}/perpanjang', [DisiplinGerejaController::class, 'perpanjang'])->name('perpanjang');
        Route::post('{disiplin}/pulihkan', [DisiplinGerejaController::class, 'pulihkan'])->name('pulihkan');
        Route::delete('{disiplin}', [DisiplinGerejaController::class, 'destroy'])->name('destroy');
    });

    Route::middleware(Akses::role('bursa'))->group(function () {
        Route::get('bursa/{bursa}/download', [MateriKhotbahController::class, 'download'])->name('bursa.download');
        Route::resource('bursa', MateriKhotbahController::class)->except(['show']);
        Route::get('bursa-transaksi', [TransaksiMateriController::class, 'index'])->name('bursa.transaksi.index');
        Route::post('bursa-transaksi', [TransaksiMateriController::class, 'store'])->name('bursa.transaksi.store');
        Route::put('bursa-transaksi/{transaksi}', [TransaksiMateriController::class, 'update'])->name('bursa.transaksi.update');
    });
});

Route::middleware(['auth', 'berperan'])->group(function () {
    // Daftar jemaat per klasis untuk dropdown bertingkat (hanya pengguna yang sudah login).
    Route::get('/api/jemaat-by-klasis/{klasisId}', function ($klasisId) {
        return response()->json(
            Jemaat::where('klasis_id', $klasisId)->orderBy('nama_jemaat')->get(['id', 'nama_jemaat'])
        );
    })->whereNumber('klasisId')->name('api.jemaat.by.klasis');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
});

require __DIR__.'/auth.php';
