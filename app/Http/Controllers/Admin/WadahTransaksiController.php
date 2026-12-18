<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\WadahKategorialTransaksi;
use App\Models\WadahKategorialAnggaran;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use App\Support\Wilayah;

class WadahTransaksiController extends Controller
{
    /**
     * Simpan Transaksi Baru dan Update Saldo.
     */
    public function store(Request $request)
    {
        $request->validate([
            'anggaran_id' => 'required|exists:wadah_kategorial_anggaran,id',
            'tanggal_transaksi' => 'required|date|before_or_equal:today',
            'jumlah' => 'required|numeric|min:1',
            'uraian' => 'required|string|max:255',
            'bukti_transaksi' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:2048', // Max 2MB
        ]);

        // Validasi Logika: Jenis Transaksi harus sesuai dengan Jenis Anggaran
        $anggaran = WadahKategorialAnggaran::findOrFail($request->anggaran_id);
        \App\Support\Wadah::pastikanUbah($anggaran);
        // Cek periode sebelum mengunggah berkas (model juga menjaga).
        \App\Support\Periode::pastikanTerbuka(\App\Support\Wadah::bukuAnggaran($anggaran), $request->tanggal_transaksi, 'tanggal_transaksi');
        // Penerimaan = Masuk, Pengeluaran = Keluar
        $jenisTransaksi = ($anggaran->jenis_anggaran == 'penerimaan') ? 'masuk' : 'keluar';

        // Upload Bukti (Jika ada)
        $buktiPath = null;
        if ($request->hasFile('bukti_transaksi')) {
            $buktiPath = $request->file('bukti_transaksi')->store('bukti_transaksi/wadah', 'public');
        }

        // Buat Catatan Transaksi
        WadahKategorialTransaksi::create([
            'anggaran_id' => $request->anggaran_id,
            'tanggal_transaksi' => $request->tanggal_transaksi,
            'jenis_transaksi' => $jenisTransaksi,
            'jumlah' => $request->jumlah,
            'uraian' => $request->uraian,
            'bukti_transaksi' => $buktiPath,
            'dicatat_oleh_user_id' => Auth::id(),
        ]);
        // Realisasi pos anggaran diperbarui oleh WadahTransaksiObserver (jangan ditambah di sini lagi).

        return back()->with('success', 'Transaksi berhasil dicatat dan realisasi pos anggaran telah diperbarui.');
    }

    /** Koreksi transaksi (tanggal, uraian, nominal, bukti). Pos anggaran tidak berpindah. */
    public function update(Request $request, WadahKategorialTransaksi $transaksi)
    {
        $anggaran = $transaksi->anggaran;
        abort_unless($anggaran, 404);
        \App\Support\Wadah::pastikanUbah($anggaran);

        $data = $request->validate([
            'tanggal_transaksi' => 'required|date|before_or_equal:today',
            'jumlah' => 'required|numeric|min:1',
            'uraian' => 'required|string|max:255',
            'bukti_transaksi' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:2048',
        ]);

        $lama = $transaksi->bukti_transaksi;
        if ($request->hasFile('bukti_transaksi')) {
            $data['bukti_transaksi'] = $request->file('bukti_transaksi')->store('bukti_transaksi/wadah', 'public');
        }

        // Penjagaan tutup buku ada di model; selisih realisasi diurus WadahTransaksiObserver::updated.
        $transaksi->update($data);

        if (isset($data['bukti_transaksi']) && $lama && Storage::disk('public')->exists($lama)) {
            Storage::disk('public')->delete($lama);
        }

        return back()->with('success', 'Transaksi dikoreksi dan realisasi pos anggaran disesuaikan.');
    }

    /**
     * Hapus Transaksi dan Kembalikan Saldo.
     */
    public function destroy(WadahKategorialTransaksi $transaksi)
    {
        $anggaran = $transaksi->anggaran;
        abort_unless($anggaran, 404);
        \App\Support\Wadah::pastikanUbah($anggaran);

        // Realisasi dikurangi otomatis oleh WadahTransaksiObserver::deleted; periode tertutup ditolak di model.
        $bukti = $transaksi->bukti_transaksi;
        $transaksi->delete();

        if ($bukti && Storage::disk('public')->exists($bukti)) {
            Storage::disk('public')->delete($bukti);
        }

        return back()->with('success', 'Transaksi berhasil dihapus dan saldo realisasi anggaran telah disesuaikan kembali.');
    }
}