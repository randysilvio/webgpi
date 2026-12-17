<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Jemaat;
use App\Models\JenisWadahKategorial;
use App\Models\Klasis;
use App\Models\Setting;
use App\Support\Wadah;
use App\Support\Wilayah;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

/**
 * Statistik demografi wadah kategorial.
 * Anggota wadah = anggota jemaat Aktif dalam rentang usia (dan jenis kelamin) wadah.
 * Angka resmi hanya kategori "Anggota"; jemaat tamu & keluarga pendeta ditampilkan terpisah.
 */
class WadahStatistikController extends Controller
{
    private function getStatistikData(Request $request): array
    {
        [$klasisId, $jemaatId] = Wadah::wilayahDariRequest($request);

        return JenisWadahKategorial::tampil()->get()->map(function ($wadah) use ($klasisId, $jemaatId) {
            $s = Wadah::statistik($wadah, $klasisId, $jemaatId);

            return $s + [
                'id' => $wadah->id,
                'nama' => $wadah->nama_wadah,
                'nama_lengkap' => $wadah->nama_lengkap,
                'range' => $wadah->syarat,
                'warna' => Wadah::warna($wadah),
                'persen_laki' => $s['total'] > 0 ? round($s['laki'] / $s['total'] * 100) : 0,
                'persen_perempuan' => $s['total'] > 0 ? round($s['perempuan'] / $s['total'] * 100) : 0,
            ];
        })->all();
    }

    public function index(Request $request)
    {
        $statistik = $this->getStatistikData($request);

        $chartLabels = collect($statistik)->pluck('nama');
        $chartData = collect($statistik)->pluck('total');
        $chartColors = collect($statistik)->pluck('warna');

        $klasisList = collect();
        $jemaatList = collect();
        if (Wilayah::isSinode()) {
            $klasisList = Klasis::orderBy('nama_klasis')->get();
            if ($request->klasis_id) {
                $jemaatList = Jemaat::where('klasis_id', $request->klasis_id)->orderBy('nama_jemaat')->get();
            }
        } elseif (Wilayah::level() === 'klasis') {
            $jemaatList = Jemaat::where('klasis_id', Wilayah::klasisId())->orderBy('nama_jemaat')->get();
        }

        return view('admin.wadah.statistik.index', compact(
            'statistik', 'klasisList', 'jemaatList', 'chartLabels', 'chartData', 'chartColors'
        ));
    }

    public function print(Request $request)
    {
        $statistik = $this->getStatistikData($request);
        $setting = Setting::first();
        [$klasisId, $jemaatId] = Wadah::wilayahDariRequest($request);
        $filterInfo = Wadah::namaWilayah($klasisId, $jemaatId);

        $pdf = Pdf::loadView('admin.wadah.statistik.print', compact('statistik', 'setting', 'filterInfo'))
            ->setPaper(\App\Support\Kertas::F4, 'portrait');

        return $pdf->stream('Laporan_Statistik_Wadah_'.date('Ymd').'.pdf');
    }
}
