<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TransaksiJemaat;
use App\Models\Jemaat;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Support\AnggaranJemaat;
use App\Support\Periode;
use App\Support\Wilayah;

class KeuanganJemaatController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        $user = Auth::user();
        $bulan = max(1, min(12, (int) ($request->bulan ?: date('m'))));
        $tahun = max(2000, min(2100, (int) ($request->tahun ?: date('Y'))));
        $kategori = mb_substr((string) ($request->kategori_kas ?: 'Kas Induk Jemaat'), 0, 100);

        // Admin Jemaat / Pendeta selalu melihat jemaatnya sendiri; tingkat sinode/klasis
        // boleh memilih jemaat, tetapi hanya yang berada dalam wilayahnya.
        if (Wilayah::level() === 'jemaat') {
            $jemaatId = Wilayah::jemaatId();
        } else {
            $jemaatId = $request->filled('jemaat_id') ? (int) $request->jemaat_id : null;
            if ($jemaatId && ! Wilayah::bolehJemaat($jemaatId)) {
                abort(403, Wilayah::PESAN_TOLAK);
            }
        }

        $transaksiBulanIni = collect();
        $saldoAwal = 0;
        $saldoAkhir = 0;

        if ($jemaatId) {
            $saldoAwal = TransaksiJemaat::where('jemaat_id', $jemaatId)
                ->where('kategori_kas', $kategori)
                ->where(function($q) use ($bulan, $tahun) {
                    $q->whereYear('tanggal', '<', $tahun)
                      ->orWhere(function($q2) use ($bulan, $tahun) {
                          $q2->whereYear('tanggal', $tahun)->whereMonth('tanggal', '<', $bulan);
                      });
                })
                ->selectRaw('SUM(CASE WHEN jenis_transaksi = "Pemasukan" THEN nominal ELSE -nominal END) as total')
                ->value('total') ?? 0;

            $transaksiBulanIni = TransaksiJemaat::where('jemaat_id', $jemaatId)
                ->where('kategori_kas', $kategori)
                ->whereYear('tanggal', $tahun)
                ->whereMonth('tanggal', $bulan)
                ->orderBy('tanggal', 'asc')->orderBy('id', 'asc')
                ->get();

            $saldoBerjalan = $saldoAwal;
            foreach ($transaksiBulanIni as $trx) {
                $saldoBerjalan += ($trx->jenis_transaksi == 'Pemasukan') ? $trx->nominal : -$trx->nominal;
                $trx->saldo_berjalan = $saldoBerjalan;
            }
            $saldoAkhir = $saldoBerjalan;
        }

        $jemaatList = collect();
        if (in_array(Wilayah::level(), ['sinode', 'klasis'], true)) {
            $jemaatList = Wilayah::scopeKolom(Jemaat::query(), 'id', 'klasis_id')->orderBy('nama_jemaat')->get(['id', 'nama_jemaat']);
        }

        // TANGANI REQUEST CETAK
        if ($request->has('print') && $jemaatId) {
            $jemaatAktif = Jemaat::with('klasis')->find($jemaatId);
            $setting = Setting::utama(); // AMBIL DATA SETTING LOGO
            
            // FIX: Tambahkan $setting ke dalam compact agar tidak Undefined Variable di Blade
            return view('admin.keuangan_jemaat.print', compact('transaksiBulanIni', 'saldoAwal', 'saldoAkhir', 'bulan', 'tahun', 'kategori', 'jemaatAktif', 'setting'));
        }

        $bendahara = $user->hasRole('Admin Jemaat') && $jemaatId && (int) $jemaatId === Wilayah::jemaatId();
        $kodeBuku = $jemaatId ? Periode::bukuJemaat($jemaatId) : null;
        // Pilihan kode ayat/pasal dari APBJ yang berlaku, supaya realisasi tercatat pada pos yang benar.
        $pilihanKode = $jemaatId ? AnggaranJemaat::pilihanKode($jemaatId, $tahun) : collect();

        return view('admin.keuangan_jemaat.index', compact('transaksiBulanIni', 'saldoAwal', 'saldoAkhir', 'bulan', 'tahun', 'kategori', 'jemaatList', 'jemaatId', 'bendahara', 'kodeBuku', 'pilihanKode'));
    }

    public function store(Request $request)
    {
        $this->pastikanBendahara();
        $data = $this->validasi($request);

        $trx = TransaksiJemaat::create($data + [
            'jemaat_id' => Wilayah::jemaatId(),
            'created_by' => Auth::id(),
        ]);

        return back()->with('success', 'Transaksi keuangan berhasil dicatat.')->with('warning', AnggaranJemaat::peringatanBelanja($trx));
    }

    /** Koreksi transaksi kas jemaat (selama periodenya belum ditutup). */
    public function update(Request $request, $id)
    {
        $this->pastikanBendahara();
        $trx = $this->ambilMilik($id);
        $data = $this->validasi($request);

        $trx->update($data);

        return redirect()->route('admin.keuangan-jemaat.index', [
            'bulan' => $trx->tanggal->month, 'tahun' => $trx->tanggal->year, 'kategori_kas' => $trx->kategori_kas,
        ])->with('success', 'Transaksi diperbarui. Saldo berjalan disesuaikan.')->with('warning', AnggaranJemaat::peringatanBelanja($trx->fresh()));
    }

    public function destroy($id)
    {
        $this->pastikanBendahara();
        $this->ambilMilik($id)->delete();

        return back()->with('success', 'Catatan transaksi telah dihapus.');
    }

    private function validasi(Request $request): array
    {
        return $request->validate([
            'kategori_kas' => 'required|string|max:100',
            'tanggal' => 'required|date|before_or_equal:today',
            'uraian' => 'required|string|max:255',
            'kode_ayat' => 'nullable|string|max:50',
            'jenis_transaksi' => 'required|in:Pemasukan,Pengeluaran',
            'nominal' => 'required|numeric|min:1|max:999999999999',
        ]);
    }

    private function pastikanBendahara(): void
    {
        if (! Auth::user()->hasRole('Admin Jemaat') || ! Wilayah::jemaatId()) {
            abort(403, 'Kas jemaat hanya dapat dicatat oleh Admin Jemaat yang terhubung ke jemaatnya.');
        }
    }

    private function ambilMilik($id): TransaksiJemaat
    {
        $trx = TransaksiJemaat::findOrFail($id);
        if ((int) $trx->jemaat_id !== Wilayah::jemaatId()) {
            abort(403, 'Anda tidak berhak mengubah kas jemaat lain.');
        }

        return $trx;
    }
}
