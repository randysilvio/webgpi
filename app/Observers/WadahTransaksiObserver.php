<?php

namespace App\Observers;

use App\Models\WadahKategorialTransaksi;
use App\Models\WadahKategorialAnggaran;

class WadahTransaksiObserver
{
    /**
     * Handle the WadahKategorialTransaksi "created" event.
     * Saat transaksi baru dibuat, tambahkan jumlahnya ke realisasi anggaran.
     */
    public function created(WadahKategorialTransaksi $transaksi): void
    {
        $anggaran = $transaksi->anggaran;
        
        if ($anggaran) {
            $anggaran->increment('jumlah_realisasi', $transaksi->jumlah);
        }
    }

    /**
     * Handle the WadahKategorialTransaksi "updated" event.
     * Saat transaksi diedit, sesuaikan selisih jumlah lama dan baru.
     */
    public function updated(WadahKategorialTransaksi $transaksi): void
    {
        // Pos dipindah: keluarkan nilai lama dari pos lama, masukkan nilai baru ke pos baru.
        if ($transaksi->isDirty('anggaran_id')) {
            if ($lama = WadahKategorialAnggaran::find($transaksi->getOriginal('anggaran_id'))) {
                $lama->decrement('jumlah_realisasi', $transaksi->getOriginal('jumlah'));
            }
            if ($baru = WadahKategorialAnggaran::find($transaksi->anggaran_id)) {
                $baru->increment('jumlah_realisasi', $transaksi->jumlah);
            }

            return;
        }

        if ($transaksi->isDirty('jumlah') && ($anggaran = $transaksi->anggaran)) {
            $anggaran->increment('jumlah_realisasi', $transaksi->jumlah - $transaksi->getOriginal('jumlah'));
        }
    }

    /**
     * Handle the WadahKategorialTransaksi "deleted" event.
     * Saat transaksi dihapus, kurangi jumlahnya dari realisasi anggaran.
     */
    public function deleted(WadahKategorialTransaksi $transaksi): void
    {
        $anggaran = $transaksi->anggaran;
        
        if ($anggaran) {
            $anggaran->decrement('jumlah_realisasi', $transaksi->jumlah);
        }
    }
}