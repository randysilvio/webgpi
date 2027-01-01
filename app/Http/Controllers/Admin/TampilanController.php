<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Jemaat;
use App\Models\Klasis;
use App\Models\PopupAd;
use App\Models\Setting;
use App\Support\FotoBeranda;
use App\Support\Kop;
use App\Support\Tema;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * Panel Tampilan: kop surat resmi, tema musiman situs, popup pengumuman bergilir, dan foto halaman depan.
 */
class TampilanController extends Controller
{
    public function index(Request $request)
    {
        $tab = in_array($request->query('tab'), ['kop', 'tema', 'popup', 'foto'], true) ? $request->query('tab') : 'kop';
        $klasis = Klasis::orderBy('kode_klasis')->first();
        $jemaat = Jemaat::with('klasis')->orderBy('id')->first();

        return view('admin.tampilan.index', [
            'tab' => $tab,
            'siap' => Tema::tersedia(),
            'kopIsian' => Kop::isian(),
            'kopBawaan' => Kop::bawaan(),
            'contohKop' => [
                'sinode' => Kop::data('sinode'),
                'klasis' => $klasis ? Kop::data('klasis', $klasis) : null,
                'jemaat' => $jemaat ? Kop::data('jemaat', null, $jemaat) : null,
            ],
            'setting' => Setting::utama(),
            'tema' => Tema::pengaturan(),
            'temaAktif' => Tema::aktif(),
            'kalender' => Tema::kalender(now()->month === 12 ? now()->year + 1 : now()->year),
            'popups' => PopupAd::orderByDesc('mulai_tanggal')->orderByDesc('id')->get(),
            'popupTayang' => Tema::popup('publik')->pluck('id')->merge(Tema::popup('admin')->pluck('id'))->unique()->all(),
        ]);
    }

    public function simpanKop(Request $request)
    {
        if (! $this->siap()) {
            return back()->with('error', 'Jalankan "php artisan migrate" terlebih dahulu.');
        }

        if ($request->input('aksi') === 'bawaan') {
            $this->setting()->update(['kop' => null]);
            Kop::lupakan();

            return redirect()->route('admin.tampilan', ['tab' => 'kop'])->with('success', 'Kop surat dikembalikan ke bentuk resmi bawaan.');
        }

        $data = $request->validate([
            'gereja' => 'required|string|max:120',
            'keanggotaan' => 'nullable|string|max:150',
            'badan_sinode' => 'required|string|max:120',
            'alamat' => 'required|string|max:200',
            'email' => 'nullable|email|max:120',
            'tambahan' => 'nullable|string|max:150',
        ]);
        $this->setting()->update(['kop' => array_map(fn ($v) => trim((string) $v), $data)]);
        Kop::lupakan();

        return redirect()->route('admin.tampilan', ['tab' => 'kop'])->with('success', 'Kop surat disimpan. Semua surat dan laporan memakai kop ini.');
    }

    public function simpanTema(Request $request)
    {
        if (! $this->siap()) {
            return back()->with('error', 'Jalankan "php artisan migrate" terlebih dahulu.');
        }

        $data = $request->validate([
            'mode' => 'required|in:otomatis,manual,mati',
            'tema' => ['required_if:mode,manual', 'nullable', Rule::in(array_keys(Tema::DAFTAR))],
            'mulai' => 'nullable|date',
            'selesai' => 'nullable|date|after_or_equal:mulai',
            'efek' => 'nullable|boolean',
            'pita' => 'nullable|boolean',
            'ucapan' => 'nullable|array',
            'ucapan.*' => 'nullable|string|max:150',
            'khusus_nama' => 'nullable|string|max:80',
            'khusus_warna' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'khusus_efek' => ['nullable', Rule::in(array_merge([''], array_keys(Tema::EFEK)))],
            'warna' => 'nullable|array',
            'warna.*.utama' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'warna.*.pita' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'logo' => 'nullable|array',
            'logo.*' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:'.Tema::LOGO_MAKS_KB,
            'hapus_logo' => 'nullable|array',
        ], [
            'logo.*.image' => 'Logo tematik harus berupa gambar (PNG, JPG, atau WebP).',
            'logo.*.mimes' => 'Logo tematik harus berupa gambar PNG, JPG, atau WebP.',
            'logo.*.max' => 'Ukuran logo tematik paling besar '.Tema::LOGO_MAKS_KB.' KB.',
        ]);

        $lama = Tema::pengaturan();

        // Warna custom: hanya disimpan bila berbeda dari warna bawaan tema.
        $warna = [];
        foreach (Tema::DAFTAR as $kunci => $t) {
            foreach (['utama', 'pita'] as $bagian) {
                $nilai = strtolower((string) ($data['warna'][$kunci][$bagian] ?? ''));
                if ($nilai !== '' && $nilai !== strtolower($t[$bagian]) && $request->boolean("pakai_warna.$kunci")) {
                    $warna[$kunci][$bagian] = $nilai;
                }
            }
        }

        // Logo tematik per tema (mis. logo HUT) di samping logo situs.
        $logo = array_intersect_key(is_array($lama['logo'] ?? null) ? $lama['logo'] : [], Tema::DAFTAR);
        foreach (Tema::DAFTAR as $kunci => $t) {
            $berkas = $request->file("logo.$kunci");
            if ($berkas || $request->boolean("hapus_logo.$kunci")) {
                if (! empty($logo[$kunci])) {
                    \Illuminate\Support\Facades\Storage::disk('public')->delete($logo[$kunci]);
                }
                unset($logo[$kunci]);
            }
            if ($berkas) {
                $logo[$kunci] = $berkas->store('tema', 'public');
            }
        }
        $this->simpanTampilan([
            'mode' => $data['mode'],
            'tema' => $data['tema'] ?? $lama['tema'],
            'mulai' => $data['mulai'] ?? null,
            'selesai' => $data['selesai'] ?? null,
            'efek' => $request->has('efek') ? $request->boolean('efek') : (bool) $lama['efek'],
            'pita' => $request->has('pita') ? $request->boolean('pita') : (bool) $lama['pita'],
            'ucapan' => array_filter(array_map(fn ($v) => trim((string) $v), array_intersect_key($data['ucapan'] ?? [], Tema::DAFTAR))),
            'khusus' => [
                'nama' => trim((string) ($data['khusus_nama'] ?? '')) ?: 'Tema khusus',
                'warna' => $data['khusus_warna'] ?? '#c8102e',
                'efek' => $data['khusus_efek'] ?? '',
            ],
            'warna' => $warna,
            'logo' => $logo,
        ]);

        return redirect()->route('admin.tampilan', ['tab' => 'tema'])->with('success', 'Tema situs disimpan.');
    }

    public function simpanPopup(Request $request)
    {
        if (! $this->siap()) {
            return back()->with('error', 'Jalankan "php artisan migrate" terlebih dahulu.');
        }
        $data = $request->validate([
            'popup_jumlah' => 'required|in:semua,3',
            'popup_jeda' => 'required|integer|min:3|max:30',
        ]);
        $this->simpanTampilan(['popup_jumlah' => $data['popup_jumlah'], 'popup_jeda' => (int) $data['popup_jeda']]);

        return redirect()->route('admin.tampilan', ['tab' => 'popup'])->with('success', 'Pengaturan popup disimpan.');
    }

    public function simpanFoto(Request $request)
    {
        if (! $this->siap()) {
            return back()->with('error', 'Jalankan "php artisan migrate" terlebih dahulu.');
        }
        $request->validate([
            'foto' => 'nullable|array',
            'foto.*' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:'.FotoBeranda::MAKS_KB.'|dimensions:min_width=800',
            'bawaan' => 'nullable|array',
        ], [
            'foto.*.image' => 'Foto harus berupa gambar PNG, JPG, atau WebP.',
            'foto.*.mimes' => 'Foto harus berupa gambar PNG, JPG, atau WebP.',
            'foto.*.max' => 'Ukuran foto paling besar 2 MB.',
            'foto.*.dimensions' => 'Lebar foto paling sedikit 800 piksel agar tidak pecah.',
        ]);

        $tersimpan = $this->setting()->tampilan['beranda'] ?? [];
        $foto = array_intersect_key(is_array($tersimpan) ? $tersimpan : [], FotoBeranda::DAFTAR);
        $buang = [];
        foreach (array_keys(FotoBeranda::DAFTAR) as $kunci) {
            $berkas = $request->file("foto.$kunci");
            if (! $berkas && ! $request->boolean("bawaan.$kunci")) {
                continue;
            }
            if (! empty($foto[$kunci])) {
                $buang[] = $foto[$kunci];
            }
            unset($foto[$kunci]);
            if ($berkas) {
                $foto[$kunci] = $berkas->store('beranda', 'public');
            }
        }
        $this->simpanTampilan(['beranda' => $foto]);
        Storage::disk('public')->delete($buang);

        return redirect()->route('admin.tampilan', ['tab' => 'foto'])->with('success', 'Foto halaman depan disimpan.');
    }

    /** Gabungkan dengan pengaturan tampilan yang sudah ada (tema & popup disimpan di kolom yang sama). */
    private function simpanTampilan(array $baru): void
    {
        $setting = $this->setting();
        $lama = is_array($setting->tampilan) ? $setting->tampilan : [];
        $setting->update(['tampilan' => array_replace($lama, $baru)]);
        Tema::lupakan();
    }

    private function siap(): bool
    {
        return Schema::hasColumn('settings', 'kop') && Schema::hasColumn('settings', 'tampilan');
    }

    private function setting(): Setting
    {
        return Setting::utama();
    }
}
