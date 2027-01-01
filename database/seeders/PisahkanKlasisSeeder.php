<?php

namespace Database\Seeders;

use App\Models\AnggotaJemaat;
use App\Models\Jemaat;
use App\Models\Klasis;
use App\Models\Pegawai;
use App\Models\User;
use App\Support\PetaWilayah;
use App\Support\PindahKlasis;
use App\Support\Wilayah;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Pemekaran klasis: Jayapura-Nabire menjadi Jayapura dan Nabire; Sorong-Manokwari menjadi Sorong dan Manokwari.
 * Hanya perlu bila data klasis, jemaat, atau pegawai sudah diimpor sebelum pemekaran ini.
 *
 *   php artisan db:seed --class=PisahkanKlasisSeeder
 *
 * Aman diulang. Klasis lama berganti nama (id dan arsipnya tetap), jemaat di Nabire dan Manokwari keluar ke
 * klasis baru bersama data yang masih berjalan, kode jemaat serta awalan nomor induk dan No. KK jemaatnya mengikuti.
 */
class PisahkanKlasisSeeder extends Seeder
{
    private const PEMEKARAN = [
        'JPR' => [
            'lama' => 'KLASIS JAYAPURA-NABIRE', 'sisa' => 'KLASIS JAYAPURA', 'batas_bujur' => [0, 138],
            'kota' => 'NABIRE', 'jemaat' => ['JPR-01' => 'NBR-01', 'JPR-04' => 'NBR-02'],
            'baru' => [
                'nama_klasis' => 'KLASIS NABIRE', 'kode_klasis' => 'NBR', 'pusat_klasis' => 'Nabire', 'kabupaten_kota' => 'Nabire',
                'latitude' => '-3.36', 'longitude' => '135.502', 'klasis_induk' => 'KLASIS JAYAPURA',
                'sejarah_singkat' => 'Hasil pemekaran Klasis Jayapura-Nabire. Dibahas dalam persidangan klasis luar biasa di Nabire, 22-23 Mei 2025.',
            ],
        ],
        'SRG' => [
            'lama' => 'KLASIS SORONG-MANOKWARI', 'sisa' => 'KLASIS SORONG', 'batas_bujur' => [132.5, 180],
            'kota' => 'MANOKWARI', 'jemaat' => ['SRG-06' => 'MKW-01'],
            'baru' => [
                'nama_klasis' => 'KLASIS MANOKWARI', 'kode_klasis' => 'MKW', 'pusat_klasis' => 'Manokwari', 'kabupaten_kota' => 'Manokwari',
                'latitude' => '-0.861', 'longitude' => '134.062', 'klasis_induk' => 'KLASIS SORONG',
                'sejarah_singkat' => 'Hasil pemekaran Klasis Sorong-Manokwari. Dikenal juga sebagai Klasis Manokwari Raya. Bakal klasis diresmikan 25 Juni 2023; ulang tahun pertama sebagai klasis dirayakan 9 Maret 2026.',
            ],
        ],
    ];

    public function run(): void
    {
        foreach (self::PEMEKARAN as $kode => $p) {
            DB::transaction(fn () => $this->pisahkan($kode, $p));
        }
        Wilayah::reset();
    }

    private function pisahkan(string $kode, array $p): void
    {
        $lama = Klasis::where('nama_klasis', $p['lama'])->first() ?? Klasis::where('kode_klasis', $kode)->first();
        if (! $lama) {
            $this->command?->info($p['lama'].': belum ada di database, tidak ada yang perlu dipisah.');

            return;
        }

        $baru = Klasis::where('kode_klasis', $p['baru']['kode_klasis'])->orWhere('nama_klasis', $p['baru']['nama_klasis'])->first()
            ?? Klasis::create($p['baru'] + (PetaWilayah::adaKolomPerkiraan('klasis') ? ['titik_perkiraan' => true] : []));
        if (strcasecmp($lama->nama_klasis, $p['lama']) === 0) {
            $lama->nama_klasis = $p['sisa'];
        }
        $this->bagiArsiran($lama, $baru, $p['batas_bujur']);
        $lama->save();

        // Nama jalan (mis. "Jl. Manokwari" di Sorong) bukan tanda letak jemaat.
        $diKota = fn (Jemaat $j) => isset($p['jemaat'][$j->kode_jemaat])
            || preg_match('/\b'.$p['kota'].'\b/i', $j->nama_jemaat.', '.preg_replace('/\b(jl|jln|jalan)\b[^,]*/i', '', (string) $j->alamat_gereja));
        $jemaat = Jemaat::where('klasis_id', $lama->id)->orderBy('kode_jemaat')->get()->filter($diKota);
        foreach ($jemaat as $j) {
            $kodeLama = (string) $j->kode_jemaat;
            $kodeBaru = $p['jemaat'][$kodeLama] ?? null;
            if ($kodeBaru && Jemaat::where('kode_jemaat', $kodeBaru)->exists()) {
                $this->command?->warn("{$j->nama_jemaat} ($kodeLama) dilewati: kode $kodeBaru sudah dipakai. Satukan kedua data jemaat itu lewat menu Jemaat.");

                continue;
            }
            $j->update(['klasis_id' => $baru->id] + ($kodeBaru ? ['kode_jemaat' => $kodeBaru] : []));
            $nomor = $kodeBaru ? $this->gantiAwalan($j->id, $kodeLama, $kodeBaru) : 0;
            $this->command?->info("{$j->nama_jemaat} pindah ke {$baru->nama_klasis}".($kodeBaru ? ", kode $kodeLama menjadi $kodeBaru" : '').($nomor ? ", $nomor nomor warga disesuaikan" : '').'.'.PindahKlasis::ambilCatatan());
        }

        // Catatan impor pegawai menyebut nomor induk dan No. KK jemaat, mis. "Nomor Buku Induk JPR-04-00012".
        foreach ($p['jemaat'] as $kodeLama => $kodeBaru) {
            Pegawai::where('catatan_khusus', 'like', "%$kodeLama-%")->toBase()->update(['catatan_khusus' => DB::raw("REPLACE(catatan_khusus, '$kodeLama-', '$kodeBaru-')")]);
        }
        $this->pindahkanPegawai($lama, $baru, $p['kota']);
    }

    /** Nomor induk dan No. KK jemaat diawali kode jemaat, mis. JPR-04-00012. Lewat query agar tidak memenuhi riwayat warga. */
    private function gantiAwalan(int $jemaatId, string $lama, string $baru): int
    {
        $n = 0;
        foreach (['nomor_buku_induk', 'kode_keluarga_internal'] as $kolom) {
            $n += AnggotaJemaat::withTrashed()->where('jemaat_id', $jemaatId)->where($kolom, 'like', $lama.'-%')->toBase()
                ->update([$kolom => DB::raw("CONCAT('$baru', SUBSTRING($kolom, ".(strlen($lama) + 1).'))')]);
        }

        return $n;
    }

    /**
     * Pegawai yang dicatat di klasis, bukan di jemaat. Dasarnya Daftar Pegawai GPI Papua yang sudah menyebut klasis baru,
     * atau jemaat tempat beribadah yang ikut pindah. Tanpa dasar itu, pegawai tetap di klasis lama.
     */
    private function pindahkanPegawai(Klasis $lama, Klasis $baru, string $kota): void
    {
        $daftar = 'Daftar Pegawai GPI Papua: Klasis ';
        $ibadah = Pegawai::adaKolomIbadah();
        $ids = Pegawai::where('klasis_id', $lama->id)->whereNull('jemaat_id')->where(function ($q) use ($daftar, $kota, $ibadah, $baru) {
            $q->where('catatan_khusus', 'like', "%$daftar$kota%");
            if ($ibadah) {
                $q->orWhere(fn ($w) => $w->whereIn('jemaat_ibadah_id', Jemaat::where('klasis_id', $baru->id)->select('id'))
                    ->where(fn ($c) => $c->whereNull('catatan_khusus')->orWhere('catatan_khusus', 'not like', "%$daftar%")));
            }
        })->pluck('id');
        Pegawai::whereKey($ids)->toBase()->update(['klasis_id' => $baru->id]);

        $akun = User::where('klasis_id', $lama->id)->whereIn('id', Pegawai::whereKey($ids)->whereNotNull('user_id')->select('user_id'))->get()
            ->reject(fn ($u) => $u->hasRole('Admin Klasis') || Wilayah::jenjangWadah($u) === 'klasis');
        User::whereKey($akun->modelKeys())->update(['klasis_id' => $baru->id]);
        if ($ids->isNotEmpty()) {
            $this->command?->info("{$baru->nama_klasis}: {$ids->count()} pegawai dipindahkan".($akun->isNotEmpty() ? " bersama {$akun->count()} akun" : '').'.');
        }

        $ragu = Pegawai::where('klasis_id', $lama->id)->whereNull('jemaat_id')->when($ibadah, fn ($q) => $q->whereNull('jemaat_ibadah_id'))
            ->where(fn ($q) => $q->whereNull('catatan_khusus')->orWhere('catatan_khusus', 'not like', "%$daftar%"))->orderBy('nama_lengkap')->pluck('nama_lengkap');
        if ($ragu->isNotEmpty()) {
            $this->command?->warn("Tetap di {$lama->nama_klasis}, pastikan klasisnya: ".$ragu->implode(', ').'.');
        }
    }

    /** Arsiran peta dibagi menurut garis bujur; bidang yang digambar petugas ikut ke klasis tempat letaknya. */
    private function bagiArsiran(Klasis $lama, Klasis $baru, array $bujur): void
    {
        if (! PetaWilayah::adaKolomArsiran() || blank($lama->arsiran_peta) || filled($baru->arsiran_peta)) {
            return;
        }
        $bagian = [0 => [], 1 => []];
        foreach (json_decode((string) $lama->arsiran_peta, true)['features'] ?? [] as $f) {
            $g = $f['geometry'];
            $bidang = [0 => [], 1 => []];
            foreach ($g['type'] === 'Polygon' ? [$g['coordinates']] : $g['coordinates'] as $b) {
                $x = $b[0][0][0];
                $bidang[(int) ($x >= $bujur[0] && $x < $bujur[1])][] = $b;
            }
            foreach ($bidang as $i => $isi) {
                if ($isi) {
                    $bagian[$i][] = ['geometry' => ['type' => 'MultiPolygon', 'coordinates' => $isi]] + $f;
                }
            }
        }
        if ($bagian[1]) {
            $tulis = fn ($fitur) => $fitur ? PetaWilayah::bersihkan(json_encode(['type' => 'FeatureCollection', 'features' => $fitur])) : null;
            $lama->arsiran_peta = $tulis($bagian[0]);
            $baru->update(['arsiran_peta' => $tulis($bagian[1])]);
        }
    }
}
