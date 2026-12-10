<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AnggaranInduk;
use App\Models\MataAnggaran;
use App\Models\TransaksiInduk;
use App\Support\BukuKas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Rencana Anggaran Pendapatan & Belanja (APB) kantor Sinode / Klasis.
 * Satu layar untuk mengisi sekaligus mengubah target per mata anggaran per tahun.
 */
class AnggaranIndukController extends Controller
{
    public function index(Request $request)
    {
        $buku = BukuKas::dariRequest($request);
        $tahun = (int) $request->get('tahun', now()->year);

        $query = AnggaranInduk::with(['mataAnggaran', 'klasis', 'jemaat'])->where('tahun_anggaran', $tahun);
        BukuKas::scope($query, $buku);
        $anggarans = $query->get()->sortBy(fn ($a) => optional($a->mataAnggaran)->kode)->values();

        $totalPendapatan = $anggarans->where('mataAnggaran.jenis', 'Pendapatan')->sum('jumlah_target');
        $totalBelanja = $anggarans->where('mataAnggaran.jenis', 'Belanja')->sum('jumlah_target');
        $bisaMengubah = BukuKas::milikSendiri($buku);

        return view('admin.perbendaharaan.anggaran.index', compact('anggarans', 'tahun', 'totalPendapatan', 'totalBelanja', 'buku', 'bisaMengubah'));
    }

    public function create(Request $request)
    {
        $tahun = (int) $request->get('tahun', now()->year);
        $buku = BukuKas::milikPengguna();
        $mataAnggarans = MataAnggaran::where('is_active', true)->orderBy('kode')->get();

        // Target yang sudah tersimpan diisikan kembali agar formulir ini juga berfungsi sebagai "ubah".
        $targets = BukuKas::scope(AnggaranInduk::query(), $buku)
            ->where('tahun_anggaran', $tahun)
            ->pluck('jumlah_target', 'mata_anggaran_id');

        return view('admin.perbendaharaan.anggaran.create', compact('mataAnggarans', 'tahun', 'targets', 'buku'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'tahun_anggaran'              => 'required|integer|min:2000|max:'.(now()->year + 2),
            'anggaran'                    => 'required|array',
            'anggaran.*.mata_anggaran_id' => 'required|exists:mata_anggaran,id',
            'anggaran.*.jumlah_target'    => 'nullable|numeric|min:0',
        ]);

        $buku = BukuKas::milikPengguna();
        $tahun = (int) $request->tahun_anggaran;
        $tersimpan = 0;

        DB::transaction(function () use ($request, $buku, $tahun, &$tersimpan) {
            foreach ($request->anggaran as $item) {
                $kunci = [
                    'tahun_anggaran'   => $tahun,
                    'mata_anggaran_id' => $item['mata_anggaran_id'],
                    'klasis_id'        => $buku['klasis_id'],
                    'jemaat_id'        => null,
                ];
                $target = (float) ($item['jumlah_target'] ?? 0);

                if ($target <= 0) {
                    // Kosong / 0 = pos tidak dianggarkan. Hapus bila belum ada realisasi.
                    AnggaranInduk::where($kunci)->where('jumlah_realisasi', 0)->delete();
                    continue;
                }

                $anggaran = AnggaranInduk::firstOrNew($kunci);
                $anggaran->jumlah_target = $target;
                $anggaran->status_anggaran = $anggaran->status_anggaran ?: 'Draft';
                if (! $anggaran->exists) {
                    // Transaksi yang sudah tercatat sebelum pos dianggarkan tetap dihitung sebagai realisasi.
                    $anggaran->jumlah_realisasi = TransaksiInduk::where('mata_anggaran_id', $item['mata_anggaran_id'])
                        ->whereYear('tanggal_transaksi', $tahun)
                        ->where('klasis_id', $buku['klasis_id'])
                        ->whereNull('jemaat_id')
                        ->sum('nominal');
                }
                $anggaran->save();
                $tersimpan++;
            }
        });

        return redirect()->route('admin.perbendaharaan.anggaran.index', ['tahun' => $tahun])
            ->with('success', "Rencana anggaran {$tahun} disimpan ({$tersimpan} pos).");
    }

    public function destroy(AnggaranInduk $anggaran)
    {
        abort_unless(BukuKas::milikSendiri(['klasis_id' => $anggaran->klasis_id, 'jemaat_id' => $anggaran->jemaat_id]), 403);

        if ($anggaran->jumlah_realisasi > 0) {
            return back()->with('error', 'Pos ini sudah memiliki realisasi. Batalkan transaksinya terlebih dahulu.');
        }
        $anggaran->delete();

        return back()->with('success', 'Pos anggaran dihapus.');
    }
}
