<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AnggotaJemaat;
use App\Models\SakramenBaptis;
use App\Models\Setting;
use App\Support\Wilayah;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SakramenBaptisController extends Controller
{
    public function index(Request $request)
    {
        $query = SakramenBaptis::with(['anggotaJemaat.jemaat.klasis']);
        Wilayah::scopeRelasi($query, 'anggotaJemaat');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->whereHas('anggotaJemaat', fn ($sub) => $sub->where('nama_lengkap', 'like', "%{$search}%"))
                  ->orWhere('no_akta_baptis', 'like', "%{$search}%");
            });
        }

        if ($request->input('sumber') === 'historis') {
            $query->where('sumber', 'historis');
        } elseif ($request->input('sumber') === 'lengkapi') {
            $query->where('sumber', 'historis')->whereNull('no_akta_baptis');
        }

        $baptis = $query->latest('tanggal_baptis')->paginate(15)->withQueryString();

        return view('admin.sakramen.baptis.index', compact('baptis'));
    }

    public function create(Request $request)
    {
        $anggotaQuery = AnggotaJemaat::where('status_keanggotaan', 'Aktif')->doesntHave('dataBaptis');
        Wilayah::scopeKolom($anggotaQuery, 'jemaat_id', null);

        $anggotaTanpaBaptis = $anggotaQuery->with('jemaat:id,nama_jemaat')
            ->orderBy('nama_lengkap')
            ->get(['id', 'nama_lengkap', 'jemaat_id', 'tanggal_lahir']);

        // Mendukung pintasan dari halaman detail anggota: ?anggota=ID
        $anggotaTerpilih = $request->integer('anggota') ?: null;

        return view('admin.sakramen.baptis.create', compact('anggotaTanpaBaptis', 'anggotaTerpilih'));
    }

    public function store(Request $request)
    {
        $lama = $request->boolean('data_lama');
        $data = $request->validate($this->aturan($lama) + [
            'anggota_jemaat_id' => 'required|exists:anggota_jemaat,id|unique:sakramen_baptis,anggota_jemaat_id',
        ], [
            'anggota_jemaat_id.unique' => 'Anggota ini sudah memiliki catatan baptisan.',
        ]);
        $data['sumber'] = $lama ? 'historis' : 'baru';

        $anggota = AnggotaJemaat::findOrFail($data['anggota_jemaat_id']);
        Wilayah::pastikanJemaat($anggota->jemaat_id);

        if ($anggota->tanggal_lahir && Carbon::parse($anggota->tanggal_lahir)->gt($data['tanggal_baptis'])) {
            return back()->withInput()->withErrors(['tanggal_baptis' => 'Tanggal baptis tidak boleh sebelum tanggal lahir ('.Carbon::parse($anggota->tanggal_lahir)->format('d/m/Y').').']);
        }

        DB::transaction(function () use ($data, $anggota) {
            SakramenBaptis::create($data);
            $anggota->update([
                'tanggal_baptis' => $data['tanggal_baptis'],
                'tempat_baptis'  => $data['tempat_baptis'] ?? null,
            ]);
        });

        return redirect()->route('admin.sakramen.baptis.index')->with('success', ($data['sumber'] === 'historis' ? 'Data lama baptisan ' : 'Data baptisan ').$anggota->nama_lengkap.' berhasil dicatat.');
    }

    public function edit($id)
    {
        $baptis = $this->ambil($id);

        return view('admin.sakramen.baptis.edit', compact('baptis'));
    }

    public function update(Request $request, $id)
    {
        $baptis = $this->ambil($id);

        $data = $request->validate($this->aturan($baptis->data_lama, $baptis->id));

        $anggota = $baptis->anggotaJemaat;
        if ($anggota && $anggota->tanggal_lahir && Carbon::parse($anggota->tanggal_lahir)->gt($data['tanggal_baptis'])) {
            return back()->withInput()->withErrors(['tanggal_baptis' => 'Tanggal baptis tidak boleh sebelum tanggal lahir.']);
        }
        // Sidi adalah peneguhan baptisan: baptis tidak boleh digeser melewati tanggal sidi.
        if ($anggota && $anggota->tanggal_sidi && Carbon::parse($data['tanggal_baptis'])->gt(Carbon::parse($anggota->tanggal_sidi))) {
            return back()->withInput()->withErrors(['tanggal_baptis' => 'Tanggal baptis tidak boleh setelah tanggal sidi ('.Carbon::parse($anggota->tanggal_sidi)->format('d/m/Y').').']);
        }

        DB::transaction(function () use ($baptis, $data, $anggota) {
            $baptis->update($data);
            $anggota?->update([
                'tanggal_baptis' => $data['tanggal_baptis'],
                'tempat_baptis'  => $data['tempat_baptis'] ?? null,
            ]);
        });

        return redirect()->route('admin.sakramen.baptis.index')->with('success', 'Data baptisan berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $baptis = $this->ambil($id);

        if ($baptis->anggotaJemaat && $baptis->anggotaJemaat->dataSidi) {
            return back()->with('error', 'Tidak dapat menghapus: anggota ini sudah memiliki catatan Sidi. Hapus/koreksi catatan Sidi terlebih dahulu.');
        }

        DB::transaction(function () use ($baptis) {
            // Catatan dihapus lebih dulu agar salinan di data anggota ikut kosong.
            $baptis->delete();
            $baptis->anggotaJemaat?->update(['tanggal_baptis' => null, 'tempat_baptis' => null]);
        });

        return redirect()->route('admin.sakramen.baptis.index')->with('success', 'Data baptisan berhasil dihapus.');
    }

    public function cetakSurat($id)
    {
        $data = $this->ambil($id, ['anggotaJemaat.jemaat.klasis', 'anggotaJemaat.ayah', 'anggotaJemaat.ibu']);
        $setting = Setting::first();

        return view('admin.sakramen.cetak.baptis', compact('data', 'setting'));
    }

    /** Data lama boleh tanpa nomor akta, tempat, dan pendeta; pelayanan baru wajib lengkap. */
    private function aturan(bool $lama, ?int $abaikan = null): array
    {
        $wajib = $lama ? 'nullable' : 'required';

        return [
            'no_akta_baptis'  => [$wajib, 'string', 'max:100', Rule::unique('sakramen_baptis', 'no_akta_baptis')->ignore($abaikan)],
            'tanggal_baptis'  => 'required|date|before_or_equal:today',
            'tempat_baptis'   => $wajib.'|string|max:150',
            'pendeta_pelayan' => $wajib.'|string|max:150',
        ];
    }

    /** Ambil data baptis sekaligus memastikan berada dalam wilayah pengguna. */
    private function ambil($id, array $with = ['anggotaJemaat']): SakramenBaptis
    {
        $baptis = SakramenBaptis::with($with)->findOrFail($id);
        Wilayah::pastikanJemaat(optional($baptis->anggotaJemaat)->jemaat_id);

        return $baptis;
    }
}
