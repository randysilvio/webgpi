<?php

namespace App\Support;

use App\Models\AnggaranInduk;
use App\Models\AnggotaJemaat;
use App\Models\AsetGereja;
use App\Models\BukuSidang;
use App\Models\BukuSidangBagian;
use App\Models\Jemaat;
use App\Models\MataAnggaran;
use App\Models\MutasiPendeta;
use App\Models\Pegawai;
use App\Models\PejabatGerejawi;
use App\Models\TransaksiInduk;
use App\Models\WadahKategorialPengurus;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\View;

/**
 * Templat Word (.doc berformat HTML-Word, terbuka di Microsoft Word / LibreOffice / WPS tanpa
 * pustaka tambahan) untuk tiap bagian buku sidang, terisi data sistem.
 *
 * Kertas F4 21,59 x 33 cm. Margin tegak: kiri (jilid) 4 cm, atas/kanan/bawah 3 cm.
 * Halaman tabel mendatar (APB, program): atas (jilid) 4 cm, sisi lain 3 cm.
 * Templat sengaja TANPA nomor halaman: nomor diberikan sistem saat buku disusun.
 * Teks berlatar kuning = wajib diperiksa/diisi sekretaris sebelum dicetak.
 */
class BukuSidangTemplat
{
    public const KODE = [
        'sampul' => 'Sampul',
        'kata_pengantar' => 'Kata Pengantar',
        'pengesahan' => 'Lembar Pengesahan',
        'kep_peserta' => 'Ketetapan: Peserta',
        'kep_tatib' => 'Ketetapan: Tata Tertib',
        'kep_jadwal' => 'Ketetapan: Jadwal Acara',
        'kep_laporan' => 'Ketetapan: Laporan Realisasi Program & Anggaran',
        'kep_komisi' => 'Ketetapan: Pembagian Komisi',
        'kep_program' => 'Ketetapan: Program & Anggaran',
        'ketetapan' => 'Ketetapan (umum)',
    ];

    public function ada(string $kode): bool
    {
        return isset(self::KODE[$kode]) && View::exists('admin.buku_sidang.templat.'.$kode);
    }

    public function buat(BukuSidangBagian $bagian): string
    {
        $buku = $bagian->buku->loadMissing('klasis.ketuaMp', 'bagian');
        $kode = $bagian->kode_template;

        $data = [
            'buku' => $buku,
            'bagian' => $bagian,
            'klasis' => $buku->klasis,
            'namaKlasis' => preg_replace('/^Klasis\s+/i', '', (string) $buku->klasis->nama_klasis),
            'nomor' => $this->nomor($bagian),
            'tanggalTetap' => $this->tanggal($buku->tanggal_selesai ?? $buku->tanggal_mulai),
            'waktuSidang' => $this->rentang($buku->tanggal_mulai, $buku->tanggal_selesai),
            'ketuaMpk' => $this->ketuaMpk($buku),
        ];

        $tambahan = match ($kode) {
            'kep_peserta' => $this->dataPeserta($buku),
            'kep_laporan' => $this->dataLaporan($buku),
            'kep_program' => $this->dataProgram($buku),
            'kep_jadwal' => ['hari' => $this->hariSidang($buku)],
            default => [],
        };

        return view('admin.buku_sidang.templat.'.$kode, $data + $tambahan)->render();
    }

    /** Nomor ketetapan dari judul ("01-TAP/RAKERSIS/2026"), atau urutan di antara ketetapan. */
    private function nomor(BukuSidangBagian $bagian): string
    {
        if (preg_match('#\b(\d{1,3}\s*-\s*TAP\s*/\s*[^\s]+)#i', $bagian->judul, $m)) {
            return preg_replace('/\s+/', '', $m[1]);
        }
        $buku = $bagian->buku;
        $urut = $buku->bagian->where('kelompok', 'isi')->where('sub', false)->values()->search(fn ($b) => $b->id === $bagian->id);

        return sprintf('%02d-TAP/%s/%d', ($urut === false ? 0 : $urut) + 1, $buku->singkatan, $buku->tahun);
    }

    public function tanggal($tanggal): string
    {
        return $tanggal ? Carbon::parse($tanggal)->locale('id')->isoFormat('D MMMM Y') : '..................... '.now()->year;
    }

    private function rentang($mulai, $selesai): string
    {
        if (! $mulai) {
            return '';
        }
        $m = Carbon::parse($mulai)->locale('id');
        if (! $selesai || Carbon::parse($selesai)->isSameDay($m)) {
            return $m->isoFormat('dddd, D MMMM Y');
        }
        $s = Carbon::parse($selesai)->locale('id');

        return $m->isSameMonth($s)
            ? $m->isoFormat('D').' – '.$s->isoFormat('D MMMM Y')
            : $m->isoFormat('D MMMM').' – '.$s->isoFormat('D MMMM Y');
    }

    /** @return array<int, string> hari-hari sidang, mis. "Senin, 2 Maret 2026" */
    private function hariSidang(BukuSidang $buku): array
    {
        if (! $buku->tanggal_mulai) {
            return ['Hari I', 'Hari II', 'Hari III'];
        }
        $hari = [];
        $t = Carbon::parse($buku->tanggal_mulai)->locale('id');
        $akhir = Carbon::parse($buku->tanggal_selesai ?? $buku->tanggal_mulai);
        while ($t->lte($akhir) && count($hari) < 10) {
            $hari[] = $t->isoFormat('dddd, D MMMM Y');
            $t = $t->copy()->addDay();
        }

        return $hari;
    }

    private function jemaatKlasis(BukuSidang $buku): Collection
    {
        return Jemaat::where('klasis_id', $buku->klasis_id)->orderBy('nama_jemaat')->get();
    }

    /** Ketua MPK: dari Struktur Organisasi (MPK), atau Ketua MPK di data klasis. */
    private function ketuaMpk(BukuSidang $buku): ?Pegawai
    {
        if (\App\Models\StrukturOrganisasi::tersedia()) {
            $baris = \App\Models\StrukturOrganisasi::with('pegawai')->lingkup('klasis', $buku->klasis_id)
                ->where('badan', 'MPK')->where('jabatan', 'Ketua')->where('aktif', true)->whereNotNull('pegawai_id')->first();
            if ($baris?->pegawai) {
                return $baris->pegawai;
            }
        }

        return $buku->klasis->ketuaMp;
    }

    private function dataPeserta(BukuSidang $buku): array
    {
        $klasisId = $buku->klasis_id;
        $jemaat = $this->jemaatKlasis($buku);

        // Utusan jemaat dipimpin Ketua Majelis Jemaat menurut Struktur Organisasi; kosong bila belum ditetapkan.
        $ketuaJemaat = $jemaat->mapWithKeys(fn ($j) => [$j->id => Kop::pejabat('jemaat', 'Ketua', null, $j->id)?->nama]);

        $pegawaiKlasis = Pegawai::aktif()->penempatanTercatat()->where('klasis_id', $klasisId)->whereNull('jemaat_id')
            ->when($buku->klasis->ketua_mpk_pendeta_id, fn ($q, $id) => $q->where('id', '!=', $id))
            ->orderBy('nama_lengkap')->get();

        $kompel = WadahKategorialPengurus::with(['jenisWadah', 'anggotaJemaat'])
            ->where('tingkat', 'klasis')->where('klasis_id', $klasisId)->where('is_active', true)
            ->get()
            ->filter(fn ($p) => WadahKategorialPengurus::jabatanKetua($p->jabatan))
            ->sortBy(fn ($p) => $p->jenisWadah->urutan ?? 99)->values();

        // Susunan MPK & BPP klasis dari Struktur Organisasi (bila sudah diisi).
        $struktur = \App\Models\StrukturOrganisasi::tersedia()
            ? \App\Models\StrukturOrganisasi::with(['pegawai', 'anggota'])->lingkup('klasis', $klasisId)->where('aktif', true)
                ->orderBy('urutan')->get()->groupBy('badan')
            : collect();

        // Majelis Pekerja Sinode adalah Peserta Biasa Rakersis dan Sidang Klasis (PP No. 2 Pasal 3 ayat 3, Pasal 4).
        $mps = \App\Models\StrukturOrganisasi::tersedia()
            ? \App\Models\StrukturOrganisasi::with(['pegawai', 'anggota'])->lingkup('sinode')->where('badan', 'MPS')->where('aktif', true)
                ->orderBy('urutan')->get()
            : collect();

        return compact('jemaat', 'ketuaJemaat', 'pegawaiKlasis', 'kompel', 'struktur', 'mps');
    }

    private function dataLaporan(BukuSidang $buku): array
    {
        $klasisId = $buku->klasis_id;
        $jemaat = $this->jemaatKlasis($buku);
        $ids = $jemaat->pluck('id');
        $batasDewasa = now()->subYears(17)->toDateString();

        // Statistik warga (rumus resmi: Aktif + kategori Anggota; dewasa = usia 17 tahun ke atas).
        $statistik = AnggotaJemaat::query()
            ->whereIn('jemaat_id', $ids)
            ->where('status_keanggotaan', 'Aktif')->where('kategori_keanggotaan', 'Anggota')
            ->selectRaw("jemaat_id,
                SUM(status_dalam_keluarga = 'Kepala Keluarga') AS kk,
                SUM(tanggal_lahir <= ? AND jenis_kelamin = 'Laki-laki') AS dewasa_l,
                SUM(tanggal_lahir <= ? AND jenis_kelamin = 'Perempuan') AS dewasa_p,
                SUM((tanggal_lahir > ? OR tanggal_lahir IS NULL) AND jenis_kelamin = 'Laki-laki') AS anak_l,
                SUM((tanggal_lahir > ? OR tanggal_lahir IS NULL) AND jenis_kelamin = 'Perempuan') AS anak_p,
                COUNT(*) AS jiwa,
                SUM(tanggal_baptis IS NOT NULL) AS baptis_s,
                SUM(tanggal_sidi IS NOT NULL) AS sidi_s,
                SUM(tanggal_lahir <= ? AND status_pernikahan = 'Menikah') AS nikah_s,
                SUM(tanggal_lahir <= ? AND (status_pernikahan IS NULL OR status_pernikahan <> 'Menikah')) AS nikah_b",
                array_fill(0, 6, $batasDewasa))
            ->groupBy('jemaat_id')->get()->keyBy('jemaat_id');

        $pejabat = PejabatGerejawi::query()
            ->join('anggota_jemaat', 'anggota_jemaat.id', '=', 'pejabat_gerejawi.anggota_jemaat_id')
            ->whereIn('anggota_jemaat.jemaat_id', $ids)
            ->where('pejabat_gerejawi.status_aktif', 'Aktif')
            ->selectRaw('anggota_jemaat.jemaat_id, pejabat_gerejawi.jabatan, COUNT(*) AS n')
            ->groupBy('anggota_jemaat.jemaat_id', 'pejabat_gerejawi.jabatan')->get()
            ->groupBy('jemaat_id')->map(fn ($r) => $r->pluck('n', 'jabatan'));

        $pendeta = Pegawai::pendeta()->aktif()->whereIn('jemaat_id', $ids)
            ->selectRaw('jemaat_id, COUNT(*) AS n')->groupBy('jemaat_id')->pluck('n', 'jemaat_id');

        $pegawaiKlasis = Pegawai::aktif()->penempatanTercatat()->where('klasis_id', $klasisId)->whereNull('jemaat_id')->orderBy('nama_lengkap')->get();

        $kompel = WadahKategorialPengurus::with(['jenisWadah', 'anggotaJemaat'])
            ->where('tingkat', 'klasis')->where('klasis_id', $klasisId)->where('is_active', true)
            ->get()->sortBy(fn ($p) => ($p->jenisWadah->urutan ?? 99).'-'.$p->id)->groupBy(fn ($p) => $p->jenisWadah->nama_wadah ?? 'Wadah');

        $mutasi = MutasiPendeta::with(['pegawai', 'asalKlasis', 'asalJemaat', 'tujuanKlasis', 'tujuanJemaat'])
            ->where(fn ($q) => $q->where('asal_klasis_id', $klasisId)->orWhere('tujuan_klasis_id', $klasisId))
            ->whereYear('tanggal_sk', '>=', $buku->tahun - 1)
            ->orderBy('tanggal_sk')->get();

        $aset = AsetGereja::where('klasis_id', $klasisId)->whereNull('jemaat_id')->orderBy('kategori')->orderBy('nama_aset')->get();

        $apb = $this->apb($klasisId, (int) $buku->tahun, true);

        $mutasiWarga = Hitungan::mutasiWarga($ids->map(fn ($id) => (int) $id)->all(), (int) $buku->tahun);

        return compact('jemaat', 'statistik', 'pejabat', 'pendeta', 'pegawaiKlasis', 'kompel', 'mutasi', 'aset', 'apb', 'mutasiWarga');
    }

    private function dataProgram(BukuSidang $buku): array
    {
        $apb = $this->apb($buku->klasis_id, (int) $buku->tahun_program, false);
        $apbLalu = $this->apb($buku->klasis_id, (int) $buku->tahun, false);

        return [
            'apb' => $apb,
            'apbLalu' => $apbLalu,
            'bidang' => [
                'BIDANG I — PELAYANAN DAN PENDIDIKAN',
                'BIDANG II — KEUANGAN DAN PEMBANGUNAN',
                'BIDANG III — ORGANISASI',
                'BIDANG IV — INFORMASI DAN KOMUNIKASI',
            ],
        ];
    }

    /**
     * APB klasis per mata anggaran (kantor klasis, bukan jemaat).
     * Bila klasis belum mengisi anggaran tahun itu, daftar mata anggaran aktif dikembalikan dengan nilai kosong.
     *
     * @return array{Pendapatan: Collection, Belanja: Collection, ada: bool}
     */
    private function apb(int $klasisId, int $tahun, bool $denganRealisasi): array
    {
        $anggaran = AnggaranInduk::with('mataAnggaran')
            ->where('klasis_id', $klasisId)->whereNull('jemaat_id')->where('tahun_anggaran', $tahun)
            ->get()->keyBy('mata_anggaran_id');

        $realisasi = $denganRealisasi
            ? TransaksiInduk::where('klasis_id', $klasisId)->whereNull('jemaat_id')->whereYear('tanggal_transaksi', $tahun)
                ->selectRaw('mata_anggaran_id, SUM(nominal) AS total')->groupBy('mata_anggaran_id')->pluck('total', 'mata_anggaran_id')
            : collect();

        $mata = $anggaran->isNotEmpty()
            ? $anggaran->pluck('mataAnggaran')->filter()
            : MataAnggaran::where('is_active', true)->get();

        $baris = $mata->sortBy('kode', SORT_NATURAL)->map(function ($m) use ($anggaran, $realisasi) {
            $a = $anggaran->get($m->id);
            $target = $a ? (float) $a->jumlah_target : null;
            $real = $realisasi->has($m->id) ? (float) $realisasi[$m->id] : ($a && $a->jumlah_realisasi ? (float) $a->jumlah_realisasi : null);

            return (object) [
                'kode' => $m->kode, 'nama' => $m->nama_mata_anggaran, 'jenis' => $m->jenis, 'kelompok' => $m->kelompok,
                'target' => $target, 'realisasi' => $real,
                'persen' => $target && $real !== null ? round($real / $target * 100, 1) : null,
            ];
        })->values();

        return [
            'Pendapatan' => $baris->where('jenis', 'Pendapatan')->values(),
            'Belanja' => $baris->where('jenis', 'Belanja')->values(),
            'ada' => $anggaran->isNotEmpty(),
        ];
    }

    /** Format rupiah tanpa "Rp" (kolom tabel). */
    public static function rp($n): string
    {
        return $n === null ? '' : number_format((float) $n, 0, ',', '.');
    }
}
