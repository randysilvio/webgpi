<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JenisWadahKategorial;
use App\Models\WadahKategorialKegiatan;
use App\Models\WadahKategorialProgramKerja;
use App\Support\Wadah;
use App\Support\Wilayah;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Laporan pelaksanaan kegiatan wadah kategorial.
 * Kegiatan dapat dikaitkan ke program kerja wadah & unit yang sama; program yang masih
 * "Direncanakan" otomatis menjadi "Sedang Berjalan" begitu ada kegiatan tercatat.
 */
class WadahKegiatanController extends Controller
{
    public function index(Request $request)
    {
        [$klasisId, $jemaatId] = Wadah::wilayahDariRequest($request);
        $tahun = (int) ($request->tahun ?: now()->year);

        $query = WadahKategorialKegiatan::with(['jenisWadah:id,nama_wadah', 'programKerja:id,nama_program', 'klasis:id,nama_klasis', 'jemaat:id,nama_jemaat'])
            ->whereYear('tanggal_mulai', $tahun);
        Wadah::saring($query, $klasisId, $jemaatId);
        if ($request->filled('jenis_wadah_id')) {
            $query->where('jenis_wadah_id', $request->jenis_wadah_id);
        }
        if ($request->filled('q')) {
            $query->where('nama_kegiatan', 'like', '%'.$request->q.'%');
        }

        $ringkas = (clone $query)->selectRaw('COUNT(*) AS jumlah, COALESCE(SUM(jumlah_peserta),0) AS peserta')->first();
        $kegiatan = $query->orderByDesc('tanggal_mulai')->paginate(20)->withQueryString();
        $jenisWadahs = JenisWadahKategorial::tampil()->get();

        return view('admin.wadah.kegiatan.index', compact('kegiatan', 'ringkas', 'jenisWadahs', 'tahun'));
    }

    public function create()
    {
        return view('admin.wadah.kegiatan.form', $this->pilihan() + ['kegiatan' => new WadahKategorialKegiatan(['tanggal_mulai' => today()])]);
    }

    public function store(Request $request)
    {
        $data = $this->validasi($request);
        $data['dicatat_oleh'] = Auth::id();
        if ($request->hasFile('dokumen')) {
            $data['dokumen_path'] = $request->file('dokumen')->store('wadah/kegiatan', 'public');
        }

        $kegiatan = WadahKategorialKegiatan::create($data);
        $this->majukanProgram($kegiatan);

        return redirect()->route('admin.wadah.kegiatan.index', ['tahun' => $kegiatan->tanggal_mulai->year])->with('success', 'Laporan kegiatan dicatat.');
    }

    public function edit(WadahKategorialKegiatan $kegiatan)
    {
        Wilayah::pastikanRekaman($kegiatan);

        return view('admin.wadah.kegiatan.form', $this->pilihan($kegiatan->jenis_wadah_id) + compact('kegiatan'));
    }

    public function update(Request $request, WadahKategorialKegiatan $kegiatan)
    {
        Wilayah::pastikanRekaman($kegiatan);
        $data = $this->validasi($request);

        if ($request->hasFile('dokumen')) {
            $lama = $kegiatan->dokumen_path;
            $data['dokumen_path'] = $request->file('dokumen')->store('wadah/kegiatan', 'public');
            if ($lama) {
                Storage::disk('public')->delete($lama);
            }
        }

        $kegiatan->update($data);
        $this->majukanProgram($kegiatan);

        return redirect()->route('admin.wadah.kegiatan.index', ['tahun' => $kegiatan->tanggal_mulai->year])->with('success', 'Laporan kegiatan diperbarui.');
    }

    public function destroy(WadahKategorialKegiatan $kegiatan)
    {
        Wilayah::pastikanRekaman($kegiatan);
        if ($kegiatan->dokumen_path) {
            Storage::disk('public')->delete($kegiatan->dokumen_path);
        }
        $kegiatan->delete();

        return back()->with('success', 'Laporan kegiatan dihapus.');
    }

    private function validasi(Request $request): array
    {
        $data = $request->validate([
            'jenis_wadah_id' => 'required|exists:jenis_wadah_kategorial,id',
            'tingkat' => 'required|in:sinode,klasis,jemaat',
            'klasis_id' => 'nullable|exists:klasis,id',
            'jemaat_id' => 'nullable|exists:jemaat,id',
            'program_kerja_id' => 'nullable|exists:wadah_kategorial_program_kerja,id',
            'nama_kegiatan' => 'required|string|max:200',
            'tanggal_mulai' => 'required|date|before_or_equal:today',
            'tanggal_selesai' => 'nullable|date|after_or_equal:tanggal_mulai',
            'tempat' => 'nullable|string|max:200',
            'jumlah_peserta' => 'nullable|integer|min:0|max:100000',
            'ringkasan' => 'nullable|string|max:5000',
            'dokumen' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ], [
            'tanggal_mulai.before_or_equal' => 'Laporan kegiatan dicatat setelah kegiatan berlangsung; rencana kegiatan masuk ke Program Kerja.',
        ]);
        unset($data['dokumen']);

        $data = Wilayah::rapikanTingkat($data);

        if (! empty($data['program_kerja_id'])) {
            $p = WadahKategorialProgramKerja::find($data['program_kerja_id']);
            $cocok = $p && (int) $p->jenis_wadah_id === (int) $data['jenis_wadah_id']
                && $p->tingkat === $data['tingkat']
                && (int) $p->klasis_id === (int) $data['klasis_id']
                && (int) $p->jemaat_id === (int) $data['jemaat_id'];
            if (! $cocok) {
                throw ValidationException::withMessages(['program_kerja_id' => 'Program kerja harus milik wadah dan unit yang sama dengan kegiatan.']);
            }
        } else {
            $data['program_kerja_id'] = null;
        }

        return $data;
    }

    /** Program "Direncanakan" menjadi "Sedang Berjalan" setelah ada kegiatan. */
    private function majukanProgram(WadahKategorialKegiatan $kegiatan): void
    {
        if ($kegiatan->program_kerja_id) {
            WadahKategorialProgramKerja::whereKey($kegiatan->program_kerja_id)->where('status_pelaksanaan', 0)->update(['status_pelaksanaan' => 1]);
        }
    }

    private function pilihan(?int $sertakanWadah = null): array
    {
        $program = WadahKategorialProgramKerja::query()
            ->where('tahun_program', '>=', now()->year - 1)
            ->whereNotIn('status_pelaksanaan', [4]);
        Wilayah::scopeKolom($program);

        return [
            'jenisWadahs' => JenisWadahKategorial::tampil()->when($sertakanWadah, fn ($q) => $q->orWhere('id', $sertakanWadah))->get(),
            'tingkatPilihan' => Wilayah::tingkatPilihan(),
            'klasisList' => Wilayah::daftarKlasis(),
            'jemaatList' => Wilayah::daftarJemaat(),
            'programList' => $program->orderByDesc('tahun_program')->orderBy('nama_program')
                ->get(['id', 'jenis_wadah_id', 'tingkat', 'klasis_id', 'jemaat_id', 'nama_program', 'tahun_program']),
        ];
    }
}
