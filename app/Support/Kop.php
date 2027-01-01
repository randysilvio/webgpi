<?php

namespace App\Support;

use App\Models\Jemaat;
use App\Models\Klasis;
use App\Models\Setting;
use App\Models\StrukturOrganisasi;

/**
 * Satu sumber kop surat resmi dan pejabat penandatangan untuk semua dokumen cetak.
 *
 * Kop resmi (satu bentuk untuk semua surat dan laporan, berjenjang):
 *     GEREJA PROTESTAN INDONESIA DI PAPUA
 *     ANGGOTA PERSEKUTUAN GEREJA-GEREJA DI INDONESIA
 *     MAJELIS PEKERJA SINODE | MAJELIS PEKERJA KLASIS … | MAJELIS JEMAAT … (+ KLASIS …)
 *     alamat kantor
 *     Email: …
 * Pejabat: diambil dari Struktur Organisasi (MPS/MPK/Majelis Jemaat). Bila belum diisi:
 *          klasis -> Ketua MPK di data klasis; jemaat -> garis kosong. Pendeta yang bertugas atau beribadah
 *          di jemaat belum tentu Ketua Majelis Jemaat, jadi tidak pernah ditebak.
 */
class Kop
{
    public const NAMA_GEREJA = 'Gereja Protestan Indonesia di Papua';

    public const SINGKATAN = 'GPI Papua';

    public const KEANGGOTAAN = 'Anggota Persekutuan Gereja-Gereja di Indonesia';

    /** Kantor Majelis Pekerja Sinode GPI Papua (kop resmi). */
    public const ALAMAT_SINODE = 'Jl. Imam Bonjol, Wagom, Pariwari, Fakfak, Papua Barat';

    public const EMAIL_SINODE = 'sinode@gpipapua.org';

    private static array $cache = [];

    /**
     * Data kop untuk lingkup sinode | klasis | jemaat.
     * Klasis/jemaat memakai alamat & email kantornya sendiri; baris yang kosong tidak dicetak
     * (tidak diisi alamat sinode agar surat klasis/jemaat tidak menyesatkan).
     *
     * @return array{gereja:string, keanggotaan:string, singkatan:string, badan:string, sub:?string, alamat:?string, kontak:string, logo:?string}
     */
    public static function data(string $lingkup = 'sinode', ?Klasis $klasis = null, ?Jemaat $jemaat = null): array
    {
        $isian = static::isian();

        if ($lingkup === 'jemaat' && $jemaat) {
            $jemaat->loadMissing('klasis');
            $badan = 'Majelis Jemaat '.preg_replace('/^Jemaat\s+/i', '', $jemaat->nama_jemaat);
            $sub = $jemaat->klasis ? 'Klasis '.preg_replace('/^Klasis\s+/i', '', $jemaat->klasis->nama_klasis) : null;
            $alamat = $jemaat->alamat_gereja ?: null;
            $email = $jemaat->email_jemaat ?? null;
        } elseif ($lingkup === 'klasis' && $klasis) {
            $badan = 'Majelis Pekerja Klasis '.preg_replace('/^Klasis\s+/i', '', $klasis->nama_klasis);
            $sub = null;
            $alamat = $klasis->alamat_kantor ?: ($klasis->pusat_klasis ?? null);
            $email = $klasis->email_klasis ?? null;
        } else {
            $badan = $isian['badan_sinode'];
            $sub = null;
            $alamat = $isian['alamat'];
            $email = $isian['email'];
        }

        $kontak = $email ? 'Email: '.trim($email) : '';
        if ($lingkup === 'sinode' && $isian['tambahan']) {
            $kontak = trim($kontak.($kontak ? ' · ' : '').$isian['tambahan']);
        }

        return [
            'gereja' => $isian['gereja'],
            'keanggotaan' => $isian['keanggotaan'],
            'singkatan' => self::SINGKATAN,
            'badan' => $badan,
            'sub' => $sub,
            'alamat' => $alamat ? trim($alamat) : null,
            'kontak' => $kontak,
            'logo' => static::logo(),
        ];
    }

    /** Isian bawaan kop resmi (dipakai bila Panel Tampilan belum diisi). */
    public static function bawaan(): array
    {
        return [
            'gereja' => self::NAMA_GEREJA,
            'keanggotaan' => self::KEANGGOTAAN,
            'badan_sinode' => 'Majelis Pekerja Sinode',
            'alamat' => self::ALAMAT_SINODE,
            'email' => self::EMAIL_SINODE,
            'tambahan' => '',
        ];
    }

    /** Isian kop dari Panel Tampilan, baris kosong kembali ke bawaan (kecuali baris tambahan). */
    public static function isian(): array
    {
        $tersimpan = static::setting()?->kop;
        $tersimpan = is_array($tersimpan) ? $tersimpan : [];
        $hasil = static::bawaan();
        foreach ($hasil as $kunci => $nilai) {
            $isi = trim((string) ($tersimpan[$kunci] ?? ''));
            if ($isi !== '' || $kunci === 'tambahan') {
                $hasil[$kunci] = $isi !== '' ? $isi : $nilai;
            }
        }

        return $hasil;
    }

    /** Kop untuk dokumen milik jemaat / klasis / sinode, otomatis dari data yang ada. */
    public static function untuk(?Jemaat $jemaat = null, ?Klasis $klasis = null): array
    {
        if ($jemaat) {
            return static::data('jemaat', null, $jemaat);
        }
        if ($klasis) {
            return static::data('klasis', $klasis);
        }

        return static::data('sinode');
    }

    /** Kop sesuai kantor pengguna yang mencetak (jemaat / klasis / sinode). */
    public static function wilayahPengguna(): array
    {
        return match (Wilayah::level()) {
            'jemaat' => static::untuk(Jemaat::find(Wilayah::jemaatId())),
            'klasis' => static::untuk(null, Klasis::find(Wilayah::klasisId())),
            default => static::data('sinode'),
        };
    }

    /** Logo sebagai data URI (bekerja di DomPDF dan di peramban). */
    public static function logo(): ?string
    {
        if (array_key_exists('logo', self::$cache)) {
            return self::$cache['logo'];
        }

        $setting = static::setting();
        $kandidat = array_filter([
            $setting?->logo_path ? storage_path('app/public/'.$setting->logo_path) : null,
            public_path('gpi_logo.png'),
            public_path('aplikasi/logo-gpi.png'),
        ]);

        foreach ($kandidat as $path) {
            if (is_file($path)) {
                $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION)) === 'jpg' ? 'jpeg' : strtolower(pathinfo($path, PATHINFO_EXTENSION));

                return self::$cache['logo'] = 'data:image/'.$ext.';base64,'.base64_encode(file_get_contents($path));
            }
        }

        return self::$cache['logo'] = null;
    }

    /**
     * Pejabat untuk jabatan tertentu di lingkup tertentu.
     *
     * @return object{nama:?string, nipg:?string, jabatan:string}|null
     */
    public static function pejabat(string $lingkup, string $jabatan, ?int $klasisId = null, ?int $jemaatId = null): ?object
    {
        $kunci = "p:$lingkup:$jabatan:$klasisId:$jemaatId";
        if (array_key_exists($kunci, self::$cache)) {
            return self::$cache[$kunci];
        }

        $hasil = null;
        if (StrukturOrganisasi::tersedia()) {
            $badan = ['sinode' => 'MPS', 'klasis' => 'MPK', 'jemaat' => 'Majelis Jemaat'][$lingkup] ?? 'MPS';
            // Bendahara dicatat pada bagian tersendiri (PP 5); data lama di bawah majelis tetap terbaca.
            $badanCari = match (true) {
                $jabatan === 'Bendahara' => [StrukturOrganisasi::BADAN_BENDAHARA, $badan],
                str_starts_with($jabatan, 'Bidang ') => [StrukturOrganisasi::BADAN_BIDANG],
                default => [$badan],
            };
            $baris = StrukturOrganisasi::with(['pegawai', 'anggota'])
                ->lingkup($lingkup, $klasisId, $jemaatId)
                ->whereIn('badan', $badanCari)->where('aktif', true)->where('jabatan', $jabatan)
                ->orderByRaw('badan = ? DESC', [StrukturOrganisasi::BADAN_BENDAHARA])
                ->orderBy('urutan')->first();
            if ($baris && $baris->nama) {
                $hasil = (object) ['nama' => $baris->nama, 'nipg' => $baris->nipg, 'jabatan' => $jabatan];
            }
        }

        // Cadangan dari data yang sudah ada.
        if (! $hasil && $jabatan === 'Ketua') {
            $pegawai = $lingkup === 'klasis' && $klasisId ? Klasis::with('ketuaMp')->find($klasisId)?->ketuaMp : null;
            if ($pegawai) {
                $hasil = (object) ['nama' => StrukturOrganisasi::namaPegawai($pegawai), 'nipg' => $pegawai->nipg, 'jabatan' => $jabatan];
            }
        }

        return self::$cache[$kunci] = $hasil;
    }

    /**
     * Penandatangan baku (Ketua & Sekretaris) beserta sebutan jabatannya.
     *
     * @return array{ketua:?object, sekretaris:?object, sebutan_ketua:string, sebutan_sekretaris:string, badan:string}
     */
    public static function ttd(?Jemaat $jemaat = null, ?Klasis $klasis = null): array
    {
        if ($jemaat) {
            [$lingkup, $kId, $jId, $badan] = ['jemaat', null, (int) $jemaat->id, 'Majelis Jemaat '.preg_replace('/^Jemaat\s+/i', '', $jemaat->nama_jemaat)];
        } elseif ($klasis) {
            [$lingkup, $kId, $jId, $badan] = ['klasis', (int) $klasis->id, null, 'Majelis Pekerja Klasis '.preg_replace('/^Klasis\s+/i', '', $klasis->nama_klasis)];
        } else {
            [$lingkup, $kId, $jId, $badan] = ['sinode', null, null, 'Majelis Pekerja Sinode '.self::SINGKATAN];
        }

        return [
            'badan' => $badan,
            'ketua' => static::pejabat($lingkup, 'Ketua', $kId, $jId),
            'sekretaris' => static::pejabat($lingkup, 'Sekretaris', $kId, $jId),
            'sebutan_ketua' => 'Ketua',
            'sebutan_sekretaris' => 'Sekretaris',
        ];
    }

    /** Penandatangan kantor akun yang sedang masuk (sepasang dengan wilayahPengguna). */
    public static function ttdPengguna(): array
    {
        return match (Wilayah::level()) {
            'jemaat' => static::ttd(Jemaat::find(Wilayah::jemaatId())),
            'klasis' => static::ttd(null, Klasis::find(Wilayah::klasisId())),
            default => static::ttd(),
        };
    }

    private static function setting(): ?Setting
    {
        if (! array_key_exists('setting', self::$cache)) {
            try {
                self::$cache['setting'] = Setting::query()->orderBy('id')->first();
            } catch (\Throwable $e) {
                self::$cache['setting'] = null;
            }
        }

        return self::$cache['setting'];
    }

    public static function lupakan(): void
    {
        self::$cache = [];
    }
}
