<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MataAnggaran;
use App\Models\TransaksiInduk;
use App\Support\BukuKas;
use App\Support\Perbendaharaan;
use App\Support\Periode;
use App\Support\Wilayah;
use App\Models\Jemaat;
use App\Models\Klasis;
use Illuminate\Validation\ValidationException;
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
        $tahun = max(2000, min(2100, (int) $request->get('tahun', now()->year)));
        $bulan = $request->filled('bulan') ? max(1, min(12, (int) $request->bulan)) : null;

        $query = TransaksiInduk::with(['mataAnggaran', 'creator']);
        BukuKas::scope($query, $buku);
        $query->whereYear('tanggal_transaksi', $tahun);

        if ($bulan) {
            $query->whereMonth('tanggal_transaksi', $bulan);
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
        $ringkasan = $this->ringkasan($buku, $tahun, $bulan);

        $kodeBuku = Periode::bukuInduk($buku['klasis_id']);
        $terkunciSampai = Periode::sampai($kodeBuku);

        return view('admin.perbendaharaan.transaksi.index', compact('transaksis', 'buku', 'tahun', 'bisaMencatat', 'ringkasan', 'kodeBuku', 'terkunciSampai'));
    }

    public function create()
    {
        $buku = BukuKas::milikPengguna();
        abort_if(Wilayah::level() === 'none', 403);

        return view('admin.perbendaharaan.transaksi.create', ['buku' => $buku] + $this->dataForm($buku));
    }

    /** Data pendukung formulir: kode akun (tanpa judul), petunjuk sisa anggaran, daftar asal penerimaan. */
    private function dataForm(array $buku, ?TransaksiInduk $trx = null): array
    {
        $tahun = $trx ? (int) $trx->tanggal_transaksi->format('Y') : now()->year;
        $asal = collect();
        if ($buku['klasis_id'] && Perbendaharaan::ada('transaksi_induk', 'jemaat_asal_id')) {
            $asal = Jemaat::where('klasis_id', $buku['klasis_id'])->orderBy('nama_jemaat')->pluck('nama_jemaat', 'id');
        } elseif (! $buku['klasis_id'] && Perbendaharaan::ada('transaksi_induk', 'klasis_asal_id')) {
            $asal = Klasis::orderBy('nama_klasis')->pluck('nama_klasis', 'id')->map(fn ($n) => 'Klasis '.preg_replace('/^Klasis\s+/i', '', $n));
        }
        $silpa = Perbendaharaan::akunSilpa();

        return [
            'mataAnggarans' => MataAnggaran::untukIsian($trx?->mata_anggaran_id),
            'namaJudul' => MataAnggaran::namaJudul(),
            'petunjuk' => Perbendaharaan::petunjukPos($buku, $tahun),
            'tahunPetunjuk' => $tahun,
            'asal' => $asal,
            'asalKolom' => $buku['klasis_id'] ? 'jemaat_asal_id' : 'klasis_asal_id',
            'silpaOtomatis' => $silpa && Perbendaharaan::adaRiwayat($buku, $tahun) ? $silpa->id : null,
        ];
    }

    public function store(Request $request)
    {
        $buku = BukuKas::milikPengguna();
        abort_if(Wilayah::level() === 'none', 403);
        $data = $this->validasi($request, $buku);

        unset($data['file_bukti']);
        $data = array_merge($data, $buku, ['created_by' => Auth::id()]);

        if ($request->hasFile('file_bukti')) {
            $data['file_bukti_path'] = $request->file('file_bukti')->store('bukti_transaksi', 'privat');
        }

        $trx = TransaksiInduk::create($data);

        $lanjut = $request->has('simpan_lagi');

        return redirect()->route($lanjut ? 'admin.perbendaharaan.transaksi.create' : 'admin.perbendaharaan.transaksi.index')
            ->with('success', 'Transaksi tercatat. Realisasi anggaran diperbarui otomatis.')
            ->with('warning', Perbendaharaan::peringatanBelanja($trx));
    }

    public function edit(TransaksiInduk $transaksi)
    {
        $this->pastikanMilik($transaksi);
        $trx = $transaksi->load('creator');
        $buku = ['klasis_id' => $trx->klasis_id, 'jemaat_id' => $trx->jemaat_id];

        return view('admin.perbendaharaan.transaksi.edit', ['trx' => $trx, 'buku' => $buku] + $this->dataForm($buku, $trx));
    }

    public function update(Request $request, TransaksiInduk $transaksi)
    {
        $this->pastikanMilik($transaksi);
        $data = $this->validasi($request, ['klasis_id' => $transaksi->klasis_id, 'jemaat_id' => $transaksi->jemaat_id], $transaksi);
        unset($data['file_bukti']);

        if ($request->hasFile('file_bukti')) {
            if ($transaksi->file_bukti_path) {
                \App\Support\BerkasPrivat::hapus($transaksi->file_bukti_path);
            }
            $data['file_bukti_path'] = $request->file('file_bukti')->store('bukti_transaksi', 'privat');
        }

        $transaksi->update($data);

        return redirect()->route('admin.perbendaharaan.transaksi.index', ['tahun' => $transaksi->tanggal_transaksi->year])
            ->with('success', 'Transaksi diperbarui. Realisasi anggaran disesuaikan.')
            ->with('warning', Perbendaharaan::peringatanBelanja($transaksi->fresh()));
    }

    public function destroy(TransaksiInduk $transaksi)
    {
        $this->pastikanMilik($transaksi);

        if ($transaksi->file_bukti_path) {
            \App\Support\BerkasPrivat::hapus($transaksi->file_bukti_path);
        }
        $transaksi->delete();

        return redirect()->route('admin.perbendaharaan.transaksi.index')->with('success', 'Transaksi dibatalkan dan realisasi anggaran disesuaikan.');
    }

    private function validasi(Request $request, array $buku, ?TransaksiInduk $lama = null): array
    {
        $data = $request->validate([
            'mata_anggaran_id'  => 'required|exists:mata_anggaran,id',
            'jemaat_asal_id'    => 'nullable|integer|exists:jemaat,id',
            'klasis_asal_id'    => 'nullable|integer|exists:klasis,id',
            'tanggal_transaksi' => 'required|date|before_or_equal:today',
            'nominal'           => 'required|numeric|min:1|max:999999999999',
            'nomor_bukti'       => 'nullable|string|max:100',
            'keterangan'        => 'required|string|max:1000',
            // Bukti boleh foto atau PDF.
            'file_bukti'        => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120',
        ]);

        $ma = MataAnggaran::withTrashed()->find($data['mata_anggaran_id']);
        $tetap = $lama && (int) $lama->mata_anggaran_id === (int) $ma->id;
        if (! $tetap && (isset(MataAnggaran::kodeJudul()[$ma->kode]) || ! $ma->is_active || $ma->trashed())) {
            throw ValidationException::withMessages(['mata_anggaran_id' => 'Pilih ayat/pasal yang aktif (bukan judul Bagian/Pos).']);
        }

        // Sisa lebih tahun lalu dihitung otomatis dari saldo buku bila buku sudah punya riwayat (mencegah tercatat dua kali).
        $tahun = (int) Carbon::parse($data['tanggal_transaksi'])->format('Y');
        if (! $tetap && ($ma->sifat ?? null) === 'silpa' && Perbendaharaan::adaRiwayat($buku, $tahun)) {
            $saldo = Perbendaharaan::saldoSebelum($buku, Carbon::create($tahun, 1, 1));
            throw ValidationException::withMessages(['mata_anggaran_id' => 'Sisa lebih tahun lalu sudah dihitung otomatis dari Buku Kas (Rp '.number_format($saldo, 0, ',', '.').'), tidak perlu dicatat lagi.']);
        }

        // Asal penerimaan: jemaat (buku klasis) atau klasis (buku sinode), hanya untuk pendapatan.
        foreach (['jemaat_asal_id', 'klasis_asal_id'] as $kolom) {
            if (! Perbendaharaan::ada('transaksi_induk', $kolom)) {
                unset($data[$kolom]);
            } elseif ($ma->jenis !== 'Pendapatan') {
                $data[$kolom] = null;
            }
        }
        if (! empty($data['jemaat_asal_id']) && (! $buku['klasis_id'] || (int) Jemaat::whereKey($data['jemaat_asal_id'])->value('klasis_id') !== (int) $buku['klasis_id'])) {
            throw ValidationException::withMessages(['jemaat_asal_id' => 'Jemaat asal harus berada dalam klasis ini.']);
        }
        if (! empty($data['klasis_asal_id']) && $buku['klasis_id']) {
            $data['klasis_asal_id'] = null;
        }

        return $data;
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
