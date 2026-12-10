<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\WadahKategorialAnggaran;
use App\Models\WadahKategorialProgramKerja;
use App\Models\JenisWadahKategorial;
use App\Support\Wilayah;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class WadahAnggaranController extends Controller
{
    public function index(Request $request)
    {
        $query = WadahKategorialAnggaran::with(['jenisWadah', 'programKerja', 'klasis', 'jemaat']);
        Wilayah::scopeKolom($query);

        if ($request->filled('search')) {
            $query->where('nama_pos_anggaran', 'like', '%' . $request->search . '%');
        }
        if ($request->filled('tahun')) {
            $query->where('tahun_anggaran', $request->tahun);
        }
        if ($request->filled('wadah')) {
            $query->where('jenis_wadah_id', $request->wadah);
        }
        if ($request->filled('jenis')) {
            $query->where('jenis_anggaran', $request->jenis);
        }

        $anggarans = $query->latest()->paginate(15)->withQueryString();
        $years = WadahKategorialAnggaran::select('tahun_anggaran')->distinct()->orderBy('tahun_anggaran', 'desc')->pluck('tahun_anggaran');
        if ($years->isEmpty()) {
            $years = collect([date('Y')]);
        }

        $jenisWadahs = JenisWadahKategorial::orderBy('urutan')->orderBy('nama_wadah')->get();

        return view('admin.wadah.anggaran.index', compact('anggarans', 'years', 'jenisWadahs'));
    }

    public function create()
    {
        $jenisWadahs = JenisWadahKategorial::orderBy('urutan')->orderBy('nama_wadah')->get();
        $klasisList = Wilayah::daftarKlasis();
        $jemaatList = Wilayah::daftarJemaat();

        return view('admin.wadah.anggaran.create', compact('jenisWadahs', 'klasisList', 'jemaatList'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'tahun_anggaran' => 'required|integer|min:2000|max:2100',
            'jenis_wadah_id' => 'required|exists:jenis_wadah_kategorial,id',
            'tingkat' => 'required|in:sinode,klasis,jemaat',
            'klasis_id' => 'nullable|exists:klasis,id',
            'jemaat_id' => 'nullable|exists:jemaat,id',
            'nama_pos_anggaran' => 'required|string|max:255',
            'jumlah_target' => 'required|numeric|min:0',
            'jenis_anggaran' => 'required|in:penerimaan,pengeluaran',
            'program_kerja_id' => 'nullable|exists:wadah_kategorial_program_kerja,id',
            'keterangan' => 'nullable|string|max:1000',
        ]);

        $data = Wilayah::rapikanTingkat($data);
        $this->cekProgram($data['program_kerja_id'] ?? null, $data);
        $data['jumlah_realisasi'] = 0;

        WadahKategorialAnggaran::create($data);

        return redirect()->route('admin.wadah.anggaran.index')->with('success', 'Pos Anggaran berhasil didaftarkan.');
    }

    public function show($id)
    {
        $anggaran = WadahKategorialAnggaran::with(['jenisWadah', 'programKerja', 'klasis', 'jemaat', 'transaksi' => fn ($q) => $q->orderBy('tanggal_transaksi')->orderBy('id')])->findOrFail($id);
        Wilayah::pastikanRekaman($anggaran);

        $kodeBuku = \App\Support\Wadah::bukuAnggaran($anggaran);
        $bolehTutup = \App\Support\Wadah::bolehTutupBuku($kodeBuku);

        return view('admin.wadah.anggaran.show', compact('anggaran', 'kodeBuku', 'bolehTutup'));
    }

    public function edit(WadahKategorialAnggaran $anggaran)
    {
        Wilayah::pastikanRekaman($anggaran);

        return view('admin.wadah.anggaran.edit', compact('anggaran'));
    }

    public function update(Request $request, WadahKategorialAnggaran $anggaran)
    {
        Wilayah::pastikanRekaman($anggaran);

        $data = $request->validate([
            'nama_pos_anggaran' => 'required|string|max:255',
            'jumlah_target' => 'required|numeric|min:0',
            'jenis_anggaran' => 'required|in:penerimaan,pengeluaran',
            'keterangan' => 'nullable|string|max:1000',
            'program_kerja_id' => 'nullable|exists:wadah_kategorial_program_kerja,id',
        ]);

        // Jenis pos tidak boleh dibalik bila sudah ada transaksi (arah kas akan rusak).
        if ($data['jenis_anggaran'] !== $anggaran->jenis_anggaran && $anggaran->transaksi()->exists()) {
            throw ValidationException::withMessages(['jenis_anggaran' => 'Jenis pos tidak dapat diubah karena sudah memiliki transaksi.']);
        }

        if (array_key_exists('program_kerja_id', $data)) {
            $this->cekProgram($data['program_kerja_id'], $anggaran->only(['tingkat', 'klasis_id', 'jemaat_id', 'jenis_wadah_id', 'tahun_anggaran']));
        }

        $anggaran->update($data);

        return redirect()->route('admin.wadah.anggaran.index')->with('success', 'Pos Anggaran berhasil diperbarui.');
    }

    public function destroy(WadahKategorialAnggaran $anggaran)
    {
        Wilayah::pastikanRekaman($anggaran);

        if ($anggaran->transaksi()->exists()) {
            return back()->with('error', 'Pos anggaran tidak dapat dihapus karena sudah memiliki transaksi. Hapus transaksinya terlebih dahulu.');
        }

        $anggaran->delete();

        return redirect()->route('admin.wadah.anggaran.index')->with('success', 'Pos Anggaran berhasil dihapus.');
    }

    /**
     * API: Program Kerja berdasarkan Wadah & Tahun (dropdown form anggaran), dibatasi wilayah.
     */
    public function getPrograms(Request $request)
    {
        $query = WadahKategorialProgramKerja::where('jenis_wadah_id', $request->wadah_id)
            ->where('tahun_program', $request->tahun)
            ->where('tingkat', $request->tingkat);

        if ($request->tingkat == 'klasis') {
            $query->where('klasis_id', $request->klasis_id);
        } elseif ($request->tingkat == 'jemaat') {
            $query->where('jemaat_id', $request->jemaat_id);
        }

        Wilayah::scopeKolom($query);

        return response()->json($query->select('id', 'nama_program')->get());
    }

    /** Program kerja harus milik wadah, tahun, dan wilayah yang sama dengan pos anggaran. */
    private function cekProgram($programId, array $pos): void
    {
        if (! $programId) {
            return;
        }

        $program = WadahKategorialProgramKerja::find($programId);
        $cocok = $program
            && (int) $program->jenis_wadah_id === (int) ($pos['jenis_wadah_id'] ?? $program->jenis_wadah_id)
            && (int) $program->tahun_program === (int) ($pos['tahun_anggaran'] ?? $program->tahun_program)
            && $program->tingkat === $pos['tingkat']
            && (int) $program->klasis_id === (int) ($pos['klasis_id'] ?? 0)
            && (int) $program->jemaat_id === (int) ($pos['jemaat_id'] ?? 0);

        if (! $cocok) {
            throw ValidationException::withMessages(['program_kerja_id' => 'Program kerja tidak sesuai dengan wadah, tahun, atau wilayah pos anggaran.']);
        }
    }
}
