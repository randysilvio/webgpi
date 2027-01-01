<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Jemaat;
use App\Models\Klasis;
use App\Models\LaporanTriwulan;
use App\Support\Wilayah;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Laporan triwulan pelayanan: Majelis Jemaat -> MPK, MPK -> MPS.
 * Statistik terisi otomatis; pengguna cukup menulis uraian kegiatan lalu menekan Kirim.
 */
class LaporanTriwulanController extends Controller
{
    public function index(Request $request)
    {
        $level = Wilayah::level();
        if ($level === 'none') {
            return redirect()->route('admin.dashboard')->with('error', 'Akun Anda belum ditugaskan pada Jemaat/Klasis manapun.');
        }
        [$tW, $twW] = LaporanTriwulan::wajibSekarang();
        $tahun = $request->integer('tahun') ?: $tW;
        $tw = min(4, max(1, $request->integer('triwulan') ?: $twW));

        $milik = $this->milik();
        // Draf triwulan yang baru berakhir sudah tersedia tanpa menekan tombol apa pun.
        $wajib = $milik ? LaporanTriwulan::siapkan($milik, $tW, $twW) : null;
        $saya = $milik ? LaporanTriwulan::milik($milik)->orderByDesc('tahun')->orderByDesc('triwulan')->limit(12)->get() : collect();

        // Laporan dari bawah: klasis melihat jemaatnya, sinode melihat klasis.
        $masuk = collect();
        if ($level === 'klasis') {
            $ada = LaporanTriwulan::jemaatKlasis(Wilayah::klasisId())->where('tahun', $tahun)->where('triwulan', $tw)->get()->keyBy('jemaat_id');
            $masuk = Jemaat::where('klasis_id', Wilayah::klasisId())->orderBy('nama_jemaat')->get(['id', 'nama_jemaat'])
                ->map(fn ($j) => (object) ['nama' => $j->nama_jemaat, 'laporan' => $ada->get($j->id)]);
        } elseif ($level === 'sinode') {
            $ada = LaporanTriwulan::where('lingkup', 'klasis')->where('tahun', $tahun)->where('triwulan', $tw)->get()->keyBy('klasis_id');
            $masuk = Klasis::orderBy('nama_klasis')->get(['id', 'nama_klasis'])
                ->map(fn ($k) => (object) ['nama' => $k->nama_klasis, 'laporan' => $ada->get($k->id)]);
        }

        return view('admin.triwulan.index', compact('saya', 'wajib', 'masuk', 'tahun', 'tw', 'tW', 'twW', 'level') + [
            'batas' => LaporanTriwulan::batas($tW, $twW),
            'bolehBuat' => $milik !== null,
        ]);
    }

    public function buat(Request $request)
    {
        $milik = $this->milik();
        abort_unless($milik, 403, 'Laporan triwulan dibuat oleh Majelis Jemaat atau MPK.');
        $data = $request->validate(['tahun' => 'required|integer|min:2020|max:'.now()->year, 'triwulan' => 'required|integer|between:1,4']);
        if (LaporanTriwulan::rentang($data['tahun'], $data['triwulan'])[0]->isFuture()) {
            return back()->with('error', 'Triwulan itu belum dimulai.');
        }

        return redirect()->route('admin.triwulan.show', LaporanTriwulan::siapkan($milik, (int) $data['tahun'], (int) $data['triwulan']));
    }

    public function show(LaporanTriwulan $triwulan)
    {
        $this->pastikanLihat($triwulan);
        // Draf selalu menampilkan angka terbaru; laporan yang sudah dikirim tidak berubah.
        if ($triwulan->status === 'Draft' && $this->bolehIsi($triwulan)) {
            $triwulan->statistik = $triwulan->hitungStatistik();
        }

        return view('admin.triwulan.show', [
            'l' => $triwulan->load(['jemaat', 'klasis']),
            'bolehIsi' => $this->bolehIsi($triwulan) && ! $triwulan->terkunci,
            'bolehPeriksa' => $this->bolehPeriksa($triwulan),
            'batas' => LaporanTriwulan::batas($triwulan->tahun, $triwulan->triwulan),
        ]);
    }

    public function update(Request $request, LaporanTriwulan $triwulan)
    {
        $this->pastikanLihat($triwulan);
        abort_unless($this->bolehIsi($triwulan) && ! $triwulan->terkunci, 403, 'Laporan yang sudah dikirim tidak dapat diubah, kecuali dikembalikan.');
        $aksi = $request->input('aksi', 'simpan');
        $data = $request->validate([
            'kegiatan' => ($aksi === 'kirim' ? 'required|min:20|' : 'nullable|').'string|max:20000',
            'masalah' => 'nullable|string|max:10000',
            'rencana' => 'nullable|string|max:10000',
        ], ['kegiatan.required' => 'Uraikan kegiatan pelayanan triwulan ini sebelum mengirim.', 'kegiatan.min' => 'Uraian kegiatan terlalu singkat.']);

        $triwulan->fill($data);
        // Statistik selalu diperbarui saat disimpan/dikirim agar sesuai data terakhir.
        $triwulan->statistik = $triwulan->hitungStatistik();
        if ($aksi === 'kirim') {
            $triwulan->status = 'Dikirim';
            $triwulan->dikirim_pada = now();
        }
        $triwulan->save();

        return back()->with('success', $aksi === 'kirim'
            ? 'Laporan dikirim ke '.($triwulan->lingkup === 'jemaat' ? 'Majelis Pekerja Klasis.' : 'Majelis Pekerja Sinode.')
            : 'Laporan disimpan; statistik diperbarui.');
    }

    public function periksa(Request $request, LaporanTriwulan $triwulan)
    {
        $this->pastikanLihat($triwulan);
        abort_unless($this->bolehPeriksa($triwulan), 403);
        $data = $request->validate(['keputusan' => 'required|in:terima,kembalikan', 'catatan' => 'required_if:keputusan,kembalikan|nullable|string|max:2000'],
            ['catatan.required_if' => 'Tuliskan apa yang perlu diperbaiki.']);

        $triwulan->update([
            'status' => $data['keputusan'] === 'terima' ? 'Diterima' : 'Dikembalikan',
            'catatan_pemeriksa' => $data['catatan'] ?? null,
            'diperiksa_oleh' => Auth::id(),
            'diperiksa_pada' => now(),
        ]);

        return back()->with('success', 'Laporan '.strtolower($triwulan->status).'.');
    }

    public function cetak(LaporanTriwulan $triwulan)
    {
        $this->pastikanLihat($triwulan);

        return view('admin.triwulan.cetak', ['l' => $triwulan->load(['jemaat.klasis', 'klasis'])]);
    }

    // ---------------------------------------------------------------- aturan

    /** Kunci laporan milik pengguna (jemaat atau klasis), null bila pengguna hanya penerima. */
    private function milik(): ?array
    {
        return match (Wilayah::level()) {
            'jemaat' => ['lingkup' => 'jemaat', 'jemaat_id' => Wilayah::jemaatId(), 'klasis_id' => Wilayah::klasisId()],
            'klasis' => ['lingkup' => 'klasis', 'jemaat_id' => null, 'klasis_id' => Wilayah::klasisId()],
            default => null,
        };
    }

    private function bolehIsi(LaporanTriwulan $l): bool
    {
        if (Auth::user()->hasRole('Super Admin')) {
            return true;
        }
        $m = $this->milik();

        return $m && $m['lingkup'] === $l->lingkup
            && ($l->lingkup === 'jemaat' ? (int) $m['jemaat_id'] === (int) $l->jemaat_id : (int) $m['klasis_id'] === (int) $l->klasis_id);
    }

    private function bolehPeriksa(LaporanTriwulan $l): bool
    {
        if ($l->status !== 'Dikirim') {
            return false;
        }
        $u = Auth::user();
        if ($u->hasRole('Super Admin')) {
            return true;
        }

        return $l->lingkup === 'jemaat'
            ? Wilayah::level() === 'klasis' && (int) Wilayah::klasisId() === (int) $l->jemaat?->klasis_id
            : $u->hasAnyRole(['Admin Sinode', 'Admin Bidang 1']);
    }

    private function pastikanLihat(LaporanTriwulan $l): void
    {
        $boleh = $l->lingkup === 'jemaat' ? Wilayah::bolehJemaat($l->jemaat_id) : Wilayah::bolehKlasis($l->klasis_id);
        abort_unless($boleh && (Wilayah::level() !== 'jemaat' || $l->lingkup === 'jemaat'), 403, Wilayah::PESAN_TOLAK);
    }

    /** Untuk pengingat & lencana. */
    public static function jumlahMenunggu(): int
    {
        if (! LaporanTriwulan::tersedia() || ! Auth::check()) {
            return 0;
        }
        $u = Auth::user();
        if (Wilayah::level() === 'klasis') {
            return LaporanTriwulan::jemaatKlasis(Wilayah::klasisId())->where('status', 'Dikirim')->count();
        }
        if ($u->hasAnyRole(['Super Admin', 'Admin Sinode', 'Admin Bidang 1'])) {
            return LaporanTriwulan::where('lingkup', 'klasis')->where('status', 'Dikirim')->count();
        }

        return 0;
    }
}
