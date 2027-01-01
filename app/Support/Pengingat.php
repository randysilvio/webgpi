<?php

namespace App\Support;

use App\Models\AnggotaJemaat;
use App\Models\Atestasi;
use App\Models\SakramenNikah;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Pengingat pelayanan untuk kantor jemaat/klasis, diambil dari data yang sudah ada.
 * Setiap pengingat punya kode yang juga dipakai sebagai filter daftar anggota
 * (?perlu=kode), sehingga satu klik langsung membuka warga yang dimaksud.
 */
class Pengingat
{
    public const HARI = 7;

    public const USIA_SIDI = 17;

    /** kode => [label, ikon] */
    public const JENIS = [
        'ultah'         => ['Ulang tahun 7 hari ke depan', 'cake'],
        'belum_sidi'    => ['Warga 17 tahun ke atas belum sidi (calon katekisasi)', 'book-open-check'],
        'belum_baptis'  => ['Warga belum tercatat baptis', 'droplet'],
        'tanpa_sektor'  => ['Warga belum punya sektor/unit pelayanan', 'map-pin-off'],
        'tamu_lama'     => ['Jemaat tamu lebih dari '.AnggotaJemaat::BATAS_TAMU_BULAN.' bulan, perlu didata sebagai anggota', 'user-plus'],
        'belum_lengkap' => ['Data warga belum lengkap (tanggal lahir / jenis kelamin)', 'file-warning'],
        'nik_salah'     => ['NIK tidak cocok dengan tanggal lahir / jenis kelamin, atau bukan 16 angka', 'id-card'],
    ];

    /** Tanggal (bulan-hari) dalam rentang pengingat, mulai hari ini. */
    public static function tanggalMendatang(): array
    {
        $hasil = [];
        for ($i = 0; $i < self::HARI; $i++) {
            $hasil[] = now()->addDays($i)->format('m-d');
        }

        return $hasil;
    }

    /** Terapkan filter pengingat pada query anggota. */
    public static function terapkan(Builder $q, string $kode): Builder
    {
        $dewasa = now()->subYears(self::USIA_SIDI)->toDateString();

        return match ($kode) {
            'ultah' => $q->aktif()->whereNotNull('tanggal_lahir')
                ->whereRaw("DATE_FORMAT(tanggal_lahir, '%m-%d') IN (".implode(',', array_fill(0, self::HARI, '?')).')', static::tanggalMendatang()),
            'belum_sidi' => $q->dihitung()->whereNull('tanggal_sidi')->whereNotNull('tanggal_lahir')->where('tanggal_lahir', '<=', $dewasa),
            'belum_baptis' => $q->dihitung()->whereNull('tanggal_baptis'),
            'tanpa_sektor' => $q->aktif()->where(fn ($w) => $w->whereNull('sektor_pelayanan')->orWhere('sektor_pelayanan', '')
                ->orWhereNull('unit_pelayanan')->orWhere('unit_pelayanan', '')),
            'tamu_lama' => $q->aktif()->where('kategori_keanggotaan', 'Jemaat Tamu')
                ->whereRaw('COALESCE(tanggal_masuk_jemaat, DATE(created_at)) < ?', [now()->subMonths(AnggotaJemaat::BATAS_TAMU_BULAN)->toDateString()]),
            'belum_lengkap' => $q->aktif()->where(fn ($w) => $w->whereNull('tanggal_lahir')->orWhereNull('jenis_kelamin')->orWhere('jenis_kelamin', '')),
            'nik_salah' => $q->aktif()->whereRaw(Nik::sqlBermasalah()),
            default => $q,
        };
    }

    /** Jumlah per pengingat di wilayah pengguna (hanya yang ada isinya). */
    public static function ringkasan(): Collection
    {
        return static::pelayanan()->merge(static::atestasiLama())->merge(static::gerejawi())->merge(static::masaJabatan())->merge(static::keuangan())->values();
    }

    /**
     * Masa jabatan yang berakhir tahun ini atau sudah lewat. Hanya mengingatkan: pergantian tetap diputuskan kantor.
     */
    public static function masaJabatan(): Collection
    {
        $daftar = collect();
        $level = Wilayah::level();
        if (! in_array($level, ['jemaat', 'klasis', 'sinode'], true)) {
            return $daftar;
        }
        try {
            // Majelis Jemaat dipilih di jemaat; klasis ikut memantau jemaatnya.
            if ($level !== 'sinode' && Akses::boleh('tata_gereja')) {
                $q = \App\Models\PejabatGerejawi::query()->habis();
                Wilayah::scopeRelasi($q, 'anggotaJemaat');
                if ($n = $q->count()) {
                    $daftar->push(['kode' => 'masa_pejabat', 'label' => 'Masa jabatan Penatua/Diaken berakhir tahun ini atau sudah lewat', 'ikon' => 'calendar-x',
                        'jumlah' => $n, 'url' => route('admin.tata-gereja.pejabat.index', ['habis' => 1])]);
                }
            }
            if (Akses::boleh('struktur') && \App\Models\StrukturOrganisasi::tersedia()) {
                if ($level === 'jemaat' && ! Kop::pejabat('jemaat', 'Ketua', null, Wilayah::jemaatId())) {
                    $daftar->push(['kode' => 'kmj_kosong', 'label' => 'Ketua Majelis Jemaat belum ditetapkan; namanya kosong pada tanda tangan surat', 'ikon' => 'user-x',
                        'jumlah' => 1, 'url' => route('admin.struktur.index')]);
                }
                $n = \App\Models\StrukturOrganisasi::lingkup($level, Wilayah::klasisId(), Wilayah::jemaatId())->where('aktif', true)
                    ->where(fn ($q) => $q->whereNotNull('pegawai_id')->orWhereNotNull('anggota_jemaat_id')->orWhere('nama_manual', '<>', ''))
                    ->where('periode_selesai', '<=', now()->year)->count();
                if ($n) {
                    $daftar->push(['kode' => 'masa_struktur', 'label' => 'Jabatan di struktur organisasi berakhir tahun ini atau sudah lewat', 'ikon' => 'calendar-x',
                        'jumlah' => $n, 'url' => route('admin.struktur.index')]);
                }
            }
        } catch (\Throwable $e) {
            report($e);
        }

        return $daftar;
    }

    /** Atestasi yang belum dijawab jemaat tujuan: diingatkan ke jemaat asal agar menghubungi jemaat tujuan. */
    private static function atestasiLama(): Collection
    {
        if (Wilayah::level() !== 'jemaat' || ! Akses::boleh('anggota')) {
            return collect();
        }
        $n = Atestasi::terbuka()->where('jemaat_asal_id', Wilayah::jemaatId())
            ->where('created_at', '<', now()->subDays(Atestasi::HARI_LAMA))->count();

        return $n ? collect([['kode' => 'atestasi_lama', 'label' => 'Atestasi keluar belum dijawab jemaat tujuan lebih dari '.Atestasi::HARI_LAMA.' hari', 'ikon' => 'arrow-right-left',
            'jumlah' => $n, 'url' => route('admin.atestasi.index', ['arah' => 'keluar', 'status' => 'diajukan'])]]) : collect();
    }

    /** Pengingat tata gereja: disiplin, sektor, pemilihan majelis, visitasi. */
    public static function gerejawi(): Collection
    {
        $daftar = collect();
        try {
            if (Akses::boleh('disiplin') && \App\Models\DisiplinGereja::tersedia()) {
                $n = \App\Http\Controllers\Admin\DisiplinGerejaController::jumlahMenunggu();
                if ($n) {
                    $daftar->push(['kode' => 'disiplin_masuk', 'label' => 'Keputusan disiplin gereja menunggu keputusan Anda', 'ikon' => 'shield-alert',
                        'jumlah' => $n, 'url' => route('admin.disiplin.index', ['tampil' => 'menunggu'])]);
                }
                // Tenggang waktu habis: perlu evaluasi (pulihkan/perpanjang) oleh badan yang menetapkan.
                $q = \App\Models\DisiplinGereja::whereIn('status', \App\Models\DisiplinGereja::BERJALAN)->where('selesai', '<', now()->toDateString());
                $level = Wilayah::level();
                if ($level === 'jemaat' && auth()->user()->hasRole('Pendeta')) {
                    $q->where('subjek', 'anggota')->where('jemaat_id', Wilayah::jemaatId());
                } elseif ($level === 'klasis') {
                    $q->where('subjek', 'pegawai')->where('klasis_id', Wilayah::klasisId());
                } elseif (! auth()->user()->hasAnyRole(['Super Admin', 'Admin Sinode'])) {
                    $q->whereRaw('1 = 0');
                }
                if ($n = $q->count()) {
                    $daftar->push(['kode' => 'disiplin_evaluasi', 'label' => 'Masa disiplin berakhir — evaluasi: pulihkan atau perpanjang', 'ikon' => 'shield-alert',
                        'jumlah' => $n, 'url' => route('admin.disiplin.index')]);
                }
            }

            $level = Wilayah::level();

            // Laporan triwulan: milik sendiri belum dikirim (setelah triwulan berakhir) & laporan masuk perlu diperiksa.
            if (Akses::boleh('triwulan') && \App\Models\LaporanTriwulan::tersedia()) {
                [$t, $tw] = \App\Models\LaporanTriwulan::wajibSekarang();
                $milik = match ($level) {
                    'jemaat' => ['lingkup' => 'jemaat', 'jemaat_id' => Wilayah::jemaatId()],
                    'klasis' => ['lingkup' => 'klasis', 'klasis_id' => Wilayah::klasisId(), 'jemaat_id' => null],
                    default => null,
                };
                if ($milik) {
                    $l = \App\Models\LaporanTriwulan::milik($milik)->where('tahun', $t)->where('triwulan', $tw)->first();
                    if (! $l || in_array($l->status, ['Draft', 'Dikembalikan'], true)) {
                        $batas = \App\Models\LaporanTriwulan::batas($t, $tw);
                        $daftar->push(['kode' => 'triwulan', 'label' => 'Laporan triwulan '.['I', 'II', 'III', 'IV'][$tw - 1].' '.$t.($l && $l->status === 'Dikembalikan' ? ' dikembalikan untuk diperbaiki' : ' siap dilengkapi dan dikirim (batas '.$batas->translatedFormat('d M').')'),
                            'ikon' => 'clipboard-list', 'jumlah' => 1, 'url' => route('admin.triwulan.index')]);
                    }
                }
                if ($n = \App\Http\Controllers\Admin\LaporanTriwulanController::jumlahMenunggu()) {
                    $daftar->push(['kode' => 'triwulan_masuk', 'label' => 'Laporan triwulan masuk perlu diperiksa', 'ikon' => 'clipboard-list', 'jumlah' => $n, 'url' => route('admin.triwulan.index')]);
                }
            }

            // Pemilihan majelis: DPT menunggu pengesahan MPK.
            if ($level === 'klasis' && Akses::boleh('pemilihan') && \App\Models\PemilihanMajelis::tersedia()) {
                if ($n = \App\Models\PemilihanMajelis::where('klasis_id', Wilayah::klasisId())->where('tahap', 'dpt_diajukan')->count()) {
                    $daftar->push(['kode' => 'dpt_masuk', 'label' => 'Daftar Pemilih Tetap menunggu pengesahan MPK', 'ikon' => 'vote', 'jumlah' => $n, 'url' => route('admin.pemilihan.index')]);
                }
            }

            // Visitasi: jemaat yang belum divisitasi MPK tahun ini (diingatkan mulai triwulan IV).
            if ($level === 'klasis' && Akses::boleh('visitasi') && \App\Models\Visitasi::tersedia() && now()->month >= 10) {
                $sudah = \App\Models\Visitasi::where('pelaksana', 'klasis')->where('klasis_id', Wilayah::klasisId())->whereYear('tanggal', now()->year)->pluck('jemaat_id');
                if ($n = \App\Models\Jemaat::where('klasis_id', Wilayah::klasisId())->whereNotIn('id', $sudah)->count()) {
                    $daftar->push(['kode' => 'visitasi', 'label' => 'Jemaat belum divisitasi MPK tahun ini', 'ikon' => 'route', 'jumlah' => $n, 'url' => route('admin.visitasi.index')]);
                }
            }

            // BPP: temuan yang belum ditindaklanjuti; pemeriksaan sebelum pergantian Majelis (PK 3 Pasal 9).
            if (Akses::boleh('bpp') && \App\Models\PemeriksaanBpp::tersedia()) {
                if ($n = \App\Http\Controllers\Admin\PemeriksaanBppController::temuanTerbuka()) {
                    $daftar->push(['kode' => 'temuan_bpp', 'label' => 'Temuan BPP belum selesai ditindaklanjuti', 'ikon' => 'file-search', 'jumlah' => $n, 'url' => route('admin.bpp.index')]);
                }
                if ($level === 'jemaat' && \App\Models\PemilihanMajelis::tersedia()
                    && \App\Models\PemilihanMajelis::where('jemaat_id', Wilayah::jemaatId())->where('tahun', now()->year)->whereIn('tahap', ['pemungutan', 'selesai'])->exists()
                    && ! \App\Models\PemeriksaanBpp::where('lingkup', 'jemaat')->where('jemaat_id', Wilayah::jemaatId())->whereYear('diminta_pada', now()->year)->exists()) {
                    $daftar->push(['kode' => 'bpp_pergantian', 'label' => 'Minta pemeriksaan BPP sebelum pergantian Majelis Jemaat (PK 3 Pasal 9)', 'ikon' => 'file-search', 'jumlah' => 1, 'url' => route('admin.bpp.index')]);
                }
            }
        } catch (\Throwable $e) {
            report($e);
        }

        return $daftar;
    }

    /**
     * Pengingat perbendaharaan (PP No. 5): laporan bulanan paling lambat tanggal 10 dan APB yang belum disahkan.
     */
    public static function keuangan(): Collection
    {
        $daftar = collect();
        try {
            $level = Wilayah::level();
            $bulanLalu = now()->startOfMonth()->subMonth();
            $batas = (int) config('perbendaharaan.batas_laporan', 10);
            $tahun = now()->year;

            // Bendahara jemaat: kas bulan lalu belum ditutup.
            if ($level === 'jemaat' && Akses::bolehUbah('keuangan_jemaat') && ($jid = Wilayah::jemaatId())
                && \App\Models\TransaksiJemaat::where('jemaat_id', $jid)->exists()
                && Perbendaharaan::statusLaporan(Periode::sampai(Periode::bukuJemaat($jid))) !== 'tepat') {
                $daftar->push(['kode' => 'kas_jemaat', 'label' => 'Laporan kas '.$bulanLalu->translatedFormat('F').' belum ditutup (batas tanggal '.$batas.')', 'ikon' => 'wallet-cards',
                    'jumlah' => 1, 'url' => route('admin.keuangan-jemaat.index', ['bulan' => $bulanLalu->month, 'tahun' => $bulanLalu->year])]);
            }

            if ($level === 'klasis' && Akses::bolehUbah('keuangan_induk') && ($kid = Wilayah::klasisId())) {
                $buku = ['klasis_id' => $kid, 'jemaat_id' => null];
                if (BukuKas::scope(\App\Models\TransaksiInduk::query(), $buku)->exists()
                    && Perbendaharaan::statusLaporan(Periode::sampai(Periode::bukuInduk($kid))) !== 'tepat') {
                    $daftar->push(['kode' => 'kas_klasis', 'label' => 'Buku kas klasis '.$bulanLalu->translatedFormat('F').' belum ditutup (laporan ke MPS paling lambat tanggal '.$batas.')', 'ikon' => 'landmark',
                        'jumlah' => 1, 'url' => route('admin.perbendaharaan.transaksi.index')]);
                }
                $apb = \App\Models\PengesahanApb::untuk($kid, $tahun);
                if (\App\Models\PengesahanApb::tersedia() && in_array($apb->status, ['Draft', 'Dikembalikan'], true)) {
                    $daftar->push(['kode' => 'apb', 'label' => $apb->status === 'Dikembalikan' ? 'APB '.$tahun.' dikembalikan MPS untuk diperbaiki' : 'APB '.$tahun.' belum diajukan untuk disahkan MPS', 'ikon' => 'scale',
                        'jumlah' => 1, 'url' => route('admin.perbendaharaan.anggaran.index', ['tahun' => $tahun])]);
                }
                // Jemaat yang terlambat menyerahkan laporan kas (lewat tanggal 10).
                if (now()->day > $batas) {
                    $jemaat = \App\Models\Jemaat::where('klasis_id', $kid)->pluck('id');
                    $aktif = \App\Models\TransaksiJemaat::whereIn('jemaat_id', $jemaat)->distinct()->pluck('jemaat_id');
                    $sampai = Perbendaharaan::ditutupSampai($aktif->map(fn ($id) => Periode::bukuJemaat($id))->all());
                    $n = collect($sampai)->filter(fn ($s) => Perbendaharaan::statusLaporan($s) === 'terlambat')->count();
                    if ($n) {
                        $daftar->push(['kode' => 'kas_terlambat', 'label' => 'Jemaat terlambat menyerahkan laporan kas '.$bulanLalu->translatedFormat('F'), 'ikon' => 'calendar-x',
                            'jumlah' => $n, 'url' => route('admin.perbendaharaan.laporan.pemantauan')]);
                    }
                }
            }

            if ($level === 'sinode' && Akses::bolehUbah('keuangan_induk') && \App\Models\PengesahanApb::tersedia()) {
                $n = \App\Models\PengesahanApb::where('status', 'Diajukan')->count();
                if ($n) {
                    $daftar->push(['kode' => 'apb_masuk', 'label' => 'APB klasis menunggu pengesahan MPS', 'ikon' => 'scale', 'jumlah' => $n, 'url' => route('admin.perbendaharaan.anggaran.index')]);
                }
                if (now()->day > $batas) {
                    $klasis = \App\Models\Klasis::pluck('id');
                    $aktif = \App\Models\TransaksiInduk::whereNull('jemaat_id')->whereIn('klasis_id', $klasis)->distinct()->pluck('klasis_id');
                    $sampai = Perbendaharaan::ditutupSampai($aktif->map(fn ($id) => Periode::bukuInduk($id))->all());
                    $n = collect($sampai)->filter(fn ($s) => Perbendaharaan::statusLaporan($s) === 'terlambat')->count();
                    if ($n) {
                        $daftar->push(['kode' => 'klasis_terlambat', 'label' => 'Klasis terlambat menyerahkan laporan keuangan '.$bulanLalu->translatedFormat('F'), 'ikon' => 'calendar-x',
                            'jumlah' => $n, 'url' => route('admin.perbendaharaan.laporan.pemantauan')]);
                    }
                }
            }
        } catch (\Throwable $e) {
            report($e);
        }

        return $daftar;
    }

    /** Pengingat pelayanan dari data warga (kantor jemaat/klasis). */
    private static function pelayanan(): Collection
    {
        if (! in_array(Wilayah::level(), ['jemaat', 'klasis'], true) || ! Akses::boleh('anggota')) {
            return collect();
        }

        return collect(self::JENIS)->map(function ($info, $kode) {
            $n = static::terapkan(Wilayah::scopeKolom(AnggotaJemaat::query(), 'jemaat_id', null), $kode)->count();

            return ['kode' => $kode, 'label' => $info[0], 'ikon' => $info[1], 'jumlah' => $n,
                'url' => route('admin.anggota-jemaat.index', ['perlu' => $kode])];
        })->filter(fn ($p) => $p['jumlah'] > 0)->values()
            ->when(Akses::bolehUbah('sensus') && \App\Models\TautanKeluarga::tersedia(), function ($daftar) {
                $n = Wilayah::scopeKolom(\App\Models\UsulanPerubahan::menunggu(), 'jemaat_id', null)->count();

                return $n ? $daftar->prepend(['kode' => 'antrean', 'label' => 'Usulan perubahan data dari warga menunggu verifikasi', 'ikon' => 'inbox',
                    'jumlah' => $n, 'url' => route('admin.sensus.antrean')]) : $daftar;
            })
            // Kantor klasis (MPK): pegawai yang perlu diusulkan mutasi/pensiun (PP No. 4 Pasal 10–11).
            ->when(Wilayah::level() === 'klasis' && Akses::boleh('mutasi_usul'), function ($daftar) {
                $hitung = Sirkulasi::daftar()->countBy(fn ($r) => $r->a->kode);
                foreach (['pensiun' => ['Pegawai mencapai usia pensiun', 'user-x'], 'lewat' => ['Pegawai lewat 4 tahun di penempatan (usulkan mutasi)', 'refresh-cw']] as $kode => [$label, $ikon]) {
                    if ($hitung[$kode] ?? 0) {
                        $daftar->push(['kode' => 'sirkulasi_'.$kode, 'label' => $label, 'ikon' => $ikon, 'jumlah' => $hitung[$kode],
                            'url' => route('admin.kepegawaian.sirkulasi', ['status' => $kode])]);
                    }
                }

                return $daftar;
            });
    }

    /** Pengingat data warga saja, untuk beranda aplikasi pendataan. */
    public static function pendataan(): Collection
    {
        return static::pelayanan()->values();
    }

    /** Warga yang berulang tahun dalam 7 hari ke depan (nama untuk kartu beranda). */
    public static function ulangTahun(int $batas = 8): Collection
    {
        if (! in_array(Wilayah::level(), ['jemaat', 'klasis'], true) || ! Akses::boleh('anggota')) {
            return collect();
        }

        $urut = array_flip(static::tanggalMendatang());

        return static::terapkan(Wilayah::scopeKolom(AnggotaJemaat::query(), 'jemaat_id', null), 'ultah')
            ->get(['id', 'nama_lengkap', 'tanggal_lahir', 'telepon'])
            ->sortBy(fn ($a) => $urut[\Carbon\Carbon::parse($a->tanggal_lahir)->format('m-d')] ?? 99)
            ->take($batas)
            ->map(function ($a) {
                $lahir = \Carbon\Carbon::parse($a->tanggal_lahir);
                $a->hari = $lahir->copy()->year(now()->year)->lt(now()->startOfDay()) ? $lahir->copy()->year(now()->year + 1) : $lahir->copy()->year(now()->year);
                $a->usia_baru = $a->hari->year - $lahir->year;

                return $a;
            })->values();
    }

    /** Pasangan yang merayakan HUT pernikahan dalam 7 hari ke depan. */
    public static function hutNikah(int $batas = 5): Collection
    {
        if (! in_array(Wilayah::level(), ['jemaat', 'klasis'], true) || ! Akses::boleh('anggota')) {
            return collect();
        }

        $tanggal = static::tanggalMendatang();

        return SakramenNikah::with(['suami:id,nama_lengkap,jemaat_id,status_keanggotaan', 'istri:id,nama_lengkap,jemaat_id,status_keanggotaan'])
            ->whereRaw("DATE_FORMAT(tanggal_nikah, '%m-%d') IN (".implode(',', array_fill(0, count($tanggal), '?')).')', $tanggal)
            ->whereYear('tanggal_nikah', '<', now()->year)
            ->where(fn ($q) => $q->whereHas('suami', fn ($s) => Wilayah::scopeKolom($s->aktif(), 'jemaat_id', null))
                ->orWhereHas('istri', fn ($i) => Wilayah::scopeKolom($i->aktif(), 'jemaat_id', null)))
            ->get()
            ->sortBy(fn ($n) => array_search($n->tanggal_nikah->format('m-d'), $tanggal, true))
            ->take($batas)
            ->map(function ($n) {
                $n->tahun_ke = now()->year - $n->tanggal_nikah->year + ($n->tanggal_nikah->format('m-d') < now()->format('m-d') ? 1 : 0);

                return $n;
            })->values();
    }
}
