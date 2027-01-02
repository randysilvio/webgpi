<?php

namespace Tests\Feature;

use App\Models\Jemaat;
use App\Models\Klasis;
use App\Models\User;
use App\Support\Wilayah;
use Database\Seeders\JenisWadahKategorialSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Petugas klasis lain dan jemaat tetangga mencoba setiap rute admin berparameter terhadap rekaman sebuah jemaat:
 * tidak ada yang boleh terbuka, berubah, atau terhapus. Rute baru ikut diuji dengan sendirinya; parameter baru
 * harus didaftarkan di TABEL atau BEBAS.
 */
class TembusWilayahTest extends TestCase
{
    use RefreshDatabase;

    /** parameter rute (atau "awalan rute:parameter") => tabel */
    private const TABEL = [
        'anggota_jemaat' => 'anggota_jemaat', 'anggota-jemaat:id' => 'anggota_jemaat', 'anggota' => 'anggota_jemaat', 'atestasi' => 'atestasi',
        'bpp' => 'pemeriksaan_bpp', 'temuan' => 'temuan_bpp', 'bagian' => 'buku_sidang_bagian', 'buku' => 'buku_sidang', 'disiplin' => 'disiplin_gereja',
        'surat_keluar' => 'surat_keluar', 'surat' => 'surat_masuk', 'jemaat' => 'jemaat', 'jurnal' => 'jurnal_pelayanans', 'keluarga' => 'keluarga_pegawai',
        'pegawai' => 'pegawai', 'pendidikan' => 'riwayat_pendidikan_pegawai', 'sk' => 'riwayat_sk_pegawai', 'kepegawaian:usulan' => 'usulan_mutasi', 'mutasi' => 'mutasi_pendeta',
        'keuangan_jemaat' => 'transaksi_jemaat', 'klasis' => 'klasis', 'pemilihan' => 'pemilihan_majelis', 'calon' => 'pemilihan_calon', 'pemilih' => 'pemilihan_pemilih',
        'apb' => 'apb_jemaat', 'perbendaharaan:anggaran' => 'anggaran_induk', 'aset' => 'aset_gereja', 'perbendaharaan:transaksi' => 'transaksi_induk', 'post' => 'posts',
        'sakramen/baptis:id' => 'sakramen_baptis', 'sakramen/sidi:id' => 'sakramen_sidi', 'sakramen/nikah:id' => 'sakramen_nikah', 'sektor' => 'sektor_unit',
        'sensus:usulan' => 'usulan_perubahan', 'struktur' => 'struktur_organisasi', 'pejabat' => 'pejabat_gerejawi', 'sidang' => 'risalah_sidang', 'triwulan' => 'laporan_triwulan',
        'visitasi' => 'visitasi', 'wadah:anggaran' => 'wadah_kategorial_anggaran', 'kegiatan' => 'wadah_kategorial_kegiatan', 'pengurus' => 'wadah_kategorial_pengurus',
        'program' => 'wadah_kategorial_program_kerja', 'wadah:transaksi' => 'wadah_kategorial_transaksi',
    ];

    /** Profil kantor klasis (alamat, telepon, daftar jemaat) boleh dilihat klasis lain; isinya bukan data pribadi. */
    private const TERBUKA = ['Admin Klasis: GET admin/klasis/{klasis} → 200'];

    /** Ketua MPK dapat dipilih dari pendeta mana pun: yang tampil nama, tempat tugas, dan NIPG. */
    private const DAFTAR_TERBUKA = ['Admin Klasis: admin/struktur-organisasi/cari-pegawai'];

    /** Bukan data wilayah; dijaga peran saja. */
    private const BEBAS = ['mode', 'peran', 'kode', 'user', 'users:id', 'bursa', 'bursa-transaksi:transaksi', 'message', 'mata_anggaran', 'popup', 'service', 'jenis'];

    private const TANDA = 'RAHASIAKORBAN';

    private array $rekaman = [];

    private Klasis $klasis;

    /** @return User[] akun di luar wilayah korban */
    private function siapkan(): array
    {
        $this->seed([RolesAndPermissionsSeeder::class, JenisWadahKategorialSeeder::class]);
        $klasis = Klasis::create(['nama_klasis' => 'KLASIS KORBAN', 'kode_klasis' => 'KRB']);
        $lain = Klasis::create(['nama_klasis' => 'KLASIS LAIN', 'kode_klasis' => 'LAN']);
        $jemaat = Jemaat::create(['nama_jemaat' => 'JEMAAT KORBAN', 'klasis_id' => $klasis->id, 'kode_jemaat' => 'KRB-01']);
        $tetangga = Jemaat::create(['nama_jemaat' => 'JEMAAT TETANGGA', 'klasis_id' => $klasis->id, 'kode_jemaat' => 'KRB-02']);
        $this->rekaman = ['klasis' => $klasis->id, 'jemaat' => $jemaat->id, 'jenis_wadah_kategorial' => DB::table('jenis_wadah_kategorial')->value('id')];
        Schema::withoutForeignKeyConstraints(function () {
            foreach (['users', 'anggota_jemaat', 'pegawai', 'mata_anggaran', 'pemeriksaan_bpp', 'buku_sidang', 'pemilihan_majelis', 'tautan_keluarga', 'wadah_kategorial_program_kerja', 'wadah_kategorial_anggaran', ...array_values(self::TABEL)] as $t) {
                $this->rekaman[$t] ??= $this->isi($t);
            }
        });
        $this->assertSame((int) $jemaat->id, (int) DB::table('anggota_jemaat')->value('jemaat_id'));

        $akun = [];
        foreach ([['Admin Klasis', $lain->id, null], ['Admin Jemaat', $klasis->id, $tetangga->id], ['Pendeta', $klasis->id, $tetangga->id], ['Pengurus Wadah Klasis', $lain->id, null], ['Pengurus Wadah Jemaat', $klasis->id, $tetangga->id]] as [$peran, $k, $j]) {
            $u = User::create(['name' => $peran, 'email' => Str::random(8).'@contoh.test', 'password' => bcrypt('rahasia123')]);
            $u->forceFill(['klasis_id' => $k, 'jemaat_id' => $j, 'jenis_wadah_id' => $this->rekaman['jenis_wadah_kategorial']])->save();
            $u->assignRole($peran);
            $akun[] = $u;
        }
        $this->klasis = $klasis;

        return $akun;
    }

    private function pemilik(): User
    {
        $u = User::create(['name' => 'Pemilik', 'email' => 'pemilik@contoh.test', 'password' => bcrypt('rahasia123'), 'klasis_id' => $this->klasis->id]);
        $u->assignRole('Admin Klasis');

        return $u;
    }

    public function test_rekaman_wilayah_lain_tidak_dapat_dibuka_atau_diubah(): void
    {
        $akun = $this->siapkan();

        $tulis = [];
        DB::listen(function ($q) use (&$tulis) {
            if (preg_match('/^\s*(insert into|update|delete from) `(\w+)`/i', $q->sql, $m) && ! in_array($m[2], ['log_aktivitas', 'sessions', 'laporan_triwulan'], true)) {
                $tulis[] = $m[1].' '.$m[2];
            }
        });

        // Pembanding: akun pemilik dapat membuka halamannya, jadi penolakan di bawah memang karena wilayah.
        $pemilik = $this->pemilik();
        $terbuka = 0;

        $tembus = [];
        $dicoba = 0;
        foreach (Route::getRoutes() as $r) {
            if (! str_starts_with($r->uri(), 'admin/') || ! ($param = $r->parameterNames())) {
                continue;
            }
            $uri = substr($r->uri(), 6);
            $bagian = explode('/', $uri);
            $bebas = false;
            foreach ($param as $p) {
                $kunci = [$bagian[0].'/'.($bagian[1] ?? '').':'.$p, $bagian[0].':'.$p, $p];
                if (array_intersect($kunci, self::BEBAS)) {
                    $bebas = true;
                    break;
                }
                $tabel = collect($kunci)->map(fn ($k) => self::TABEL[$k] ?? null)->filter()->first();
                $this->assertNotNull($tabel, "Parameter {$p} pada {$uri} belum didaftarkan");
                $uri = str_replace('{'.$p.'}', (string) $this->rekaman[$tabel], $uri);
            }
            if ($bebas) {
                continue;
            }
            $metode = array_values(array_diff($r->methods(), ['HEAD', 'PATCH']))[0] ?? 'PATCH';
            if ($metode === 'GET') {
                Wilayah::reset();
                $s = $this->actingAs($pemilik)->get('/admin/'.$uri)->getStatusCode();
                $terbuka += $s === 200 ? 1 : 0;
                $this->flushSession();
            }
            foreach ($akun as $u) {
                Wilayah::reset();
                $tulis = [];
                DB::beginTransaction();
                $res = $this->actingAs($u)->call($metode, '/admin/'.$uri);
                DB::rollBack();
                $dicoba++;
                $kode = $res->getStatusCode();
                $baris = "{$u->name}: $metode ".$r->uri()." → $kode";
                if ($tulis || ($metode === 'GET' && $kode === 200) || $kode >= 500) {
                    $tembus[] = $baris.($tulis ? ' MENULIS '.implode(', ', array_unique($tulis)) : '').($kode >= 500 ? ' '.Str::limit((string) $res->exception?->getMessage(), 200) : '');
                } elseif (session()->has('errors')) {
                    $tembus[] = $baris.' isian diperiksa sebelum wilayah: '.implode(',', array_keys(session('errors')->getBag('default')->messages()));
                }
                $this->flushSession();
            }
        }

        $this->assertGreaterThan(30, $terbuka);

        $this->assertGreaterThan(400, $dicoba);
        $tembus = array_values(array_diff($tembus, self::TERBUKA));
        $this->assertSame([], $tembus, implode("\n", $tembus));
    }

    public function test_daftar_pencarian_dan_ekspor_tidak_membocorkan_wilayah_lain(): void
    {
        $akun = $this->siapkan();
        $kueri = http_build_query(['klasis_id' => $this->klasis->id, 'jemaat_id' => $this->rekaman['jemaat'], 'klasis' => $this->klasis->id, 'jemaat' => $this->rekaman['jemaat'],
            'anggota_jemaat_id' => $this->rekaman['anggota_jemaat'], 'pegawai_id' => $this->rekaman['pegawai'], 'q' => 'RAHASIA', 'search' => 'RAHASIA', 'cari' => 'RAHASIA', 'lingkup' => 'jemaat', 'tingkat' => 'jemaat']);
        $bocor = $pemilikMelihat = [];
        foreach ([...$akun, $this->pemilik()] as $u) {
            foreach (Route::getRoutes() as $r) {
                if (! in_array('GET', $r->methods(), true) || ! str_starts_with($r->uri(), 'admin') || $r->parameterNames() || str_starts_with($r->uri(), 'admin/panduan')) {
                    continue;
                }
                foreach (['', '?'.$kueri] as $k) {
                    Wilayah::reset();
                    DB::beginTransaction();
                    $res = $this->actingAs($u)->get('/'.$r->uri().$k);
                    $isi = $this->isiJawaban($res);
                    DB::rollBack();
                    $this->flushSession();
                    if (in_array($u->name.': '.$r->uri(), self::DAFTAR_TERBUKA, true)) {
                        continue;
                    }
                    if (str_contains($isi, self::TANDA) || $res->getStatusCode() >= 500) {
                        $baris = "{$u->name}: ".$r->uri().($k ? ' + kueri' : '').' → '.$res->getStatusCode().($res->getStatusCode() >= 500 ? ' '.Str::limit((string) $res->exception?->getMessage(), 200) : ' '.Str::limit(preg_replace('/\s+/', ' ', strip_tags(substr($isi, max(0, strpos($isi, self::TANDA) - 120), 240))), 200));
                        $u->name === 'Pemilik' && $res->getStatusCode() < 500 ? $pemilikMelihat[] = $baris : $bocor[] = $baris;
                    }
                }
            }
        }
        $this->assertGreaterThan(40, count($pemilikMelihat), 'pemilik harus melihat datanya sendiri');
        $this->assertSame([], $bocor, implode("\n", $bocor));
    }

    /** Isi jawaban, termasuk CSV yang dialirkan dan teks di dalam berkas Excel. */
    private function isiJawaban($res): string
    {
        $asli = $res->baseResponse;
        if ($asli instanceof \Symfony\Component\HttpFoundation\StreamedResponse) {
            return $res->streamedContent();
        }
        if ($asli instanceof \Symfony\Component\HttpFoundation\BinaryFileResponse) {
            $zip = new \ZipArchive;
            if ($zip->open($asli->getFile()->getPathname()) !== true) {
                return '';
            }
            $isi = $zip->getFromName('xl/sharedStrings.xml').$zip->getFromName('xl/worksheets/sheet1.xml');
            $zip->close();

            return $isi;
        }

        return (string) $res->getContent();
    }

    /** Satu baris milik jemaat korban; kolom wajib diisi menurut jenisnya. */
    private function isi(string $tabel): int
    {
        $tanda = $tabel === 'mata_anggaran' ? 'AKUN' : self::TANDA; // kode akun adalah daftar induk bersama
        $baris = [];
        foreach (DB::select("show columns from `$tabel`") as $k) {
            $nama = $k->Field;
            $rujukan = match (true) {
                $nama === 'klasis_id', $nama === 'asal_klasis_id', $nama === 'klasis_asal_id', $nama === 'klasis_pengusul_id' => 'klasis',
                in_array($nama, ['jemaat_id', 'jemaat_asal_id', 'asal_jemaat_id'], true) => $tabel === 'jemaat' ? null : 'jemaat',
                in_array($nama, ['anggota_jemaat_id', 'suami_id', 'istri_id', 'kepala_id'], true) => 'anggota_jemaat',
                $nama === 'pegawai_id' => 'pegawai',
                $nama === 'jenis_wadah_id' => 'jenis_wadah_kategorial',
                $nama === 'pemeriksaan_id' => 'pemeriksaan_bpp',
                $nama === 'buku_sidang_id' => 'buku_sidang',
                $nama === 'pemilihan_id' => 'pemilihan_majelis',
                $nama === 'mata_anggaran_id' => 'mata_anggaran',
                $nama === 'anggaran_id' => 'wadah_kategorial_anggaran',
                $nama === 'tautan_keluarga_id' => 'tautan_keluarga',
                in_array($nama, ['user_id', 'created_by', 'author_id', 'dibuat_oleh', 'dicatat_oleh', 'dicatat_oleh_user_id'], true) => 'users',
                default => null,
            };
            if ($rujukan && isset($this->rekaman[$rujukan])) {
                $baris[$nama] = $this->rekaman[$rujukan];
            } elseif (in_array($nama, ['lingkup', 'tingkat', 'pelaksana'], true) && preg_match("/'jemaat'/", $k->Type)) {
                $baris[$nama] = 'jemaat';
            } elseif (in_array($nama, ['lingkup', 'tingkat'], true)) {
                $baris[$nama] = 'jemaat';
            } elseif (in_array($nama, ['created_at', 'updated_at'], true)) {
                $baris[$nama] = now();
            } elseif ($nama === 'deleted_at' || $k->Extra === 'auto_increment' || $k->Null === 'YES' || $k->Default !== null) {
                continue;
            } else {
                $baris[$nama] = match (true) {
                    (bool) preg_match("/^enum\('([^']*)'/", $k->Type, $m) => $m[1],
                    str_starts_with($k->Type, 'year') => now()->year,
                    (bool) preg_match('/int|decimal|double|float/', $k->Type) => 1,
                    (bool) preg_match('/date|time/', $k->Type) => now()->toDateString(),
                    (bool) preg_match('/json|longtext/', $k->Type) => '[]',
                    default => preg_match('/char\((\d+)\)/', $k->Type, $m) ? substr($tanda, 0, (int) $m[1]) : $tanda,
                };
            }
        }

        return DB::table($tabel)->insertGetId($baris);
    }
}
