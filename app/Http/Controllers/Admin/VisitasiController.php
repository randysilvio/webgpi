<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Jemaat;
use App\Models\Visitasi;
use App\Support\Wilayah;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

/**
 * Visitasi MPK ke jemaat (hasil dilaporkan tertulis ke MPS) dan MPS ke klasis/jemaat.
 * Jemaat yang divisitasi mencatat tindak lanjut rekomendasi.
 */
class VisitasiController extends Controller
{
    private const PERAN_MPS = ['Super Admin', 'Admin Sinode', 'Admin Bidang 1'];

    public function index(Request $request)
    {
        $level = Wilayah::level();
        if ($level === 'none') {
            return redirect()->route('admin.dashboard')->with('error', 'Akun Anda belum ditugaskan pada Jemaat/Klasis manapun.');
        }
        $tahun = $request->integer('tahun') ?: now()->year;
        $q = Visitasi::with(['jemaat:id,nama_jemaat', 'klasis:id,nama_klasis'])->whereYear('tanggal', $tahun);
        Wilayah::scopeKolom($q, 'jemaat_id', $level === 'jemaat' ? null : 'klasis_id');

        $belum = collect();
        if ($level === 'klasis') {
            $sudah = Visitasi::where('pelaksana', 'klasis')->where('klasis_id', Wilayah::klasisId())->whereYear('tanggal', $tahun)->pluck('jemaat_id');
            $belum = Jemaat::where('klasis_id', Wilayah::klasisId())->whereNotIn('id', $sudah)->orderBy('nama_jemaat')->pluck('nama_jemaat');
        }

        return view('admin.visitasi.index', [
            'data' => $q->latest('tanggal')->paginate(20)->withQueryString(),
            'tahun' => $tahun,
            'belum' => $belum,
            'bolehCatat' => $this->pelaksana() !== null,
            'pelaksana' => $this->pelaksana(),
            'jemaatPilihan' => Wilayah::daftarJemaat(),
            'klasisPilihan' => Wilayah::daftarKlasis(),
        ]);
    }

    public function store(Request $request)
    {
        $pelaksana = $this->pelaksana();
        abort_unless($pelaksana, 403, 'Visitasi dicatat oleh MPK atau MPS.');
        $data = $request->validate([
            'tanggal' => 'required|date',
            'klasis_id' => [$pelaksana === 'sinode' ? 'required' : 'nullable', 'integer', Rule::exists('klasis', 'id')],
            'jemaat_id' => [$pelaksana === 'klasis' ? 'required' : 'nullable', 'integer', Rule::exists('jemaat', 'id')],
            'tim' => 'nullable|string|max:500',
            'temuan' => 'nullable|string|max:20000',
            'rekomendasi' => 'nullable|string|max:10000',
        ], ['jemaat_id.required' => 'Pilih jemaat yang divisitasi.']);

        if ($pelaksana === 'klasis') {
            $data['klasis_id'] = Wilayah::klasisId();
            abort_unless(Wilayah::klasisDariJemaat((int) $data['jemaat_id']) === (int) $data['klasis_id'], 403, Wilayah::PESAN_TOLAK);
        } elseif (! empty($data['jemaat_id'])) {
            $data['klasis_id'] = Wilayah::klasisDariJemaat((int) $data['jemaat_id']);
        }

        $v = Visitasi::create($data + ['pelaksana' => $pelaksana, 'dibuat_oleh' => Auth::id()]);

        return redirect()->route('admin.visitasi.show', $v)->with('success', 'Visitasi dicatat.');
    }

    public function show(Visitasi $visitasi)
    {
        $this->pastikanLihat($visitasi);

        return view('admin.visitasi.show', [
            'v' => $visitasi->load(['jemaat', 'klasis']),
            'bolehUbah' => $this->bolehUbah($visitasi),
            'bolehTindakLanjut' => $this->bolehTindakLanjut($visitasi),
        ]);
    }

    public function update(Request $request, Visitasi $visitasi)
    {
        $this->pastikanLihat($visitasi);
        $aksi = $request->input('aksi', 'simpan');

        if ($aksi === 'tindak_lanjut') {
            abort_unless($this->bolehTindakLanjut($visitasi), 403);
            $visitasi->update($request->validate(['tindak_lanjut' => 'required|string|max:10000']));

            return back()->with('success', 'Tindak lanjut disimpan.');
        }

        abort_unless($this->bolehUbah($visitasi), 403);
        $data = $request->validate([
            'tanggal' => 'required|date',
            'tim' => 'nullable|string|max:500',
            'temuan' => ($aksi === 'laporkan' ? 'required' : 'nullable').'|string|max:20000',
            'rekomendasi' => 'nullable|string|max:10000',
        ], ['temuan.required' => 'Isi hasil/temuan visitasi sebelum melaporkan ke MPS.']);
        if ($aksi === 'laporkan') {
            abort_unless($visitasi->pelaksana === 'klasis', 422);
            $data['dilaporkan_pada'] = now()->toDateString();
        }
        $visitasi->update($data);

        return back()->with('success', $aksi === 'laporkan' ? 'Hasil visitasi dilaporkan ke MPS.' : 'Disimpan.');
    }

    public function destroy(Visitasi $visitasi)
    {
        $this->pastikanLihat($visitasi);
        abort_unless($this->bolehUbah($visitasi) && ! $visitasi->dilaporkan_pada, 403);
        $visitasi->delete();

        return redirect()->route('admin.visitasi.index')->with('success', 'Dihapus.');
    }

    public function cetak(Visitasi $visitasi)
    {
        $this->pastikanLihat($visitasi);

        return view('admin.visitasi.cetak', ['v' => $visitasi->load(['jemaat', 'klasis'])]);
    }

    // ---------------------------------------------------------------- aturan

    /** klasis | sinode | null (tidak boleh mencatat). */
    private function pelaksana(): ?string
    {
        if (Wilayah::level() === 'klasis') {
            return 'klasis';
        }

        return Auth::user()->hasAnyRole(self::PERAN_MPS) ? 'sinode' : null;
    }

    private function pastikanLihat(Visitasi $v): void
    {
        $boleh = match (Wilayah::level()) {
            'sinode' => true,
            'klasis' => (int) $v->klasis_id === (int) Wilayah::klasisId(),
            'jemaat' => $v->jemaat_id && (int) $v->jemaat_id === (int) Wilayah::jemaatId(),
            default => false,
        };
        abort_unless($boleh, 403, Wilayah::PESAN_TOLAK);
    }

    private function bolehUbah(Visitasi $v): bool
    {
        if (Auth::user()->hasRole('Super Admin')) {
            return true;
        }

        return $v->pelaksana === 'klasis'
            ? Wilayah::level() === 'klasis' && (int) $v->klasis_id === (int) Wilayah::klasisId() && ! $v->dilaporkan_pada
            : Auth::user()->hasAnyRole(self::PERAN_MPS);
    }

    private function bolehTindakLanjut(Visitasi $v): bool
    {
        if (Auth::user()->hasRole('Super Admin')) {
            return true;
        }
        if ($v->jemaat_id) {
            return Wilayah::level() === 'jemaat' && (int) Wilayah::jemaatId() === (int) $v->jemaat_id;
        }

        return Wilayah::level() === 'klasis' && (int) Wilayah::klasisId() === (int) $v->klasis_id;
    }
}
