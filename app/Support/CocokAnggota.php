<?php

namespace App\Support;

use App\Models\AnggotaJemaat;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;

/**
 * Mencari orang yang sudah terdaftar sebelum hasil pindai KK/KTP disimpan, supaya tidak tercatat dua kali.
 *
 * - Pasti orang yang sama (data diperbarui): NIK sama dan nama atau tanggal lahirnya mendukung; nama lengkap dan
 *   tanggal lahir sama; atau nama lengkap sama di dalam keluarga (KK) yang sama.
 * - Mungkin orang yang sama (petugas memilih): NIK sama tetapi nama dan tanggal lahirnya lain (salah baca/salah ketik);
 *   nama sama tetapi tanggal lahirnya kosong/berbeda di keluarga lain; nama hampir sama dengan tanggal lahir yang sama;
 *   atau di keluarga yang sama tanggal lahirnya sama/namanya hampir sama.
 * - Selain itu orang baru.
 *
 * Nama dibandingkan tanpa beda huruf besar/kecil, spasi, dan tanda baca.
 */
class CocokAnggota
{
    /** Nama sama serumah dengan beda umur sejauh ini bisa jadi ayah dan anak: ditanyakan. */
    private const BEDA_GENERASI = 10;

    private Collection $warga;

    public function __construct(private int $jemaatId)
    {
        $this->warga = AnggotaJemaat::where('jemaat_id', $jemaatId)->orderBy('id')->toBase()
            ->get(['id', 'nama_lengkap', 'nik', 'tanggal_lahir', 'jenis_kelamin', 'nomor_kk', 'kode_keluarga_internal', 'status_dalam_keluarga', 'status_keanggotaan'])
            ->each(function ($w) {
                $w->kunci = static::nama($w->nama_lengkap);
                $w->lahir = $w->tanggal_lahir ? substr((string) $w->tanggal_lahir, 0, 10) : null;
                $w->keluarga = $w->nomor_kk ?: $w->kode_keluarga_internal;
            })->keyBy('id');
    }

    /**
     * Pemeriksaan "sudah terdaftar?" dan penyimpanannya dikerjakan bergiliran per jemaat, supaya dua petugas yang
     * menyimpan keluarga yang sama pada saat bersamaan tidak membuat orang dobel.
     */
    public static function bergiliran(int $jemaatId, \Closure $kerja, int $lama = 60): mixed
    {
        try {
            return Cache::lock("data-anggota-$jemaatId", $lama)->block(20, $kerja);
        } catch (LockTimeoutException) {
            throw ValidationException::withMessages(['jemaat_id' => 'Data jemaat ini sedang diproses pengguna lain (misalnya impor Excel). Tunggu sebentar, lalu simpan lagi.']);
        }
    }

    public static function nama(?string $nama): string
    {
        return preg_replace('/[^\p{L}]/u', '', mb_strtolower((string) $nama));
    }

    /**
     * Cocokkan satu orang. $serumah = id anggota keluarga tujuan, $terpakai = id yang sudah dipasangkan dengan orang lain.
     *
     * @return array{id: ?int, calon: int[]} id terisi bila pasti; calon terisi bila petugas perlu memilih
     */
    public function satu(array $nilai, array $serumah = [], array $terpakai = []): array
    {
        $nik = (string) ($nilai['nik'] ?? '');
        $lahir = $nilai['tanggal_lahir'] ?? null;
        $kunci = static::nama($nilai['nama_lengkap'] ?? '');
        $sisa = $this->warga->except($terpakai);

        if ($nik !== '' && ($w = $sisa->firstWhere('nik', $nik))) {
            return $this->nikCocok($w, $nilai) ? ['id' => $w->id, 'calon' => []] : ['id' => null, 'calon' => [$w->id]];
        }
        if ($kunci === '') {
            return ['id' => null, 'calon' => []];
        }

        $lahirSama = fn ($w) => $lahir && $w->lahir === $lahir;
        $lahirBeda = fn ($w) => $lahir && $w->lahir && $w->lahir !== $lahir;
        $jkBeda = fn ($w) => ! empty($nilai['jenis_kelamin']) && $w->jenis_kelamin && $w->jenis_kelamin !== $nilai['jenis_kelamin'];
        // NIK dan tanggal lahir sama-sama terisi dan berbeda: memang orang lain yang senama.
        $orangLain = fn ($w) => $nik !== '' && $w->nik && $lahirBeda($w);
        $pasti = fn (Collection $c) => $c->count() === 1 ? ['id' => $c->first()->id, 'calon' => []] : null;

        $senama = $sisa->filter(fn ($w) => $w->kunci === $kunci && ! $orangLain($w));
        $tepat = $senama->filter(fn ($w) => $lahirSama($w) && ! $jkBeda($w));
        $rumah = $sisa->only($serumah);
        $senamaRumah = $senama->only($serumah);
        $dekat = $senamaRumah->filter(fn ($w) => ! $jkBeda($w) && (! $lahirBeda($w) || abs((int) substr($w->lahir, 0, 4) - (int) substr($lahir, 0, 4)) < self::BEDA_GENERASI));

        if ($hasil = $pasti($tepat->only($serumah)) ?? $pasti($dekat) ?? $pasti($tepat)) {
            return $hasil;
        }

        $mirip = $rumah->filter(fn ($w) => ! $orangLain($w) && ! $jkBeda($w) && ($lahirSama($w) || (! $lahirBeda($w) && static::mirip($nilai['nama_lengkap'], $w->nama_lengkap))))
            ->union($sisa->filter(fn ($w) => $lahirSama($w) && ! $jkBeda($w) && static::mirip($nilai['nama_lengkap'], $w->nama_lengkap)));

        return ['id' => null, 'calon' => $senamaRumah->union($mirip)->union($senama)->keys()->take(5)->all()];
    }

    /**
     * Cocokkan semua baris satu KK. Baris boleh memuat 'pilihan': id orang yang dipilih petugas, atau 'baru'.
     * $tujuan = id salah satu anggota keluarga yang dipilih petugas; tanpa itu keluarganya dikenali sendiri.
     *
     * @return array{baris: array<int|string, array{id: ?int, calon: int[]}>, serumah: int[]}
     */
    public function kk(Collection $baris, ?string $nomorKk, ?int $tujuan = null): array
    {
        $tujuan = $tujuan && $this->warga->has($tujuan) ? $tujuan : null;
        $kunci = $tujuan ? $this->warga[$tujuan]->keluarga : $this->keluargaKk($baris, $nomorKk);
        // Orang yang belum punya KK maupun kode keluarga adalah keluarga beranggota satu.
        $serumah = $kunci ? $this->warga->where('keluarga', $kunci)->keys()->all() : array_filter([$tujuan]);
        $hasil = [];
        $terpakai = [];
        $pakai = function ($i, int $id) use (&$hasil, &$terpakai) {
            $hasil[$i] = ['id' => $id, 'calon' => []];
            $terpakai[] = $id;
        };

        // Yang pasti didahulukan, supaya orangnya tidak ditawarkan lagi untuk baris lain.
        foreach ($baris as $i => $b) {
            if (! empty($b['nik']) && ($w = $this->warga->except($terpakai)->firstWhere('nik', $b['nik'])) && $this->nikCocok($w, $b)) {
                $pakai($i, $w->id);
            }
        }
        foreach ($baris as $i => $b) {
            $id = (int) ($b['pilihan'] ?? 0);
            if (! isset($hasil[$i]) && $id && $this->warga->has($id) && ! in_array($id, $terpakai, true)) {
                $pakai($i, $id);
            }
        }
        foreach ($baris as $i => $b) {
            if (! isset($hasil[$i]) && ($id = $this->satu($b, $serumah, $terpakai)['id'])) {
                $pakai($i, $id);
            }
        }
        foreach ($baris as $i => $b) {
            if (! isset($hasil[$i])) {
                $hasil[$i] = ($b['pilihan'] ?? null) === 'baru' ? ['id' => null, 'calon' => []] : $this->satu($b, $serumah, $terpakai);
                if ($hasil[$i]['id']) {
                    $terpakai[] = $hasil[$i]['id'];
                }
            }
        }

        // Dikenali dari anggotanya saja: anak yang membuat KK sendiri tidak menarik keluarga asalnya.
        if (! $tujuan && $serumah && $kunci !== $nomorKk) {
            $rumah = $this->warga->only($serumah)->whereIn('status_keanggotaan', Keluarga::STATUS_DI_RUMAH);
            $kepala = $rumah->first(fn ($w) => $w->status_dalam_keluarga === 'Kepala Keluarga' && $w->status_keanggotaan === 'Aktif');
            $sama = $kepala ? in_array($kepala->id, $terpakai, true) : $rumah->only($terpakai)->count() * 2 >= $rumah->count();
            $serumah = $sama ? $serumah : [];
        }

        return ['baris' => $hasil, 'serumah' => $serumah];
    }

    /**
     * Keluarga yang dimaksud KK ini: yang No. KK-nya sama. Bila belum ada (data lama belum punya No. KK),
     * keluarga yang paling banyak anggotanya cocok: minimal dua nama, atau satu orang yang pasti.
     */
    private function keluargaKk(Collection $baris, ?string $nomorKk): ?string
    {
        if ($nomorKk && $this->warga->contains('nomor_kk', $nomorKk)) {
            return $nomorKk;
        }
        $skor = [];
        foreach ($baris as $b) {
            $k = static::nama($b['nama_lengkap'] ?? '');
            $per = [];
            foreach ($this->warga as $w) {
                if (! $w->keluarga) {
                    continue;
                }
                $pilih = (int) ($b['pilihan'] ?? 0) === $w->id || (! empty($b['nik']) && $w->nik === $b['nik']);
                if ($pilih || ($k !== '' && $w->kunci === $k)) {
                    $sama = $pilih || (! empty($b['tanggal_lahir']) && $w->lahir === $b['tanggal_lahir']);
                    $per[$w->keluarga] = max($per[$w->keluarga] ?? 0, $sama ? 2 : 1);
                }
            }
            foreach ($per as $kel => $n) {
                $skor[$kel] = ($skor[$kel] ?? 0) + $n;
            }
        }
        arsort($skor);
        $atas = array_key_first($skor);
        // Seri: tidak ditebak.
        $seri = count($skor) > 1 && array_values($skor)[0] === array_values($skor)[1];

        return $atas !== null && $skor[$atas] >= 2 && ! $seri ? (string) $atas : null;
    }

    /** NIK sama baru meyakinkan bila namanya mirip atau tanggal lahirnya sama; selain itu satu angka NIK mungkin salah. */
    private function nikCocok(object $w, array $nilai): bool
    {
        return static::nama($nilai['nama_lengkap'] ?? '') === '' || static::mirip($nilai['nama_lengkap'], $w->nama_lengkap)
            || (! empty($nilai['tanggal_lahir']) && $w->lahir === $nilai['tanggal_lahir']);
    }

    /**
     * Beda ejaan paling banyak dua huruf, salah satunya dipotong (mis. "Maria M" dan "Maria Magdalena"),
     * urutan katanya terbalik, atau nama tengahnya tidak ditulis.
     */
    public static function mirip(?string $a, ?string $b): bool
    {
        [$x, $y] = [static::nama($a), static::nama($b)];
        if ($x === $y) {
            return $x !== '';
        }
        if (min(strlen($x), strlen($y)) < 5) {
            return false;
        }
        if (levenshtein(substr($x, 0, 255), substr($y, 0, 255)) <= 2 || str_starts_with($x, $y) || str_starts_with($y, $x)) {
            return true;
        }
        $kata = fn ($n) => array_values(array_filter(preg_split('/[^\p{L}]+/u', mb_strtolower((string) $n)), fn ($k) => strlen($k) >= 3));
        [$p, $q] = [$kata($a), $kata($b)];
        if (count($p) > count($q)) {
            [$p, $q] = [$q, $p];
        }
        foreach ($p as $k) {
            $sama = array_filter($q, fn ($l) => $l === $k || (strlen($k) >= 5 && levenshtein($k, $l) <= 1));
            if (! $sama) {
                return false;
            }
            unset($q[array_key_first($sama)]);
        }

        return count($p) >= 2;
    }

    /** Keluarga lain yang sudah memakai No. KK ini (nama salah satu anggotanya), atau null. */
    public function pemakaiKk(?string $nomorKk, array $serumah): ?string
    {
        $orang = $nomorKk ? $this->warga->except($serumah)->where('nomor_kk', $nomorKk) : collect();

        return ($orang->firstWhere('status_dalam_keluarga', 'Kepala Keluarga') ?? $orang->first())?->nama_lengkap;
    }

    /** Keterangan singkat seseorang, untuk ditanyakan ke petugas. */
    public function keterangan(int $id): array
    {
        $w = $this->warga[$id];
        $kepala = $w->keluarga ? $this->warga->first(fn ($x) => $x->keluarga === $w->keluarga && $x->status_dalam_keluarga === 'Kepala Keluarga' && $x->id !== $w->id) : null;

        return [
            'id' => $w->id,
            'nama' => $w->nama_lengkap,
            'nilai' => AnggotaJemaat::find($id)?->only(array_keys(KolomSensus::KOLOM)) ?? [],
            'info' => collect([
                $w->lahir ? 'lahir '.date('d-m-Y', strtotime($w->lahir)) : 'tanggal lahir belum ada',
                $w->status_dalam_keluarga,
                $kepala ? 'keluarga '.$kepala->nama_lengkap : null,
                $w->status_keanggotaan !== 'Aktif' ? $w->status_keanggotaan : null,
            ])->filter()->implode(', '),
        ];
    }
}
