<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PemeriksaanBpp;
use App\Models\TemuanBpp;
use App\Models\TransaksiJemaat;
use App\Support\Akses;
use App\Support\Perbendaharaan;
use App\Support\Wilayah;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

/**
 * Pemeriksaan Badan Pengawas Perbendaharaan (PK 3): pimpinan meminta, BPP memeriksa,
 * hasil & temuan diserahkan ke pimpinan, tindak lanjut dipantau sampai selesai.
 * BPP tidak memiliki akun; hasilnya dicatat oleh kantor yang meminta.
 */
class PemeriksaanBppController extends Controller
{
    public function index()
    {
        if (Wilayah::level() === 'none') {
            return redirect()->route('admin.dashboard')->with('error', 'Akun Anda belum ditugaskan pada Jemaat/Klasis manapun.');
        }
        $q = PemeriksaanBpp::with(['jemaat:id,nama_jemaat', 'klasis:id,nama_klasis'])->withCount([
            'temuan', 'temuan as temuan_terbuka_count' => fn ($t) => $t->where('status', '!=', 'Selesai'),
        ]);
        $this->lingkup($q);

        return view('admin.bpp.index', [
            'data' => $q->latest('diminta_pada')->paginate(20),
            'bolehMinta' => Akses::bolehUbah('bpp') && $this->milik() !== null,
            'awal' => now()->startOfYear()->toDateString(),
            'akhir' => now()->startOfMonth()->subDay()->max(now()->startOfYear())->toDateString(),
        ]);
    }

    public function store(Request $request)
    {
        $milik = $this->milik();
        abort_unless($milik && Akses::bolehUbah('bpp'), 403);
        $data = $request->validate([
            'alasan' => ['required', Rule::in(array_keys(PemeriksaanBpp::ALASAN))],
            'diminta_pada' => 'required|date|before_or_equal:today',
            'nomor_surat_tugas' => 'nullable|string|max:100',
            'periode_dari' => 'required|date',
            'periode_sampai' => 'required|date|after_or_equal:periode_dari',
        ]);
        $p = new PemeriksaanBpp($data + $milik + ['status' => 'Diminta', 'dibuat_oleh' => Auth::id()]);
        $p->saldo_buku = $this->saldoSistem($p);
        $p->catat('Pemeriksaan diminta', PemeriksaanBpp::ALASAN[$data['alasan']]);
        $p->save();

        return redirect()->route('admin.bpp.show', $p)->with('success', 'Permintaan pemeriksaan dicatat. Saldo buku kas menurut sistem per '.$p->periode_sampai->translatedFormat('d F Y').' sudah diambil.');
    }

    public function show(PemeriksaanBpp $bpp)
    {
        $this->pastikanLihat($bpp);

        return view('admin.bpp.show', ['p' => $bpp->load(['temuan', 'jemaat', 'klasis']), 'bolehUbah' => $this->bolehUbah($bpp)]);
    }

    /** Simpan hasil pemeriksaan; aksi "sampaikan" menyerahkan hasil kepada pimpinan (Pasal 10 ayat 5). */
    public function update(Request $request, PemeriksaanBpp $bpp)
    {
        $this->pastikanLihat($bpp);
        abort_unless($this->bolehUbah($bpp), 403);
        $aksi = $request->input('aksi', 'simpan');
        $data = $request->validate([
            'nomor_surat_tugas' => 'nullable|string|max:100',
            'tanggal_periksa' => ($aksi === 'sampaikan' ? 'required' : 'nullable').'|date|before_or_equal:today',
            'pemeriksa' => ($aksi === 'sampaikan' ? 'required' : 'nullable').'|string|max:500',
            'kas_fisik' => 'nullable|numeric|min:0|max:999999999999',
            'kesimpulan' => ($aksi === 'sampaikan' ? 'required' : 'nullable').'|string|max:20000',
        ]);
        $bpp->fill($data);
        $bpp->saldo_buku = $this->saldoSistem($bpp);
        if ($bpp->status === 'Diminta' && ($data['tanggal_periksa'] ?? null)) {
            $bpp->status = 'Diperiksa';
        }
        if ($aksi === 'sampaikan') {
            $bpp->status = $bpp->temuan()->where('status', '!=', 'Selesai')->exists() ? 'Disampaikan' : 'Selesai';
            $bpp->disampaikan_pada = now()->toDateString();
            $bpp->catat('Hasil disampaikan kepada pimpinan');
        }
        $bpp->save();

        return back()->with('success', $aksi === 'sampaikan' ? 'Hasil pemeriksaan disampaikan; temuan dipantau sampai selesai.' : 'Disimpan.');
    }

    public function temuan(Request $request, PemeriksaanBpp $bpp)
    {
        $this->pastikanLihat($bpp);
        abort_unless($this->bolehUbah($bpp), 403);
        $data = $request->validate(['uraian' => 'required|string|max:5000', 'rekomendasi' => 'nullable|string|max:5000', 'nilai' => 'nullable|numeric|min:0|max:999999999999']);
        $bpp->temuan()->create($data + ['status' => 'Belum']);
        if ($bpp->status === 'Selesai') {
            $bpp->update(['status' => 'Disampaikan']);
        }

        return back()->with('success', 'Temuan dicatat.');
    }

    /** Tindak lanjut temuan oleh pihak yang diperiksa. */
    public function tindakLanjut(Request $request, PemeriksaanBpp $bpp, TemuanBpp $temuan)
    {
        $this->pastikanLihat($bpp);
        abort_unless((int) $temuan->pemeriksaan_id === $bpp->id && Akses::bolehUbah('bpp'), 403);
        if ($request->input('aksi') === 'hapus') {
            abort_unless($this->bolehUbah($bpp) && ! $bpp->disampaikan_pada, 403);
            $temuan->delete();

            return back()->with('success', 'Temuan dihapus.');
        }
        $data = $request->validate(['status' => 'required|in:Belum,Proses,Selesai', 'tanggapan' => 'required_if:status,Selesai|nullable|string|max:5000'],
            ['tanggapan.required_if' => 'Tuliskan tindak lanjut yang sudah dilakukan.']);
        $temuan->update($data + ['selesai_pada' => $data['status'] === 'Selesai' ? now()->toDateString() : null]);

        if ($bpp->disampaikan_pada) {
            $bpp->status = $bpp->temuan()->where('status', '!=', 'Selesai')->exists() ? 'Disampaikan' : 'Selesai';
            if ($bpp->isDirty('status') && $bpp->status === 'Selesai') {
                $bpp->catat('Seluruh temuan selesai ditindaklanjuti');
            }
            $bpp->save();
        }

        return back()->with('success', 'Tindak lanjut disimpan.');
    }

    public function destroy(PemeriksaanBpp $bpp)
    {
        $this->pastikanLihat($bpp);
        abort_unless($this->bolehUbah($bpp) && ! $bpp->disampaikan_pada, 403, 'Pemeriksaan yang sudah disampaikan menjadi arsip.');
        $bpp->temuan()->delete();
        $bpp->delete();

        return redirect()->route('admin.bpp.index')->with('success', 'Dihapus.');
    }

    public function cetak(PemeriksaanBpp $bpp)
    {
        $this->pastikanLihat($bpp);

        return view('admin.bpp.cetak', ['p' => $bpp->load(['temuan', 'jemaat.klasis', 'klasis'])]);
    }

    // ---------------------------------------------------------------- bantuan

    private function milik(): ?array
    {
        return match (Wilayah::level()) {
            'jemaat' => ['lingkup' => 'jemaat', 'jemaat_id' => Wilayah::jemaatId(), 'klasis_id' => Wilayah::klasisId()],
            'klasis' => ['lingkup' => 'klasis', 'jemaat_id' => null, 'klasis_id' => Wilayah::klasisId()],
            'sinode' => ['lingkup' => 'sinode', 'jemaat_id' => null, 'klasis_id' => null],
            default => null,
        };
    }

    /** Sinode melihat semua; klasis melihat miliknya dan jemaatnya; jemaat melihat miliknya. */
    private function lingkup($q)
    {
        return match (Wilayah::level()) {
            'sinode' => $q,
            'klasis' => $q->where('klasis_id', Wilayah::klasisId()),
            'jemaat' => $q->where('lingkup', 'jemaat')->where('jemaat_id', Wilayah::jemaatId()),
            default => $q->whereRaw('1 = 0'),
        };
    }

    private function pastikanLihat(PemeriksaanBpp $p): void
    {
        abort_unless($this->lingkup(PemeriksaanBpp::query())->whereKey($p->id)->exists(), 403, Wilayah::PESAN_TOLAK);
    }

    /** Hanya kantor pemilik pemeriksaan yang mencatat hasil. */
    private function bolehUbah(PemeriksaanBpp $p): bool
    {
        if (Auth::user()->hasRole('Super Admin')) {
            return true;
        }
        $m = $this->milik();

        return Akses::bolehUbah('bpp') && $m && $m['lingkup'] === $p->lingkup
            && (int) $m['klasis_id'] === (int) $p->klasis_id && (int) $m['jemaat_id'] === (int) $p->jemaat_id;
    }

    /** Saldo buku kas menurut sistem pada akhir periode pemeriksaan. */
    private function saldoSistem(PemeriksaanBpp $p): ?float
    {
        $sampai = Carbon::parse($p->periode_sampai)->addDay();
        if ($p->lingkup === 'jemaat') {
            return (float) TransaksiJemaat::where('jemaat_id', $p->jemaat_id)->whereDate('tanggal', '<', $sampai->toDateString())
                ->selectRaw("COALESCE(SUM(CASE WHEN jenis_transaksi = 'Pemasukan' THEN nominal ELSE -nominal END), 0) as s")->value('s');
        }

        return Perbendaharaan::saldoSebelum(['klasis_id' => $p->klasis_id, 'jemaat_id' => null], $sampai);
    }

    /** Untuk pengingat: temuan yang belum selesai di wilayah pengguna. */
    public static function temuanTerbuka(): int
    {
        if (! PemeriksaanBpp::tersedia() || ! Auth::check()) {
            return 0;
        }
        $q = TemuanBpp::where('status', '!=', 'Selesai')->whereHas('pemeriksaan', function ($p) {
            $p->whereNotNull('disampaikan_pada');
            (new static)->lingkup($p);
        });

        return $q->count();
    }
}
