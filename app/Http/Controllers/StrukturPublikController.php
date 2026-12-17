<?php

namespace App\Http\Controllers;

use App\Models\Klasis;
use App\Models\Setting;
use App\Models\StrukturOrganisasi;
use App\Support\Kop;

/** Halaman publik: struktur Majelis Pekerja Sinode dan pimpinan klasis (data dari Struktur Organisasi). */
class StrukturPublikController extends Controller
{
    public function __invoke()
    {
        $setting = Setting::first();

        $mps = collect();
        $badanLain = collect();
        if (StrukturOrganisasi::tersedia()) {
            $semua = StrukturOrganisasi::with(['pegawai', 'anggota'])
                ->lingkup('sinode')->where('aktif', true)
                ->orderBy('urutan')->orderBy('id')->get()
                ->filter(fn ($s) => $s->nama);
            $mps = $semua->where('badan', 'MPS')->values();
            $badanLain = $semua->where('badan', '!=', 'MPS')->groupBy('badan');
        }

        $klasis = Klasis::orderBy('nama_klasis')->get(['id', 'nama_klasis', 'pusat_klasis', 'ketua_mpk_pendeta_id'])
            ->map(function ($k) {
                $k->ketua = Kop::pejabat('klasis', 'Ketua', $k->id);
                $k->sekretaris = Kop::pejabat('klasis', 'Sekretaris', $k->id);

                return $k;
            });

        $periode = $mps->first()?->periode;
        $namaBadan = StrukturOrganisasi::BADAN['sinode'];

        return view('struktur-publik', compact('setting', 'mps', 'badanLain', 'klasis', 'periode', 'namaBadan'));
    }
}
