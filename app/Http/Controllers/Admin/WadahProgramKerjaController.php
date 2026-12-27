<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\WadahKategorialProgramKerja;
use App\Models\JenisWadahKategorial;
use App\Models\Klasis;
use App\Models\Jemaat;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Support\Wadah;
use App\Support\Wilayah;
use Illuminate\Validation\ValidationException;

class WadahProgramKerjaController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        
        // 1. Query Dasar
        $query = WadahKategorialProgramKerja::with(['jenisWadah', 'klasis', 'jemaat', 'parentProgram']);

        // 2. Batasi wilayah (dan jenis wadah bagi pengurus wadah)
        Wadah::cakupan($query);

        // 3. Filter Pencarian
        if ($request->filled('search')) {
            $query->where('nama_program', 'like', '%' . $request->search . '%');
        }
        if ($request->filled('tahun')) {
            $query->where('tahun_program', $request->tahun);
        }
        if ($request->filled('jenis_wadah_id')) {
            $query->where('jenis_wadah_id', $request->jenis_wadah_id);
        }
        if ($request->filled('tingkat')) {
            $query->where('tingkat', $request->tingkat);
        }

        // 4. Hitung Statistik Sederhana
        $statsQuery = clone $query;
        $stats = $statsQuery->reorder()->selectRaw('
            count(*) as total_program,
            sum(target_anggaran) as total_rab,
            sum(case when status_pelaksanaan = 1 then 1 else 0 end) as total_berjalan,
            sum(case when status_pelaksanaan = 2 then 1 else 0 end) as total_selesai
        ')->first();

        $programs = $query->latest()->paginate(15)->withQueryString();
        $jenisWadahs = Wadah::daftarJenis(null, true);
        $years = WadahKategorialProgramKerja::select('tahun_program')->distinct()->orderBy('tahun_program', 'desc')->pluck('tahun_program');
        if($years->isEmpty()) $years = collect([date('Y')]);

        return view('admin.wadah.program.index', compact('programs', 'jenisWadahs', 'years', 'stats'));
    }

    public function create()
    {
        $jenisWadahs = Wadah::daftarJenis();
        $klasisList = Wilayah::daftarKlasis();
        $jemaatList = Wilayah::daftarJemaat();

        return view('admin.wadah.program.create', compact('jenisWadahs', 'klasisList', 'jemaatList'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'tahun_program' => 'required|integer|min:2000|max:2100',
            'jenis_wadah_id' => 'required|exists:jenis_wadah_kategorial,id',
            'tingkat' => 'required|in:sinode,klasis,jemaat',
            'klasis_id' => 'nullable|exists:klasis,id',
            'jemaat_id' => 'nullable|exists:jemaat,id',
            'nama_program' => 'required|string|max:255',
            'parent_program_id' => 'nullable|exists:wadah_kategorial_program_kerja,id',
            'target_anggaran' => 'nullable|numeric|min:0',
            'deskripsi' => 'nullable|string',
            'tujuan' => 'nullable|string',
            'penanggung_jawab' => 'nullable|string|max:255',
        ]);

        $data = Wadah::rapikan($data);
        $data['parent_program_id'] = $this->cekInduk($data['parent_program_id'] ?? null, $data);
        $data['status_pelaksanaan'] = 0; // Rencana
        $data['target_anggaran'] = $data['target_anggaran'] ?? 0;

        WadahKategorialProgramKerja::create($data);

        return redirect()->route('admin.wadah.program.index')->with('success', 'Rencana Program Kerja berhasil diajukan.');
    }

    public function edit(WadahKategorialProgramKerja $program)
    {
        Wadah::pastikanUbah($program);
        $jenisWadahs = Wadah::daftarJenis($program->jenis_wadah_id);
        
        // Ambil potensi parent berdasarkan tingkat saat ini
        $potentialParents = collect();
        if ($program->tingkat == 'klasis') {
            $potentialParents = WadahKategorialProgramKerja::where('tingkat', 'sinode')
                ->where('tahun_program', $program->tahun_program)
                ->where('jenis_wadah_id', $program->jenis_wadah_id)
                ->get();
        } elseif ($program->tingkat == 'jemaat') {
            $potentialParents = WadahKategorialProgramKerja::where('tingkat', 'klasis')
                ->where('klasis_id', $program->klasis_id)
                ->where('tahun_program', $program->tahun_program)
                ->where('jenis_wadah_id', $program->jenis_wadah_id)
                ->get();
        }

        return view('admin.wadah.program.edit', compact('program', 'jenisWadahs', 'potentialParents'));
    }

    public function update(Request $request, WadahKategorialProgramKerja $program)
    {
        Wadah::pastikanUbah($program);

        $request->validate([
            'nama_program' => 'required|string|max:255',
            'tahun_program' => 'required|integer|min:2000|max:2100',
            'status_pelaksanaan' => 'required|integer|in:0,1,2,3,4',
            'target_anggaran' => 'nullable|numeric|min:0',
            'parent_program_id' => 'nullable|exists:wadah_kategorial_program_kerja,id',
        ]);

        $data = $request->only([
            'nama_program', 'tahun_program', 'status_pelaksanaan', 'target_anggaran', 
            'deskripsi', 'tujuan', 'penanggung_jawab', 'parent_program_id'
        ]);

        // PENYELESAIAN ERROR: Ubah Null menjadi 0 saat diperbarui
        $data['target_anggaran'] = $data['target_anggaran'] ?? 0;

        $data['parent_program_id'] = $this->cekInduk($data['parent_program_id'] ?? null, [
            'tingkat' => $program->tingkat,
            'klasis_id' => $program->klasis_id,
            'jenis_wadah_id' => $program->jenis_wadah_id,
            'tahun_program' => $data['tahun_program'],
        ]);

        try {
            $program->update($data);
            return redirect()->route('admin.wadah.program.index')
                             ->with('success', 'Program Kerja berhasil diperbarui.');
        } catch (\Exception $e) {
            return back()->withInput()->with('error', 'Gagal update data: ' . $e->getMessage());
        }
    }

    public function destroy(WadahKategorialProgramKerja $program)
    {
        Wadah::pastikanUbah($program);

        if (WadahKategorialProgramKerja::where('parent_program_id', $program->id)->exists()) {
            return back()->with('error', 'Program ini menjadi induk program klasis/jemaat. Lepaskan program turunannya terlebih dahulu.');
        }

        try {
            $program->delete();
            return redirect()->route('admin.wadah.program.index')
                             ->with('success', 'Program Kerja berhasil dihapus.');
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal menghapus data. Pastikan tidak ada anggaran yang masih mengikat program ini.');
        }
    }

    /**
     * API Internal: Mendapatkan daftar program induk berjenjang.
     */
    public function getParentPrograms(Request $request)
    {
        $tingkat = $request->tingkat;
        $wadahId = $request->wadah_id;
        $tahun = $request->tahun;
        $klasisId = $request->klasis_id;

        $query = WadahKategorialProgramKerja::where('jenis_wadah_id', $wadahId)
                                            ->where('tahun_program', $tahun);
        Wadah::batasi($query);

        if ($tingkat == 'jemaat') {
            $klasisId = Wilayah::level() === 'sinode' ? $klasisId : Wilayah::klasisId();
            $query->where('tingkat', 'klasis')->where('klasis_id', $klasisId);
        } elseif ($tingkat == 'klasis') {
            $query->where('tingkat', 'sinode');
        } else {
            return response()->json([]); // Sinode tidak punya parent
        }

        $programs = $query->select('id', 'nama_program', 'tingkat')->get();

        return response()->json($programs);
    }

    /**
     * Induk program harus satu jenjang di atas: klasis -> program sinode,
     * jemaat -> program klasis yang sama; wadah & tahun harus sama.
     */
    private function cekInduk($parentId, array $p): ?int
    {
        if (! $parentId || $p['tingkat'] === 'sinode') {
            return null;
        }

        $induk = WadahKategorialProgramKerja::find($parentId);
        $cocok = $induk
            && (int) $induk->jenis_wadah_id === (int) $p['jenis_wadah_id']
            && (int) $induk->tahun_program === (int) $p['tahun_program']
            && (
                ($p['tingkat'] === 'klasis' && $induk->tingkat === 'sinode')
                || ($p['tingkat'] === 'jemaat' && $induk->tingkat === 'klasis' && (int) $induk->klasis_id === (int) $p['klasis_id'])
            );

        if (! $cocok) {
            throw ValidationException::withMessages(['parent_program_id' => 'Program induk harus satu jenjang di atas, dengan wadah dan tahun yang sama.']);
        }

        return (int) $induk->id;
    }
}