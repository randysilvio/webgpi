<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MataAnggaran;
use App\Models\TransaksiInduk;
use App\Support\BukuKas;
use App\Support\Periode;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

/**
 * Buku Kas Umum (BKU) kantor Sinode / Klasis.
 * Setiap kantor punya buku sendiri; pencatatan selalu masuk ke buku kantor pencatat.
 * Pengguna tingkat sinode dapat MEMBACA buku klasis mana pun (pengawasan).
 */
class TransaksiIndukController extends Controller
{
    public function index(Request $request)
    {
        $buku = BukuKas::dariRequest($request);
        $tahun = (int) $request->get('tahun', now()->year);

        $query = TransaksiInduk::with(['mataAnggaran', 'creator']);
        BukuKas::scope($query, $buku);
        $query->whereYear('tanggal_transaksi', $tahun);

        if ($request->filled('bulan')) {
            $query->whereMonth('tanggal_transaksi', $request->bulan);
        }
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('keterangan', 'like', "%{$search}%")
                  ->orWhere('nomor_bukti', 'like', "%{$search}%");
            });
        }

        $transaksis = $query->orderBy('tanggal_transaksi', 'desc')->orderBy('id', 'desc')->paginate(20)->withQueryString();
        $bisaMencatat = BukuKas::milikSendiri($buku);
        $ringkasan = $this->ringkasan($buku, $tahun, $request->filled('bulan') ? (int) $request->bulan : null);

        $kodeBuku = Periode::bukuInduk($buku['klasis_id']);
        $terkunciSampai = Periode::sampai($kodeBuku);

        return view('admin.perbendaharaan.transaksi.index', compact('transaksis', 'buku', 'tahun', 'bisaMencatat', 'ringkasan', 'kodeBuku', 'terkunciSampai'));
    }

    public function create()
    {
        $mataAnggarans = MataAnggaran::where('is_active', true)->orderBy('kode')->get();
        $buku = BukuKas::milikPengguna();

        return view('admin.perbendaharaan.transaksi.create', compact('mataAnggarans', 'buku'));
    }

    public function store(Request $request)
    {
        $data = $this->validasi($request);

        unset($data['file_bukti']);
        $data = array_merge($data, BukuKas::milikPengguna(), ['created_by' => Auth::id()]);

        if ($request->hasFile('file_bukti')) {
            $data['file_bukti_path'] = $request->file('file_bukti')->store('bukti_transaksi', 'public');
        }

        TransaksiInduk::create($data);

        $lanjut = $request->has('simpan_lagi');

        return redirect()->route($lanjut ? 'admin.perbendaharaan.transaksi.create' : 'admin.perbendaharaan.transaksi.index')
            ->with('success', 'Transaksi tercatat. Realisasi anggaran diperbarui otomatis.');
    }

    public function edit(TransaksiInduk $transaksi)
    {
        $this->pastikanMilik($transaksi);
        $mataAnggarans = MataAnggaran::where('is_active', true)->orWhere('id', $transaksi->mata_anggaran_id)->orderBy('kode')->get();
        $trx = $transaksi->load('creator');

        return view('admin.perbendaharaan.transaksi.edit', compact('trx', 'mataAnggarans'));
    }

    public function update(Request $request, TransaksiInduk $transaksi)
    {
        $this->pastikanMilik($transaksi);
        $data = $this->validasi($request);
        unset($data['file_bukti']);

        if ($request->hasFile('file_bukti')) {
            if ($transaksi->file_bukti_path) {
                Storage::disk('public')->delete($transaksi->file_bukti_path);
            }
            $data['file_bukti_path'] = $request->file('file_bukti')->store('bukti_transaksi', 'public');
        }

        $transaksi->update($data);

        return redirect()->route('admin.perbendaharaan.transaksi.index', ['tahun' => $transaksi->tanggal_transaksi->year])
            ->with('success', 'Transaksi diperbarui. Realisasi anggaran disesuaikan.');
    }

    public function destroy(TransaksiInduk $transaksi)
    {
        $this->pastikanMilik($transaksi);

        if ($transaksi->file_bukti_path) {
            Storage::disk('public')->delete($transaksi->file_bukti_path);
        }
        $transaksi->delete();

        return redirect()->route('admin.perbendaharaan.transaksi.index')->with('success', 'Transaksi dibatalkan dan realisasi anggaran disesuaikan.');
    }

    private function validasi(Request $request): array
    {
        return $request->validate([
            'mata_anggaran_id'  => 'required|exists:mata_anggaran,id',
            'tanggal_transaksi' => 'required|date|before_or_equal:today',
            'nominal'           => 'required|numeric|min:1|max:999999999999',
            'nomor_bukti'       => 'nullable|string|max:100',
            'keterangan'        => 'required|string|max:1000',
            // Bukti boleh foto atau PDF.
            'file_bukti'        => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120',
        ]);
    }

    private function pastikanMilik(TransaksiInduk $transaksi): void
    {
        abort_unless(
            BukuKas::milikSendiri(['klasis_id' => $transaksi->klasis_id, 'jemaat_id' => $transaksi->jemaat_id]),
            403,
            'Transaksi hanya dapat diubah atau dibatalkan oleh kantor pencatatnya.'
        );
    }

    /**
     * Ringkasan kas untuk periode yang dibuka: saldo awal, penerimaan, pengeluaran, saldo akhir.
     * Saldo dihitung dari seluruh transaksi buku ini (penerimaan dikurangi pengeluaran).
     */
    private function ringkasan(array $buku, int $tahun, ?int $bulan): array
    {
        $mulai = $bulan ? Carbon::create($tahun, $bulan, 1) : Carbon::create($tahun, 1, 1);
        $akhir = $bulan ? $mulai->copy()->endOfMonth() : $mulai->copy()->endOfYear();

        $jumlah = function ($jenis, $dari = null, $sampai = null) use ($buku) {
            $q = BukuKas::scope(TransaksiInduk::query(), $buku)
                ->whereHas('mataAnggaran', fn ($m) => $m->withTrashed()->where('jenis', $jenis));
            if ($dari) {
                $q->whereDate('tanggal_transaksi', '>=', $dari);
            }
            if ($sampai) {
                $q->whereDate('tanggal_transaksi', '<=', $sampai);
            }

            return (float) $q->sum('nominal');
        };

        $sebelum = $mulai->copy()->subDay()->toDateString();
        $saldoAwal = $jumlah('Pendapatan', null, $sebelum) - $jumlah('Belanja', null, $sebelum);
        $masuk = $jumlah('Pendapatan', $mulai->toDateString(), $akhir->toDateString());
        $keluar = $jumlah('Belanja', $mulai->toDateString(), $akhir->toDateString());

        return [
            'label'       => $bulan ? $mulai->translatedFormat('F Y') : 'tahun '.$tahun,
            'saldo_awal'  => $saldoAwal,
            'masuk'       => $masuk,
            'keluar'      => $keluar,
            'saldo_akhir' => $saldoAwal + $masuk - $keluar,
        ];
    }
}
