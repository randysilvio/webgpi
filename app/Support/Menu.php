<?php

namespace App\Support;

use App\Models\Post;
use App\Models\Setting;
use App\Models\SuratMasuk;
use App\Models\TransaksiMateri;
use Illuminate\Support\Facades\Route;

/**
 * Struktur menu sidebar. Sebuah item tampil bila server mengizinkan (App\Support\Akses::MODUL),
 * sehingga menu selalu sama dengan hak akses sebenarnya (satu sumber, tanpa pengaturan terpisah).
 */
class Menu
{
    public static function grup(): array
    {
        return [
            [
                'judul' => null,
                'item' => [
                    ['label' => 'Beranda', 'ikon' => 'house', 'route' => 'admin.dashboard', 'aktif' => 'admin.dashboard'],
                    ['label' => 'Buku Panduan', 'ikon' => 'book-open', 'route' => 'admin.panduan.index', 'aktif' => 'admin.panduan.*'],
                ],
            ],
            [
                'judul' => 'Data Jemaat',
                'ikon' => 'book-user',
                'item' => [
                    ['label' => 'Anggota Jemaat', 'ikon' => 'users', 'route' => 'admin.anggota-jemaat.index', 'aktif' => 'admin.anggota-jemaat.*', 'akses' => 'anggota'],
                    ['label' => 'Sensus & Pembaruan Data', 'ikon' => 'clipboard-check', 'route' => 'admin.sensus.index', 'aktif' => 'admin.sensus.*', 'akses' => 'sensus', 'lencana' => 'sensus'],
                    ['label' => 'Pindah & Atestasi', 'ikon' => 'arrow-right-left', 'route' => 'admin.atestasi.index', 'aktif' => 'admin.atestasi.*', 'akses' => 'anggota', 'lencana' => 'atestasi'],
                    ['label' => 'Sektor & Unit', 'ikon' => 'map-pin', 'route' => 'admin.sektor.index', 'aktif' => 'admin.sektor.*', 'akses' => 'anggota'],
                    ['label' => 'Jemaat', 'ikon' => 'church', 'route' => 'admin.jemaat.index', 'aktif' => 'admin.jemaat.*', 'akses' => 'jemaat_lihat'],
                    ['label' => 'Klasis', 'ikon' => 'map', 'route' => 'admin.klasis.index', 'aktif' => 'admin.klasis.*', 'akses' => 'klasis_lihat'],
                    ['label' => 'Struktur Organisasi', 'ikon' => 'network', 'route' => 'admin.struktur.index', 'aktif' => 'admin.struktur.*', 'akses' => 'struktur'],
                ],
            ],
            [
                'judul' => 'Pelayanan',
                'ikon' => 'church',
                'item' => [
                    ['label' => 'Baptisan', 'ikon' => 'droplet', 'route' => 'admin.sakramen.baptis.index', 'aktif' => 'admin.sakramen.baptis.*', 'akses' => 'sakramen'],
                    ['label' => 'Sidi', 'ikon' => 'book-open-check', 'route' => 'admin.sakramen.sidi.index', 'aktif' => 'admin.sakramen.sidi.*', 'akses' => 'sakramen'],
                    ['label' => 'Pernikahan', 'ikon' => 'gem', 'route' => 'admin.sakramen.nikah.index', 'aktif' => 'admin.sakramen.nikah.*', 'akses' => 'sakramen'],
                    ['label' => 'Pejabat Gerejawi', 'ikon' => 'user-check', 'route' => 'admin.tata-gereja.pejabat.index', 'aktif' => 'admin.tata-gereja.pejabat.*', 'akses' => 'tata_gereja'],
                    ['label' => 'Pemilihan Majelis', 'ikon' => 'vote', 'route' => 'admin.pemilihan.index', 'aktif' => 'admin.pemilihan.*', 'akses' => 'pemilihan', 'lencana' => 'pemilihan'],
                    ['label' => 'Sidang & Keputusan', 'ikon' => 'gavel', 'route' => 'admin.tata-gereja.sidang.index', 'aktif' => 'admin.tata-gereja.sidang.*', 'akses' => 'tata_gereja', 'lencana' => 'sidang'],
                    ['label' => 'Buku Rakersis', 'ikon' => 'book-text', 'route' => 'admin.buku-sidang.index', 'aktif' => 'admin.buku-sidang.*', 'akses' => 'buku_sidang'],
                ],
            ],
            [
                'judul' => 'Portal Pendeta',
                'ikon' => 'book-open-text',
                'item' => [
                    ['label' => 'Jurnal Pastoral', 'ikon' => 'notebook-text', 'route' => 'admin.jurnal.index', 'aktif' => 'admin.jurnal.*', 'akses' => 'jurnal'],
                    ['label' => 'Disiplin Gereja', 'ikon' => 'scale', 'route' => 'admin.disiplin.index', 'aktif' => 'admin.disiplin.*', 'akses' => 'disiplin', 'lencana' => 'disiplin'],
                    ['label' => 'Katalog Tata Ibadah', 'ikon' => 'library', 'route' => 'admin.bursa.index', 'aktif' => 'admin.bursa.index|admin.bursa.create|admin.bursa.edit', 'akses' => 'bursa'],
                    ['label' => 'Permohonan Unduhan', 'ikon' => 'file-down', 'route' => 'admin.bursa.transaksi.index', 'aktif' => 'admin.bursa.transaksi.*', 'akses' => 'bursa', 'lencana' => 'bursa'],
                ],
            ],
            [
                'judul' => 'Kategorial',
                'ikon' => 'users-round',
                'item' => [
                    ['label' => 'Ringkasan Wadah', 'ikon' => 'clipboard-list', 'route' => 'admin.wadah.ringkasan', 'aktif' => 'admin.wadah.ringkasan', 'akses' => 'wadah'],
                    ['label' => 'Anggota Wadah', 'ikon' => 'users', 'route' => 'admin.wadah.anggota.index', 'aktif' => 'admin.wadah.anggota.*', 'akses' => 'wadah'],
                    ['label' => 'Pengurus', 'ikon' => 'user-check', 'route' => 'admin.wadah.pengurus.index', 'aktif' => 'admin.wadah.pengurus.*', 'akses' => 'wadah'],
                    ['label' => 'Program Kerja', 'ikon' => 'list-checks', 'route' => 'admin.wadah.program.index', 'aktif' => 'admin.wadah.program.*', 'akses' => 'wadah'],
                    ['label' => 'Kegiatan', 'ikon' => 'calendar-days', 'route' => 'admin.wadah.kegiatan.index', 'aktif' => 'admin.wadah.kegiatan.*', 'akses' => 'wadah'],
                    ['label' => 'Anggaran & Kas Wadah', 'ikon' => 'wallet', 'route' => 'admin.wadah.anggaran.index', 'aktif' => 'admin.wadah.anggaran.*|admin.wadah.transaksi.*', 'akses' => 'wadah'],
                    ['label' => 'Laporan Keuangan Wadah', 'ikon' => 'file-text', 'route' => 'admin.wadah.laporan.index', 'aktif' => 'admin.wadah.laporan.*', 'akses' => 'wadah'],
                    ['label' => 'Statistik Kategorial', 'ikon' => 'chart-column', 'route' => 'admin.wadah.statistik.index', 'aktif' => 'admin.wadah.statistik.*', 'akses' => 'wadah'],
                    ['label' => 'Jenis Wadah', 'ikon' => 'list', 'route' => 'admin.wadah.jenis.index', 'aktif' => 'admin.wadah.jenis.*', 'akses' => 'wadah_master'],
                ],
            ],
            [
                'judul' => 'Keuangan',
                'ikon' => 'landmark',
                'item' => [
                    ['label' => 'Kas Jemaat', 'ikon' => 'wallet', 'route' => 'admin.keuangan-jemaat.index', 'aktif' => 'admin.keuangan-jemaat.*', 'akses' => 'keuangan_jemaat'],
                    ['label' => 'APB Jemaat', 'ikon' => 'calculator', 'route' => 'admin.anggaran-jemaat.index', 'aktif' => 'admin.anggaran-jemaat.*', 'akses' => 'keuangan_jemaat', 'lencana' => 'apb_jemaat'],
                    ['label' => 'Buku Kas Sinode/Klasis', 'ikon' => 'book-text', 'route' => 'admin.perbendaharaan.transaksi.index', 'aktif' => 'admin.perbendaharaan.transaksi.*', 'akses' => 'keuangan_induk'],
                    ['label' => 'Rencana Anggaran', 'ikon' => 'file-spreadsheet', 'route' => 'admin.perbendaharaan.anggaran.index', 'aktif' => 'admin.perbendaharaan.anggaran.*', 'akses' => 'keuangan_induk', 'lencana' => 'apb'],
                    ['label' => 'Pemantauan Laporan', 'ikon' => 'calendar-check', 'route' => 'admin.perbendaharaan.laporan.pemantauan', 'aktif' => 'admin.perbendaharaan.laporan.pemantauan', 'akses' => 'keuangan_pantau'],
                    ['label' => 'Pemeriksaan BPP', 'ikon' => 'file-search', 'route' => 'admin.bpp.index', 'aktif' => 'admin.bpp.*', 'akses' => 'bpp'],
                    ['label' => 'Aset & Inventaris', 'ikon' => 'archive', 'route' => 'admin.perbendaharaan.aset.index', 'aktif' => 'admin.perbendaharaan.aset.*', 'akses' => 'aset'],
                    ['label' => 'Kode Akun', 'ikon' => 'list-ordered', 'route' => 'admin.perbendaharaan.mata-anggaran.index', 'aktif' => 'admin.perbendaharaan.mata-anggaran.*', 'akses' => 'mata_anggaran'],
                ],
            ],
            [
                'judul' => 'Kepegawaian',
                'ikon' => 'briefcase',
                'item' => [
                    ['label' => 'Pegawai & Pendeta', 'ikon' => 'id-card', 'route' => 'admin.kepegawaian.pegawai.index', 'aktif' => 'admin.kepegawaian.pegawai.*|admin.kepegawaian.usulan.create', 'akses' => 'pegawai_lihat'],
                    ['label' => 'Sirkulasi Pegawai', 'ikon' => 'arrow-left-right', 'route' => 'admin.kepegawaian.sirkulasi', 'aktif' => 'admin.kepegawaian.sirkulasi*|admin.kepegawaian.usulan|admin.kepegawaian.dug', 'akses' => 'pegawai_lihat', 'lencana' => 'usulan_mutasi'],
                    ['label' => 'Mutasi', 'ikon' => 'file-pen-line', 'route' => 'admin.mutasi.index', 'aktif' => 'admin.mutasi.*', 'akses' => 'pegawai_kelola'],
                ],
            ],
            [
                'judul' => 'Persuratan',
                'ikon' => 'mail',
                'item' => [
                    ['label' => 'Surat Masuk', 'ikon' => 'inbox', 'route' => 'admin.e-office.surat-masuk.index', 'aktif' => 'admin.e-office.surat-masuk.*', 'akses' => 'surat', 'lencana' => 'surat'],
                    ['label' => 'Surat Keluar', 'ikon' => 'send', 'route' => 'admin.e-office.surat-keluar.index', 'aktif' => 'admin.e-office.surat-keluar.*', 'akses' => 'surat'],
                ],
            ],
            [
                'judul' => 'Laporan',
                'ikon' => 'file-text',
                'item' => [
                    ['label' => 'Laporan Triwulan', 'ikon' => 'clipboard-list', 'route' => 'admin.triwulan.index', 'aktif' => 'admin.triwulan.*', 'akses' => 'triwulan', 'lencana' => 'triwulan'],
                    ['label' => 'Visitasi', 'ikon' => 'route', 'route' => 'admin.visitasi.index', 'aktif' => 'admin.visitasi.*', 'akses' => 'visitasi'],
                    ['label' => 'Rekap Jiwa & Sentralisasi', 'ikon' => 'users', 'route' => 'admin.laporan.jiwa.index', 'aktif' => 'admin.laporan.jiwa.*', 'akses' => 'laporan'],
                    ['label' => 'Laporan Renstra', 'ikon' => 'chart-pie', 'route' => 'admin.laporan.renstra.index', 'aktif' => 'admin.laporan.renstra.*', 'akses' => 'laporan'],
                    ['label' => 'Laporan Keuangan', 'ikon' => 'file-spreadsheet', 'route' => 'admin.perbendaharaan.laporan.gabungan', 'aktif' => 'admin.perbendaharaan.laporan.gabungan', 'akses' => 'keuangan_induk'],
                    ['label' => 'Realisasi Anggaran', 'ikon' => 'chart-line', 'route' => 'admin.perbendaharaan.laporan.realisasi', 'aktif' => 'admin.perbendaharaan.laporan.realisasi', 'akses' => 'keuangan_induk'],
                ],
            ],
            [
                'judul' => 'Website',
                'ikon' => 'globe',
                'item' => [
                    ['label' => 'Berita', 'ikon' => 'newspaper', 'route' => 'admin.posts.index', 'aktif' => 'admin.posts.*', 'akses' => 'berita', 'lencana' => 'berita'],
                    ['label' => 'Tampilan & Popup', 'ikon' => 'monitor', 'route' => 'admin.tampilan', 'aktif' => 'admin.tampilan*|admin.popup.*', 'akses' => 'web'],
                    ['label' => 'Layanan', 'ikon' => 'list', 'route' => 'admin.services.index', 'aktif' => 'admin.services.*', 'akses' => 'web'],
                    ['label' => 'Pesan Masuk', 'ikon' => 'mail', 'route' => 'admin.messages', 'aktif' => 'admin.messages*', 'akses' => 'web', 'lencana' => 'pesan'],
                ],
            ],
            [
                'judul' => 'Sistem',
                'ikon' => 'settings',
                'item' => [
                    ['label' => 'Pengguna', 'ikon' => 'user-cog', 'route' => 'admin.users.index', 'aktif' => 'admin.users.*', 'akses' => 'pengguna'],
                    ['label' => 'Pengaturan', 'ikon' => 'sliders-horizontal', 'route' => 'admin.settings', 'aktif' => 'admin.settings', 'akses' => 'web'],
                    ['label' => 'Pemeriksaan Sistem', 'ikon' => 'shield-check', 'route' => 'admin.pemeriksaan.index', 'aktif' => 'admin.pemeriksaan.*', 'akses' => 'pengguna'],
                ],
            ],
        ];
    }

    /** Menu yang sudah disaring untuk pengguna saat ini. ($setting tidak lagi dipakai; dipertahankan untuk kompatibilitas.) */
    public static function untukPengguna(?Setting $setting = null): array
    {
        $hasil = [];
        foreach (static::grup() as $grup) {
            $items = array_values(array_filter($grup['item'], function ($item) {
                if (! Route::has($item['route'])) {
                    return false;
                }
                if (isset($item['akses']) && ! Akses::boleh($item['akses'])) {
                    return false;
                }

                return true;
            }));

            if ($items) {
                $hasil[] = ['judul' => $grup['judul'], 'ikon' => $grup['ikon'] ?? null, 'item' => $items];
            }
        }

        return $hasil;
    }

    public static function aktif(string $pola): bool
    {
        foreach (explode('|', $pola) as $p) {
            if (request()->routeIs($p)) {
                return true;
            }
        }

        return false;
    }

    /** Jumlah pekerjaan yang menunggu tindakan, ditampilkan sebagai lencana di menu. */
    public static function lencana(string $jenis): int
    {
        try {
            return match ($jenis) {
                'berita' => Akses::boleh('web') ? Post::where('status', 'pending')->count() : 0,
                'surat'  => Wilayah::scopeKolom(SuratMasuk::belumDidisposisi())->count(),
                'bursa'  => auth()->user()->hasAnyRole(['Super Admin', 'Admin Bidang 1'])
                    ? TransaksiMateri::where('status_pembayaran', 'Menunggu Verifikasi')->count() : 0,
                'pesan'  => \App\Models\Message::where('is_read', false)->count(),
                'atestasi' => Akses::bolehUbah('anggota')
                    ? Wilayah::scopeKolom(\App\Models\Atestasi::terbuka()->whereNotNull('jemaat_tujuan_id'), 'jemaat_tujuan_id', null)->count() : 0,
                'apb' => Wilayah::isSinode() && Akses::bolehUbah('keuangan_induk') && \App\Models\PengesahanApb::tersedia()
                    ? \App\Models\PengesahanApb::where('status', 'Diajukan')->count() : 0,
                'apb_jemaat' => \App\Http\Controllers\Admin\AnggaranJemaatController::jumlahMenunggu(),
                'sidang' => Akses::boleh('tata_gereja') ? \App\Http\Controllers\Admin\PersidanganController::jumlahMenunggu() : 0,
                'usulan_mutasi' => Akses::boleh('pegawai_kelola') && Sirkulasi::siap() ? \App\Models\UsulanMutasi::terbuka()->count() : 0,
                'sensus' => Akses::bolehUbah('sensus') && \App\Models\TautanKeluarga::tersedia()
                    ? Wilayah::scopeKolom(\App\Models\UsulanPerubahan::menunggu(), 'jemaat_id', null)->count() : 0,
                'pemilihan' => Wilayah::level() === 'klasis' && \App\Models\PemilihanMajelis::tersedia()
                    ? \App\Models\PemilihanMajelis::where('klasis_id', Wilayah::klasisId())->where('tahap', 'dpt_diajukan')->count() : 0,
                'triwulan' => Akses::boleh('triwulan') ? \App\Http\Controllers\Admin\LaporanTriwulanController::jumlahMenunggu() : 0,
                'disiplin' => Akses::boleh('disiplin') ? \App\Http\Controllers\Admin\DisiplinGerejaController::jumlahMenunggu() : 0,
                default  => 0,
            };
        } catch (\Throwable $e) {
            return 0;
        }
    }
}
