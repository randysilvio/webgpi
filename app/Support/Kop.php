<?php

namespace App\Support;

use App\Models\Jemaat;
use App\Models\Klasis;
use App\Models\Pegawai;
use App\Models\Setting;
use App\Models\StrukturOrganisasi;

/**
 * Satu sumber kop surat resmi dan pejabat penandatangan untuk semua dokumen cetak.
 *
 * Kop:     GEREJA PROTESTAN INDONESIA DI PAPUA (GPI PAPUA) + badan per lingkup + alamat kantor.
 * Pejabat: diambil dari Struktur Organisasi (MPS/MPK/Majelis Jemaat). Bila belum diisi:
 *          klasis -> Ketua MPK di data klasis; jemaat -> pendeta yang ditempatkan (ketua majelis jemaat).
 */
class Kop
{
    public const NAMA_GEREJA = 'Gereja Protestan Indonesia di Papua';

    public const SINGKATAN = 'GPI Papua';

    /** Kantor Sinode GPI Papua. Dipakai bila alamat di Pengaturan web belum diisi. */
    public const ALAMAT_SINODE = 'Jl. Imam Bonjol, Pariwari, Fakfak – Papua Barat';

    private static array $cache = [];

    /**
     * Data kop untuk lingkup sinode | klasis | jemaat.
     *
     * @return array{gereja:string, singkatan:string, badan:string, alamat:string, kontak:string, logo:?string}
     */
    public static function data(string $lingkup = 'sinode', ?Klasis $klasis = null, ?Jemaat $jemaat = null): array
    {
        $setting = static::setting();

        if ($lingkup === 'jemaat' && $jemaat) {
            $jemaat->loadMissing('klasis');
            $badan = 'Majelis Jemaat '.preg_replace('/^Jemaat\s+/i', '', $jemaat->nama_jemaat);
            $sub = $jemaat->klasis ? 'Klasis '.preg_replace('/^Klasis\s+/i', '', $jemaat->klasis->nama_klasis) : null;
            $alamat = $jemaat->alamat_gereja ?: null;
            $kontak = '';
        } elseif ($lingkup === 'klasis' && $klasis) {
            $badan = 'Majelis Pekerja Klasis '.preg_replace('/^Klasis\s+/i', '', $klasis->nama_klasis);
            $sub = null;
            $alamat = $klasis->alamat_kantor ?: ($klasis->pusat_klasis ?? null);
            $kontak = collect([
                ($klasis->telepon_kantor ?? null) ? 'Telp. '.$klasis->telepon_kantor : null,
                ($klasis->email_klasis ?? null) ? 'Email: '.$klasis->email_klasis : null,
            ])->filter()->join(' · ');
        } else {
            $badan = 'Majelis Pekerja Sinode';
            $sub = null;
            $alamat = $setting?->contact_address ?: self::ALAMAT_SINODE;
            $kontak = collect([
                $setting?->contact_phone ? 'Telp. '.$setting->contact_phone : null,
                $setting?->contact_email ? 'Email: '.$setting->contact_email : null,
                $setting?->contact_website ? preg_replace('#^https?://#', '', $setting->contact_website) : null,
            ])->filter()->join(' · ');
        }

        return [
            'gereja' => self::NAMA_GEREJA,
            'singkatan' => self::SINGKATAN,
            'badan' => $badan,
            'sub' => $sub,
            'alamat' => $alamat ?: self::ALAMAT_SINODE,
            'kontak' => $kontak,
            'logo' => static::logo(),
        ];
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
            $baris = StrukturOrganisasi::with(['pegawai', 'anggota'])
                ->lingkup($lingkup, $klasisId, $jemaatId)
                ->where('badan', $badan)->where('aktif', true)->where('jabatan', $jabatan)
                ->orderBy('urutan')->first();
            if ($baris && $baris->nama) {
                $hasil = (object) ['nama' => $baris->nama, 'nipg' => $baris->nipg, 'jabatan' => $jabatan];
            }
        }

        // Cadangan dari data yang sudah ada.
        if (! $hasil && $jabatan === 'Ketua') {
            $pegawai = null;
            if ($lingkup === 'klasis' && $klasisId) {
                $pegawai = Klasis::with('ketuaMp')->find($klasisId)?->ketuaMp;
            } elseif ($lingkup === 'jemaat' && $jemaatId) {
                $pegawai = Pegawai::pendeta()->where('status_aktif', 'Aktif')->where('jemaat_id', $jemaatId)->orderBy('id')->first();
            }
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

    private static function setting(): ?Setting
    {
        if (! array_key_exists('setting', self::$cache)) {
            try {
                self::$cache['setting'] = Setting::first();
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
