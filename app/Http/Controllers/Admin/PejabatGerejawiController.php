<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AnggotaJemaat;
use App\Models\PejabatGerejawi;
use App\Support\Wilayah;
use Illuminate\Http\Request;

/**
 * Pejabat Gerejawi (Penatua, Diaken, Pengajar).
 * Syarat jabatan sesuai tata gereja: anggota aktif yang sudah SIDI.
 */
class PejabatGerejawiController extends Controller
{
    private const JABATAN = ['Penatua', 'Diaken', 'Pengajar'];
    private const STATUS = ['Aktif', 'Demisioner', 'Emeritus', 'Non-Aktif'];

    public function index(Request $request)
    {
        $query = PejabatGerejawi::with(['anggotaJemaat.jemaat']);
        Wilayah::scopeRelasi($query, 'anggotaJemaat');

        if ($request->filled('jabatan')) {
            $query->where('jabatan', $request->jabatan);
        }
        if ($request->filled('status')) {
            $query->where('status_aktif', $request->status);
        }
        if ($request->filled('search')) {
            $query->whereHas('anggotaJemaat', fn ($q) => $q->where('nama_lengkap', 'like', "%{$request->search}%"));
        }

        $pejabats = $query->latest('periode_mulai')->paginate(15)->withQueryString();

        return view('admin.tata_gereja.pejabat.index', compact('pejabats'));
    }

    public function create()
    {
        $anggotaQuery = AnggotaJemaat::where('status_keanggotaan', 'Aktif')->whereNotNull('tanggal_sidi');
        Wilayah::scopeKolom($anggotaQuery, 'jemaat_id', null);

        $anggotas = $anggotaQuery->with('jemaat:id,nama_jemaat')
            ->orderBy('nama_lengkap')
            ->get(['id', 'nama_lengkap', 'jemaat_id', 'tanggal_lahir']);

        return view('admin.tata_gereja.pejabat.create', compact('anggotas'));
    }

    public function store(Request $request)
    {
        $data = $this->validasi($request, true);

        $anggota = AnggotaJemaat::findOrFail($data['anggota_jemaat_id']);
        Wilayah::pastikanJemaat($anggota->jemaat_id);

        if (! $anggota->tanggal_sidi) {
            return back()->withInput()->withErrors(['anggota_jemaat_id' => $anggota->nama_lengkap.' belum tercatat sidi. Pejabat gerejawi harus anggota sidi.']);
        }

        if ($data['status_aktif'] === 'Aktif' && $this->sudahMenjabat($anggota->id, $data['jabatan'])) {
            return back()->withInput()->withErrors(['jabatan' => $anggota->nama_lengkap.' masih tercatat aktif sebagai '.$data['jabatan'].'. Ubah status jabatan lama menjadi Demisioner terlebih dahulu.']);
        }

        PejabatGerejawi::create($data);

        return redirect()->route('admin.tata-gereja.pejabat.index')
            ->with('success', $anggota->nama_lengkap.' berhasil didaftarkan sebagai '.$data['jabatan'].'.');
    }

    public function show($id)
    {
        $pejabat = $this->ambil($id, ['anggotaJemaat.jemaat']);

        $riwayatPelayanan = PejabatGerejawi::where('anggota_jemaat_id', $pejabat->anggota_jemaat_id)
            ->orderBy('periode_mulai', 'desc')
            ->get();

        return view('admin.tata_gereja.pejabat.show', compact('pejabat', 'riwayatPelayanan'));
    }

    public function edit($id)
    {
        $pejabat = $this->ambil($id);

        return view('admin.tata_gereja.pejabat.edit', compact('pejabat'));
    }

    public function update(Request $request, $id)
    {
        $pejabat = $this->ambil($id);
        $data = $this->validasi($request, false);

        if ($data['status_aktif'] === 'Aktif' && $this->sudahMenjabat($pejabat->anggota_jemaat_id, $data['jabatan'], $pejabat->id)) {
            return back()->withInput()->withErrors(['jabatan' => 'Orang ini sudah memiliki jabatan '.$data['jabatan'].' yang aktif.']);
        }

        $pejabat->update($data);

        return redirect()->route('admin.tata-gereja.pejabat.index')->with('success', 'Data pejabat berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $this->ambil($id)->delete();

        return redirect()->route('admin.tata-gereja.pejabat.index')->with('success', 'Data pejabat berhasil dihapus.');
    }

    private function validasi(Request $request, bool $baru): array
    {
        $rules = [
            'jabatan'          => 'required|in:'.implode(',', self::JABATAN),
            'status_aktif'     => 'required|in:'.implode(',', self::STATUS),
            'periode_mulai'    => 'required|integer|digits:4|min:1950|max:'.(now()->year + 1),
            'periode_selesai'  => 'required|integer|digits:4|gte:periode_mulai',
            'no_sk_pelantikan' => 'nullable|string|max:255',
        ];
        if ($baru) {
            $rules['anggota_jemaat_id'] = 'required|exists:anggota_jemaat,id';
        }

        return $request->validate($rules, [
            'periode_selesai.gte' => 'Tahun akhir periode tidak boleh sebelum tahun mulai.',
        ]);
    }

    private function sudahMenjabat(int $anggotaId, string $jabatan, ?int $kecualiId = null): bool
    {
        return PejabatGerejawi::where('anggota_jemaat_id', $anggotaId)
            ->where('jabatan', $jabatan)
            ->where('status_aktif', 'Aktif')
            ->when($kecualiId, fn ($q) => $q->where('id', '!=', $kecualiId))
            ->exists();
    }

    private function ambil($id, array $with = ['anggotaJemaat']): PejabatGerejawi
    {
        $pejabat = PejabatGerejawi::with($with)->findOrFail($id);
        Wilayah::pastikanJemaat(optional($pejabat->anggotaJemaat)->jemaat_id);

        return $pejabat;
    }
}
