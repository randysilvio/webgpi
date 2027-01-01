<?php

namespace App\Support;

use App\Models\AnggotaJemaat;
use App\Models\MutasiPendeta;
use App\Models\Pegawai;
use App\Models\RiwayatAnggota;
use App\Models\StrukturOrganisasi;
use App\Models\UsulanMutasi;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Tempat tugas pegawai dan akibat SK mutasi. Tiga hal yang berbeda:
 *  - tempat tugas (pegawai.jemaat_id): setelah terisi hanya berubah lewat SK mutasi;
 *  - tempat beribadah (pegawai.jemaat_ibadah_id): ikut ke jemaat tujuan, kecuali petugas memilih lain;
 *  - Ketua Majelis Jemaat (Struktur Organisasi): diakhiri atau ditetapkan hanya bila petugas memilihnya pada SK.
 * SK yang tanggal berlakunya belum tiba menunggu, lalu diberlakukan saat panel dibuka pada tanggal itu (tanpa cron).
 */
class Penempatan
{
    private static bool $siap = false;

    public static function tersedia(): bool
    {
        return self::$siap = self::$siap || Schema::hasColumn('mutasi_pendeta', 'menunggu');
    }

    /** Tempat tugas yang sudah terisi, atau yang sudah punya SK, tidak diubah lewat formulir pegawai. */
    public static function terkunci(Pegawai $p): bool
    {
        return $p->jemaat_id || $p->mutasiHistory()->exists();
    }

    /** SK yang sudah ditetapkan tetapi belum berlaku. */
    public static function menunggu(Pegawai $p): ?MutasiPendeta
    {
        return self::tersedia() ? MutasiPendeta::where('pegawai_id', $p->id)->where('menunggu', true)->first() : null;
    }

    /** Jabatan aktif di bagan yang ditinggalkan: di jemaat lama, atau semuanya bila berhenti melayani. */
    public static function jabatanDitinggalkan(Pegawai $p, bool $keluarLayanan): Collection
    {
        if (! StrukturOrganisasi::tersedia() || (! $keluarLayanan && ! $p->jemaat_id)) {
            return collect();
        }

        return StrukturOrganisasi::milikOrang($p->id, null)->with(['jemaat:id,nama_jemaat', 'klasis:id,nama_klasis'])
            ->when(! $keluarLayanan, fn ($q) => $q->where('lingkup', 'jemaat')->where('jemaat_id', $p->jemaat_id))
            ->orderBy('urutan')->get();
    }

    /** Baris Ketua Majelis Jemaat yang aktif. */
    public static function barisKmj(int $jemaatId): ?StrukturOrganisasi
    {
        return StrukturOrganisasi::tersedia()
            ? StrukturOrganisasi::with(['pegawai', 'anggota'])->lingkup('jemaat', null, $jemaatId)->where('badan', 'Majelis Jemaat')
                ->where('jabatan', 'Ketua')->where('aktif', true)->orderBy('urutan')->first()
            : null;
    }

    /** Nama KMJ yang menghalangi penetapan KMJ baru, atau null bila jabatannya kosong atau sudah dipegang pendeta ini. */
    public static function kmjLain(int $jemaatId, Pegawai $p): ?string
    {
        $baris = self::barisKmj($jemaatId);

        return $baris?->nama && (int) $baris->pegawai_id !== $p->id ? $baris->nama : null;
    }

    /**
     * Terapkan SK: penempatan, status, akun, keluarga, tempat beribadah, dan jabatan di bagan.
     * Dipanggil di dalam transaksi. Mengembalikan catatan untuk petugas.
     */
    public static function berlakukan(MutasiPendeta $m, bool $denganKmj = true): string
    {
        $p = $m->pegawai;
        $keluar = $m->keluarLayanan();
        $dampak = [];
        $catatan = [];

        // Penempatan dan status bisa berubah selama SK menunggu.
        if ($m->menunggu) {
            if (! $p || $p->sudahNonaktif()) {
                $teks = 'SK tidak diberlakukan karena pegawai sudah '.($p ? 'berstatus '.$p->status_aktif : 'dihapus dari daftar').'.';
                $m->update(['menunggu' => false, 'dampak' => ['tidak_berlaku' => true, 'catatan' => $teks]]);

                return $teks;
            }
            $m->fill(['asal_klasis_id' => $p->klasis_id, 'asal_jemaat_id' => $p->jemaat_id, 'status_aktif_sebelum' => $p->status_aktif]);
        }

        if ($m->akhiri_jabatan) {
            [$dampak['jabatan'], $teks] = self::akhiriJabatan(self::jabatanDitinggalkan($p, $keluar));
            $catatan[] = $teks;
        }

        $isi = ['klasis_id' => $m->tujuan_klasis_id, 'jemaat_id' => $m->tujuan_jemaat_id];
        if ($keluar) {
            $isi['status_aktif'] = ucfirst(strtolower((string) $m->jenis_mutasi));
        } elseif ($m->jemaat_ibadah_id && Pegawai::adaKolomIbadah() && (int) $p->jemaat_ibadah_id !== (int) $m->jemaat_ibadah_id) {
            $dampak['ibadah'] = [$p->jemaat_ibadah_id, $m->jemaat_ibadah_id];
            $isi['jemaat_ibadah_id'] = $m->jemaat_ibadah_id;
        }
        $p->update($isi);
        // Wilayah akun login mengikuti; peran dicabut bila berhenti melayani.
        $p->user?->update(['klasis_id' => $m->tujuan_klasis_id, 'jemaat_id' => $m->tujuan_jemaat_id]);
        $p->sinkronAksesLogin();
        $catatan[] = self::pindahkanKeluarga($m, $p);

        if (self::tersedia()) {
            $m->fill(['menunggu' => false, 'dampak' => $dampak + ['catatan' => trim(implode(' ', array_filter($catatan)))]]);
        }
        $m->save();
        if ($denganKmj) {
            $catatan[] = self::tetapkanKmj($m);
        }
        Kop::lupakan();

        return trim(implode(' ', array_filter($catatan)));
    }

    /** @return array{0: array<array{0:int,1:?int}>, 1: string} [[baris lama, baris kosong pengganti], ...] dan catatannya */
    private static function akhiriJabatan(Collection $baris): array
    {
        $pasangan = [];
        $nama = [];
        foreach ($baris as $s) {
            $s->update(['aktif' => false]);
            // Jabatannya tetap tampil di bagan sebagai "belum dipilih"; penggantinya dipilih manual.
            $kosong = in_array($s->jabatan, StrukturOrganisasi::JABATAN_JAMAK, true) ? null : StrukturOrganisasi::create(
                $s->only(['lingkup', 'klasis_id', 'jemaat_id', 'badan', 'jabatan', 'bidang', 'urutan', 'periode_mulai', 'periode_selesai']) + ['aktif' => true]);
            $pasangan[] = [$s->id, $kosong?->id];
            $nama[] = trim($s->sebutan().' '.($s->jemaat->nama_jemaat ?? $s->klasis->nama_klasis ?? ''));
        }

        return [$pasangan, $nama ? 'Jabatan '.implode(', ', $nama).' diakhiri; pilih penggantinya di Struktur Organisasi.' : ''];
    }

    private static function tetapkanKmj(MutasiPendeta $m): string
    {
        if (! $m->jadikan_kmj || ! $m->tujuan_jemaat_id || ! $m->pegawai || ! empty($m->dampak['tidak_berlaku']) || ! StrukturOrganisasi::tersedia()) {
            return '';
        }
        $p = $m->pegawai;
        $jemaat = $m->tujuanJemaat;
        $baris = self::barisKmj($jemaat->id);
        if ($baris && (int) $baris->pegawai_id === $p->id) {
            return '';
        }
        $milik = ['lingkup' => 'jemaat', 'klasis_id' => $baris->klasis_id ?? $jemaat->klasis_id, 'jemaat_id' => $jemaat->id, 'badan' => 'Majelis Jemaat', 'jabatan' => 'Ketua', 'aktif' => true];
        $halangan = $baris?->nama ? 'jabatan itu masih dipegang '.$baris->nama : (array_values(StrukturOrganisasi::bentrok($milik + ['pegawai_id' => $p->id], $baris?->id))[0] ?? null);
        $dampak = (array) $m->dampak;
        if ($halangan) {
            $teks = 'Belum menjadi Ketua Majelis Jemaat '.$jemaat->nama_jemaat.': '.rtrim($halangan, '.').'. Atur di Struktur Organisasi.';
        } else {
            if ($baris) {
                $baris->update(['pegawai_id' => $p->id]);
            } else {
                $acuan = StrukturOrganisasi::lingkup('jemaat', null, $jemaat->id)->where('badan', 'Majelis Jemaat')->where('aktif', true)
                    ->whereNotNull('periode_mulai')->orderByDesc('periode_mulai')->first();
                $mulai = $acuan->periode_mulai ?? ($m->tanggal_efektif ?? $m->tanggal_sk)->year;
                $baris = StrukturOrganisasi::create($milik + ['pegawai_id' => $p->id, 'urutan' => 10, 'periode_mulai' => $mulai,
                    'periode_selesai' => $acuan->periode_selesai ?? $mulai + StrukturOrganisasi::MASA]);
            }
            $dampak['kmj'] = $baris->id;
            $teks = 'Ditetapkan sebagai Ketua Majelis Jemaat '.$jemaat->nama_jemaat.'.';
        }
        $dampak['catatan'] = trim(($dampak['catatan'] ?? '').' '.$teks);
        $dampak['periksa'] = (bool) $halangan;
        $m->update(['dampak' => $dampak]);

        return $teks;
    }

    /** Keluarga pendeta (kategori "Keluarga Pendeta") ikut pindah ke jemaat penempatan baru. */
    private static function pindahkanKeluarga(MutasiPendeta $m, Pegawai $p): string
    {
        $keluarga = AnggotaJemaat::where('pegawai_id', $p->id)->where('kategori_keanggotaan', 'Keluarga Pendeta')
            ->whereIn('status_keanggotaan', ['Aktif', 'Tidak Aktif'])->get();
        if ($keluarga->isEmpty()) {
            return '';
        }
        if ($m->keluarLayanan() || ! $m->tujuan_jemaat_id) {
            return 'Tinjau kategori '.$keluarga->count().' anggota keluarga pendeta yang masih tercatat di jemaat lama.';
        }
        $ikut = $keluarga->filter(fn ($k) => (int) $k->jemaat_id !== (int) $m->tujuan_jemaat_id);
        foreach ($ikut as $k) {
            // Sektor dan unit jemaat lama tidak berlaku di jemaat baru.
            $k->update(['jemaat_id' => $m->tujuan_jemaat_id, 'sektor_pelayanan' => null, 'unit_pelayanan' => null,
                'tanggal_masuk_jemaat' => $m->tanggal_efektif ?? now()->toDateString()]);
        }

        return $ikut->isEmpty() ? '' : $ikut->count().' anggota keluarga pendeta ikut dipindahkan ke jemaat tujuan; sektor dan unitnya ditentukan di jemaat baru.';
    }

    /** Batalkan SK terakhir: semua yang diubahnya dikembalikan. Dipanggil di dalam transaksi. */
    public static function batalkan(MutasiPendeta $m): string
    {
        $catatan = [];
        $dampak = (array) $m->dampak;
        $p = $m->pegawai;
        if ($p && ! $m->menunggu && empty($dampak['tidak_berlaku'])) {
            $isi = ['klasis_id' => $m->asal_klasis_id, 'jemaat_id' => $m->asal_jemaat_id];
            if ($m->keluarLayanan()) {
                $isi['status_aktif'] = $m->status_aktif_sebelum ?: 'Aktif';
            }
            // Tempat beribadah yang sudah diubah lagi sesudah mutasi dibiarkan.
            if (isset($dampak['ibadah']) && (int) $p->jemaat_ibadah_id === (int) $dampak['ibadah'][1]) {
                $isi['jemaat_ibadah_id'] = $dampak['ibadah'][0];
            }
            // Bagan dulu, supaya peringatan jabatan dihitung dari keadaan yang sudah dikembalikan.
            $catatan[] = self::pulihkanBagan($dampak, $p);
            $p->update($isi);
            $p->user?->update(['klasis_id' => $m->asal_klasis_id, 'jemaat_id' => $m->asal_jemaat_id]);
            $p->sinkronAksesLogin();

            if (! $m->keluarLayanan() && $m->tujuan_jemaat_id && $m->asal_jemaat_id) {
                $jumlah = AnggotaJemaat::where('pegawai_id', $p->id)->where('kategori_keanggotaan', 'Keluarga Pendeta')
                    ->where('jemaat_id', $m->tujuan_jemaat_id)->get()
                    ->each(fn ($k) => $k->update(['jemaat_id' => $m->asal_jemaat_id] + self::dataSebelumPindah($k, $m)))->count();
                $catatan[] = $jumlah ? $jumlah.' anggota keluarga pendeta dikembalikan ke jemaat asal.' : '';
            }
        }
        // Usulan MPK yang ditetapkan lewat SK ini kembali menunggu keputusan.
        if ($m->usulan_mutasi_id && Sirkulasi::siap()) {
            UsulanMutasi::whereKey($m->usulan_mutasi_id)->update(['status' => 'Diusulkan', 'mutasi_id' => null, 'diputuskan_oleh' => null, 'diputuskan_pada' => null]);
            $catatan[] = 'Usulan MPK terkait kembali berstatus menunggu keputusan.';
        }
        $m->delete();
        Kop::lupakan();

        return trim(implode(' ', array_filter($catatan)));
    }

    private static function pulihkanBagan(array $dampak, Pegawai $p): string
    {
        $catatan = [];
        if (! empty($dampak['kmj']) && ($s = StrukturOrganisasi::find($dampak['kmj'])) && (int) $s->pegawai_id === $p->id) {
            $s->update(['pegawai_id' => null]);
            $catatan[] = 'Jabatan Ketua Majelis Jemaat di jemaat tujuan dikosongkan kembali.';
        }
        foreach ($dampak['jabatan'] ?? [] as [$lama, $kosong]) {
            $s = StrukturOrganisasi::with('jemaat:id,nama_jemaat')->find($lama);
            if (! $s || $s->aktif) {
                continue;
            }
            $pengganti = $kosong ? StrukturOrganisasi::with(['pegawai', 'anggota'])->find($kosong) : null;
            if ($pengganti && ! $pengganti->nama) {
                $pengganti->delete();
            }
            if (StrukturOrganisasi::bentrok(['aktif' => true] + $s->only(['lingkup', 'klasis_id', 'jemaat_id', 'badan', 'jabatan', 'bidang', 'pegawai_id', 'anggota_jemaat_id']), $s->id)) {
                $catatan[] = 'Jabatan '.$s->sebutan().' tidak dikembalikan karena sudah diisi orang lain.';

                continue;
            }
            $s->update(['aktif' => true]);
            $catatan[] = 'Jabatan '.$s->sebutan().' diaktifkan kembali.';
        }

        return implode(' ', $catatan);
    }

    /** Sektor, unit, dan tanggal masuk warga sebelum ikut pindah lewat mutasi ini, dari riwayat perubahannya. */
    private static function dataSebelumPindah(AnggotaJemaat $warga, MutasiPendeta $m): array
    {
        if (! RiwayatAnggota::tersedia()) {
            return [];
        }
        $pindah = RiwayatAnggota::where('anggota_jemaat_id', $warga->id)->where('aksi', 'diubah')
            ->where('created_at', '>=', $m->created_at)->latest('id')->get()
            ->first(fn ($r) => (int) ($r->perubahan['jemaat_id'][0] ?? 0) === (int) $m->asal_jemaat_id
                && (int) ($r->perubahan['jemaat_id'][1] ?? 0) === (int) $m->tujuan_jemaat_id);

        // Mutasi lama (sebelum sektor dikosongkan) tidak mencatat perubahan sektor: nilainya dibiarkan.
        $lama = [];
        foreach (['sektor_pelayanan', 'unit_pelayanan', 'tanggal_masuk_jemaat'] as $kolom) {
            if (isset($pindah->perubahan[$kolom])) {
                $lama[$kolom] = $pindah->perubahan[$kolom][0];
            }
        }

        return $lama;
    }

    /** Berlakukan SK yang tanggalnya sudah tiba. Diperiksa sekali sehari, saat panel pertama kali dibuka. */
    public static function berlakukanYangTiba(): int
    {
        $kunci = 'mutasi-berlaku:'.today()->toDateString();
        if (Cache::has($kunci) || ! self::tersedia()) {
            return 0;
        }
        $jumlah = 0;
        $gagal = false;
        DB::transaction(function () use (&$jumlah, &$gagal) {
            $tiba = MutasiPendeta::with('pegawai')->where('menunggu', true)->whereDate('tanggal_efektif', '<=', today())
                ->orderBy('tanggal_efektif')->orderBy('id')->lockForUpdate()->get();
            $berlaku = collect();
            foreach ($tiba as $m) {
                try {
                    DB::transaction(fn () => self::berlakukan($m, false));
                    $berlaku->push($m);
                } catch (\Throwable $e) {
                    report($e);
                    $gagal = true;
                }
            }
            // KMJ ditetapkan setelah semua yang pindah melepas jabatannya (dua pendeta bisa bertukar jemaat).
            $berlaku->each(fn ($m) => self::tetapkanKmj($m));
            $jumlah = $berlaku->count();
        });
        if ($jumlah) {
            Kop::lupakan();
            // Peringatannya disimpan pada SK, bukan ditampilkan kepada orang yang kebetulan membuka panel.
            JabatanOtomatis::ambilCatatan();
        }
        if (! $gagal) {
            Cache::put($kunci, true, now()->endOfDay());
        }

        return $jumlah;
    }
}
