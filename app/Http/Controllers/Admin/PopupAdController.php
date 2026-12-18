<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PopupAd;
use App\Support\Gambar;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/** Popup pengumuman (dikelola di Panel Tampilan → tab Popup). */
class PopupAdController extends Controller
{
    public function index()
    {
        return redirect()->route('admin.tampilan', ['tab' => 'popup']);
    }

    public function store(Request $request)
    {
        $data = $this->validasi($request, true);
        $data['gambar_path'] = $this->simpanGambar($request);
        $data['is_active'] = true;
        PopupAd::create($data);

        return $this->kembali('Popup ditambahkan dan akan tayang sesuai jadwal.');
    }

    public function update(Request $request, PopupAd $popup)
    {
        $data = $this->validasi($request, false);
        if ($request->hasFile('gambar')) {
            if ($popup->gambar_path) {
                Storage::disk('public')->delete($popup->gambar_path);
            }
            $data['gambar_path'] = $this->simpanGambar($request);
        }
        $popup->update($data);

        return $this->kembali('Popup diperbarui.');
    }

    /** Satu klik: latar putih di sekeliling gambar popup yang sudah ada dijadikan bening (mis. logo bulat). */
    public function bening(PopupAd $popup)
    {
        $baru = $popup->gambar_path ? Gambar::hapusLatarPutih($popup->gambar_path) : null;
        if (! $baru) {
            return redirect()->route('admin.tampilan', ['tab' => 'popup'])->with('error', 'Latar gambar tidak dapat dijadikan bening. Pastikan sekeliling gambar berwarna putih polos.');
        }
        $popup->update(['gambar_path' => $baru]);

        return $this->kembali('Latar putih dijadikan bening; popup kini tampil mengikuti bentuk gambarnya.');
    }

    /** Simpan unggahan; bila diminta, latar putih di sekelilingnya langsung dijadikan bening. */
    private function simpanGambar(Request $request): string
    {
        $path = $request->file('gambar')->store('popup_ads', 'public');
        if ($request->boolean('hapus_latar') && ! Gambar::transparan($path)) {
            $path = Gambar::hapusLatarPutih($path) ?? $path;
        }

        return $path;
    }

    public function destroy(PopupAd $popup)
    {
        if ($popup->gambar_path) {
            Storage::disk('public')->delete($popup->gambar_path);
        }
        $popup->delete();

        return $this->kembali('Popup dihapus.');
    }

    public function toggle(PopupAd $popup)
    {
        $popup->update(['is_active' => ! $popup->is_active]);

        return $this->kembali($popup->is_active ? 'Popup diaktifkan.' : 'Popup dimatikan.');
    }

    private function validasi(Request $request, bool $baru): array
    {
        $data = $request->validate([
            'judul' => 'required|string|max:150',
            'gambar' => ($baru ? 'required' : 'nullable').'|image|mimes:jpeg,png,jpg,webp|max:5120',
            'mulai_tanggal' => 'required|date',
            'selesai_tanggal' => 'required|date|after_or_equal:mulai_tanggal',
            'tautan' => 'nullable|url|max:500',
            'tampil_di' => 'nullable|in:semua,publik,admin',
        ]);
        unset($data['gambar']);

        // Kolom baru hanya diisi bila migrasi sudah dijalankan.
        foreach (['tautan', 'tampil_di'] as $kolom) {
            if (! Schema::hasColumn('popup_ads', $kolom)) {
                unset($data[$kolom]);
            }
        }
        if (array_key_exists('tampil_di', $data)) {
            $data['tampil_di'] = $data['tampil_di'] ?: 'semua';
        }

        return $data;
    }

    private function kembali(string $pesan)
    {
        return redirect()->route('admin.tampilan', ['tab' => 'popup'])->with('success', $pesan);
    }
}
