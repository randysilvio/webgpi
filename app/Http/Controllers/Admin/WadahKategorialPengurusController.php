<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\WadahKategorialPengurus;
use App\Models\JenisWadahKategorial;
use App\Models\Klasis;
use App\Models\Jemaat;
use App\Models\AnggotaJemaat;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use App\Support\Wadah;
use App\Support\Wilayah;

class WadahKategorialPengurusController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        
        $query = WadahKategorialPengurus::with(['jenisWadah', 'klasis', 'jemaat', 'anggotaJemaat']);

        Wadah::cakupan($query);

        if ($request->filled('jenis_wadah_id')) $query->where('jenis_wadah_id', $request->jenis_wadah_id);
        if ($request->filled('tingkat')) $query->where('tingkat', $request->tingkat);
        if ($request->filled('klasis_id')) $query->where('klasis_id', $request->klasis_id);
        if ($request->filled('jemaat_id')) $query->where('jemaat_id', $request->jemaat_id);

        $statsQuery = clone $query;
        $stats = $statsQuery->reorder()->selectRaw('
            count(*) as total,
            sum(case when is_active = 1 then 1 else 0 end) as total_aktif,
            sum(case when is_active = 0 then 1 else 0 end) as total_non_aktif,
            sum(case when tingkat = "jemaat" then 1 else 0 end) as level_jemaat
        ')->first();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->whereHas('anggotaJemaat', function($subQ) use ($search) {
                    $subQ->where('nama_lengkap', 'like', "%{$search}%");
                })
                ->orWhere('jabatan', 'like', "%{$search}%")
                ->orWhere('nomor_sk', 'like', "%{$search}%");
            });
        }

        $pengurus = $query->latest()->paginate(15)->withQueryString();
        
        $jenisWadahs = Wadah::daftarJenis();
        $klasisList = Wilayah::daftarKlasis();
        
        return view('admin.wadah.pengurus.index', compact('pengurus', 'jenisWadahs', 'klasisList', 'stats'));
    }

    public function create()
    {
        $jenisWadahs = Wadah::daftarJenis();
        
        $klasisList = Wilayah::daftarKlasis();
        $jemaatList = Wilayah::daftarJemaat();

        return view('admin.wadah.pengurus.create', compact('jenisWadahs', 'klasisList', 'jemaatList'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'jenis_wadah_id' => 'required|exists:jenis_wadah_kategorial,id',
            'tingkat' => ['required', Rule::in(['sinode', 'klasis', 'jemaat'])],
            'klasis_id' => 'nullable|exists:klasis,id',
            'jemaat_id' => 'nullable|exists:jemaat,id',
            'anggota_jemaat_id' => 'nullable|exists:anggota_jemaat,id',
            'jabatan' => 'required|string|max:255',
            'nomor_sk' => 'nullable|string|max:255',
            'periode_mulai' => 'required|date',
            'periode_selesai' => 'required|date|after:periode_mulai',
            'is_active' => 'nullable',
        ]);

        $wil = $this->wilayahPengurus($request);
        $this->periksaAturan($request, $wil);
        $klasisId = $wil['klasis_id'];
        $jemaatId = $wil['jemaat_id'];
        $tingkat = $wil['tingkat'];

        try {
            DB::transaction(function () use ($request, $klasisId, $jemaatId, $tingkat) {

                WadahKategorialPengurus::create([
                    'jenis_wadah_id' => $request->jenis_wadah_id,
                    'tingkat' => $tingkat,
                    'klasis_id' => $klasisId,
                    'jemaat_id' => $jemaatId,
                    'anggota_jemaat_id' => $request->anggota_jemaat_id,
                    'jabatan' => $request->jabatan,
                    'nomor_sk' => $request->nomor_sk,
                    'periode_mulai' => $request->periode_mulai,
                    'periode_selesai' => $request->periode_selesai,
                    'is_active' => $request->has('is_active'),
                ]);
            });

            return redirect()->route('admin.wadah.pengurus.index')->with('success', 'Data Pengurus berhasil ditambahkan.')->with('warning', $this->peringatanMasa($request, $tingkat));
        } catch (\Exception $e) {
            return back()->withInput()->with('error', 'Gagal menyimpan data. Silakan periksa kembali isian Anda.');
        }
    }

    public function edit(WadahKategorialPengurus $pengurus)
    {
        Wadah::pastikanUbah($pengurus);

        $jenisWadahs = Wadah::daftarJenis($pengurus->jenis_wadah_id);
        $klasisList = Wilayah::daftarKlasis();
        $jemaatList = Wilayah::daftarJemaat();

        return view('admin.wadah.pengurus.edit', compact('pengurus', 'jenisWadahs', 'klasisList', 'jemaatList'));
    }

    public function update(Request $request, WadahKategorialPengurus $pengurus)
    {
        Wadah::pastikanUbah($pengurus);

        $request->validate([
            'jenis_wadah_id' => 'required|exists:jenis_wadah_kategorial,id',
            'tingkat' => ['required', Rule::in(['sinode', 'klasis', 'jemaat'])],
            'klasis_id' => 'nullable|exists:klasis,id',
            'jemaat_id' => 'nullable|exists:jemaat,id',
            'anggota_jemaat_id' => 'nullable|exists:anggota_jemaat,id',
            'jabatan' => 'required|string|max:255',
            'nomor_sk' => 'nullable|string|max:255',
            'periode_mulai' => 'required|date',
            'periode_selesai' => 'required|date|after:periode_mulai',
            'is_active' => 'nullable',
        ]);

        $wil = $this->wilayahPengurus($request);
        $this->periksaAturan($request, $wil, $pengurus->id);
        $klasisId = $wil['klasis_id'];
        $jemaatId = $wil['jemaat_id'];
        $tingkat = $wil['tingkat'];

        try {

            $pengurus->update([
                'jenis_wadah_id' => $request->jenis_wadah_id,
                'tingkat' => $tingkat,
                'klasis_id' => $klasisId,
                'jemaat_id' => $jemaatId,
                'anggota_jemaat_id' => $request->anggota_jemaat_id,
                'jabatan' => $request->jabatan,
                'nomor_sk' => $request->nomor_sk,
                'periode_mulai' => $request->periode_mulai,
                'periode_selesai' => $request->periode_selesai,
                'is_active' => $request->has('is_active'),
            ]);

            return redirect()->route('admin.wadah.pengurus.index')->with('success', 'Data Pengurus berhasil diperbarui.')->with('warning', $this->peringatanMasa($request, $tingkat));
        } catch (\Exception $e) {
            return back()->withInput()->with('error', 'Gagal memperbarui data. Silakan periksa kembali isian Anda.');
        }
    }

    public function destroy(WadahKategorialPengurus $pengurus)
    {
        Wadah::pastikanUbah($pengurus);

        try {
            $pengurus->delete();
            return redirect()->route('admin.wadah.pengurus.index')->with('success', 'Data Pengurus berhasil dihapus.');
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal menghapus data.');
        }
    }

    /**
     * Aturan kepengurusan:
     *  - wadah khusus (PERWATA/PERPRI) hanya diurus anggota berjenis kelamin yang sesuai;
     *  - satu unit hanya punya satu Ketua aktif per wadah.
     */
    private function periksaAturan(Request $request, array $wil, ?int $abaikanId = null): void
    {
        $wadah = JenisWadahKategorial::find($request->jenis_wadah_id);

        if ($wadah && $wadah->jenis_kelamin && $request->filled('anggota_jemaat_id')) {
            $jk = (string) AnggotaJemaat::whereKey($request->anggota_jemaat_id)->value('jenis_kelamin');
            $cocok = $wadah->jenis_kelamin === 'Perempuan'
                ? in_array($jk, ['Perempuan', 'P', 'p', 'Wanita', '2'], true)
                : in_array($jk, ['Laki-laki', 'L', 'l', 'Pria', '1'], true);
            if (! $cocok) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'anggota_jemaat_id' => "{$wadah->nama_wadah} khusus {$wadah->jenis_kelamin}; jenis kelamin anggota yang dipilih tidak sesuai.",
                ]);
            }
        }

        // Pengurus inti (Ketua, Wakil Ketua, Sekretaris, Wakil Sekretaris, Bendahara) masing-masing satu orang aktif,
        // sehingga pengurus inti paling banyak 5 orang (PP No. 6 Pasal 4).
        $inti = WadahKategorialPengurus::jabatanInti($request->jabatan);
        if ($request->has('is_active') && $inti) {
            $bentrok = WadahKategorialPengurus::query()
                ->where('jenis_wadah_id', $request->jenis_wadah_id)
                ->where('tingkat', $wil['tingkat'])
                ->where('klasis_id', $wil['tingkat'] === 'sinode' ? null : $wil['klasis_id'])
                ->where('jemaat_id', $wil['tingkat'] === 'jemaat' ? $wil['jemaat_id'] : null)
                ->where('is_active', true)
                ->when($abaikanId, fn ($q) => $q->whereKeyNot($abaikanId))
                ->get(['id', 'jabatan'])
                ->first(fn ($p) => WadahKategorialPengurus::jabatanInti($p->jabatan) === $inti);
            if ($bentrok) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'jabatan' => WadahKategorialPengurus::sebutan($wil['tingkat'])." ini sudah memiliki {$inti} aktif untuk wadah tersebut. Nonaktifkan {$inti} lama terlebih dahulu.",
                ]);
            }
        }
    }

    /** Peringatan (tidak menolak): masa pelayanan pengurus menurut PP No. 6 Pasal 4. */
    private function peringatanMasa(Request $request, string $tingkat): ?string
    {
        $masa = WadahKategorialPengurus::MASA_TAHUN[$tingkat] ?? null;
        if (! $masa || ! $request->filled(['periode_mulai', 'periode_selesai'])) {
            return null;
        }
        $mulai = \Illuminate\Support\Carbon::parse($request->periode_mulai);
        $selesai = \Illuminate\Support\Carbon::parse($request->periode_selesai);
        $tahun = round($mulai->floatDiffInYears($selesai), 1);
        if (abs($tahun - $masa) > 0.25) {
            return 'Perhatian Tata Gereja: masa pelayanan '.WadahKategorialPengurus::sebutan($tingkat).' adalah '.$masa.' tahun (PP No. 6 Pasal 4), periode yang diisi '.str_replace('.', ',', (string) $tahun).' tahun.';
        }

        return null;
    }

    /** Tingkat & wilayah pengurus dikunci sesuai wewenang; anggota harus berasal dari wilayah yang sama. */
    private function wilayahPengurus(Request $request): array
    {
        $data = Wadah::rapikan($request->only(['tingkat', 'klasis_id', 'jemaat_id', 'jenis_wadah_id']));
        $request->merge(['jenis_wadah_id' => $data['jenis_wadah_id']]);

        if ($request->filled('anggota_jemaat_id')) {
            $anggota = AnggotaJemaat::select('id', 'jemaat_id')->find($request->anggota_jemaat_id);
            $jemaatAnggota = $anggota ? (int) $anggota->jemaat_id : null;
            $sesuai = $anggota && Wilayah::bolehJemaat($jemaatAnggota) && match ($data['tingkat']) {
                'jemaat' => $jemaatAnggota === (int) $data['jemaat_id'],
                'klasis' => Wilayah::klasisDariJemaat($jemaatAnggota) === (int) $data['klasis_id'],
                default => true,
            };
            if (! $sesuai) {
                throw \Illuminate\Validation\ValidationException::withMessages(['anggota_jemaat_id' => 'Anggota yang dipilih tidak berasal dari wilayah kepengurusan ini.']);
            }
        }

        return $data;
    }
}
