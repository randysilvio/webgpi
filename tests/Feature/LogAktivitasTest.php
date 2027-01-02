<?php

namespace Tests\Feature;

use App\Models\DisiplinGereja;
use App\Models\Jemaat;
use App\Models\Klasis;
use App\Models\LogAktivitas;
use App\Models\User;
use App\Support\Aktivitas;
use App\Support\Wilayah;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** Log aktivitas: siapa melakukan apa, tanpa isi data dan tanpa pekerjaan yang dijalankan sistem. */
class LogAktivitasTest extends TestCase
{
    use RefreshDatabase;

    private User $super;

    private User $admin;

    private Jemaat $jemaat;

    protected function setUp(): void
    {
        parent::setUp();
        Aktivitas::lupakan();
        Wilayah::reset();
        $this->seed(RolesAndPermissionsSeeder::class);
        $klasis = Klasis::create(['nama_klasis' => 'KLASIS FAKFAK', 'kode_klasis' => 'FFK']);
        $this->jemaat = Jemaat::create(['nama_jemaat' => 'JEMAAT EDEN', 'klasis_id' => $klasis->id, 'kode_jemaat' => 'FFK-04']);
        $this->super = User::create(['name' => 'Super', 'email' => 'super@contoh.test', 'password' => bcrypt('rahasia123')]);
        $this->super->assignRole('Super Admin');
        $this->admin = User::create(['name' => 'Kantor Eden', 'email' => 'eden@contoh.test', 'password' => bcrypt('rahasia123'), 'klasis_id' => $klasis->id, 'jemaat_id' => $this->jemaat->id]);
        $this->admin->assignRole('Admin Jemaat');
    }

    private function terakhir(): LogAktivitas
    {
        return LogAktivitas::latest('id')->firstOrFail();
    }

    public function test_masuk_dan_perubahan_data_tercatat_tanpa_isinya(): void
    {
        $this->assertSame(0, LogAktivitas::count(), 'data yang dibuat tanpa akun tidak tercatat');

        $this->post('/login', ['email' => 'eden@contoh.test', 'password' => 'rahasia123'])->assertRedirect();
        $this->assertSame(['masuk', 'Kantor Eden', $this->admin->id], [$this->terakhir()->aksi, $this->terakhir()->nama_akun, $this->terakhir()->user_id]);

        $this->put(route('password.update'), ['current_password' => 'rahasia123', 'password' => 'BaruSekali77', 'password_confirmation' => 'BaruSekali77'])->assertSessionHasNoErrors();
        $this->assertSame(['ubah', 'Pengguna', 'Kata sandi'], [$this->terakhir()->aksi, $this->terakhir()->bagian, $this->terakhir()->kolom]);

        $this->post(route('admin.sektor.store', $this->jemaat->id), ['jenis' => 'sektor', 'nama' => 'Sektor Sion'])->assertSessionHasNoErrors();
        $this->assertSame(['tambah', 'Sektor & Unit'], [$this->terakhir()->aksi, $this->terakhir()->bagian]);
        $this->assertStringContainsString('JEMAAT EDEN', $this->terakhir()->keterangan);

        $isi = json_encode(DB::table('log_aktivitas')->get());
        $this->assertStringNotContainsString('BaruSekali77', $isi);
        $this->assertStringNotContainsString('$2y$', $isi);
    }

    public function test_akun_peran_dan_menyamar(): void
    {
        $this->actingAs($this->super)->put(route('admin.users.update', $this->admin->id), [
            'name' => 'Kantor Eden', 'email' => 'eden@contoh.test', 'roles' => ['Admin Klasis'], 'klasis_id' => $this->admin->klasis_id,
        ])->assertRedirect(route('admin.users.index'));
        $this->assertSame('Kantor Eden: peran Admin Jemaat menjadi Admin Klasis', $this->terakhir()->keterangan);

        $this->post(route('admin.users.impersonate', $this->admin->id))->assertRedirect(route('admin.dashboard'));
        $this->assertSame(['menyamar', $this->super->id], [$this->terakhir()->aksi, $this->terakhir()->user_id]);

        $this->put(route('admin.jemaat.update', $this->jemaat->id), ['nama_jemaat' => 'JEMAAT EDEN WERI', 'klasis_id' => $this->jemaat->klasis_id, 'kode_jemaat' => 'FFK-04', 'status_jemaat' => 'Mandiri', 'jenis_jemaat' => 'Umum',
            'telepon_kantor' => '0956123', 'email_jemaat' => 'eden@contoh.test', 'tanggal_berdiri' => '1951-05-20', 'koordinat_gps' => '-2.9, 132.3', 'titik_perkiraan' => '1'])->assertSessionHasNoErrors();
        $this->assertSame(['0956123', 'eden@contoh.test'], [$this->jemaat->fresh()->telepon_kantor, $this->jemaat->fresh()->email_jemaat], 'isian formulir jemaat tersimpan');
        $ubah = LogAktivitas::where('bagian', 'Jemaat')->latest('id')->first();
        $this->assertNotNull($ubah);
        $this->assertSame([$this->admin->id, $this->super->id], [$ubah->user_id, $ubah->penyamar_id]);
        $this->assertStringContainsString('JEMAAT EDEN WERI', $ubah->keterangan);
        $this->assertStringContainsString('Telepon kantor', $ubah->kolom);

        // Simpan lagi: hanya telepon yang benar-benar berubah.
        $this->put(route('admin.jemaat.update', $this->jemaat->id), ['nama_jemaat' => 'JEMAAT EDEN WERI', 'klasis_id' => $this->jemaat->klasis_id, 'kode_jemaat' => 'FFK-04', 'status_jemaat' => 'Mandiri', 'jenis_jemaat' => 'Umum',
            'telepon_kantor' => '0956999', 'email_jemaat' => 'eden@contoh.test', 'tanggal_berdiri' => '1951-05-20', 'koordinat_gps' => '-2.9, 132.3', 'titik_perkiraan' => '1'])->assertSessionHasNoErrors();
        $this->assertSame('Telepon kantor', LogAktivitas::where('bagian', 'Jemaat')->latest('id')->value('kolom'));

        $this->post(route('admin.users.stop_impersonate'))->assertRedirect();
        $this->assertSame(['menyamar', $this->super->id, 'Selesai memakai akun Kantor Eden'], [$this->terakhir()->aksi, $this->terakhir()->user_id, $this->terakhir()->keterangan]);
        $this->assertSame(0, LogAktivitas::where('aksi', 'masuk')->count(), 'menyamar bukan masuk biasa');

        $this->get(route('admin.aktivitas.index'))->assertOk()->assertSee('Dipakai oleh Super');
    }

    public function test_impor_satu_baris_dan_pekerjaan_sistem_tidak_atas_nama_pengguna(): void
    {
        $csv = "nama_klasis,kode_klasis\nKLASIS SATU,KSA\nKLASIS DUA,KDU\n";
        $this->actingAs($this->super)->post(route('admin.klasis.import'), ['import_file' => UploadedFile::fake()->createWithContent('klasis.csv', $csv)])->assertSessionMissing('error');
        $this->assertSame(1, LogAktivitas::count());
        $this->assertSame(['impor', 'Klasis', '2 baru, 0 sudah terdaftar'], [$this->terakhir()->aksi, $this->terakhir()->bagian, $this->terakhir()->keterangan]);

        // Yang berubah saat halaman hanya dibuka bukan pekerjaan pengguna.
        Route::middleware('web')->get('/uji-buka', fn () => Klasis::where('kode_klasis', 'KSA')->first()->update(['pusat_klasis' => 'KOTA']));
        $this->get('/uji-buka');
        $this->assertSame(1, LogAktivitas::count());

        Aktivitas::otomatis('Mutasi', '1 SK mulai berlaku');
        $this->assertSame(['Sistem', null], [$this->terakhir()->nama_akun, $this->terakhir()->user_id]);
    }

    public function test_perkara_disiplin_tanpa_nama_dan_rincian(): void
    {
        Route::middleware('web')->post('/uji-disiplin', fn () => DisiplinGereja::create(['subjek' => 'anggota', 'nama' => 'YOHANES RAHASIA', 'pelanggaran' => 'moral', 'bentuk' => 'Teguran', 'didengar_pada' => now()->subDays(9), 'tanggal_keputusan' => now()->subDays(8), 'mulai' => now()->subDays(8), 'selesai' => now()->addMonths(6), 'pertimbangan' => 'ISI RAHASIA', 'klasis_id' => $this->jemaat->klasis_id, 'jemaat_id' => $this->jemaat->id, 'status' => 'Diproses'])->update(['nama' => 'NAMA LAIN']) ? 'ok' : '');
        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class)->actingAs($this->super)->post('/uji-disiplin')->assertOk();

        $log = LogAktivitas::where('bagian', 'Disiplin Gereja')->get();
        $this->assertSame(['tambah', 'ubah'], $log->pluck('aksi')->all());
        $this->assertSame([null, null], $log->pluck('kolom')->all());
        $this->assertStringNotContainsString('RAHASIA', $log->toJson());
    }

    public function test_halaman_hanya_super_admin_dapat_disaring_dan_catatan_lama_terhapus(): void
    {
        foreach ([['tambah', 'Klasis', 'KLASIS LAMA', now()->subMonths(13)], ['hapus', 'Jemaat', 'JEMAAT HILANG', now()->subDays(5)], ['ubah', 'Jemaat', 'JEMAAT BARU', now()]] as [$aksi, $bagian, $ket, $waktu]) {
            LogAktivitas::forceCreate(['user_id' => $this->admin->id, 'nama_akun' => 'Kantor Eden', 'aksi' => $aksi, 'bagian' => $bagian, 'keterangan' => $ket, 'created_at' => $waktu]);
        }

        $this->actingAs($this->admin)->get(route('admin.aktivitas.index'))->assertForbidden();

        Wilayah::reset();
        $buka = fn (array $q) => $this->actingAs($this->super)->get(route('admin.aktivitas.index', $q))->assertOk();
        $buka([])->assertSee('JEMAAT HILANG')->assertSee('JEMAAT BARU');
        $buka(['aksi' => 'hapus'])->assertSee('JEMAAT HILANG')->assertDontSee('JEMAAT BARU');
        $buka(['cari' => 'eden@contoh.test', 'bagian' => 'Jemaat', 'dari' => now()->subDay()->toDateString()])->assertSee('JEMAAT BARU')->assertDontSee('JEMAAT HILANG');
        $buka(['sampai' => now()->subDays(5)->toDateString()])->assertSee('JEMAAT HILANG')->assertDontSee('JEMAAT BARU');
        $buka(['dari' => 'bukan-tanggal', 'cari' => ['x']])->assertSee('JEMAAT BARU');

        auth()->logout();
        $this->post('/login', ['email' => 'super@contoh.test', 'password' => 'rahasia123']);
        $this->assertSame(0, LogAktivitas::where('keterangan', 'KLASIS LAMA')->count());
        $this->assertSame(1, LogAktivitas::where('keterangan', 'JEMAAT HILANG')->count());
    }

    /** Model baru yang lupa didaftarkan tidak akan tercatat: putuskan dicatat atau memang dikecualikan. */
    public function test_semua_model_sudah_diputuskan(): void
    {
        $kecuali = ['ApbJemaatPos', 'LogAktivitas', 'PemilihanPemilih', 'RiwayatAnggota', 'TautanKeluarga'];
        $daftar = (new \ReflectionClassConstant(Aktivitas::class, 'DAFTAR'))->getValue();
        foreach (glob(app_path('Models/*.php')) as $f) {
            $nama = basename($f, '.php');
            $this->assertTrue(isset($daftar["App\\Models\\$nama"]) || in_array($nama, $kecuali, true), "$nama belum diatur di Aktivitas::DAFTAR");
        }
    }
}
