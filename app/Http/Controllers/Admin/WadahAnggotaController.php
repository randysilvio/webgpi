<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Jemaat;
use App\Models\JenisWadahKategorial;
use App\Models\Klasis;
use App\Support\Wadah;
use App\Support\Wilayah;
use Illuminate\Http\Request;

/**
 * Daftar anggota per wadah, diturunkan dari data anggota jemaat (tidak diinput ulang).
 * Jemaat tamu & keluarga pendeta ikut tampil sebagai yang dilayani, dengan penanda.
 */
class WadahAnggotaController extends Controller
{
    public function index(Request $request)
    {
        [$wadah, $query, $klasisId, $jemaatId] = $this->query($request);
        $daftarWadah = Wadah::daftarJenis();

        $anggota = $query
            ? $query->with('jemaat:id,nama_jemaat')->orderBy('nama_lengkap')->paginate(25)->withQueryString()
            : null;
        $statistik = $wadah ? Wadah::statistik($wadah, $klasisId, $jemaatId) : null;

        $klasisList = Wilayah::isSinode() ? Klasis::orderBy('nama_klasis')->get(['id', 'nama_klasis']) : collect();
        $jemaatList = match (true) {
            Wilayah::isSinode() && (bool) $request->klasis_id => Jemaat::where('klasis_id', $request->klasis_id)->orderBy('nama_jemaat')->get(['id', 'nama_jemaat']),
            Wilayah::level() === 'klasis' => Jemaat::where('klasis_id', Wilayah::klasisId())->orderBy('nama_jemaat')->get(['id', 'nama_jemaat']),
            default => collect(),
        };

        return view('admin.wadah.anggota.index', compact('wadah', 'daftarWadah', 'anggota', 'statistik', 'klasisList', 'jemaatList'));
    }

    public function csv(Request $request)
    {
        [$wadah, $query] = $this->query($request);
        abort_unless($wadah, 404);

        $nama = 'anggota-'.strtolower($wadah->nama_wadah).'-'.now()->format('Ymd').'.csv';

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, \App\Support\Csv::baris(['Nama', 'Jemaat', 'Jenis kelamin', 'Tanggal lahir', 'Usia', 'Sidi', 'Kategori', 'Dihitung', 'No. HP']), ';');
            $query->with('jemaat:id,nama_jemaat')->orderBy('nama_lengkap')->chunk(500, function ($baris) use ($out) {
                foreach ($baris as $a) {
                    fputcsv($out, \App\Support\Csv::baris([
                        $a->nama_lengkap,
                        $a->jemaat->nama_jemaat ?? '',
                        $a->jenis_kelamin,
                        $a->tanggal_lahir,
                        $a->tanggal_lahir ? \Carbon\Carbon::parse($a->tanggal_lahir)->age : '',
                        $a->tanggal_sidi ? 'Ya' : 'Belum',
                        $a->kategori_keanggotaan,
                        $a->dihitung ? 'Ya' : 'Tidak',
                        $a->telepon ?? '',
                    ]), ';');
                }
            });
            fclose($out);
        }, $nama, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** @return array{0: ?JenisWadahKategorial, 1: ?\Illuminate\Database\Eloquent\Builder, 2: ?int, 3: ?int} */
    private function query(Request $request): array
    {
        $daftar = Wadah::daftarJenis();
        $wadah = $daftar->firstWhere('id', (int) $request->jenis_wadah_id) ?? $daftar->first();
        [$klasisId, $jemaatId] = Wadah::wilayahDariRequest($request);
        if (! $wadah) {
            return [null, null, $klasisId, $jemaatId];
        }

        $q = Wadah::anggota($wadah, $klasisId, $jemaatId);
        if ($request->kategori === 'dihitung') {
            $q->where('kategori_keanggotaan', \App\Models\AnggotaJemaat::KATEGORI_DIHITUNG);
        } elseif ($request->kategori === 'lain') {
            $q->where('kategori_keanggotaan', '<>', \App\Models\AnggotaJemaat::KATEGORI_DIHITUNG);
        }
        if ($request->filled('q')) {
            $q->where('nama_lengkap', 'like', '%'.$request->q.'%');
        }

        return [$wadah, $q, $klasisId, $jemaatId];
    }
}
