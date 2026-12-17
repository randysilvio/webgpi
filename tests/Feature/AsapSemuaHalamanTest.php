<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Kop;
use App\Support\Sensus;
use App\Support\Wilayah;
use Database\Seeders\DataContohSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Uji asap: buka setiap halaman admin (GET) dengan setiap peran, pastikan tidak ada galat server (500).
 * Halaman berparameter diisi dengan rekaman contoh pertama (DataContohSeeder) bila ada.
 */
class AsapSemuaHalamanTest extends TestCase
{
    use RefreshDatabase;

    private const PERAN = ['Super Admin', 'Admin Sinode', 'Admin Bidang 1', 'Admin Bidang 2', 'Admin Bidang 3', 'Admin Bidang 4', 'Admin Klasis', 'Admin Jemaat', 'Pendeta', 'Pegawai'];

    /** Nama parameter rute → tabel rekaman contoh. */
    private const PARAMETER = [
        'klasi' => 'klasis', 'klasis' => 'klasis', 'jemaat' => 'jemaat', 'anggota_jemaat' => 'anggota_jemaat', 'anggotaJemaat' => 'anggota_jemaat',
        'anggota' => 'anggota_jemaat', 'pegawai' => 'pegawai', 'mutasi' => 'mutasi_pendeta', 'user' => 'users', 'post' => 'posts',
        'usulan' => 'usulan_mutasi',
    ];

    public function test_semua_halaman_admin_terbuka_tanpa_galat_server(): void
    {
        Kop::lupakan();
        Sensus::lupakan();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(DataContohSeeder::class);

        $jemaat = DB::table('jemaat')->first();
        $galat = [];
        $dibuka = 0;

        foreach (self::PERAN as $peran) {
            $u = User::create(['name' => $peran.' Asap', 'email' => Str::slug($peran).'-asap@contoh.test', 'password' => bcrypt('rahasia123'),
                'jemaat_id' => in_array($peran, ['Admin Jemaat', 'Pendeta', 'Pegawai']) ? $jemaat->id : null,
                'klasis_id' => in_array($peran, ['Admin Klasis', 'Admin Jemaat', 'Pendeta', 'Pegawai']) ? $jemaat->klasis_id : null]);
            $u->assignRole($peran);

            foreach (Route::getRoutes() as $rute) {
                if (! in_array('GET', $rute->methods()) || ! str_starts_with($rute->uri(), 'admin')) {
                    continue;
                }
                if (preg_match('/export|unduh|download|logout|stop|impersonate|backup/i', $rute->uri())) {
                    continue;
                }
                $uri = $rute->uri();
                $lengkap = true;
                foreach ($rute->parameterNames() as $p) {
                    $tabel = self::PARAMETER[$p] ?? null;
                    $id = $tabel && \Illuminate\Support\Facades\Schema::hasTable($tabel) ? DB::table($tabel)->value('id') : null;
                    if (! $id) {
                        $lengkap = false;
                        break;
                    }
                    $uri = preg_replace('/\{'.$p.'\??\}/', (string) $id, $uri);
                }
                if (! $lengkap) {
                    continue;
                }

                Wilayah::reset();
                $res = $this->actingAs($u)->get('/'.$uri);
                $dibuka++;
                if ($res->getStatusCode() >= 500) {
                    $pesan = $res->exception ? class_basename($res->exception).': '.Str::limit($res->exception->getMessage(), 220)
                        .' @ '.str_replace(base_path(), '', $res->exception->getFile()).':'.$res->exception->getLine() : '';
                    $galat[] = "[$peran] GET /$uri → ".$res->getStatusCode().' '.$pesan;
                }
                // Keluar dari mode impersonasi / sesi yang berubah oleh halaman tertentu.
                $this->flushSession();
            }
        }

        $this->assertGreaterThan(100, $dibuka);
        $this->assertSame([], $galat, implode("\n", $galat));
    }

    public function test_semua_halaman_publik_terbuka_tanpa_galat_server(): void
    {
        Kop::lupakan();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(DataContohSeeder::class);
        $galat = [];

        foreach (Route::getRoutes() as $rute) {
            $uri = $rute->uri();
            if (! in_array('GET', $rute->methods()) || str_starts_with($uri, 'admin') || str_starts_with($uri, 'api')
                || str_contains($uri, '{') || preg_match('/unduh\/|logout|_ignition|sanctum/', $uri)) {
                continue;
            }
            $res = $this->get('/'.ltrim($uri, '/'));
            if ($res->getStatusCode() >= 500) {
                $galat[] = "GET /$uri → ".$res->getStatusCode().' '.($res->exception ? Str::limit($res->exception->getMessage(), 200) : '');
            }
        }

        $this->assertSame([], $galat, implode("\n", $galat));
    }
}
