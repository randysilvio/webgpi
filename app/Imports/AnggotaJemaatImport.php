<?php

namespace App\Imports;

use App\Models\AnggotaJemaat;
use App\Models\SektorUnit;
use App\Support\CocokAnggota;
use App\Support\Keluarga;
use App\Support\KolomAnggota;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

/**
 * Impor anggota jemaat dari templat resmi (lihat App\Support\KolomAnggota).
 *
 * - Hanya lembar pertama yang dibaca (lembar "Petunjuk" diabaikan).
 * - Pencocokan data lama: NIK, lalu nomor buku induk, lalu nama + tanggal lahir, lalu nama (dalam jemaat yang sama).
 * - NIK atau nomor induk yang sama tetapi nama dan tanggal lahirnya lain tidak dianggap orang yang sama: data lama tidak disentuh.
 * - Nama yang hanya mirip (tanggal lahir atau keluarganya sama) ditahan dan dilaporkan, kecuali $miripBaru.
 * - Dua baris bernama sama dalam satu berkas adalah dua orang, kecuali tanggal lahirnya juga sama dan jenis kelaminnya tidak bertentangan.
 * - Kolom kosong tidak menimpa data lama. Dengan $lengkapiSaja, kolom yang sudah terisi di web juga tidak ditimpa, dan
 *   anggota baru dari keluarga yang sudah ada di web mengikuti KK serta sektor/unit versi web.
 * - Sektor/unit yang disebut di berkas didaftarkan lebih dulu bila belum ada; bila sudah ada, nama di web yang dipakai.
 * - Baris yang gagal tidak menghentikan impor; ringkasannya dilaporkan.
 */
class AnggotaJemaatImport implements ToCollection, WithHeadingRow, WithMultipleSheets
{
    public int $baru = 0;

    public int $diperbarui = 0;

    /** @var array<int, string> */
    public array $dilewati = [];

    /** @var array<int, true> id anggota yang sudah diisi oleh baris lain dalam berkas ini */
    private array $terpakai = [];

    /** Jumlah sektor/unit yang didaftarkan dari berkas. */
    public int $sektorBaru = 0;

    /** @var array<string, array<int, array{id: int, lahir: ?string, jk: ?string}>> nama => orang yang sudah terdaftar */
    private array $warga = [];

    /** @var array<string, AnggotaJemaat> kode keluarga di berkas => anggotanya yang sudah ada di web */
    private array $acuan = [];

    private ?Collection $sektor = null;

    /** @var array<int, object> warga sebelum impor, untuk mengenali nama yang mirip */
    private array $awal = [];

    /** @var array<string, true> nama yang tertulis persis di berkas */
    private array $diBerkas = [];

    private bool $adaKolomMeninggal;

    public function __construct(private int $jemaatId, private bool $lengkapiSaja = false, private bool $miripBaru = false)
    {
        $this->adaKolomMeninggal = Schema::hasColumn('anggota_jemaat', 'tanggal_meninggal');
    }

    public function sheets(): array
    {
        return [0 => $this];
    }

    public function collection(Collection $baris): void
    {
        $this->warga = [];
        foreach (AnggotaJemaat::where('jemaat_id', $this->jemaatId)->orderBy('id')->toBase()->get(['id', 'nama_lengkap', 'tanggal_lahir', 'jenis_kelamin', 'nomor_kk', 'kode_keluarga_internal']) as $w) {
            $this->catat($w);
            $this->awal[$w->id] = $w;
        }
        foreach ($baris as $row) {
            $this->diBerkas[CocokAnggota::nama(KolomAnggota::ambil($row->toArray(), 'nama_lengkap'))] = true;
        }
        if ($this->lengkapiSaja && $this->warga) {
            $this->cariAcuan($baris);
        }

        // Disimpan per 200 baris sekaligus: jauh lebih cepat, dan impor yang terputus cukup diulang.
        foreach ($baris->chunk(200) as $bagian) {
            DB::transaction(fn () => $this->olah($bagian));
        }
        if ($this->sektorBaru) {
            SektorUnit::segarkanJemaat($this->jemaatId);
        }
    }

    private function olah(Collection $baris): void
    {
        foreach ($baris as $i => $row) {
            $nomorBaris = $i + 2; // baris 1 = judul kolom
            $row = $row->toArray();

            $nama = trim((string) KolomAnggota::ambil($row, 'nama_lengkap'));
            if (str_starts_with(strtoupper($nama), 'CONTOH:')) {
                continue; // baris contoh dari templat
            }
            if ($nama === '') {
                if (array_filter($row, fn ($v) => $v !== null && $v !== '')) {
                    $this->dilewati[] = "Baris $nomorBaris: Nama Lengkap kosong.";
                }
                continue;
            }

            try {
                $anggota = $this->cari($row, $nama);
                $baru = ! $anggota->exists;
                if ($baru && ($sebab = $this->perluDiperiksa($row, $nama))) {
                    $this->dilewati[] = "Baris $nomorBaris ($nama): $sebab";
                    continue;
                }
                $this->isi($anggota, $row, $nama);
                $anggota->save();
                $this->terpakai[$anggota->id] = true;
                $this->catat($anggota);
                $baru ? $this->baru++ : $this->diperbarui++;
            } catch (\Throwable $e) {
                $pesan = str_contains($e->getMessage(), 'Duplicate') ? 'NIK, nomor buku induk, atau email sudah dipakai anggota lain.' : 'data tidak dapat disimpan.';
                $this->dilewati[] = "Baris $nomorBaris ($nama): $pesan";
            }
        }
    }

    /** Alasan baris ini tidak langsung dimasukkan sebagai orang baru, atau null. */
    private function perluDiperiksa(array $row, string $nama): ?string
    {
        $nik = trim((string) KolomAnggota::ambil($row, 'nik'));
        if ($nik !== '' && ($p = AnggotaJemaat::with('jemaat:id,nama_jemaat')->where('nik', $nik)->first())) {
            return "NIK $nik sudah dipakai {$p->nama_lengkap}".((int) $p->jemaat_id === $this->jemaatId ? '' : ' di '.($p->jemaat->nama_jemaat ?? 'jemaat lain')).'. Tidak dimasukkan; periksa NIK-nya.';
        }
        if ($this->miripBaru) {
            return null;
        }
        $lahir = KolomAnggota::tanggal(KolomAnggota::ambil($row, 'tanggal_lahir'));
        $jk = KolomAnggota::pilihan('jenis_kelamin', KolomAnggota::ambil($row, 'jenis_kelamin'));
        $kk = array_filter([trim((string) KolomAnggota::ambil($row, 'nomor_kk')), trim((string) KolomAnggota::ambil($row, 'kode_keluarga_internal'))]);
        foreach ($this->awal as $w) {
            $lahirWeb = $w->tanggal_lahir ? substr((string) $w->tanggal_lahir, 0, 10) : null;
            $serumah = $kk && array_intersect($kk, [$w->nomor_kk, $w->kode_keluarga_internal]);
            if ($lahir && $lahirWeb ? $lahir !== $lahirWeb : ! $serumah) {
                continue;
            }
            if (isset($this->terpakai[$w->id]) || isset($this->diBerkas[CocokAnggota::nama($w->nama_lengkap)]) || ($jk && $w->jenis_kelamin && $jk !== $w->jenis_kelamin)
                || ! CocokAnggota::mirip($nama, $w->nama_lengkap)) {
                continue;
            }

            return "mirip dengan {$w->nama_lengkap} yang sudah terdaftar (".($lahir && $lahirWeb ? 'tanggal lahir' : 'keluarga').' sama). Tidak dimasukkan; samakan namanya bila orangnya sama.';
        }

        return null;
    }

    /** Nomor yang sama baru berarti orang yang sama bila nama atau tanggal lahirnya mendukung. */
    private function orangnyaSama(AnggotaJemaat $a, array $row, string $nama): bool
    {
        $lahir = KolomAnggota::tanggal(KolomAnggota::ambil($row, 'tanggal_lahir'));

        return CocokAnggota::mirip($nama, $a->nama_lengkap) || ($lahir && $a->tanggal_lahir && $lahir === substr((string) $a->tanggal_lahir, 0, 10));
    }

    private function catat(object $w): void
    {
        $this->warga[CocokAnggota::nama($w->nama_lengkap)][$w->id] = [
            'id' => $w->id, 'lahir' => $w->tanggal_lahir ? substr((string) $w->tanggal_lahir, 0, 10) : null, 'jk' => $w->jenis_kelamin,
        ];
    }

    /** Keluarga di berkas yang sebagian anggotanya sudah ada di web: KK dan sektornya mengikuti web. */
    private function cariAcuan(Collection $baris): void
    {
        foreach ($baris as $row) {
            $row = $row->toArray();
            $kode = trim((string) (KolomAnggota::ambil($row, 'nomor_kk') ?: KolomAnggota::ambil($row, 'kode_keluarga_internal')));
            $nama = trim((string) KolomAnggota::ambil($row, 'nama_lengkap'));
            if ($kode === '' || $nama === '' || isset($this->acuan[$kode])) {
                continue;
            }
            $a = $this->cari($row, $nama);
            // Anak yang di web sudah menjadi kepala keluarga sendiri bukan acuan bagi keluarga asalnya.
            $anak = ! in_array(KolomAnggota::pilihan('status_dalam_keluarga', KolomAnggota::ambil($row, 'status_dalam_keluarga')), ['Kepala Keluarga', 'Istri'], true);
            if ($a->exists && ($a->nomor_kk || $a->kode_keluarga_internal) && ! ($anak && $a->status_dalam_keluarga === 'Kepala Keluarga')) {
                $this->acuan[$kode] = Keluarga::kepala(Keluarga::anggota($a));
            }
        }
    }

    /** Nama sektor & unit baku; didaftarkan bila belum ada. */
    private function sektorBaku(string $sektor, ?string $unit): array
    {
        if (! SektorUnit::tersedia()) {
            return [$sektor, $unit];
        }
        $this->sektor ??= SektorUnit::where('jemaat_id', $this->jemaatId)->get();
        $kunci = fn ($n) => mb_strtolower(preg_replace('/\s+/u', ' ', trim((string) $n)));
        $ambil = function (string $jenis, string $nama, ?int $induk) use ($kunci) {
            $nama = mb_substr(trim($nama), 0, 50);
            $ada = $this->sektor->first(fn ($s) => $s->jenis === $jenis && ($induk === null || (int) $s->induk_id === $induk) && $kunci($s->nama) === $kunci($nama));
            if (! $ada) {
                $ada = SektorUnit::create(['jemaat_id' => $this->jemaatId, 'jenis' => $jenis, 'nama' => $nama, 'induk_id' => $induk]);
                $this->sektor->push($ada);
                $this->sektorBaru++;
            }

            return $ada;
        };
        $s = $ambil('sektor', $sektor, null);

        return [$s->nama, $unit ? $ambil('unit', $unit, $s->id)->nama : null];
    }

    private function cari(array $row, string $nama): AnggotaJemaat
    {
        $dasar = fn () => AnggotaJemaat::where('jemaat_id', $this->jemaatId);

        $nik = trim((string) KolomAnggota::ambil($row, 'nik'));
        if ($nik !== '' && ($a = AnggotaJemaat::where('nik', $nik)->where('jemaat_id', $this->jemaatId)->first()) && $this->orangnyaSama($a, $row, $nama)) {
            return $a;
        }
        $induk = trim((string) KolomAnggota::ambil($row, 'nomor_buku_induk'));
        if ($induk !== '' && ($a = $dasar()->where('nomor_buku_induk', $induk)->first()) && ($this->lengkapiSaja ? CocokAnggota::nama($a->nama_lengkap) === CocokAnggota::nama($nama) : $this->orangnyaSama($a, $row, $nama))) {
            return $a;
        }
        $lahir = KolomAnggota::tanggal(KolomAnggota::ambil($row, 'tanggal_lahir'));
        $bebas = fn ($w) => ! isset($this->terpakai[$w['id']]);
        $senama = collect($this->warga[CocokAnggota::nama($nama) ?: '-'] ?? []);
        if ($lahir) {
            $jk = KolomAnggota::pilihan('jenis_kelamin', KolomAnggota::ambil($row, 'jenis_kelamin'));
            $setanggal = $senama->where('lahir', $lahir);
            $w = $setanggal->first($bebas) ?? $setanggal->first(fn ($w) => ! $jk || ! $w['jk'] || $w['jk'] === $jk);
            if ($w) {
                return AnggotaJemaat::find($w['id']);
            }
            $senama = $senama->whereNull('lahir');
        }
        if ($w = $senama->first($bebas)) {
            return AnggotaJemaat::find($w['id']);
        }

        return new AnggotaJemaat(['jemaat_id' => $this->jemaatId, 'nama_lengkap' => $nama]);
    }

    private function isi(AnggotaJemaat $a, array $row, string $nama): void
    {
        $sudahAda = $a->exists;
        $a->nama_lengkap = $sudahAda && $this->lengkapiSaja ? $a->nama_lengkap : $nama;
        $a->jemaat_id = $this->jemaatId;
        $row = $this->sesuaikan($a, $row);

        foreach (array_keys(KolomAnggota::KOLOM) as $kunci) {
            if ($kunci === 'nama_lengkap' || ($kunci === 'tanggal_meninggal' && ! $this->adaKolomMeninggal)) {
                continue;
            }
            $mentah = KolomAnggota::ambil($row, $kunci);
            if ($mentah === null || (is_string($mentah) && trim($mentah) === '')) {
                continue; // kosong: data lama tidak ditimpa
            }
            if ($sudahAda && $this->lengkapiSaja && $a->{$kunci} !== null && $a->{$kunci} !== '') {
                continue; // sudah terisi di web
            }

            if (in_array($kunci, KolomAnggota::TANGGAL, true)) {
                $nilai = KolomAnggota::tanggal($mentah);
            } elseif (isset(KolomAnggota::PILIHAN[$kunci])) {
                $nilai = KolomAnggota::pilihan($kunci, $mentah);
            } elseif (in_array($kunci, ['punya_smartphone', 'akses_internet'], true)) {
                $nilai = KolomAnggota::yaTidak($mentah);
            } else {
                $nilai = is_string($mentah) ? trim($mentah) : $mentah;
                if (in_array($kunci, ['nik', 'nomor_kk', 'telepon', 'nomor_buku_induk'], true)) {
                    $nilai = preg_replace('/\.0$/', '', (string) $nilai); // angka panjang dari Excel
                }
            }

            if ($nilai !== null) {
                $a->{$kunci} = $nilai;
            }
        }

        // Jemaat tamu wajib keterangan gereja asal; tanpa itu tetap dicatat sebagai Anggota.
        if ($a->kategori_keanggotaan === 'Jemaat Tamu' && ! $a->keterangan_kategori) {
            $a->kategori_keanggotaan = 'Anggota';
        }

        if (! $a->exists) {
            $a->status_keanggotaan ??= 'Aktif';
            $a->kategori_keanggotaan ??= 'Anggota';
        }
        if ($a->status_keanggotaan !== 'Meninggal' && $this->adaKolomMeninggal) {
            $a->tanggal_meninggal = null;
        }
    }

    /** Sesuaikan KK dan sektor/unit di berkas dengan yang sudah ada di web sebelum diisikan. */
    private function sesuaikan(AnggotaJemaat $a, array $row): array
    {
        $teks = fn ($k) => trim((string) KolomAnggota::ambil($row, $k));
        $kk = ['nomor_kk' => $teks('nomor_kk'), 'kode_keluarga_internal' => $teks('kode_keluarga_internal')];
        $sektor = $teks('sektor_pelayanan');
        $unit = $teks('unit_pelayanan');

        if ($this->lengkapiSaja && $a->exists) {
            if ($a->nomor_kk || $a->kode_keluarga_internal) {
                $kk = ['nomor_kk' => '', 'kode_keluarga_internal' => ''];
            }
            if ($a->sektor_pelayanan) {
                $sektor = $unit = '';
            }
        } elseif ($this->lengkapiSaja && ($web = $this->acuan[$kk['nomor_kk'] ?: $kk['kode_keluarga_internal']] ?? null)) {
            $kk = ['nomor_kk' => $web->nomor_kk, 'kode_keluarga_internal' => $web->kode_keluarga_internal];
            if ($web->sektor_pelayanan) {
                [$sektor, $unit] = [$web->sektor_pelayanan, (string) $web->unit_pelayanan];
            }
            if (KolomAnggota::pilihan('status_dalam_keluarga', $teks('status_dalam_keluarga')) === 'Kepala Keluarga' && Keluarga::kepalaAktif(Keluarga::anggota($web))) {
                $row['status_dalam_keluarga'] = 'Famili Lain'; // satu keluarga satu kepala: yang di web dipakai
            }
        }
        // Nomor induk yang di web sudah dipakai orang lain tidak diambil alih; orangnya tetap masuk.
        $induk = $teks('nomor_buku_induk');
        if ($induk !== '' && $a->nomor_buku_induk !== $induk && (! $this->lengkapiSaja || ! $a->nomor_buku_induk) && ($pemilik = AnggotaJemaat::withTrashed()->where('nomor_buku_induk', $induk)->first())) {
            $this->dilewati[] = "{$a->nama_lengkap}: nomor induk $induk sudah dipakai {$pemilik->nama_lengkap}, jadi nomor induknya dikosongkan.";
            $row['nomor_buku_induk'] = '';
        }
        if ($sektor !== '') {
            [$sektor, $unit] = $this->sektorBaku($sektor, $unit);
        }

        return array_merge($row, $kk, ['sektor_pelayanan' => $sektor, 'unit_pelayanan' => $unit]);
    }
}
