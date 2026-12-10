<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AnggotaJemaat;
use App\Models\SakramenSidi;
use App\Models\Setting;
use App\Support\Wilayah;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Peneguhan Sidi. Sesuai tata gereja (GPI/GPM), sidi adalah peneguhan atas
 * baptisan, sehingga hanya anggota yang SUDAH dibaptis yang dapat disidi.
 */
class SakramenSidiController extends Controller
{
    public function index(Request $request)
    {
        $query = SakramenSidi::with(['anggotaJemaat.jemaat.klasis']);
        Wilayah::scopeRelasi($query, 'anggotaJemaat');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->whereHas('anggotaJemaat', fn ($sub) => $sub->where('nama_lengkap', 'like', "%{$search}%"))
                  ->orWhere('no_akta_sidi', 'like', "%{$search}%");
            });
        }

        if ($request->input('sumber') === 'historis') {
            $query->where('sumber', 'historis');
        } elseif ($request->input('sumber') === 'lengkapi') {
            $query->where('sumber', 'historis')->whereNull('no_akta_sidi');
        }

        $sidi = $query->latest('tanggal_sidi')->paginate(15)->withQueryString();

        return view('admin.sakramen.sidi.index', compact('sidi'));
    }

    public function create(Request $request)
    {
        // Anggota aktif yang belum sidi. Yang belum tercatat baptis hanya dapat dicatat sebagai data lama.
        $anggotaQuery = AnggotaJemaat::where('status_keanggotaan', 'Aktif')->doesntHave('dataSidi');
        Wilayah::scopeKolom($anggotaQuery, 'jemaat_id', null);

        $anggotaTanpaSidi = $anggotaQuery->with('jemaat:id,nama_jemaat')
            ->orderBy('nama_lengkap')
            ->get(['id', 'nama_lengkap', 'jemaat_id', 'tanggal_lahir', 'tanggal_baptis']);

        $anggotaTerpilih = $request->integer('anggota') ?: null;

        return view('admin.sakramen.sidi.create', compact('anggotaTanpaSidi', 'anggotaTerpilih'));
    }

    public function store(Request $request)
    {
        $lama = $request->boolean('data_lama');
        $data = $request->validate($this->aturan($lama) + [
            'anggota_jemaat_id' => 'required|exists:anggota_jemaat,id|unique:sakramen_sidi,anggota_jemaat_id',
        ], [
            'anggota_jemaat_id.unique' => 'Anggota ini sudah memiliki catatan sidi.',
        ]);
        $data['sumber'] = $lama ? 'historis' : 'baru';

        $anggota = AnggotaJemaat::findOrFail($data['anggota_jemaat_id']);
        Wilayah::pastikanJemaat($anggota->jemaat_id);

        if ($pesan = $this->cekUrutan($anggota, $data['tanggal_sidi'], $lama)) {
            return back()->withInput()->withErrors(['tanggal_sidi' => $pesan]);
        }

        DB::transaction(function () use ($data, $anggota) {
            SakramenSidi::create($data);
            $anggota->update([
                'tanggal_sidi' => $data['tanggal_sidi'],
                'tempat_sidi'  => $data['tempat_sidi'] ?? null,
            ]);
        });

        return redirect()->route('admin.sakramen.sidi.index')->with('success', ($data['sumber'] === 'historis' ? 'Data lama sidi ' : 'Peneguhan sidi ').$anggota->nama_lengkap.' berhasil dicatat.');
    }

    public function edit($id)
    {
        $sidi = $this->ambil($id);

        return view('admin.sakramen.sidi.edit', compact('sidi'));
    }

    public function update(Request $request, $id)
    {
        $sidi = $this->ambil($id);

        $data = $request->validate($this->aturan($sidi->data_lama, $sidi->id));

        $anggota = $sidi->anggotaJemaat;
        if ($anggota && ($pesan = $this->cekUrutan($anggota, $data['tanggal_sidi'], $sidi->data_lama))) {
            return back()->withInput()->withErrors(['tanggal_sidi' => $pesan]);
        }

        DB::transaction(function () use ($sidi, $data, $anggota) {
            $sidi->update($data);
            $anggota?->update([
                'tanggal_sidi' => $data['tanggal_sidi'],
                'tempat_sidi'  => $data['tempat_sidi'] ?? null,
            ]);
        });

        return redirect()->route('admin.sakramen.sidi.index')->with('success', 'Data sidi berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $sidi = $this->ambil($id);

        DB::transaction(function () use ($sidi) {
            // Catatan dihapus lebih dulu agar salinan di data anggota ikut kosong.
            $sidi->delete();
            $sidi->anggotaJemaat?->update(['tanggal_sidi' => null, 'tempat_sidi' => null]);
        });

        return redirect()->route('admin.sakramen.sidi.index')->with('success', 'Data sidi dihapus.');
    }

    public function cetakSurat($id)
    {
        $data = $this->ambil($id, ['anggotaJemaat.jemaat.klasis']);
        $setting = Setting::first();

        return view('admin.sakramen.cetak.sidi', compact('data', 'setting'));
    }

    /** Data lama boleh tanpa nomor akta, tempat, dan pendeta; peneguhan baru wajib lengkap. */
    private function aturan(bool $lama, ?int $abaikan = null): array
    {
        $wajib = $lama ? 'nullable' : 'required';

        return [
            'no_akta_sidi'    => [$wajib, 'string', 'max:100', Rule::unique('sakramen_sidi', 'no_akta_sidi')->ignore($abaikan)],
            'tanggal_sidi'    => 'required|date|before_or_equal:today',
            'tempat_sidi'     => $wajib.'|string|max:150',
            'pendeta_pelayan' => $wajib.'|string|max:150',
        ];
    }

    /**
     * Validasi urutan: lahir <= baptis <= sidi. Mengembalikan pesan bila tidak valid.
     * Data lama boleh belum memiliki catatan baptis (pendataan awal sering tidak lengkap).
     */
    private function cekUrutan(AnggotaJemaat $anggota, string $tanggalSidi, bool $lama = false): ?string
    {
        $sidi = Carbon::parse($tanggalSidi);

        if (! $anggota->tanggal_baptis) {
            if ($lama) {
                return $anggota->tanggal_lahir && Carbon::parse($anggota->tanggal_lahir)->gt($sidi) ? 'Tanggal sidi tidak boleh sebelum tanggal lahir.' : null;
            }

            return 'Anggota ini belum tercatat dibaptis. Catat baptisannya terlebih dahulu sebelum peneguhan sidi.';
        }
        if (Carbon::parse($anggota->tanggal_baptis)->gt($sidi)) {
            return 'Tanggal sidi tidak boleh sebelum tanggal baptis ('.Carbon::parse($anggota->tanggal_baptis)->format('d/m/Y').').';
        }
        if ($anggota->tanggal_lahir && Carbon::parse($anggota->tanggal_lahir)->gt($sidi)) {
            return 'Tanggal sidi tidak boleh sebelum tanggal lahir.';
        }

        return null;
    }

    private function ambil($id, array $with = ['anggotaJemaat']): SakramenSidi
    {
        $sidi = SakramenSidi::with($with)->findOrFail($id);
        Wilayah::pastikanJemaat(optional($sidi->anggotaJemaat)->jemaat_id);

        return $sidi;
    }
}
