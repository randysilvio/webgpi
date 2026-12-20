<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AnggaranInduk;
use App\Models\Klasis;
use App\Models\MataAnggaran;
use App\Models\PengesahanApb;
use App\Models\TransaksiInduk;
use App\Support\Akses;
use App\Support\BukuKas;
use App\Support\Perbendaharaan;
use App\Support\Wilayah;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Anggaran Pendapatan & Belanja (APB) kantor Sinode / Klasis — PP No. 5 Pasal 2–3.
 *  - Disusun MPK/MPS, ditetapkan persidangan/rapat kerja (dicatat sebagai "dasar penetapan").
 *  - APB Klasis diajukan ke MPS untuk disahkan; APB Sinode dicatat sebagai ditetapkan.
 *  - Mengubah APB yang sudah disahkan = perubahan anggaran: wajib beralasan dan disahkan kembali.
 */
class AnggaranIndukController extends Controller
{
    public function index(Request $request)
    {
        $buku = BukuKas::dariRequest($request);
        $tahun = (int) $request->get('tahun', now()->year);

        $query = AnggaranInduk::with(['mataAnggaran' => fn ($q) => $q->withTrashed()])->where('tahun_anggaran', $tahun);
        BukuKas::scope($query, $buku);
        $anggarans = $query->get()->filter(fn ($a) => $a->mataAnggaran)->sortBy(fn ($a) => $a->mataAnggaran->kode, SORT_NATURAL)->values();

        // Realisasi dihitung langsung dari Buku Kas (sumber kebenaran).
        $petunjuk = Perbendaharaan::petunjukPos($buku, $tahun);
        foreach ($anggarans as $a) {
            $a->jumlah_realisasi = $petunjuk[$a->mata_anggaran_id]['r'] ?? 0;
        }

        $totalPendapatan = $anggarans->where('mataAnggaran.jenis', 'Pendapatan')->sum('jumlah_target');
        $totalBelanja = $anggarans->where('mataAnggaran.jenis', 'Belanja')->sum('jumlah_target');
        $bisaMengubah = BukuKas::milikSendiri($buku);
        $pengesahan = PengesahanApb::untuk($buku['klasis_id'], $tahun);
        $namaJudul = MataAnggaran::namaJudul();

        // Sinode: daftar APB klasis yang menunggu pengesahan.
        $menunggu = collect();
        if ($this->bolehMengesahkan() && PengesahanApb::tersedia()) {
            $menunggu = PengesahanApb::with('klasis:id,nama_klasis')->where('status', 'Diajukan')->whereNotNull('klasis_id')->orderBy('diajukan_pada')->get();
        }

        return view('admin.perbendaharaan.anggaran.index', compact(
            'anggarans', 'tahun', 'totalPendapatan', 'totalBelanja', 'buku', 'bisaMengubah', 'pengesahan', 'namaJudul', 'menunggu'
        ) + ['bolehMengesahkan' => $this->bolehMengesahkan()]);
    }

    public function create(Request $request)
    {
        $tahun = (int) $request->get('tahun', now()->year);
        $buku = BukuKas::milikPengguna();
        abort_if(Wilayah::level() === 'none', 403);

        $tersimpan = BukuKas::scope(AnggaranInduk::query(), $buku)->where('tahun_anggaran', $tahun)->get()->keyBy('mata_anggaran_id');
        $mataAnggarans = MataAnggaran::untukIsian()->concat(
            MataAnggaran::withTrashed()->whereIn('id', $tersimpan->keys())->get()
        )->unique('id')->sortBy('kode', SORT_NATURAL)->values();
        $namaJudul = MataAnggaran::namaJudul();
        $pengesahan = PengesahanApb::untuk($buku['klasis_id'], $tahun);
        $adaPm = Perbendaharaan::ada('anggaran_induk', 'pro_memori');

        // Rujukan: APB tahun lalu (Pasal 2 ayat 6 — berlaku selama APB baru belum disahkan).
        $tahunLalu = BukuKas::scope(AnggaranInduk::query(), $buku)->where('tahun_anggaran', $tahun - 1)->pluck('jumlah_target', 'mata_anggaran_id');

        return view('admin.perbendaharaan.anggaran.create', compact('mataAnggarans', 'tahun', 'tersimpan', 'buku', 'namaJudul', 'pengesahan', 'adaPm', 'tahunLalu'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'tahun_anggaran'              => 'required|integer|min:2000|max:'.(now()->year + 2),
            'anggaran'                    => 'required|array',
            'anggaran.*.mata_anggaran_id' => 'required|exists:mata_anggaran,id',
            'anggaran.*.jumlah_target'    => 'nullable|numeric|min:0|max:999999999999',
            'anggaran.*.catatan'          => 'nullable|string|max:1000',
            'alasan_perubahan'            => 'nullable|string|max:1000',
        ]);
        abort_if(Wilayah::level() === 'none', 403);

        $buku = BukuKas::milikPengguna();
        $tahun = (int) $request->tahun_anggaran;
        $adaPm = Perbendaharaan::ada('anggaran_induk', 'pro_memori');
        $pengesahan = PengesahanApb::untuk($buku['klasis_id'], $tahun);
        if ($pengesahan->status === 'Disahkan') {
            // Pasal 3 ayat 5: perubahan anggaran harus memuat alasan.
            $request->validate(['alasan_perubahan' => 'required|string|min:5|max:1000'], [], ['alasan_perubahan' => 'alasan perubahan anggaran']);
        }
        $tersimpan = 0;
        $berubah = false;

        DB::transaction(function () use ($request, $buku, $tahun, $adaPm, &$tersimpan, &$berubah) {
            foreach ($request->anggaran as $item) {
                $kunci = [
                    'tahun_anggaran'   => $tahun,
                    'mata_anggaran_id' => $item['mata_anggaran_id'],
                    'klasis_id'        => $buku['klasis_id'],
                    'jemaat_id'        => null,
                ];
                $target = round((float) ($item['jumlah_target'] ?? 0), 2);
                $pm = $adaPm && ! empty($item['pm']);
                $catatan = trim((string) ($item['catatan'] ?? '')) ?: null;
                $lama = AnggaranInduk::where($kunci)->first();

                if ($target <= 0 && ! $pm) {
                    // Kosong / 0 = pos tidak dianggarkan. Hapus bila belum ada realisasi.
                    if ($lama && (float) $lama->jumlah_realisasi == 0) {
                        $lama->delete();
                        $berubah = true;
                    }

                    continue;
                }

                $anggaran = $lama ?? new AnggaranInduk($kunci);
                $anggaran->jumlah_target = $pm ? 0 : $target;
                if ($adaPm) {
                    $anggaran->pro_memori = $pm;
                }
                $anggaran->catatan = $catatan;
                $anggaran->status_anggaran = $anggaran->status_anggaran ?: 'Draft';
                if (! $anggaran->exists) {
                    // Transaksi yang sudah tercatat sebelum pos dianggarkan tetap dihitung sebagai realisasi.
                    $anggaran->jumlah_realisasi = TransaksiInduk::where('mata_anggaran_id', $item['mata_anggaran_id'])
                        ->whereYear('tanggal_transaksi', $tahun)
                        ->where('klasis_id', $buku['klasis_id'])
                        ->whereNull('jemaat_id')
                        ->sum('nominal');
                }
                if (! $anggaran->exists || $anggaran->isDirty(['jumlah_target', 'pro_memori'])) {
                    $berubah = true;
                }
                $anggaran->save();
                $tersimpan++;
            }
        });

        $pesan = "Rencana anggaran {$tahun} disimpan ({$tersimpan} pos).";

        // Perubahan atas APB yang sudah diajukan/disahkan kembali menjadi rancangan (Pasal 3 ayat 4–5).
        if ($berubah && PengesahanApb::tersedia() && in_array($pengesahan->status, ['Diajukan', 'Disahkan'], true)) {
            $alasan = trim((string) $request->alasan_perubahan);
            $statusLama = $pengesahan->status;
            $pengesahan->catat('Perubahan anggaran', $alasan ?: null);
            $pengesahan->status = 'Draft';
            $pengesahan->catatan = $alasan ?: null;
            $pengesahan->save();
            $this->selaraskanStatus($buku['klasis_id'], $tahun, 'Draft');
            $pesan .= ' Karena APB sudah '.($statusLama === 'Disahkan' ? 'disahkan' : 'diajukan').', perubahan ini perlu '
                .($buku['klasis_id'] ? 'diajukan kembali ke MPS.' : 'ditetapkan kembali.');
        }

        return redirect()->route('admin.perbendaharaan.anggaran.index', ['tahun' => $tahun])->with('success', $pesan);
    }

    public function destroy(AnggaranInduk $anggaran)
    {
        abort_unless(BukuKas::milikSendiri(['klasis_id' => $anggaran->klasis_id, 'jemaat_id' => $anggaran->jemaat_id]), 403);

        $real = TransaksiInduk::where('mata_anggaran_id', $anggaran->mata_anggaran_id)->whereYear('tanggal_transaksi', $anggaran->tahun_anggaran)
            ->where('klasis_id', $anggaran->klasis_id)->whereNull('jemaat_id')->exists();
        if ($real) {
            return back()->with('error', 'Pos ini sudah memiliki realisasi. Batalkan transaksinya terlebih dahulu.');
        }
        $anggaran->delete();

        return back()->with('success', 'Pos anggaran dihapus.');
    }

    /** Klasis mengajukan APB ke MPS; Sinode mencatat APB-nya sebagai ditetapkan. */
    public function ajukan(Request $request)
    {
        abort_unless(PengesahanApb::tersedia(), 503, 'Jalankan migrasi database terlebih dahulu.');
        $data = $request->validate([
            'tahun' => 'required|integer|min:2000|max:'.(now()->year + 2),
            'dasar' => 'required|string|min:5|max:255',
        ], [], ['dasar' => 'dasar penetapan']);

        $buku = BukuKas::milikPengguna();
        abort_unless(BukuKas::milikSendiri($buku) && Akses::bolehUbah('keuangan_induk'), 403);
        $tahun = (int) $data['tahun'];

        if (! BukuKas::scope(AnggaranInduk::query(), $buku)->where('tahun_anggaran', $tahun)->exists()) {
            return back()->with('error', 'Susun rencana anggaran terlebih dahulu.');
        }

        $p = PengesahanApb::untuk($buku['klasis_id'], $tahun);
        if (in_array($p->status, ['Diajukan', 'Disahkan'], true)) {
            return back()->with('error', 'APB '.$tahun.' sudah '.strtolower($p->label).'.');
        }

        $p->fill(['klasis_id' => $buku['klasis_id'], 'tahun' => $tahun, 'dasar' => $data['dasar'], 'diajukan_oleh' => Auth::id(), 'diajukan_pada' => now()]);
        if ($buku['klasis_id']) {
            $p->status = 'Diajukan';
            $p->catatan = null;
            $p->catat('Diajukan ke MPS', $data['dasar']);
            $pesan = 'APB '.$tahun.' diajukan ke Majelis Pekerja Sinode untuk disahkan (PP No. 5 Pasal 2 ayat 5).';
        } else {
            $p->status = 'Disahkan';
            $p->diputuskan_oleh = Auth::id();
            $p->diputuskan_pada = now();
            $p->catat('Ditetapkan', $data['dasar']);
            $pesan = 'APB Sinode '.$tahun.' dicatat sebagai ditetapkan.';
        }
        $p->save();
        $this->selaraskanStatus($buku['klasis_id'], $tahun, $p->status);

        return back()->with('success', $pesan);
    }

    /** MPS mengesahkan atau mengembalikan APB Klasis. */
    public function putuskan(Request $request)
    {
        abort_unless(PengesahanApb::tersedia(), 503, 'Jalankan migrasi database terlebih dahulu.');
        abort_unless($this->bolehMengesahkan(), 403, 'Pengesahan APB Klasis dilakukan oleh Majelis Pekerja Sinode (Bidang 2).');

        $data = $request->validate([
            'klasis_id' => 'required|exists:klasis,id',
            'tahun'     => 'required|integer',
            'aksi'      => 'required|in:sahkan,kembalikan',
            'catatan'   => 'nullable|required_if:aksi,kembalikan|string|max:1000',
        ], ['catatan.required_if' => 'Tuliskan catatan perbaikan untuk klasis.']);

        $p = PengesahanApb::untuk((int) $data['klasis_id'], (int) $data['tahun']);
        if ($p->status !== 'Diajukan') {
            return back()->with('error', 'APB ini tidak sedang menunggu pengesahan.');
        }

        $sahkan = $data['aksi'] === 'sahkan';
        $p->status = $sahkan ? 'Disahkan' : 'Dikembalikan';
        $p->diputuskan_oleh = Auth::id();
        $p->diputuskan_pada = now();
        $p->catatan = $data['catatan'] ?? null;
        $p->catat($sahkan ? 'Disahkan MPS' : 'Dikembalikan MPS', $data['catatan'] ?? null);
        $p->save();
        $this->selaraskanStatus((int) $data['klasis_id'], (int) $data['tahun'], $p->status);

        $nama = 'Klasis '.preg_replace('/^Klasis\s+/i', '', (string) Klasis::whereKey($data['klasis_id'])->value('nama_klasis'));

        return back()->with('success', $sahkan ? "APB {$nama} {$data['tahun']} disahkan." : "APB {$nama} {$data['tahun']} dikembalikan dengan catatan.");
    }

    private function bolehMengesahkan(): bool
    {
        return Wilayah::isSinode() && Akses::bolehUbah('keuangan_induk');
    }

    /** Samakan kolom status pada setiap pos anggaran (dipakai laporan lama). */
    private function selaraskanStatus(?int $klasisId, int $tahun, string $status): void
    {
        $peta = ['Draft' => 'Draft', 'Diajukan' => 'Diajukan', 'Disahkan' => 'Disetujui', 'Dikembalikan' => 'Ditolak'];
        AnggaranInduk::where('tahun_anggaran', $tahun)->whereNull('jemaat_id')
            ->when($klasisId, fn ($q) => $q->where('klasis_id', $klasisId), fn ($q) => $q->whereNull('klasis_id'))
            ->update(['status_anggaran' => $peta[$status] ?? 'Draft']);
    }
}
