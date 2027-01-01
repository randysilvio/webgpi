<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Klasis;
use App\Models\Jemaat;
use App\Models\AnggotaJemaat;
use App\Models\AnggaranInduk;
use App\Models\Pegawai;
use App\Models\AsetGereja;
use App\Models\PopupAd;
use App\Models\TransaksiJemaat;
use App\Support\Akses;
use App\Support\BukuKas;
use App\Support\Menu;
use App\Support\Wilayah;
use Illuminate\Support\Facades\Route;

class DashboardController extends Controller
{
    public function index()
    {
        // Akun pengurus wadah hanya membuka modul wadah: berandanya Ringkasan Wadah.
        if (Wilayah::pengurusWadah()) {
            return redirect()->route('admin.wadah.ringkasan');
        }
        // Aplikasi Android (mode inti) memakai beranda pendataan yang ringan.
        if (\App\Support\Aplikasi::modeInti()) {
            return redirect()->route('admin.aplikasi');
        }
        $user = Auth::user();
        $level = Wilayah::level();
        $tahun = (int) date('Y');

        // 1. Statistik demografi (selalu dibatasi wilayah pengguna)
        $stats = ['klasis' => 0, 'jemaat' => 0, 'anggota' => 0, 'pegawai' => 0, 'aset' => 0];
        if ($level !== 'none') {
            $stats['klasis'] = match ($level) {
                'sinode' => Klasis::count(),
                default => 1,
            };
            $stats['jemaat'] = Wilayah::scopeKolom(Jemaat::query(), 'id', 'klasis_id')->count();
            // Aturan yang sama dengan daftar jemaat & Laporan Jiwa (isian manual untuk jemaat tanpa data anggota).
            $stats['anggota'] = \App\Support\Hitungan::totalJemaat(Wilayah::scopeKolom(Jemaat::query(), 'id', 'klasis_id'))->jiwa;
            if (Akses::boleh('pegawai_lihat')) {
                $stats['pegawai'] = Wilayah::scopeKolom(Pegawai::query()->where('status_aktif', 'Aktif'))->count();
            }
            if (Akses::boleh('aset')) {
                $stats['aset'] = Wilayah::scopeKolom(AsetGereja::query())->count();
            }
        }

        // 2. Ringkasan keuangan sesuai buku kas pengguna (tidak mencampur buku kantor lain)
        $keuangan = null;
        if (Akses::boleh('keuangan_induk') && $level !== 'none' && $level !== 'jemaat') {
            $buku = BukuKas::milikPengguna();
            $pos = BukuKas::scope(AnggaranInduk::with('mataAnggaran')->where('tahun_anggaran', $tahun), $buku)->get();
            $pendapatan = $pos->filter(fn ($i) => optional($i->mataAnggaran)->jenis === 'Pendapatan');
            $belanja = $pos->filter(fn ($i) => optional($i->mataAnggaran)->jenis === 'Belanja');
            // Realisasi langsung dari transaksi (termasuk transaksi di luar APB), sama dengan Laporan Realisasi.
            $realisasi = fn (string $jenis) => (float) BukuKas::scope(\App\Models\TransaksiInduk::query(), $buku)
                ->whereYear('tanggal_transaksi', $tahun)
                ->whereIn('mata_anggaran_id', \App\Models\MataAnggaran::withTrashed()->where('jenis', $jenis)->select('id'))
                ->sum('nominal');
            $keuangan = [
                'judul' => 'APB ' . BukuKas::nama($buku) . ' ' . $tahun,
                'target_pendapatan' => $pendapatan->sum('jumlah_target'),
                'realisasi_pendapatan' => $realisasi('Pendapatan'),
                'target_belanja' => $belanja->sum('jumlah_target'),
                'realisasi_belanja' => $realisasi('Belanja'),
                'route' => 'admin.perbendaharaan.laporan.realisasi',
            ];
        } elseif (Akses::boleh('keuangan_jemaat') && $level === 'jemaat') {
            $trx = TransaksiJemaat::where('jemaat_id', Wilayah::jemaatId());
            $saldo = (clone $trx)->selectRaw("SUM(CASE WHEN jenis_transaksi = 'Pemasukan' THEN nominal ELSE -nominal END) as total")->value('total') ?? 0;
            $bulanIni = (clone $trx)->whereYear('tanggal', $tahun)->whereMonth('tanggal', date('m'));
            $keuangan = [
                'judul' => 'Kas Jemaat',
                'saldo' => $saldo,
                'masuk_bulan_ini' => (clone $bulanIni)->where('jenis_transaksi', 'Pemasukan')->sum('nominal'),
                'keluar_bulan_ini' => (clone $bulanIni)->where('jenis_transaksi', 'Pengeluaran')->sum('nominal'),
                'route' => 'admin.keuangan-jemaat.index',
            ];
        }

        // 3. Hal yang perlu ditindaklanjuti (hanya yang ada isinya)
        $tugas = collect([
            ['label' => 'Surat masuk belum didisposisi', 'ikon' => 'inbox', 'jumlah' => Akses::boleh('surat') ? Menu::lencana('surat') : 0, 'url' => Route::has('admin.e-office.surat-masuk.index') ? route('admin.e-office.surat-masuk.index', ['status' => 'menunggu']) : null],
            ['label' => 'Berita menunggu persetujuan', 'ikon' => 'newspaper', 'jumlah' => Menu::lencana('berita'), 'url' => Route::has('admin.posts.index') ? route('admin.posts.index', ['status' => 'pending']) : null],
            ['label' => 'Permohonan unduhan tata ibadah', 'ikon' => 'file-check-2', 'jumlah' => Menu::lencana('bursa'), 'url' => Route::has('admin.bursa.transaksi.index') ? route('admin.bursa.transaksi.index') : null],
            ['label' => 'Atestasi masuk menunggu diterima', 'ikon' => 'arrow-right-left', 'jumlah' => Menu::lencana('atestasi'), 'url' => Route::has('admin.atestasi.index') ? route('admin.atestasi.index', ['arah' => 'masuk']) : null],
            ['label' => 'Pesan dari situs belum dibaca', 'ikon' => 'mail', 'jumlah' => Akses::boleh('web') ? Menu::lencana('pesan') : 0, 'url' => Route::has('admin.messages') ? route('admin.messages') : null],
        ])->filter(fn ($t) => $t['jumlah'] > 0 && $t['url']);

        // 4. Aksi cepat sesuai wewenang
        $aksi = collect([
            ['label' => 'Tambah Anggota', 'ikon' => 'user-plus', 'route' => 'admin.anggota-jemaat.create', 'boleh' => Akses::bolehUbah('anggota') && $user->can('create anggota jemaat')],
            ['label' => 'Catat Baptisan', 'ikon' => 'droplet', 'route' => 'admin.sakramen.baptis.create', 'boleh' => Akses::bolehUbah('sakramen')],
            ['label' => 'Catat Sidi', 'ikon' => 'book-open-check', 'route' => 'admin.sakramen.sidi.create', 'boleh' => Akses::bolehUbah('sakramen')],
            ['label' => 'Catat Pernikahan', 'ikon' => 'heart-handshake', 'route' => 'admin.sakramen.nikah.create', 'boleh' => Akses::bolehUbah('sakramen')],
            ['label' => 'Tulis Jurnal Pelayanan', 'ikon' => 'notebook-pen', 'route' => 'admin.jurnal.create', 'boleh' => $user->hasRole('Pendeta')],
            ['label' => 'Catat Kas Jemaat', 'ikon' => 'wallet-cards', 'route' => 'admin.keuangan-jemaat.index', 'boleh' => $user->hasRole('Admin Jemaat')],
            ['label' => 'Catat Transaksi Kas', 'ikon' => 'receipt', 'route' => 'admin.perbendaharaan.transaksi.create', 'boleh' => Akses::bolehUbah('keuangan_induk') && in_array($level, ['sinode', 'klasis'], true)],
            ['label' => 'Agenda Surat Masuk', 'ikon' => 'mail-plus', 'route' => 'admin.e-office.surat-masuk.create', 'boleh' => Akses::boleh('surat')],
            ['label' => 'Daftarkan Jemaat', 'ikon' => 'church', 'route' => 'admin.jemaat.create', 'boleh' => Akses::boleh('jemaat_tambah')],
            ['label' => 'Registrasi Pegawai', 'ikon' => 'id-card', 'route' => 'admin.kepegawaian.pegawai.create', 'boleh' => Akses::boleh('pegawai_kelola')],
            ['label' => 'Tulis Berita', 'ikon' => 'pen-line', 'route' => 'admin.posts.create', 'boleh' => Akses::boleh('berita')],
        ])->filter(fn ($a) => $a['boleh'] && Route::has($a['route']))->take(8);

        // 5. Pegawai yang akan pensiun dalam 12 bulan (dibatasi wilayah)
        $pensiunAkanDatang = collect();
        if (Akses::boleh('pegawai_lihat')) {
            $pensiunAkanDatang = Wilayah::scopeKolom(
                Pegawai::where('status_aktif', 'Aktif')->whereBetween('tanggal_pensiun', [now(), now()->addYear()])
            )->orderBy('tanggal_pensiun')->take(5)->get();
        }

        // 6. Popup pengumuman ditampilkan bergilir di view (App\Support\Tema::popup('admin')).
        $activePopup = null;

        $tampilPeta = in_array($level, ['sinode', 'klasis'], true);

        // 7. Pengingat pelayanan dari data warga (kantor jemaat/klasis)
        $pengingat = \App\Support\Pengingat::ringkasan();
        $ulangTahun = \App\Support\Pengingat::ulangTahun();
        $hutNikah = \App\Support\Pengingat::hutNikah();

        return view('admin.dashboard', compact('stats', 'keuangan', 'tugas', 'aksi', 'pensiunAkanDatang', 'activePopup', 'level', 'tampilPeta', 'pengingat', 'ulangTahun', 'hutNikah'));
    }

    public function petaWidget(Request $request)
    {
        // Peta wilayah pelayanan: kantor sinode melihat semua klasis, kantor klasis melihat klasisnya.
        // ?klasis=ID menampilkan satu klasis saja (dipakai di halaman detail klasis).
        // ?print=1 mencetak; tambah &lingkup=papua agar satu klasis dicetak di atas peta Papua utuh.
        $klasis = collect();
        $level = Wilayah::level();
        if (in_array($level, ['sinode', 'klasis'], true)) {
            $query = Klasis::withCount('jemaat')->with('jemaat')->orderBy('kode_klasis');
            if ($level === 'klasis') {
                $query->whereKey(Wilayah::klasisId());
            }
            if ($request->filled('klasis')) {
                $query->whereKey((int) $request->input('klasis'));
            }
            $klasis = $query->get();
        }

        $bisaAtur = (bool) $request->user()?->hasAnyRole(['Super Admin', 'Admin Bidang 3']);
        $petaKlasis = \App\Support\PetaWilayah::data($klasis, $bisaAtur);
        $isPrint = $request->has('print');
        $satuKlasis = ($request->filled('klasis') || $level === 'klasis') && $klasis->count() === 1 ? $klasis->first() : null;
        $papuaUtuh = ! $satuKlasis || $request->input('lingkup') === 'papua';
        $kop = $satuKlasis ? \App\Support\Kop::untuk(null, $satuKlasis) : \App\Support\Kop::wilayahPengguna();

        return view('admin.peta_widget', compact('petaKlasis', 'isPrint', 'satuKlasis', 'papuaUtuh', 'kop'));
    }
}