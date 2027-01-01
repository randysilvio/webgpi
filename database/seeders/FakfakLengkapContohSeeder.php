<?php

namespace Database\Seeders;

use App\Models\AnggotaJemaat;
use App\Models\Jemaat;
use App\Models\Klasis;
use App\Models\Pegawai;
use App\Models\PejabatGerejawi;
use App\Models\StrukturOrganisasi as S;
use App\Support\Kop;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Data contoh (fiktif): susunan lengkap Klasis Fakfak (Contoh) dan ketiga jemaatnya beserta foto ilustrasi.
 * Membutuhkan TampilanContohSeeder. Aman diulang; dihapus oleh HapusContohSeeder.
 *   php artisan db:seed --class=FakfakLengkapContohSeeder
 */
class FakfakLengkapContohSeeder extends Seeder
{
    public const FOLDER_FOTO = 'foto_contoh';

    private const MULAI = 2025;

    /** @var array<int, true> warga yang sudah dipakai */
    private array $terpakai = [];

    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            $this->command?->error('Data contoh hanya boleh dimuat di lingkungan lokal.');

            return;
        }
        $klasis = Klasis::where('kode_klasis', 'CTH-FFK')->first();
        if (! $klasis) {
            $this->command?->error('Jalankan TampilanContohSeeder lebih dulu.');

            return;
        }

        DB::transaction(function () use ($klasis) {
            $this->profil($klasis);
            $p = $this->pegawai($klasis);
            $jemaat = Jemaat::where('klasis_id', $klasis->id)->where('kode_jemaat', 'like', 'CTH-FFK-%')->orderBy('kode_jemaat')->get()->keyBy('kode_jemaat');

            $this->susun('jemaat', $klasis, $jemaat['CTH-FFK-01'], ['Ketua' => $p['CTH-FFK-P04'], 'Penghentar Jemaat' => $p['CTH-FFK-P05']], 4);
            $this->susun('jemaat', $klasis, $jemaat['CTH-FFK-02'], ['Ketua' => $p['CTH-FFK-P06']], 3, ['Penghentar Jemaat']);
            // Bakal Jemaat: susunan ringkas sesuai kebutuhan pelayanan.
            $this->susun('jemaat', $klasis, $jemaat['CTH-FFK-03'], ['Ketua' => $p['CTH-FFK-P07']], 2, ['Penghentar Jemaat', 'Wakil Ketua II', 'Wakil Ketua III', 'Wakil Sekretaris'], false);
            $this->susun('klasis', $klasis, null, [
                'Ketua' => $p['CTH-FFK-P01'], 'Wakil Ketua I' => $p['CTH-FFK-P02'], 'Sekretaris' => $p['CTH-FFK-P03'],
                'Bendahara' => $p['CTH-FFK-P08'], 'Staf Tata Usaha' => $p['CTH-PGW-001'],
            ], 3);
        });
        Kop::lupakan();
        $this->command?->info('Susunan Klasis Fakfak (Contoh) dan jemaatnya dimuat.');
    }

    private function profil(Klasis $k): void
    {
        foreach ([
            'wilayah_pelayanan' => 'Kota Fakfak, Wagom, dan Kokas', 'nomor_sk_pembentukan' => 'CTH/SK/MPS/VIII/1986', 'email_klasis' => 'klasis.fakfak@contoh.test',
            'telepon_kantor' => '0956-000000', 'sejarah_singkat' => TampilanContohSeeder::CATATAN,
        ] as $kolom => $isi) {
            if (blank($k->{$kolom})) {
                $k->{$kolom} = $isi;
            }
        }
        $k->save();
    }

    /** @return Collection<string, Pegawai> */
    private function pegawai(Klasis $k): Collection
    {
        $j = Jemaat::where('kode_jemaat', 'like', 'CTH-FFK-%')->pluck('id', 'kode_jemaat');
        foreach ([
            ['P01', 'Pdt.', 'Lukas Tanggahma', 'S.Th', 'L', '1976-04-12', null], ['P02', 'Pdt.', 'Marlina Hegemur', 'M.Th', 'P', '1980-09-03', null],
            ['P03', 'Pdt.', 'Yusak Rumagesan', 'S.Th', 'L', '1983-01-21', null], ['P04', 'Pdt.', 'Ester Patiran', 'S.Th', 'P', '1979-11-08', 'CTH-FFK-01'],
            ['P05', 'Pdt.', 'Daniel Weripang', 'S.Si.Teol', 'L', '1990-06-17', 'CTH-FFK-01'], ['P06', 'Pdt.', 'Simon Ginuni', 'S.Th', 'L', '1981-02-26', 'CTH-FFK-02'],
            ['P07', 'Pdt.', 'Rahel Iha', 'S.Th', 'P', '1988-07-30', 'CTH-FFK-03'], ['P08', null, 'Paulus Kabes', 'S.E', 'L', '1985-12-05', null],
        ] as [$kode, $depan, $nama, $belakang, $jk, $lahir, $kodeJemaat]) {
            Pegawai::updateOrCreate(['nipg' => 'CTH-FFK-'.$kode], [
                'gelar_depan' => $depan, 'nama_lengkap' => $nama, 'gelar_belakang' => $belakang, 'jenis_kelamin' => $jk, 'tanggal_lahir' => $lahir, 'tempat_lahir' => 'Fakfak',
                'jenis_pegawai' => $depan ? 'Pendeta' : 'Pegawai Kantor', 'status_kepegawaian' => 'Organik', 'status_aktif' => 'Aktif',
                'klasis_id' => $k->id, 'jemaat_id' => $j[$kodeJemaat] ?? null, 'catatan_khusus' => TampilanContohSeeder::CATATAN,
            ]);
        }
        $semua = Pegawai::where('nipg', 'like', 'CTH-FFK-P%')->orWhere('nipg', 'CTH-PGW-001')->get()->keyBy('nipg');
        foreach ($semua as $p) {
            if (! $p->foto_diri) {
                $p->forceFill(['foto_diri' => $this->foto('pegawai-'.$p->id, $p->jenis_kelamin === 'P', $p->id)])->save();
            }
        }

        return $semua;
    }

    /**
     * @param  array<string, Pegawai>  $tetap  jabatan => pegawai
     * @param  string[]  $tanpa  jabatan yang tidak dipakai
     */
    private function susun(string $lingkup, Klasis $klasis, ?Jemaat $jemaat, array $tetap, int $anggota, array $tanpa = [], bool $bidang = true): void
    {
        $majelis = S::MAJELIS[$lingkup];
        $susunan = S::susunanLengkap($lingkup);
        $susunan[$majelis] = array_merge(
            array_filter($susunan[$majelis], fn ($b) => $b[0] !== 'Anggota' && ! in_array($b[0], $tanpa, true)),
            array_fill(0, $anggota, ['Anggota', null])
        );
        $susunan[S::BADAN_BIDANG] = $bidang ? [...$susunan[S::BADAN_BIDANG], ...($lingkup === 'klasis' ? [['Staf Tata Usaha', null]] : [])] : [];

        $pemilik = ['lingkup' => $lingkup, 'klasis_id' => $lingkup === 'klasis' ? $klasis->id : null, 'jemaat_id' => $jemaat?->id];
        $ada = S::lingkup($lingkup, $klasis->id, $jemaat?->id)->where('aktif', true)->orderBy('urutan')->get()->groupBy(fn ($s) => $s->badan.'|'.$s->jabatan);

        $perangkap = []; // anggota majelis yang boleh memimpin satu bidang/sub bidang
        foreach ($susunan as $badan => $baris) {
            foreach (array_values($baris) as $i => [$jabatan, $nb]) {
                $s = $ada->get($badan.'|'.$jabatan)?->shift() ?? new S($pemilik + ['badan' => $badan, 'jabatan' => $jabatan, 'aktif' => true]);
                $s->fill(['bidang' => $nb, 'urutan' => ($i + 1) * 10]);
                if ($badan !== S::BADAN_BENDAHARA) {
                    $s->fill(['periode_mulai' => self::MULAI, 'periode_selesai' => self::MULAI + S::MASA]);
                }
                if (! $s->pegawai_id && ! $s->anggota_jemaat_id) {
                    $pgw = in_array($badan, [$majelis, S::BADAN_BENDAHARA, S::BADAN_BIDANG], true) ? ($tetap[$jabatan] ?? null) : null;
                    $orang = $pgw ? ['pegawai_id' => $pgw->id] : null;
                    if (! $orang && $badan === S::BADAN_BIDANG && $perangkap) {
                        $orang = array_shift($perangkap);
                    }
                    if (! $orang) {
                        $w = $this->warga($klasis, $jemaat);
                        $orang = $w ? ['anggota_jemaat_id' => $w->id] : [];
                        if ($w && $badan === $majelis && $jemaat) {
                            PejabatGerejawi::firstOrCreate(['anggota_jemaat_id' => $w->id, 'status_aktif' => 'Aktif'], [
                                'jabatan' => $i % 2 ? 'Diaken' : 'Penatua', 'periode_mulai' => self::MULAI, 'periode_selesai' => self::MULAI + 5, 'no_sk_pelantikan' => 'CTH/SK/2025',
                            ]);
                        }
                    }
                    $s->fill($orang);
                    if ($orang) {
                        $s->nama_manual = null;
                    }
                }
                if ($galat = S::bentrok($s->only(['lingkup', 'klasis_id', 'jemaat_id', 'badan', 'jabatan', 'bidang', 'pegawai_id', 'anggota_jemaat_id', 'aktif']), $s->id)) {
                    throw new \RuntimeException(reset($galat));
                }
                $s->save();
                if ($badan === $majelis && ! in_array($jabatan, ['Ketua', 'Penghentar Jemaat'], true) && ($s->pegawai_id || $s->anggota_jemaat_id)) {
                    $sudah = S::lingkup($lingkup, $klasis->id, $jemaat?->id)->where('badan', S::BADAN_BIDANG)
                        ->whereIn('id', S::milikOrang($s->pegawai_id, $s->anggota_jemaat_id)->select('id'))->exists();
                    if (! $sudah) {
                        $perangkap[] = array_filter($s->only(['pegawai_id', 'anggota_jemaat_id']));
                    }
                }
                if ($s->anggota_jemaat_id) {
                    $w = AnggotaJemaat::find($s->anggota_jemaat_id);
                    if (! $w->foto_path) {
                        $w->forceFill(['foto_path' => $this->foto('warga-'.$w->id, $w->jenis_kelamin === 'Perempuan', $w->id)])->saveQuietly();
                    }
                }
            }
        }
    }

    /**
     * Warga contoh dewasa yang sudah sidi, diutamakan yang belum memegang jabatan. Untuk klasis, bila habis,
     * dipakai warga yang hanya menjabat di jemaatnya (rangkap antarlingkup dimungkinkan Tata Gereja).
     */
    private function warga(Klasis $klasis, ?Jemaat $jemaat): ?AnggotaJemaat
    {
        $dasar = fn () => AnggotaJemaat::where('nik', 'like', 'CTH%')->where('status_keanggotaan', 'Aktif')->whereNotNull('tanggal_sidi')
            ->where('tanggal_lahir', '<=', now()->subYears(21)->toDateString())
            ->whereIn('jemaat_id', $jemaat ? [$jemaat->id] : Jemaat::where('klasis_id', $klasis->id)->select('id'))
            ->orderByRaw("status_dalam_keluarga = 'Anak'")->orderBy('id');
        $w = $dasar()->whereNotIn('id', array_keys($this->terpakai))
            ->whereNotIn('id', S::where('aktif', true)->whereNotNull('anggota_jemaat_id')->select('anggota_jemaat_id'))->first();
        if (! $w && ! $jemaat) {
            $w = $dasar()->whereNotIn('id', S::lingkup('klasis', $klasis->id)->where('aktif', true)->whereNotNull('anggota_jemaat_id')->select('anggota_jemaat_id'))->first();
        }
        if ($w) {
            $this->terpakai[$w->id] = true;
        }

        return $w;
    }

    /** Foto ilustrasi 3x4 (siluet berwarna), bukan foto orang. */
    private function foto(string $nama, bool $perempuan, int $benih): string
    {
        $g = imagecreatetruecolor(900, 1200);
        $warna = fn (array $c) => imagecolorallocate($g, ...$c);
        $latar = [[188, 202, 230], [215, 234, 223], [250, 239, 196], [217, 220, 227], [243, 222, 214]][$benih % 5];
        $baju = [[20, 48, 110], [31, 104, 65], [116, 16, 31], [50, 55, 66], [137, 105, 11]][intdiv($benih, 2) % 5];
        $kulit = $warna([[122, 78, 52], [101, 63, 42], [141, 92, 62]][$benih % 3]);
        $rambut = $warna([28, 22, 20]);
        imagefill($g, 0, 0, $warna($latar));
        if ($perempuan) {
            imagefilledellipse($g, 450, 500, 500, 620, $rambut);
        }
        imagefilledellipse($g, 450, 1180, 840, 760, $warna($baju));
        imagefilledrectangle($g, 375, 650, 525, 830, $kulit);
        imagefilledellipse($g, 450, 830, 150, 110, $kulit);
        imagefilledellipse($g, 450, 440, 400, 400, $rambut);
        imagefilledellipse($g, 450, 510, 350, 430, $kulit);
        $kecil = imagecreatetruecolor(300, 400);
        imagecopyresampled($kecil, $g, 0, 0, 0, 0, 300, 400, 900, 1200);
        ob_start();
        imagejpeg($kecil, null, 88);
        $path = self::FOLDER_FOTO.'/'.$nama.'.jpg';
        Storage::disk('public')->put($path, ob_get_clean());

        return $path;
    }
}
