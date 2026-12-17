<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ApbJemaat;
use App\Models\ApbJemaatPos;
use App\Models\Jemaat;
use App\Support\Akses;
use App\Support\AnggaranJemaat;
use App\Support\Wilayah;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * APB Jemaat menurut Tata Gereja GPI Papua:
 *  1. Majelis Jemaat menyusun Rancangan APBJ tahun berikut (PP No. 5 Pasal 2 ayat 2–3),
 *     dengan rujukan APBJ & realisasi tahun berjalan (Pasal 4 ayat 6).
 *  2. Rapat Kerja Jemaat menetapkannya (Tata Gereja Pasal 21) — dicatat nomor & tanggal keputusannya.
 *  3. MPK mengesahkan (Pasal 2 ayat 5); sebelum itu berlaku APBJ tahun lalu (ayat 6–7).
 *  4. Realisasi dari Buku Kas Jemaat dibandingkan dengan APBJ (Pasal 3–4).
 */
class AnggaranJemaatController extends Controller
{
    public function index(Request $request)
    {
        $tahun = $this->tahun($request);
        $jemaatId = $this->jemaatDipilih($request);

        if (! $jemaatId) {
            return $this->ringkasan($tahun);
        }

        $jemaat = Jemaat::with('klasis:id,nama_klasis')->findOrFail($jemaatId);
        $sampai = $tahun < now()->year ? 12 : ($tahun > now()->year ? 1 : now()->month);
        $sampai = max(1, min(12, (int) $request->get('sampai', $sampai)));

        $apb = ApbJemaat::untuk($jemaatId, $tahun);
        $berikut = ApbJemaat::untuk($jemaatId, $tahun + 1);
        $hitung = AnggaranJemaat::perhitungan($jemaatId, $tahun, $sampai);

        return view('admin.anggaran_jemaat.index', [
            'jemaat' => $jemaat,
            'tahun' => $tahun,
            'sampai' => $sampai,
            'apb' => $apb,
            'berikut' => $berikut,
            'hitung' => $hitung,
            'bendahara' => $this->bendahara($jemaatId),
            'bolehSahkan' => $this->bolehSahkan($jemaat),
            'jemaatList' => $this->daftarJemaat(),
            'tersedia' => ApbJemaat::tersedia(),
        ]);
    }

    /** Formulir Rancangan APBJ (atau perubahan APBJ). */
    public function susun(Request $request)
    {
        abort_unless(ApbJemaat::tersedia(), 503, 'Jalankan migrasi database terlebih dahulu.');
        $jemaatId = $this->pastikanBendahara();
        $tahun = (int) $request->get('tahun', now()->year + 1);
        abort_unless($tahun >= now()->year - 1 && $tahun <= now()->year + 2, 404);

        $apb = ApbJemaat::untuk($jemaatId, $tahun);
        $lalu = ApbJemaat::untuk($jemaatId, $tahun - 1);
        $realLalu = AnggaranJemaat::realisasi($jemaatId, $tahun - 1);
        $rujukan = [];
        foreach ($lalu->exists ? $lalu->pos : [] as $p) {
            $rujukan[$p->jenis.'|'.AnggaranJemaat::kunci($p->kode)]['a'] = (float) $p->jumlah;
        }
        foreach ($realLalu as $jenis => $daftar) {
            foreach ($daftar as $k => $r) {
                $rujukan[$jenis.'|'.$k]['r'] = (float) $r['total'];
            }
        }

        return view('admin.anggaran_jemaat.susun', [
            'jemaat' => Jemaat::findOrFail($jemaatId),
            'tahun' => $tahun,
            'apb' => $apb,
            'lalu' => $lalu,
            'baris' => old('pos', AnggaranJemaat::barisAwal($apb, $lalu)),
            'rujukan' => $rujukan,
            'dariContoh' => ! ($apb->exists && $apb->pos->isNotEmpty()) && ! ($lalu->exists && $lalu->pos->isNotEmpty()),
        ]);
    }

    public function simpan(Request $request)
    {
        abort_unless(ApbJemaat::tersedia(), 503, 'Jalankan migrasi database terlebih dahulu.');
        $jemaatId = $this->pastikanBendahara();
        $data = $request->validate([
            'tahun' => 'required|integer|min:'.(now()->year - 1).'|max:'.(now()->year + 2),
            'pos' => 'required|array|min:1|max:300',
            'pos.*.jenis' => 'required|in:Pendapatan,Belanja',
            'pos.*.kode' => 'required|string|max:30',
            'pos.*.uraian' => 'required|string|max:255',
            'pos.*.jumlah' => 'nullable|numeric|min:0|max:999999999999',
            'pos.*.keterangan' => 'nullable|string|max:500',
            'alasan_perubahan' => 'nullable|string|max:1000',
        ], [], ['pos.*.kode' => 'kode', 'pos.*.uraian' => 'uraian', 'pos.*.jumlah' => 'jumlah']);

        $tahun = (int) $data['tahun'];
        $baru = collect($data['pos'])->values()->map(fn ($p, $i) => [
            'jenis' => $p['jenis'],
            'kode' => trim($p['kode']),
            'uraian' => trim($p['uraian']),
            'jumlah' => round((float) ($p['jumlah'] ?? 0), 2),
            'keterangan' => trim((string) ($p['keterangan'] ?? '')) ?: null,
            'urutan' => $i + 1,
        ]);

        $ganda = $baru->groupBy(fn ($p) => $p['jenis'].'|'.AnggaranJemaat::kunci($p['kode']))->filter(fn ($g) => $g->count() > 1)->keys()
            ->map(fn ($k) => explode('|', $k)[1]);
        if ($ganda->isNotEmpty()) {
            return back()->withInput()->with('error', 'Kode ganda: '.$ganda->implode(', ').'. Setiap ayat/pasal harus punya kode sendiri supaya realisasinya tidak terhitung dua kali.');
        }

        $apb = ApbJemaat::untuk($jemaatId, $tahun);
        $lama = $apb->exists ? $apb->pos->map(fn ($p) => [$p->jenis, $p->kode, $p->uraian, round((float) $p->jumlah, 2), $p->keterangan])->all() : [];
        $berubah = $lama !== $baru->map(fn ($p) => [$p['jenis'], $p['kode'], $p['uraian'], $p['jumlah'], $p['keterangan']])->all();

        // Pasal 3 ayat 4–5: perubahan APBJ yang sudah disahkan wajib beralasan dan disahkan kembali.
        if ($berubah && $apb->status === 'Disahkan') {
            $request->validate(['alasan_perubahan' => 'required|string|min:5|max:1000'], [], ['alasan_perubahan' => 'alasan perubahan anggaran']);
        }

        $statusLama = $apb->status;
        DB::transaction(function () use ($apb, $jemaatId, $tahun, $baru, $berubah, $request, $statusLama) {
            if (! $apb->exists) {
                $apb->fill(['jemaat_id' => $jemaatId, 'tahun' => $tahun, 'status' => 'Rancangan']);
                $apb->catat('Rancangan disusun');
            }
            if ($berubah && in_array($statusLama, ['Diajukan', 'Disahkan'], true)) {
                $alasan = trim((string) $request->alasan_perubahan) ?: null;
                $apb->catat('Perubahan anggaran', $alasan);
                $apb->status = 'Rancangan';
                $apb->catatan = $alasan;
            }
            $apb->save();

            if ($berubah) {
                ApbJemaatPos::where('apb_jemaat_id', $apb->id)->delete();
                foreach ($baru as $p) {
                    ApbJemaatPos::create($p + ['apb_jemaat_id' => $apb->id]);
                }
            }
        });

        $pesan = "Rancangan APBJ {$tahun} disimpan ({$baru->count()} pos).";
        if ($berubah && in_array($statusLama, ['Diajukan', 'Disahkan'], true)) {
            $pesan .= ' Karena berubah, APBJ ini perlu ditetapkan Rapat Kerja Jemaat dan diajukan kembali ke MPK.';
        }

        return redirect()->route('admin.anggaran-jemaat.index', ['tahun' => $tahun])->with('success', $pesan);
    }

    /** Catat penetapan oleh Rapat Kerja Jemaat lalu ajukan ke MPK untuk disahkan. */
    public function ajukan(Request $request)
    {
        abort_unless(ApbJemaat::tersedia(), 503, 'Jalankan migrasi database terlebih dahulu.');
        $jemaatId = $this->pastikanBendahara();
        $data = $request->validate([
            'tahun' => 'required|integer|min:'.(now()->year - 1).'|max:'.(now()->year + 2),
            'raker_nomor' => 'required|string|min:3|max:150',
            'raker_tanggal' => 'required|date|before_or_equal:today',
        ], [], ['raker_nomor' => 'nomor keputusan Rapat Kerja Jemaat', 'raker_tanggal' => 'tanggal Rapat Kerja Jemaat']);

        $apb = ApbJemaat::untuk($jemaatId, (int) $data['tahun']);
        if (! $apb->exists || $apb->pos()->doesntExist()) {
            return back()->with('error', 'Susun rancangan APBJ terlebih dahulu.');
        }
        if (in_array($apb->status, ['Diajukan', 'Disahkan'], true)) {
            return back()->with('error', 'APBJ '.$apb->tahun.' sudah '.($apb->status === 'Disahkan' ? 'disahkan.' : 'diajukan ke MPK.'));
        }

        $apb->fill([
            'status' => 'Diajukan',
            'raker_nomor' => trim($data['raker_nomor']),
            'raker_tanggal' => $data['raker_tanggal'],
            'diajukan_oleh' => Auth::id(),
            'diajukan_pada' => now(),
            'catatan' => null,
        ]);
        $apb->catat('Ditetapkan Rapat Kerja Jemaat & diajukan ke MPK', $apb->raker_nomor);
        $apb->save();

        return back()->with('success', 'APBJ '.$apb->tahun.' tercatat ditetapkan Rapat Kerja Jemaat dan diajukan ke Majelis Pekerja Klasis untuk disahkan (PP No. 5 Pasal 2 ayat 5).');
    }

    /** MPK mengesahkan atau mengembalikan APBJ. */
    public function putuskan(Request $request, ApbJemaat $apb)
    {
        $jemaat = Jemaat::findOrFail($apb->jemaat_id);
        abort_unless($this->bolehSahkan($jemaat), 403, 'Pengesahan APB Jemaat dilakukan oleh Majelis Pekerja Klasis jemaat tersebut.');
        $data = $request->validate([
            'aksi' => 'required|in:sahkan,kembalikan',
            'catatan' => 'nullable|required_if:aksi,kembalikan|string|max:1000',
        ], ['catatan.required_if' => 'Tuliskan catatan perbaikan untuk jemaat.']);

        if ($apb->status !== 'Diajukan') {
            return back()->with('error', 'APBJ ini tidak sedang menunggu pengesahan.');
        }

        $sahkan = $data['aksi'] === 'sahkan';
        $apb->status = $sahkan ? 'Disahkan' : 'Dikembalikan';
        $apb->diputuskan_oleh = Auth::id();
        $apb->diputuskan_pada = now();
        $apb->catatan = $data['catatan'] ?? null;
        $apb->catat($sahkan ? 'Disahkan MPK' : 'Dikembalikan MPK', $data['catatan'] ?? null);
        $apb->save();

        return back()->with('success', 'APBJ '.$jemaat->nama_jemaat.' '.$apb->tahun.($sahkan ? ' disahkan.' : ' dikembalikan dengan catatan.'));
    }

    /** Cetak F4: perhitungan anggaran, atau bahan Rapat Kerja Jemaat (perhitungan + rancangan tahun berikut). */
    public function cetak(Request $request)
    {
        $tahun = $this->tahun($request);
        $jemaatId = $this->jemaatDipilih($request);
        abort_unless($jemaatId, 404);
        $jemaat = Jemaat::with('klasis')->findOrFail($jemaatId);
        $sampai = max(1, min(12, (int) $request->get('sampai', $tahun < now()->year ? 12 : now()->month)));
        $mode = $request->get('mode') === 'raker' ? 'raker' : 'perhitungan';

        $hitung = AnggaranJemaat::perhitungan($jemaatId, $tahun, $sampai);
        $rancangan = null;
        if ($mode === 'raker') {
            $rancangan = ApbJemaat::untuk($jemaatId, $tahun + 1);
            $real = AnggaranJemaat::realisasi($jemaatId, $tahun, $sampai);
            $apbIni = ApbJemaat::untuk($jemaatId, $tahun);
            $anggIni = $apbIni->exists ? $apbIni->pos->mapWithKeys(fn ($p) => [$p->jenis.'|'.AnggaranJemaat::kunci($p->kode) => (float) $p->jumlah]) : collect();
            $rancangan->setRelation('pos', ($rancangan->exists ? $rancangan->pos : collect())->each(function ($p) use ($real, $anggIni) {
                $k = AnggaranJemaat::kunci($p->kode);
                $p->anggaran_lalu = $anggIni[$p->jenis.'|'.$k] ?? null;
                $p->realisasi_lalu = (float) ($real[$p->jenis][$k]['total'] ?? 0);
            }));
        }

        return view('admin.anggaran_jemaat.cetak', compact('jemaat', 'tahun', 'sampai', 'mode', 'hitung', 'rancangan'));
    }

    // ------------------------------------------------------------------

    /** Klasis / Sinode tanpa memilih jemaat: status APBJ setiap jemaat dalam wilayahnya. */
    private function ringkasan(int $tahun)
    {
        $jemaat = Wilayah::scopeKolom(Jemaat::query(), 'id', 'klasis_id')->with('klasis:id,nama_klasis')
            ->orderBy('klasis_id')->orderBy('nama_jemaat')->get(['id', 'nama_jemaat', 'klasis_id']);
        $status = collect();
        if (ApbJemaat::tersedia()) {
            $status = ApbJemaat::whereIn('jemaat_id', $jemaat->pluck('id'))->whereIn('tahun', [$tahun, $tahun + 1])
                ->get()->groupBy('jemaat_id')->map(fn ($g) => $g->keyBy('tahun'));
        }
        $menunggu = $jemaat->filter(fn ($j) => in_array('Diajukan', $status->get($j->id, collect())->pluck('status')->all(), true));

        return view('admin.anggaran_jemaat.ringkasan', [
            'tahun' => $tahun,
            'jemaat' => $jemaat,
            'status' => $status,
            'menunggu' => $menunggu,
            'tersedia' => ApbJemaat::tersedia(),
        ]);
    }

    private function tahun(Request $request): int
    {
        return max(2000, min(now()->year + 2, (int) $request->get('tahun', now()->year)));
    }

    private function jemaatDipilih(Request $request): ?int
    {
        if (Wilayah::level() === 'jemaat') {
            return Wilayah::jemaatId();
        }
        $id = $request->filled('jemaat_id') ? (int) $request->jemaat_id : null;
        if ($id && ! Wilayah::bolehJemaat($id)) {
            abort(403, Wilayah::PESAN_TOLAK);
        }

        return $id;
    }

    private function daftarJemaat()
    {
        return in_array(Wilayah::level(), ['sinode', 'klasis'], true)
            ? Wilayah::scopeKolom(Jemaat::query(), 'id', 'klasis_id')->orderBy('nama_jemaat')->get(['id', 'nama_jemaat'])
            : collect();
    }

    private function bendahara(int $jemaatId): bool
    {
        return Auth::user()->hasRole('Admin Jemaat') && (int) Wilayah::jemaatId() === $jemaatId;
    }

    private function pastikanBendahara(): int
    {
        $id = Wilayah::jemaatId();
        abort_unless(Auth::user()->hasRole('Admin Jemaat') && $id, 403, 'APB Jemaat disusun oleh Majelis Jemaat (Admin Jemaat yang terhubung ke jemaatnya).');

        return (int) $id;
    }

    private function bolehSahkan(Jemaat $jemaat): bool
    {
        $user = Auth::user();
        if ($user->hasRole('Super Admin')) {
            return true;
        }

        return Wilayah::level() === 'klasis' && (int) Wilayah::klasisId() === (int) $jemaat->klasis_id && Akses::bolehUbah('keuangan_induk');
    }

    /** Jumlah APBJ menunggu pengesahan MPK (lencana menu). */
    public static function jumlahMenunggu(): int
    {
        if (! ApbJemaat::tersedia() || Wilayah::level() !== 'klasis') {
            return 0;
        }

        return ApbJemaat::where('status', 'Diajukan')
            ->whereIn('jemaat_id', Jemaat::where('klasis_id', Wilayah::klasisId())->select('id'))->count();
    }
}
