<?php

use App\Support\BerkasPrivat;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Storage;

/** Memindahkan lampiran lama dari folder publik ke folder privat. Kolom database tidak berubah. */
return new class extends Migration
{
    public function up(): void
    {
        $this->pindah('public', BerkasPrivat::DISK);
    }

    public function down(): void
    {
        $this->pindah(BerkasPrivat::DISK, 'public');
    }

    private function pindah(string $dari, string $ke): void
    {
        if (app()->environment('testing')) {
            return; // pengujian tidak boleh menyentuh berkas asli
        }
        $asal = Storage::disk($dari);
        $tujuan = Storage::disk($ke);
        foreach (BerkasPrivat::FOLDER as $folder) {
            foreach ($asal->allFiles($folder) as $berkas) {
                // Salin, pastikan ukurannya sama, baru hapus yang lama.
                if (! $tujuan->exists($berkas)) {
                    $tujuan->writeStream($berkas, $asal->readStream($berkas));
                }
                if ($tujuan->exists($berkas) && $tujuan->size($berkas) === $asal->size($berkas)) {
                    $asal->delete($berkas);
                }
            }
        }
    }
};
