<?php

namespace App\Support;

use App\Models\AnggotaJemaat;
use App\Models\SakramenBaptis;
use App\Models\SakramenSidi;
use Carbon\Carbon;

/**
 * Menjaga satu sumber data sakramen.
 *
 * Catatan di modul sakramen adalah sumber kebenaran; kolom tanggal/tempat
 * baptis & sidi pada anggota hanya salinan untuk laporan dan pencarian.
 *
 *  - Anggota diisi tanggal baptis/sidi (formulir atau impor) tetapi belum punya
 *    catatan: dibuatkan catatan "data lama" (historis) secara otomatis.
 *  - Catatan data lama mengikuti perubahan dari formulir anggota.
 *  - Catatan resmi (dilayani lewat sistem) tidak dapat diubah dari formulir
 *    anggota; salinannya dikembalikan sesuai catatan.
 */
class SakramenSinkron
{
    public static function dariAnggota(AnggotaJemaat $anggota): void
    {
        self::sinkron($anggota, SakramenBaptis::class, 'tanggal_baptis', 'tempat_baptis');
        self::sinkron($anggota, SakramenSidi::class, 'tanggal_sidi', 'tempat_sidi');
    }

    private static function sinkron(AnggotaJemaat $anggota, string $model, string $kolomTanggal, string $kolomTempat): void
    {
        $catatan = $model::where('anggota_jemaat_id', $anggota->id)->first();
        $tanggal = $anggota->{$kolomTanggal} ? Carbon::parse($anggota->{$kolomTanggal})->toDateString() : null;

        if (! $catatan) {
            if ($tanggal) {
                $model::create([
                    'anggota_jemaat_id' => $anggota->id,
                    $kolomTanggal       => $tanggal,
                    $kolomTempat        => $anggota->{$kolomTempat} ?: null,
                    'sumber'            => 'historis',
                ]);
            }

            return;
        }

        $tanggalCatatan = $catatan->{$kolomTanggal}?->toDateString();
        $sama = $tanggal === $tanggalCatatan && (string) $anggota->{$kolomTempat} === (string) $catatan->{$kolomTempat};
        if ($sama) {
            return;
        }

        if ($catatan->sumber === 'historis' && $tanggal) {
            $catatan->update([$kolomTanggal => $tanggal, $kolomTempat => $anggota->{$kolomTempat} ?: null]);

            return;
        }

        // Catatan resmi, atau tanggal dikosongkan dari formulir anggota: salinan dikembalikan.
        // (Di dalam event "saved" nilai asli model belum diperbarui, jadi save() biasa bisa dianggap tidak berubah.)
        $salinan = [$kolomTanggal => $tanggalCatatan, $kolomTempat => $catatan->{$kolomTempat}];
        $anggota->newQueryWithoutScopes()->whereKey($anggota->getKey())->update($salinan);
        $anggota->forceFill($salinan)->syncOriginalAttributes(array_keys($salinan));
    }
}
