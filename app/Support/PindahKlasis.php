<?php

namespace App\Support;

use App\Models\DisiplinGereja;
use App\Models\Jemaat;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Jemaat dipindah ke klasis lain: data yang masih berjalan ikut ke klasis baru.
 * Arsip (surat, buku kas, laporan, visitasi, program tahun lalu, perkara yang sudah selesai)
 * tetap di klasis tempat arsip itu dibuat.
 */
class PindahKlasis
{
    /** @var array<string, int> nama data => jumlah yang ikut pindah pada permintaan ini */
    private static array $hasil = [];

    public static function dariJemaat(Jemaat $j): void
    {
        $lama = $j->getOriginal('klasis_id');
        if (! $lama || ! $j->klasis_id) {
            return;
        }

        DB::transaction(function () use ($j, $lama) {
            // Akun klasis yang kebetulan terhubung ke jemaat ini tetap di klasisnya.
            $akun = User::where('jemaat_id', $j->id)->where('klasis_id', $lama)->get()
                ->reject(fn ($u) => $u->hasRole('Admin Klasis') || Wilayah::jenjangWadah($u) === 'klasis');
            static::hitung('akun', User::whereKey($akun->modelKeys())->update(['klasis_id' => $j->klasis_id]));

            $tahun = now()->year;
            $awalTahun = now()->startOfYear()->toDateString();
            $berjalan = [
                'pegawai' => ['pegawai', null],
                'aset_gereja' => ['aset', null],
                'struktur_organisasi' => ['jabatan di bagan struktur', fn ($q) => $q->where('lingkup', 'jemaat')],
                'wadah_kategorial_pengurus' => ['pengurus wadah', fn ($q) => $q->where('is_active', true)],
                'wadah_kategorial_program_kerja' => ['program wadah', fn ($q) => $q->where('tahun_program', '>=', $tahun)],
                'wadah_kategorial_anggaran' => ['anggaran wadah', fn ($q) => $q->where('tahun_anggaran', '>=', $tahun)],
                'wadah_kategorial_kegiatan' => ['kegiatan wadah', fn ($q) => $q->where('tanggal_mulai', '>=', $awalTahun)],
                'pemilihan_majelis' => ['pemilihan majelis', fn ($q) => $q->whereNotIn('tahap', ['ditahbiskan'])],
                'pemeriksaan_bpp' => ['pemeriksaan BPP', fn ($q) => $q->where('status', '<>', 'Selesai')],
                'disiplin_gereja' => ['disiplin gereja', fn ($q) => $q->whereIn('status', DisiplinGereja::BERJALAN)],
            ];
            foreach ($berjalan as $tabel => [$nama, $syarat]) {
                if (! Schema::hasTable($tabel)) {
                    continue;
                }
                $q = DB::table($tabel)->where('jemaat_id', $j->id)->where('klasis_id', $lama);
                if ($syarat) {
                    $syarat($q);
                }
                static::hitung($nama, $q->update(['klasis_id' => $j->klasis_id]));
            }
        });
        Wilayah::reset();
    }

    private static function hitung(string $nama, int $n): void
    {
        if ($n) {
            self::$hasil[$nama] = (self::$hasil[$nama] ?? 0) + $n;
        }
    }

    /** Kalimat ringkas untuk petugas; kosong bila tidak ada yang ikut pindah. */
    public static function ambilCatatan(): string
    {
        [$h, self::$hasil] = [self::$hasil, []];

        return $h ? ' Ikut ke klasis baru: '.collect($h)->map(fn ($n, $nama) => $n.' '.$nama)->implode(', ').'. Arsip lama tetap di klasis sebelumnya.' : '';
    }
}
