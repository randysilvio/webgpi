<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    use HasFactory;

    protected $fillable = [
        'site_name',
        'site_tagline',
        'logo_path',
        'hero_text',
        'about_us',
        'vision',
        'about_image_path',
        'contact_address',
        'contact_phone',
        'contact_email',
        'contact_website',
        'work_hours',
        'social_facebook',
        'social_youtube',
        'social_instagram',
        'social_twitter',
        'footer_description',
        'module_access', // Tambahan matriks akses
        'kop',      // Panel Tampilan: isi kop surat resmi
        'tampilan', // Panel Tampilan: tema musiman, popup & foto beranda
    ];

    protected $casts = [
        'module_access' => 'array',
        'kop' => 'array',
        'tampilan' => 'array',
    ];

    /**
     * Baris pengaturan situs (satu-satunya). Dibuat bila belum ada.
     * Pengganti firstOrCreate(['id' => 1]) yang membuat baris baru bila baris pertama bukan id 1
     * (kolom id tidak bisa diisi massal).
     */
    public static function utama(): self
    {
        return static::query()->orderBy('id')->first() ?? static::create([]);
    }

    /**
     * Kolom "Visi & Misi" diisi sebagai satu teks. Di sini dipilah menjadi visi dan butir-butir misi:
     * baris "Visi"/"Misi" memulai bagiannya, "1. Judul: uraian" (atau "- ...") memulai butir misi baru.
     *
     * @return array{visi: string, misi: array<int, array{judul: ?string, isi: string}>}
     */
    public function visiMisi(): array
    {
        $bagian = 'visi';
        $visi = [];
        $misi = [];
        foreach (preg_split('/\R/u', (string) $this->vision) as $baris) {
            $baris = trim($baris);
            if ($baris === '' || preg_match('/^visi\s*(dan|&)\s*misi\s*:?$/iu', $baris)) {
                continue;
            }
            if (preg_match('/^(visi|misi)\s*(?::\s*(.*))?$/iu', $baris, $m)) {
                $bagian = mb_strtolower($m[1]);
                $baris = trim($m[2] ?? '');
                if ($baris === '') {
                    continue;
                }
            }
            if ($bagian === 'visi') {
                $visi[] = $baris;
            } elseif (preg_match('/^(?:\d+\s*[.)]|[-•*])\s*(.+)$/u', $baris, $m) || $misi === []) {
                $misi[] = $m[1] ?? $baris;
            } else {
                $misi[count($misi) - 1] .= ' '.$baris;
            }
        }

        return [
            'visi' => implode(' ', $visi),
            'misi' => array_map(fn ($b) => preg_match('/^([^:]{3,70}):\s+(.+)$/u', $b, $m)
                ? ['judul' => $m[1], 'isi' => $m[2]]
                : ['judul' => null, 'isi' => $b], $misi),
        ];
    }

    /**
     * Helper Fungsi untuk mengecek apakah User saat ini boleh melihat sebuah modul.
     */
    public function hasModuleAccess($moduleKey)
    {
        $user = auth()->user();
        if (!$user) return false;
        
        // Super Admin selalu bisa melihat semua menu
        if ($user->hasRole('Super Admin')) return true;

        // PENCEGAHAN ERROR 500: Cek apakah data di DB null, jika ya jadikan array kosong
        $accessMap = is_array($this->module_access) ? $this->module_access : [];

        // Mapping fallback default bawaan sistem
        $defaultAccess = [
            'bidang1_sakramen' => ['Admin Bidang 1'],
            'bidang1_tata'     => ['Admin Bidang 1'],
            'bidang2_keuangan' => ['Admin Bidang 2'],
            'bidang3_hris'     => ['Admin Bidang 3'],
            'bidang4_popup'    => ['Admin Bidang 4'],
            'bidang4_berita'   => ['Admin Bidang 4'],
            'bidang4_eoffice'  => ['Admin Bidang 4'],
            'wilayah_master'   => ['Admin Klasis', 'Admin Jemaat'],
            'wilayah_wadah'    => ['Admin Klasis', 'Admin Jemaat'],
            'laporan_terpadu'  => ['Admin Klasis', 'Admin Jemaat', 'Admin Bidang 2'],
        ];

        // Ambil daftar role (Coba dari Database dulu, kalau gagal pakai default)
        $allowedRoles = $accessMap[$moduleKey] ?? $defaultAccess[$moduleKey] ?? [];

        if (empty($allowedRoles)) return false;

        return $user->hasAnyRole($allowedRoles);
    }
}