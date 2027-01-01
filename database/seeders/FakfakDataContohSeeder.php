<?php

namespace Database\Seeders;

use App\Models\{AnggaranInduk, AnggotaJemaat, ApbJemaat, AsetGereja, Atestasi, BukuSidang, DisiplinGereja, Jemaat, JenisWadahKategorial, JurnalPelayanan, KeluargaPegawai, Klasis, LaporanTriwulan, MataAnggaran, MutasiPendeta, Pegawai, PejabatGerejawi, PemeriksaanBpp, PemilihanCalon, PemilihanMajelis, PemilihanPemilih, PengesahanApb, RisalahSidang, RiwayatPendidikan, RiwayatSk, SakramenNikah, SektorUnit, SuratKeluar, SuratMasuk, TemuanBpp, TransaksiInduk, TransaksiJemaat, User, Visitasi, WadahKategorialAnggaran, WadahKategorialKegiatan, WadahKategorialPengurus, WadahKategorialProgramKerja, WadahKategorialTransaksi};
use App\Support\Periode;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Data contoh (fiktif) semua modul untuk Klasis Fakfak (Contoh) dan ketiga jemaatnya: pelayanan, keuangan, aset,
 * persuratan, kepegawaian, kategorial, dan laporan. Setiap bagian dilewati bila sudah berisi, jadi aman diulang.
 * Membutuhkan FakfakLengkapContohSeeder; dihapus oleh HapusContohSeeder.
 *   php artisan db:seed --class=FakfakDataContohSeeder
 */
class FakfakDataContohSeeder extends Seeder
{
    private Klasis $klasis;

    /** @var Collection<int, Jemaat> */
    private Collection $jemaat;

    private User $adminKlasis;

    private User $adminJemaat;

    /** Tahun buku terakhir yang sudah lengkap. */
    private int $th;

    /** Skala keuangan per jemaat. */
    private const SKALA = ['CTH-FFK-01' => 1.0, 'CTH-FFK-02' => .8, 'CTH-FFK-03' => .35];

    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            $this->command?->error('Data contoh hanya boleh dimuat di lingkungan lokal.');

            return;
        }
        $klasis = Klasis::where('kode_klasis', 'CTH-FFK')->first();
        $adminKlasis = User::where('email', 'klasis'.TampilanContohSeeder::DOMAIN)->first();
        $adminJemaat = User::where('email', 'jemaat'.TampilanContohSeeder::DOMAIN)->first();
        if (! $klasis || ! $adminKlasis || ! $adminJemaat || ! Pegawai::where('nipg', 'CTH-FFK-P01')->exists()) {
            $this->command?->error('Jalankan TampilanContohSeeder lalu FakfakLengkapContohSeeder lebih dulu.');

            return;
        }
        [$this->klasis, $this->adminKlasis, $this->adminJemaat] = [$klasis, $adminKlasis, $adminJemaat];
        $this->jemaat = Jemaat::where('klasis_id', $klasis->id)->where('kode_jemaat', 'like', 'CTH-FFK-%')->orderBy('kode_jemaat')->get();
        $this->th = now()->year - 1;
        mt_srand(77);

        DB::transaction(function () {
            $this->profilJemaat();
            $this->sektor();
            $this->sakramen();
            $this->kepegawaian();
            $this->kasJemaat();
            $this->kasKlasis();
            $this->aset();
            $this->surat();
            $this->sidang();
            $this->pemilihan();
            $this->pastoral();
            $this->wadah();
            $this->pengawasan();
            $this->triwulan();
        });
        Periode::lupakan();
        foreach (['statistik', 'wadah', 'wilayah', 'peta'] as $k) {
            Cache::forget('beranda.'.$k);
        }
        $this->command?->info('Data semua modul Klasis Fakfak (Contoh) dimuat.');
    }

    private function nama(Jemaat $j): string
    {
        return trim(str_replace(['Jemaat ', ' (Contoh)'], '', $j->nama_jemaat));
    }

    private function pendeta(Jemaat $j): Pegawai
    {
        return Pegawai::where('jemaat_id', $j->id)->where('jenis_pegawai', 'Pendeta')->orderBy('id')->firstOrFail();
    }

    private function gelar(Pegawai $p): string
    {
        return \App\Models\StrukturOrganisasi::namaPegawai($p);
    }

    private function tgl(int $bulan, int $hari, int $tahun = 0): string
    {
        return Carbon::create($tahun ?: $this->th, $bulan, 1)->day(min($hari, Carbon::create($tahun ?: $this->th, $bulan, 1)->daysInMonth))->toDateString();
    }

    /** Isi hanya kolom yang masih kosong. */
    private function lengkapi($model, array $isi): void
    {
        foreach ($isi as $k => $v) {
            if (blank($model->{$k})) {
                $model->{$k} = $v;
            }
        }
        $model->saveQuietly();
    }

    private function profilJemaat(): void
    {
        foreach ($this->jemaat as $i => $j) {
            $this->lengkapi($j, [
                'nomor_sk_pendirian' => 'CTH/SK/MPS/'.(1968 + $i * 9), 'sejarah_singkat' => TampilanContohSeeder::CATATAN, 'periode_majelis' => '2025-2030',
                'status_gedung_gereja' => 'Milik Sendiri', 'kapasitas_gedung' => [350, 250, 120][$i], 'status_tanah_gereja' => 'Milik Sendiri', 'luas_tanah' => [1200, 900, 600][$i],
                'telepon_kantor' => '0956-00000'.($i + 1), 'email_jemaat' => 'jemaat'.($i + 1).'.fakfak@contoh.test',
                'nama_ketua_majelis' => $this->gelar($this->pendeta($j)),
            ]);
        }
    }

    private function sektor(): void
    {
        foreach ($this->jemaat as $j) {
            $n = $j->kode_jemaat === 'CTH-FFK-03' ? 1 : 2;
            $majelis = PejabatGerejawi::where('status_aktif', 'Aktif')->whereHas('anggotaJemaat', fn ($q) => $q->where('jemaat_id', $j->id))->orderBy('id')->pluck('anggota_jemaat_id')->all();
            foreach (['Sektor 1', 'Sektor 2', 'Sektor 3'] as $s => $nama) {
                $sektor = SektorUnit::firstOrCreate(['jemaat_id' => $j->id, 'jenis' => 'sektor', 'nama' => $nama]);
                $this->lengkapi($sektor, ['koordinator_id' => $majelis[$s + 1] ?? null, 'rapat_terakhir' => $this->tgl(10, 12 + $s), 'keterangan' => TampilanContohSeeder::CATATAN]);
                $warga = AnggotaJemaat::where('jemaat_id', $j->id)->where('sektor_pelayanan', $nama)->orderBy('nomor_kk')->orderBy('id')->get()->groupBy('nomor_kk')->values();
                for ($u = 1; $u <= $n; $u++) {
                    $milik = $warga->filter(fn ($kk, $x) => $x % $n === $u - 1)->flatten(1);
                    $unit = SektorUnit::firstOrCreate(['jemaat_id' => $j->id, 'jenis' => 'unit', 'induk_id' => $sektor->id, 'nama' => 'Unit '.($s * $n + $u)]);
                    $this->lengkapi($unit, ['koordinator_id' => $milik->firstWhere('status_dalam_keluarga', 'Istri')?->id]);
                    AnggotaJemaat::whereIn('id', $milik->pluck('id'))->whereNull('unit_pelayanan')->update(['unit_pelayanan' => $unit->nama]);
                }
            }
        }
    }

    private function sakramen(): void
    {
        foreach ($this->jemaat as $j) {
            $pdt = $this->gelar($this->pendeta($j));
            $kode = substr($j->kode_jemaat, -2);
            $warga = AnggotaJemaat::where('jemaat_id', $j->id)->get();
            $kepala = $warga->where('status_dalam_keluarga', 'Kepala Keluarga')->keyBy('nomor_kk');
            $istri = $warga->where('status_dalam_keluarga', 'Istri')->keyBy('nomor_kk');
            foreach ($warga as $a) {
                $anak = $a->status_dalam_keluarga === 'Anak';
                DB::table('sakramen_baptis')->where('anggota_jemaat_id', $a->id)->whereNull('no_akta_baptis')->update([
                    'no_akta_baptis' => sprintf('CTH/B/%s/%04d', $kode, $a->id), 'pendeta_pelayan' => $pdt,
                    'nama_ayah' => $anak ? $kepala->get($a->nomor_kk)?->nama_lengkap : null, 'nama_ibu' => $anak ? $istri->get($a->nomor_kk)?->nama_lengkap : null,
                ]);
                DB::table('sakramen_sidi')->where('anggota_jemaat_id', $a->id)->whereNull('no_akta_sidi')->update(['no_akta_sidi' => sprintf('CTH/S/%s/%04d', $kode, $a->id), 'pendeta_pelayan' => $pdt]);
                if ($anak) {
                    AnggotaJemaat::whereKey($a->id)->whereNull('ayah_id')->update(['ayah_id' => $kepala->get($a->nomor_kk)?->id, 'ibu_id' => $istri->get($a->nomor_kk)?->id]);
                }
            }
            foreach ($kepala as $kk => $suami) {
                $pasangan = $istri->get($kk);
                if (! $pasangan || SakramenNikah::where('suami_id', $suami->id)->exists()) {
                    continue;
                }
                $muda = max(Carbon::parse($suami->tanggal_lahir)->year, Carbon::parse($pasangan->tanggal_lahir)->year);
                SakramenNikah::withoutEvents(fn () => SakramenNikah::create([
                    'suami_id' => $suami->id, 'istri_id' => $pasangan->id, 'sumber' => 'historis', 'no_akta_nikah' => sprintf('CTH/N/%s/%04d', $kode, $suami->id),
                    'tanggal_nikah' => $this->tgl(mt_rand(1, 12), mt_rand(1, 28), min($this->th, $muda + 22)), 'tempat_nikah' => $j->nama_jemaat, 'pendeta_pelayan' => $pdt,
                ]));
            }
        }
    }

    private function kepegawaian(): void
    {
        $semua = Pegawai::where('nipg', 'like', 'CTH-FFK-P%')->orWhere('nipg', 'CTH-PGW-001')->orderBy('id')->get();
        foreach ($semua as $i => $p) {
            $pendeta = $p->jenis_pegawai === 'Pendeta';
            $lahir = Carbon::parse($p->tanggal_lahir)->year;
            $masuk = $lahir + 26;
            $gol = $pendeta ? ['III/d', 'III/c', 'III/b', 'III/c', 'III/a', 'III/c', 'III/a'][$i % 7] : 'II/c';
            $this->lengkapi($p, [
                'status_pernikahan' => 'Menikah', 'golongan_darah' => ['A', 'B', 'O', 'AB'][$i % 4], 'alamat_domisili' => 'Fakfak (alamat contoh)', 'no_hp' => '0800-0000-00'.sprintf('%02d', $i + 1),
                'email' => 'pegawai'.($i + 1).'.fakfak@contoh.test', 'golongan_terakhir' => $gol, 'tmt_pegawai' => $masuk.'-03-01', 'tanggal_pensiun' => Carbon::parse($p->tanggal_lahir)->addYears(60)->toDateString(),
                'jabatan_terakhir' => $pendeta ? ($p->jemaat_id ? 'Pendeta Jemaat' : 'Pelaksana Harian MPK') : ($p->nipg === 'CTH-PGW-001' ? 'Staf Tata Usaha' : 'Bendahara Klasis'),
            ] + ($pendeta ? ['tanggal_tahbisan' => ($masuk + 2).'-10-31', 'tempat_tahbisan' => 'Fakfak', 'nomor_sk_kependetaan' => 'CTH/SKP/'.($masuk + 2), 'pendidikan_teologi_terakhir' => $p->gelar_belakang, 'institusi_pendidikan_teologi' => 'STT (contoh)'] : []));

            if (! RiwayatPendidikan::where('pegawai_id', $p->id)->exists()) {
                RiwayatPendidikan::create(['pegawai_id' => $p->id, 'jenjang' => 'SMA', 'nama_institusi' => 'SMA YPK Fakfak (contoh)', 'jurusan' => 'IPS', 'tahun_lulus' => $lahir + 18]);
                RiwayatPendidikan::create(['pegawai_id' => $p->id, 'jenjang' => $p->nipg === 'CTH-PGW-001' ? 'D3' : 'S1', 'nama_institusi' => $pendeta ? 'STT (contoh)' : 'Universitas (contoh)', 'jurusan' => $pendeta ? 'Teologi' : 'Manajemen', 'tahun_lulus' => $lahir + 23, 'gelar_akademis' => $pendeta ? 'S.Th' : $p->gelar_belakang, 'nomor_ijazah' => 'CTH-IJZ-'.$p->id]);
            }
            if (! RiwayatSk::where('pegawai_id', $p->id)->exists()) {
                $sk = ['pegawai_id' => $p->id, 'pejabat_penanda_tangan' => 'Ketua MPS (contoh)', 'keterangan' => TampilanContohSeeder::CATATAN];
                RiwayatSk::create($sk + ['nomor_sk' => 'CTH/SK-A/'.$p->id, 'tanggal_sk' => $masuk.'-02-15', 'tmt_sk' => $masuk.'-03-01', 'jenis_sk' => 'SK Pengangkatan', 'golongan_baru' => $pendeta ? 'III/a' : 'II/a', 'gaji_pokok_baru' => 2600000]);
                RiwayatSk::create($sk + ['nomor_sk' => 'CTH/SK-B/'.$p->id, 'tanggal_sk' => '2023-03-10', 'tmt_sk' => '2023-04-01', 'jenis_sk' => 'SK Kenaikan Golongan', 'golongan_baru' => $gol, 'jabatan_baru' => $p->jabatan_terakhir, 'gaji_pokok_baru' => 3400000]);
            }
            if (! KeluargaPegawai::where('pegawai_id', $p->id)->exists()) {
                $pria = $p->jenis_kelamin === 'L';
                $marga = collect(explode(' ', $p->nama_lengkap))->last();
                KeluargaPegawai::create(['pegawai_id' => $p->id, 'nama_lengkap' => ($pria ? 'Yohana ' : 'Yakob ').$marga, 'hubungan' => $pria ? 'Istri' : 'Suami', 'tempat_lahir' => 'Fakfak', 'tanggal_lahir' => ($lahir + 2).'-05-10', 'jenis_kelamin' => $pria ? 'P' : 'L', 'pendidikan_terakhir' => 'S1', 'pekerjaan' => 'Guru', 'status_tunjangan' => true]);
                KeluargaPegawai::create(['pegawai_id' => $p->id, 'nama_lengkap' => 'Mikha '.$marga, 'hubungan' => 'Anak', 'tempat_lahir' => 'Fakfak', 'tanggal_lahir' => max($lahir + 29, 2012).'-08-21', 'jenis_kelamin' => 'L', 'pendidikan_terakhir' => 'SD', 'status_tunjangan' => true]);
            }
            if ($pendeta && $p->jemaat_id && ! MutasiPendeta::where('pegawai_id', $p->id)->exists()) {
                MutasiPendeta::withoutEvents(fn () => MutasiPendeta::create(['pegawai_id' => $p->id, 'tanggal_sk' => '2024-12-10', 'nomor_sk' => 'CTH/SK-M/'.$p->id, 'jenis_mutasi' => 'Reguler', 'asal_klasis_id' => $this->klasis->id, 'asal_jemaat_id' => $this->jemaat->firstWhere('id', '!=', $p->jemaat_id)->id,
                    'tujuan_klasis_id' => $this->klasis->id, 'tujuan_jemaat_id' => $p->jemaat_id, 'tanggal_efektif' => '2025-01-15', 'keterangan' => TampilanContohSeeder::CATATAN]));
            }
        }
    }

    private function kasJemaat(): void
    {
        foreach ($this->jemaat as $j) {
            $s = self::SKALA[$j->kode_jemaat] ?? .5;
            $r = fn (float $n, float $goyang = .15) => (int) (round($n * $s * (1 + (mt_rand(-100, 100) / 100) * $goyang) / 5000) * 5000);
            $oleh = $j->id === (int) $this->adminJemaat->jemaat_id ? $this->adminJemaat->id : $this->adminKlasis->id;

            if (! TransaksiJemaat::where('jemaat_id', $j->id)->exists()) {
                $catat = fn (string $tgl, string $kode, string $uraian, int $nominal) => TransaksiJemaat::create(['jemaat_id' => $j->id, 'kategori_kas' => 'Kas Induk Jemaat', 'tanggal' => $tgl, 'uraian' => $uraian,
                    'kode_ayat' => $kode, 'jenis_transaksi' => $kode[0] === '1' ? 'Pemasukan' : 'Pengeluaran', 'nominal' => $nominal, 'created_by' => $oleh]);
                $catat($this->tgl(1, 1), '1.8', 'Saldo kas tahun '.($this->th - 1), $r(9000000, 0));
                for ($b = 1; $b <= 12; $b++) {
                    for ($d = Carbon::create($this->th, $b, 1)->next(Carbon::SUNDAY)->subWeek(); $d->month <= $b && $d->year <= $this->th; $d->addWeek()) {
                        if ($d->month === $b && $d->year === $this->th) {
                            $catat($d->toDateString(), '1.1', 'Kolekta Ibadah Minggu '.$d->format('d/m'), $r(1400000, .25));
                        }
                    }
                    $catat($this->tgl($b, 9), '1.2', 'Kolekta ibadah sektor dan unit', $r(650000));
                    $catat($this->tgl($b, 11), '1.4', 'Persembahan syukur keluarga', $r(900000, .3));
                    $catat($this->tgl($b, 13), '1.5', 'Persepuluhan jemaat', $r(3200000));
                    $catat($this->tgl($b, 15), '2.1', 'Setor iuran jemaat ke klasis', (int) (1500000 * $s));
                    $catat($this->tgl($b, 15), '2.2', 'Setor sentralisasi gaji dan pensiun', (int) (2500000 * $s));
                    $catat($this->tgl($b, 18), '2.3', 'Pelayanan ibadah dan mimbar', $r(850000));
                    $catat($this->tgl($b, 20), '2.5', 'Diakonia warga sakit dan lanjut usia', $r(650000, .3));
                    $catat($this->tgl($b, 25), '2.7', 'Listrik, air, internet, dan alat tulis kantor', $r(1100000));
                    if ($b % 3 === 0) {
                        $catat($this->tgl($b, 14), '1.6', 'Persembahan pembangunan triwulan', $r(3500000));
                        $catat($this->tgl($b, 22), '2.4', 'Dukungan kegiatan wadah kategorial', $r(1500000));
                        $catat($this->tgl($b, 26), '2.8', 'Pemeliharaan gedung dan inventaris', $r(1200000));
                    }
                }
                foreach ([[4, 5, '1.3', 'Kolekta Ibadah Paskah', 4200000], [5, 17, '1.9', 'Bulan Dana GPI Papua', 2000000], [5, 25, '1.10', 'Kolekta Ibadah HUT GPI Papua', 1500000], [7, 8, '1.7', 'Bantuan warga untuk pembangunan', 5000000],
                    [12, 25, '1.3', 'Kolekta Ibadah Natal', 5500000], [8, 12, '2.9', 'Pengecatan gedung gereja', 9500000], [11, 21, '2.6', 'Pelaksanaan Rapat Kerja Jemaat', 3800000]] as [$b, $h, $k, $u, $n]) {
                    $catat($this->tgl($b, $h), $k, $u, $r($n, 0));
                }
                $catat($this->tgl(6, 5), '2.11', 'Setor Bulan Dana GPI Papua', $r(2000000, 0));
                $catat($this->tgl(6, 5), '2.12', 'Setor Kolekta HUT GPI Papua', $r(1500000, 0));
                if (now()->year > $this->th) {
                    $catat(now()->startOfYear()->toDateString(), '1.3', 'Kolekta Ibadah Awal Tahun', $r(2400000, 0));
                }
                Periode::tutup(Periode::bukuJemaat($j->id), Carbon::create($this->th, 11, 1), TampilanContohSeeder::CATATAN);
            }

            foreach ([$this->th, $this->th + 1] as $tahun) {
                if (ApbJemaat::where('jemaat_id', $j->id)->where('tahun', $tahun)->exists()) {
                    continue;
                }
                $raker = $this->tgl(11, 21, $tahun - 1);
                $sah = $tahun === $this->th || $j->kode_jemaat !== 'CTH-FFK-03';   // satu jemaat menunggu pengesahan, sebagai contoh alur
                $apb = ApbJemaat::create(['jemaat_id' => $j->id, 'tahun' => $tahun, 'status' => $sah ? 'Disahkan' : 'Diajukan', 'raker_nomor' => 'CTH/RKJ/'.$tahun, 'raker_tanggal' => $raker, 'diajukan_oleh' => $oleh,
                    'diajukan_pada' => Carbon::parse($raker)->addDays(5), 'diputuskan_oleh' => $sah ? $this->adminKlasis->id : null, 'diputuskan_pada' => $sah ? Carbon::parse($raker)->addDays(20) : null, 'catatan' => TampilanContohSeeder::CATATAN]);
                $nyata = TransaksiJemaat::where('jemaat_id', $j->id)->whereYear('tanggal', $this->th)->selectRaw('kode_ayat, SUM(nominal) n')->groupBy('kode_ayat')->pluck('n', 'kode_ayat');
                $jumlah = ['Pendapatan' => 0, 'Belanja' => 0];
                $pos = [];
                foreach (config('perbendaharaan.templat_jemaat') as [$jenis, $kode, $uraian]) {
                    $n = (int) (ceil(($nyata[$kode] ?? 0) * ($tahun === $this->th ? ($jenis === 'Belanja' ? 1.06 : .97) : 1.08) / 50000) * 50000);
                    $pos[$kode] = [$jenis, $uraian, $n];
                    $jumlah[$jenis] += $n;
                }
                // Anggaran berimbang (PP 5 Pasal 2 ayat 1): selisih masuk ke pembangunan / sumbangan.
                $selisih = $jumlah['Pendapatan'] - $jumlah['Belanja'];
                $pos[$selisih >= 0 ? '2.9' : '1.7'][2] += abs($selisih);
                $u = 0;
                foreach ($pos as $kode => [$jenis, $uraian, $n]) {
                    $apb->pos()->create(['jenis' => $jenis, 'kode' => $kode, 'uraian' => $uraian, 'jumlah' => $n, 'urutan' => ++$u]);
                }
            }
        }
    }

    private function kasKlasis(): void
    {
        $akun = MataAnggaran::whereIn('kode', ['1.1', '1.2', '1.3', '2.1', '2.2', '2.3', '2.4', '2.5'])->pluck('id', 'kode');
        if ($akun->count() < 8 || TransaksiInduk::where('klasis_id', $this->klasis->id)->exists()) {
            return;
        }
        $k = $this->klasis->id;
        $setor = TransaksiJemaat::whereIn('jemaat_id', $this->jemaat->pluck('id'))->whereIn('kode_ayat', ['2.1', '2.2'])->whereYear('tanggal', $this->th)->orderBy('tanggal')->orderBy('id')->get();
        $sentral = (float) $setor->where('kode_ayat', '2.2')->sum('nominal') / 12;
        $bulanan = ['1.1' => 1800000, '1.3' => 4200000, '2.1' => 4500000, '2.2' => 1900000, '2.3' => 700000, '2.4' => $sentral, '2.5' => 600000];
        foreach ([$this->th, $this->th + 1] as $tahun) {
            foreach ($bulanan + ['1.2' => (float) $setor->sum('nominal') / 12] as $kode => $n) {
                AnggaranInduk::create(['mata_anggaran_id' => $akun[$kode], 'klasis_id' => $k, 'tahun_anggaran' => $tahun, 'jumlah_target' => ceil($n * 12 * ($tahun === $this->th ? 1.03 : 1.1) / 100000) * 100000, 'jumlah_realisasi' => 0, 'status_anggaran' => 'Disetujui', 'catatan' => TampilanContohSeeder::CATATAN]);
            }
            PengesahanApb::create(['klasis_id' => $k, 'tahun' => $tahun, 'status' => 'Disahkan', 'diajukan_oleh' => $this->adminKlasis->id, 'diajukan_pada' => $this->tgl(12, 5, $tahun - 1), 'diputuskan_pada' => $this->tgl(12, 20, $tahun - 1), 'dasar' => 'Keputusan Rapat Kerja Klasis CTH/RKK/'.($tahun - 1), 'catatan' => TampilanContohSeeder::CATATAN]);
        }
        $no = 0;
        $catat = function (string $tgl, string $kode, string $ket, float $n, ?int $asal = null) use (&$no, $akun, $k) {
            TransaksiInduk::create(['mata_anggaran_id' => $akun[$kode], 'klasis_id' => $k, 'jemaat_asal_id' => $asal, 'tanggal_transaksi' => $tgl, 'nomor_bukti' => sprintf('CTH-%s-%03d', $kode[0] === '1' ? 'BKM' : 'BKK', ++$no), 'nominal' => $n, 'keterangan' => $ket, 'created_by' => $this->adminKlasis->id]);
        };
        // Setoran yang dicatat jemaat diterima klasis dengan jumlah yang sama, sehingga kedua buku cocok.
        foreach ($setor as $t) {
            $j = $this->jemaat->firstWhere('id', $t->jemaat_id);
            $catat($t->tanggal->copy()->addDays(2)->toDateString(), '1.2', ($t->kode_ayat === '2.1' ? 'Iuran jemaat ' : 'Sentralisasi gaji/pensiun ').$this->nama($j), (float) $t->nominal, $j->id);
        }
        for ($b = 1; $b <= 12; $b++) {
            $catat($this->tgl($b, 4), '1.1', 'Kolekta ibadah kantor klasis', $bulanan['1.1'] + mt_rand(-6, 6) * 50000);
            $catat($this->tgl($b, 6), '1.3', 'Persembahan perpuluhan dan bagi hasil jemaat', $bulanan['1.3'] + mt_rand(-5, 5) * 50000);
            $catat($this->tgl($b, 20), '2.4', 'Setor sentralisasi ke Sinode', $sentral);
            $catat($this->tgl($b, 24), '2.2', 'Operasional kantor klasis', $bulanan['2.2'] + mt_rand(-5, 5) * 30000);
            $catat($this->tgl($b, 25), '2.1', 'Honor dan tunjangan pegawai klasis', $bulanan['2.1']);
            $catat($this->tgl($b, 26), '2.3', 'Pelayanan mimbar dan visitasi', $bulanan['2.3'] + mt_rand(-4, 4) * 25000);
            $catat($this->tgl($b, 27), '2.5', 'Bantuan diakonia klasis', $bulanan['2.5'] + mt_rand(-4, 4) * 25000);
        }
        if (now()->year > $this->th) {
            $catat(now()->startOfYear()->toDateString(), '1.1', 'Kolekta ibadah awal tahun kantor klasis', 1500000);
        }
        Periode::tutup(Periode::bukuInduk($k), Carbon::create($this->th, 11, 1), TampilanContohSeeder::CATATAN);
    }

    private function aset(): void
    {
        $tempat = [[$this->klasis->id, null, 'Kantor Klasis', 'KLS'], ...$this->jemaat->map(fn ($j) => [$this->klasis->id, $j->id, $this->nama($j), substr($j->kode_jemaat, -2)])->all()];
        foreach ($tempat as [$k, $j, $nama, $kode]) {
            $daftar = $j ? [['Tanah Gereja', 'Tanah', 180000000, '1975-05-12', 'Hibah masyarakat adat', 'Baik'], ['Gedung Gereja', 'Gedung', 950000000, '1998-12-20', 'Swadaya jemaat', 'Baik'], ['Keyboard ibadah', 'Alat Musik', 14500000, '2022-04-10', 'Kas jemaat', 'Baik'], ['Sound system', 'Peralatan Elektronik', 18500000, '2021-08-17', 'Kas jemaat', 'Rusak Ringan'], ['Bangku jemaat (40 buah)', 'Meubelair', 32000000, '2015-10-31', 'Swadaya jemaat', 'Baik']]
                : [['Tanah Kantor Klasis', 'Tanah', 250000000, '1988-02-10', 'Pembelian', 'Baik'], ['Gedung Kantor Klasis', 'Gedung', 780000000, '2004-06-15', 'Bantuan pemerintah daerah', 'Baik'], ['Mobil operasional', 'Kendaraan', 245000000, '2019-03-22', 'Hibah', 'Baik'], ['Sepeda motor visitasi', 'Kendaraan', 24500000, '2017-07-05', 'Kas klasis', 'Rusak Ringan'], ['Komputer dan printer', 'Peralatan Elektronik', 16800000, '2023-02-14', 'Kas klasis', 'Baik'], ['Meja kursi rapat', 'Meubelair', 12500000, '2018-11-09', 'Kas klasis', 'Baik']];
            foreach ($daftar as $i => [$n, $kat, $nilai, $tgl, $sumber, $kondisi]) {
                AsetGereja::firstOrCreate(['kode_aset' => sprintf('CTH-FFK-%s-%02d', $kode, $i + 1)], ['klasis_id' => $k, 'jemaat_id' => $j, 'nama_aset' => $n, 'kategori' => $kat, 'tanggal_perolehan' => $tgl, 'nilai_perolehan' => $nilai, 'sumber_perolehan' => $sumber, 'kondisi' => $kondisi,
                    'status_kepemilikan' => 'Milik Sendiri', 'lokasi_fisik' => $nama, 'nomor_dokumen' => in_array($kat, ['Tanah', 'Gedung', 'Kendaraan'], true) ? 'CTH-DOK-'.$kode.'-'.($i + 1) : null, 'catatan' => TampilanContohSeeder::CATATAN]);
            }
        }
    }

    private function surat(): void
    {
        $k = $this->klasis->id;
        $kantor = [[$k, null, 'K', 'Majelis Pekerja Sinode GPI Papua'], ...$this->jemaat->map(fn ($j) => [$k, $j->id, substr($j->kode_jemaat, -2), 'Majelis Pekerja Klasis Fakfak (Contoh)'])->all()];
        foreach ($kantor as [$kl, $j, $kode, $atasan]) {
            foreach ([[2, 'Penyampaian program kerja tahun berjalan', 'Penting', $atasan], [5, 'Edaran perayaan HUT GPI Papua', 'Biasa', $atasan], [8, 'Undangan upacara HUT Kemerdekaan RI', 'Biasa', 'Pemerintah daerah (contoh)'], [11, 'Permintaan data statistik jemaat', 'Segera', $atasan], [12, 'Undangan ibadah Natal bersama', 'Biasa', 'Persekutuan gereja setempat (contoh)']] as $i => [$b, $hal, $sifat, $asal]) {
                $sudah = $i < 4;
                SuratMasuk::firstOrCreate(['no_agenda' => sprintf('CTH-SM-%s-%d-%03d', $kode, $this->th, $i + 1)], ['klasis_id' => $j ? null : $kl, 'jemaat_id' => $j, 'no_surat' => sprintf('CTH/%02d/%d', $b, $this->th), 'tanggal_surat' => $this->tgl($b, 3), 'tanggal_terima' => $this->tgl($b, 6), 'asal_surat' => $asal, 'perihal' => $hal, 'sifat_surat' => $sifat,
                    'ringkasan' => TampilanContohSeeder::CATATAN, 'status_disposisi' => $sudah ? 'Sudah' : 'Belum', 'disposisi_kepada' => $sudah ? 'Sekretaris' : null, 'disposisi_catatan' => $sudah ? 'Ditindaklanjuti dan diumumkan.' : null, 'disposisi_oleh' => $sudah ? $this->adminKlasis->id : null, 'disposisi_at' => $sudah ? $this->tgl($b, 7) : null]);
            }
            foreach ([[3, 'Laporan triwulan pelayanan', 'Penting', $atasan], [7, 'Permohonan pelayanan firman', 'Biasa', 'Pendeta tamu (contoh)'], [10, 'Undangan rapat kerja', 'Penting', $j ? 'Anggota Majelis dan utusan sektor' : 'Majelis Jemaat se-Klasis Fakfak'], [12, 'Penyampaian hasil rapat kerja', 'Segera', $atasan]] as $i => [$b, $hal, $sifat, $tujuan]) {
                SuratKeluar::firstOrCreate(['no_surat' => sprintf('CTH/%03d/%s/%d', $i + 1, $kode, $this->th)], ['klasis_id' => $j ? null : $kl, 'jemaat_id' => $j, 'tanggal_surat' => $this->tgl($b, 12), 'tujuan_surat' => $tujuan, 'perihal' => $hal, 'sifat_surat' => $sifat, 'ringkasan' => TampilanContohSeeder::CATATAN]);
            }
        }
    }

    private function sidang(): void
    {
        $isi = function (array $kunci, array $data) {
            RisalahSidang::firstOrCreate(['nomor_keputusan' => $kunci[0]], $data + ['tempat_sidang' => $kunci[1]]);
        };
        foreach ($this->jemaat as $j) {
            $kode = substr($j->kode_jemaat, -2);
            $tetap = ['tingkat_sidang' => 'Jemaat', 'jemaat_id' => $j->id, 'klasis_id' => null, 'status_pengesahan' => 'Disahkan', 'diputuskan_oleh' => $this->adminKlasis->id];
            $isi(["CTH/PSJ/$kode/2025", $j->nama_jemaat], $tetap + ['judul_sidang' => 'Persidangan Jemaat '.$this->nama($j), 'jenis_sidang' => 'Persidangan', 'tanggal_sidang' => '2025-02-15', 'diajukan_pada' => '2025-02-20', 'diputuskan_pada' => '2025-03-05', 'ringkasan_keputusan' => 'Laporan pertanggungjawaban diterima; pokok program 2025-2030 ditetapkan; BPP jemaat dipilih.']);
            $isi(["CTH/RKJ/$kode/{$this->th}", $j->nama_jemaat], $tetap + ['judul_sidang' => 'Rapat Kerja Jemaat '.$this->nama($j).' '.$this->th, 'jenis_sidang' => 'Rapat Kerja', 'tanggal_sidang' => $this->tgl(11, 21), 'diajukan_pada' => $this->tgl(11, 26), 'diputuskan_pada' => $this->tgl(12, 10), 'ringkasan_keputusan' => 'Evaluasi program dan APBJ '.$this->th.'; penetapan program dan APBJ '.($this->th + 1).'.']);
        }
        $tetap = ['tingkat_sidang' => 'Klasis', 'klasis_id' => $this->klasis->id, 'jemaat_id' => null];
        $isi(['CTH/PSK/2025', 'Fakfak'], $tetap + ['judul_sidang' => 'Persidangan Klasis Fakfak 2025', 'jenis_sidang' => 'Persidangan', 'tanggal_sidang' => '2025-04-10', 'status_pengesahan' => 'Disahkan', 'diajukan_pada' => '2025-04-20', 'diputuskan_pada' => '2025-05-12', 'ringkasan_keputusan' => 'MPK dan BPP Klasis periode 2025-2030 dipilih; pokok program lima tahun ditetapkan.']);
        $isi(['CTH/RKK/'.$this->th, 'Wagom'], $tetap + ['judul_sidang' => 'Rapat Kerja Klasis Fakfak '.$this->th, 'jenis_sidang' => 'Rapat Kerja', 'tanggal_sidang' => $this->tgl(12, 11), 'status_pengesahan' => 'Diajukan', 'diajukan_pada' => $this->tgl(12, 18), 'ringkasan_keputusan' => 'Program dan APB Klasis '.($this->th + 1).' ditetapkan; rekomendasi pemekaran Pos Pelayanan dibahas.']);

        if (! BukuSidang::where('klasis_id', $this->klasis->id)->exists()) {
            $nama = fn (string $nipg) => Pegawai::where('nipg', $nipg)->firstOrFail();
            [$ketua, $sek] = [$nama('CTH-FFK-P01'), $nama('CTH-FFK-P03')];
            BukuSidang::create(['klasis_id' => $this->klasis->id, 'jenis' => 'Rakersis', 'ke' => 'II', 'tahun' => $this->th, 'tahun_program' => $this->th + 1, 'tema' => 'Berjalan dan bertumbuh bersama (contoh)', 'subtema' => 'Menata pelayanan yang tertib dan mandiri', 'tempat' => 'Jemaat Sion Wagom', 'tanggal_mulai' => $this->tgl(12, 11),
                'tanggal_selesai' => $this->tgl(12, 13), 'ditetapkan_di' => 'Fakfak', 'nama_ketua' => $this->gelar($ketua), 'nipg_ketua' => $ketua->nipg, 'nama_sekretaris' => $this->gelar($sek), 'nipg_sekretaris' => $sek->nipg, 'status' => 'draft', 'created_by' => $this->adminKlasis->id])->isiBagianAwal();
        }
    }

    /** Pemilihan Penatua dan Diaken 2025 yang menghasilkan majelis sekarang. */
    private function pemilihan(): void
    {
        foreach ($this->jemaat as $j) {
            if (PemilihanMajelis::where('jemaat_id', $j->id)->exists()) {
                continue;
            }
            $terpilih = PejabatGerejawi::with('anggotaJemaat')->where('status_aktif', 'Aktif')->whereHas('anggotaJemaat', fn ($q) => $q->where('jemaat_id', $j->id))->get();
            $pemilih = AnggotaJemaat::where('jemaat_id', $j->id)->whereNotNull('tanggal_sidi')->where('tanggal_sidi', '<', '2025-01-01')->get();
            $hadir = (int) round($pemilih->count() * .85);
            $p = PemilihanMajelis::create(['jemaat_id' => $j->id, 'klasis_id' => $this->klasis->id, 'tahun' => 2025, 'tahap' => 'ditahbiskan', 'kuota_penatua' => $terpilih->where('jabatan', 'Penatua')->count(), 'kuota_diaken' => $terpilih->where('jabatan', 'Diaken')->count(), 'dps_diumumkan' => '2025-01-05', 'dpt_ditetapkan' => '2025-01-20', 'dpt_disahkan' => '2025-02-01',
                'dpt_disahkan_oleh' => $this->adminKlasis->id, 'panitia_dilantik' => '2025-03-09', 'calon_diumumkan' => '2025-04-06', 'tanggal_pemilihan' => '2025-05-04', 'tempat_pemilihan' => $j->nama_jemaat, 'tanggal_pentahbisan' => '2025-05-18', 'surat_suara_sah' => $hadir, 'surat_suara_batal' => 0, 'catatan' => TampilanContohSeeder::CATATAN]);
            foreach ($pemilih as $i => $a) {
                PemilihanPemilih::create(['pemilihan_id' => $p->id, 'anggota_jemaat_id' => $a->id, 'nama' => $a->nama_lengkap, 'sektor' => $a->sektor_pelayanan, 'memenuhi' => true, 'hadir' => $i < $hadir]);
            }
            foreach ($terpilih->values() as $i => $t) {
                PemilihanCalon::create(['pemilihan_id' => $p->id, 'anggota_jemaat_id' => $t->anggota_jemaat_id, 'nama' => $t->anggotaJemaat->nama_lengkap, 'jabatan' => $t->jabatan, 'sektor' => $t->anggotaJemaat->sektor_pelayanan, 'jumlah_pengusul' => 10, 'bersedia' => true, 'orientasi' => true, 'status' => 'terpilih', 'suara' => max(3, $hadir - 2 - $i)]);
            }
        }
    }

    private function pastoral(): void
    {
        foreach ($this->jemaat as $j) {
            $pdt = $this->pendeta($j);
            if (! JurnalPelayanan::where('jemaat_id', $j->id)->exists()) {
                foreach ([[9, 'Diakonia & Sosial', 'Kunjungan kepada warga lanjut usia di Sektor 1.', 'Kunjungan rutin setiap bulan bersama diaken.'], [10, 'Pembinaan Teologi', 'Katekisasi calon sidi, materi Pengakuan Iman.', 'Lanjut ke materi sakramen.'], [11, 'Evaluasi Umum', 'Evaluasi kehadiran ibadah sektor.', 'Jadwal ibadah disesuaikan dengan waktu kerja warga.'], [12, 'Pembangunan Fisik', 'Peninjauan perbaikan ruang konsistori.', 'Anggaran diusulkan pada APBJ.']] as [$b, $kat, $isi, $lanjut]) {
                    JurnalPelayanan::create(['jemaat_id' => $j->id, 'pegawai_id' => $pdt->id, 'kategori' => $kat, 'tanggal_kegiatan' => $this->tgl($b, 14), 'konteks_situasi' => $isi.' (contoh)', 'tindak_lanjut' => $lanjut, 'rahasia' => false]);
                }
            }
        }
        [$bethel, $sion] = [$this->jemaat[0], $this->jemaat[1]];
        $bebas = fn (Jemaat $j) => AnggotaJemaat::where('jemaat_id', $j->id)->where('status_dalam_keluarga', 'Anak')->where('tanggal_lahir', '<=', now()->subYears(18)->toDateString())
            ->whereNotIn('id', \App\Models\StrukturOrganisasi::whereNotNull('anggota_jemaat_id')->select('anggota_jemaat_id'))->orderByDesc('id')->first()
            ?? AnggotaJemaat::where('jemaat_id', $j->id)->where('status_dalam_keluarga', 'Anak')->orderByDesc('id')->firstOrFail();
        foreach ([['CTH/PND/001/'.$this->th, $sion, $bethel, 'diajukan', $this->tgl(12, 20), 'Pindah tempat tinggal ke Fakfak kota'], ['CTH/PND/002/'.$this->th, $bethel, $sion, 'dibatalkan', $this->tgl(6, 9), 'Rencana pindah dibatalkan keluarga']] as [$no, $asal, $tujuan, $status, $tgl, $alasan]) {
            if (! Atestasi::where('nomor_surat', $no)->exists()) {
                $s = Atestasi::create(['nomor_surat' => $no, 'jenis' => 'antar_jemaat', 'jemaat_asal_id' => $asal->id, 'jemaat_tujuan_id' => $tujuan->id, 'tanggal_surat' => $tgl, 'alasan' => $alasan, 'status' => $status, 'dibuat_oleh' => $this->adminKlasis->id]);
                DB::table('atestasi_anggota')->insert(['atestasi_id' => $s->id, 'anggota_jemaat_id' => $bebas($asal)->id]);
            }
        }
        if (! DisiplinGereja::where('nomor_keputusan', 'CTH/DSP/001')->exists()) {
            $a = $bebas($bethel);
            DisiplinGereja::create(['subjek' => 'anggota', 'anggota_jemaat_id' => $a->id, 'jemaat_id' => $bethel->id, 'klasis_id' => $this->klasis->id, 'nama' => $a->nama_lengkap, 'pelanggaran' => 'moral', 'bentuk' => ['a'], 'didengar_pada' => '2025-06-02', 'tanggal_keputusan' => '2025-06-10', 'nomor_keputusan' => 'CTH/DSP/001', 'mulai' => '2025-06-15', 'selesai' => '2025-12-15', 'diperpanjang' => 0, 'status' => 'dipulihkan', 'pertimbangan' => TampilanContohSeeder::CATATAN, 'dibuat_oleh' => $this->adminJemaat->id]);
        }
    }

    private function wadah(): void
    {
        $unit = [['klasis', $this->klasis->id, null], ...$this->jemaat->map(fn ($j) => ['jemaat', $this->klasis->id, $j->id])->all()];
        $wadah = JenisWadahKategorial::whereIn('nama_wadah', ['PAR', 'PP', 'PERWATA', 'PERPRI', 'PERLANSIA'])->orderBy('urutan')->get();
        $semua = AnggotaJemaat::whereIn('jemaat_id', $this->jemaat->pluck('id'))->where('status_keanggotaan', 'Aktif')->orderBy('id')->get();
        $umur = fn ($a) => Carbon::parse($a->tanggal_lahir)->age;
        $dipakai = WadahKategorialPengurus::where('is_active', true)->whereNotNull('anggota_jemaat_id')->pluck('anggota_jemaat_id')->flip()->all();

        // Ketua semua unit lebih dulu, baru jabatan berikutnya; satu orang hanya satu kepengurusan.
        foreach (WadahKategorialPengurus::JABATAN_INTI as $jabatan) {
            foreach ($wadah as $w) {
                foreach ($unit as [$tingkat, $k, $j]) {
                    if (WadahKategorialPengurus::where('jenis_wadah_id', $w->id)->where('tingkat', $tingkat)->where('jemaat_id', $j)->when(! $j, fn ($q) => $q->where('klasis_id', $k))->where('jabatan', $jabatan)->where('is_active', true)->exists()) {
                        continue;
                    }
                    // Pengurus PAR adalah pengasuh dewasa muda; wadah lain dari anggotanya sendiri.
                    [$min, $maks] = $w->nama_wadah === 'PAR' ? [18, 54] : [$w->rentang_usia_min, $w->rentang_usia_max];
                    $a = $semua->first(fn ($a) => ! isset($dipakai[$a->id]) && (! $j || $a->jemaat_id === $j) && $umur($a) >= $min && $umur($a) <= $maks && (! $w->jenis_kelamin || $a->jenis_kelamin === $w->jenis_kelamin));
                    if (! $a) {
                        continue;
                    }
                    $dipakai[$a->id] = true;
                    WadahKategorialPengurus::create(['jenis_wadah_id' => $w->id, 'tingkat' => $tingkat, 'klasis_id' => $k, 'jemaat_id' => $j, 'anggota_jemaat_id' => $a->id, 'jabatan' => $jabatan, 'nomor_sk' => 'CTH/SK-W/'.($j ?? 'K'), 'periode_mulai' => '2025-06-01', 'periode_selesai' => $j ? '2028-05-31' : '2030-05-31', 'is_active' => true]);
                }
            }
        }

        $program = ['PAR' => ['Sekolah Minggu kreatif', 'Perayaan HUT PAR'], 'PP' => ['Latihan kepemimpinan pemuda', 'Bakti sosial pemuda'], 'PERWATA' => ['Pembinaan keluarga Kristen', 'Pelatihan pangan lokal'], 'PERPRI' => ['Kerja bakti rumah ibadah', 'Diskusi peran ayah'], 'PERLANSIA' => ['Pemeriksaan kesehatan lansia', 'Kunjungan kasih lansia']];
        foreach ($unit as [$tingkat, $k, $j]) {
            $s = $j ? self::SKALA[$this->jemaat->firstWhere('id', $j)->kode_jemaat] : 1.5;
            $tempat = $j ? $this->nama($this->jemaat->firstWhere('id', $j)) : 'Aula Kantor Klasis';
            foreach ($wadah as $w) {
                $d = ['jenis_wadah_id' => $w->id, 'tingkat' => $tingkat, 'klasis_id' => $k, 'jemaat_id' => $j];
                if (WadahKategorialProgramKerja::where('jenis_wadah_id', $w->id)->where('tingkat', $tingkat)->where('klasis_id', $k)->where('jemaat_id', $j)->exists()) {
                    continue;
                }
                $ketua = WadahKategorialPengurus::with('anggotaJemaat')->where('jenis_wadah_id', $w->id)->where('tingkat', $tingkat)->where('klasis_id', $k)->where('jemaat_id', $j)->where('jabatan', 'Ketua')->first()?->anggotaJemaat?->nama_lengkap;
                foreach ([$this->th, $this->th + 1] as $tahun) {
                    $lalu = $tahun === $this->th;
                    $induk = [];
                    foreach ($program[$w->nama_wadah] as $i => $nama) {
                        $induk[$i] = WadahKategorialProgramKerja::create($d + ['tahun_program' => $tahun, 'nama_program' => $nama, 'deskripsi' => TampilanContohSeeder::CATATAN, 'tujuan' => 'Menguatkan persekutuan, kesaksian, dan pelayanan '.$w->nama_wadah.'.', 'penanggung_jawab' => $ketua, 'status_pelaksanaan' => $lalu ? 2 : 0, 'target_anggaran' => round(2000000 * $s, -4)]);
                        if ($lalu) {
                            $b = 3 + ($i * 5 + $w->urutan) % 9;
                            WadahKategorialKegiatan::create($d + ['program_kerja_id' => $induk[$i]->id, 'nama_kegiatan' => $nama, 'tanggal_mulai' => $this->tgl($b, 16), 'tanggal_selesai' => $this->tgl($b, 16), 'tempat' => $tempat, 'jumlah_peserta' => (int) round(mt_rand(12, 30) * max(.5, $s)), 'ringkasan' => 'Kegiatan berjalan baik (contoh).', 'dicatat_oleh' => $this->adminKlasis->id]);
                        }
                    }
                    $pos = fn (string $jenis, string $nama, float $n, ?int $prog = null) => WadahKategorialAnggaran::create($d + ['program_kerja_id' => $prog, 'tahun_anggaran' => $tahun, 'jenis_anggaran' => $jenis, 'nama_pos_anggaran' => $nama, 'jumlah_target' => round($n * $s, -4), 'jumlah_realisasi' => 0, 'keterangan' => TampilanContohSeeder::CATATAN]);
                    $masuk = $pos('penerimaan', 'Iuran dan kolekta wadah', 3600000);
                    $keluar = [$pos('pengeluaran', $program[$w->nama_wadah][0], 1700000, $induk[0]->id), $pos('pengeluaran', $program[$w->nama_wadah][1], 1500000, $induk[1]->id)];
                    if ($lalu) {
                        $trx = fn ($a, string $tgl, string $jenis, float $n, string $u) => WadahKategorialTransaksi::create(['anggaran_id' => $a->id, 'tanggal_transaksi' => $tgl, 'jenis_transaksi' => $jenis, 'jumlah' => round($n * $s, -3), 'uraian' => $u, 'dicatat_oleh_user_id' => $this->adminKlasis->id]);
                        foreach ([1, 4, 7, 10] as $b) {
                            $trx($masuk, $this->tgl($b, 10), 'masuk', 900000, 'Iuran dan kolekta triwulan');
                        }
                        foreach ($keluar as $i => $a) {
                            $trx($a, $this->tgl(3 + ($i * 5 + $w->urutan) % 9, 15), 'keluar', [1450000, 1300000][$i], 'Biaya '.$program[$w->nama_wadah][$i]);
                        }
                    }
                }
            }
        }
    }

    private function pengawasan(): void
    {
        foreach ($this->jemaat as $i => $j) {
            Visitasi::firstOrCreate(['pelaksana' => 'klasis', 'klasis_id' => $this->klasis->id, 'jemaat_id' => $j->id, 'tanggal' => $this->tgl(4 + $i * 3, 18)], ['tim' => 'Ketua, Sekretaris, dan satu anggota MPK (contoh)', 'temuan' => 'Administrasi anggota tertib; arsip surat perlu dirapikan.', 'rekomendasi' => 'Lengkapi berita acara serah terima inventaris.', 'tindak_lanjut' => $i < 2 ? 'Arsip sudah ditata ulang per tahun.' : null, 'dilaporkan_pada' => $this->tgl(4 + $i * 3, 28), 'dibuat_oleh' => $this->adminKlasis->id]);
        }
        $periksa = function (string $lingkup, ?int $k, ?int $j, string $kode, float $saldo, string $tim) {
            if (PemeriksaanBpp::where('nomor_surat_tugas', $kode)->exists()) {
                return;
            }
            $p = PemeriksaanBpp::create(['lingkup' => $lingkup, 'klasis_id' => $k, 'jemaat_id' => $j, 'alasan' => 'sidang', 'diminta_pada' => $this->tgl(11, 2), 'nomor_surat_tugas' => $kode, 'periode_dari' => $this->tgl(1, 1), 'periode_sampai' => $this->tgl(10, 31), 'tanggal_periksa' => $this->tgl(11, 10), 'pemeriksa' => $tim, 'saldo_buku' => $saldo, 'kas_fisik' => $saldo, 'kesimpulan' => 'Saldo buku sama dengan kas fisik. Pembukuan dapat diterima dengan perbaikan administrasi.', 'status' => 'Disampaikan', 'disampaikan_pada' => $this->tgl(11, 17), 'dibuat_oleh' => $this->adminKlasis->id]);
            TemuanBpp::create(['pemeriksaan_id' => $p->id, 'uraian' => 'Sebagian bukti pengeluaran belum diberi nomor urut.', 'rekomendasi' => 'Beri nomor dan arsipkan per bulan.', 'nilai' => 0, 'status' => 'Selesai', 'tanggapan' => 'Sudah diberi nomor.', 'selesai_pada' => $this->tgl(11, 28)]);
            TemuanBpp::create(['pemeriksaan_id' => $p->id, 'uraian' => 'Daftar inventaris belum memuat kondisi terbaru.', 'rekomendasi' => 'Perbarui kondisi aset.', 'nilai' => 0, 'status' => 'Proses', 'tanggapan' => 'Pendataan ulang sedang berjalan.']);
        };
        foreach ($this->jemaat as $j) {
            $saldo = (float) TransaksiJemaat::where('jemaat_id', $j->id)->where('tanggal', '<=', $this->tgl(10, 31))->sum(DB::raw("CASE WHEN jenis_transaksi='Pemasukan' THEN nominal ELSE -nominal END"));
            $periksa('jemaat', null, $j->id, 'CTH/BPP/'.substr($j->kode_jemaat, -2).'/'.$this->th, $saldo, 'BPP lingkup jemaat (contoh)');
        }
        $saldo = (float) TransaksiInduk::where('transaksi_induk.klasis_id', $this->klasis->id)->where('tanggal_transaksi', '<=', $this->tgl(10, 31))->join('mata_anggaran as m', 'm.id', '=', 'transaksi_induk.mata_anggaran_id')->sum(DB::raw("CASE WHEN m.jenis='Pendapatan' THEN nominal ELSE -nominal END"));
        $periksa('klasis', $this->klasis->id, null, 'CTH/BPP/K/'.$this->th, $saldo, 'BPP lingkup klasis (contoh)');
    }

    private function triwulan(): void
    {
        $unit = [['klasis', $this->klasis->id, null], ...$this->jemaat->map(fn ($j) => ['jemaat', $this->klasis->id, $j->id])->all()];
        foreach ($unit as [$lingkup, $k, $j]) {
            foreach ([1, 2, 3, 4] as $tw) {
                if (LaporanTriwulan::milik(['lingkup' => $lingkup, 'klasis_id' => $k, 'jemaat_id' => $j])->where('tahun', $this->th)->where('triwulan', $tw)->exists()) {
                    continue;
                }
                $status = $tw < 4 ? 'Diterima' : ($lingkup === 'klasis' ? 'Draft' : 'Dikirim');
                $kirim = LaporanTriwulan::batas($this->th, $tw)->subDays(12)->min(now());
                $l = new LaporanTriwulan(['lingkup' => $lingkup, 'klasis_id' => $k, 'jemaat_id' => $j, 'tahun' => $this->th, 'triwulan' => $tw, 'kegiatan' => 'Ibadah Minggu, ibadah sektor dan unit, kegiatan wadah kategorial, dan perkunjungan (contoh).', 'masalah' => 'Kehadiran ibadah sektor belum merata.', 'rencana' => 'Penjadwalan ulang ibadah unit dan pembinaan majelis.', 'status' => $status,
                    'dikirim_pada' => $status === 'Draft' ? null : $kirim, 'diperiksa_oleh' => $status === 'Diterima' && $lingkup === 'jemaat' ? $this->adminKlasis->id : null, 'diperiksa_pada' => $status === 'Diterima' ? $kirim->copy()->addDays(4) : null]);
                $l->statistik = $l->hitungStatistik();
                $l->save();
            }
        }
    }
}
