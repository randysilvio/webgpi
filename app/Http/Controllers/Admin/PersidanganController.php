<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RisalahSidang;
use App\Support\Wilayah;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Arsip risalah persidangan gerejawi (Jemaat, Klasis, Sinode).
 * Keputusan Sidang Sinode terbuka untuk dibaca semua wilayah; risalah klasis
 * dapat dibaca jemaat-jemaat di klasis tersebut.
 */
class PersidanganController extends Controller
{
    public function index(Request $request)
    {
        $query = RisalahSidang::query();
        $this->scopeBaca($query);

        if ($request->filled('tingkat')) {
            $query->where('tingkat_sidang', $request->tingkat);
        }
        if ($request->filled('search')) {
            $query->where('judul_sidang', 'like', '%'.$request->search.'%');
        }

        $sidangs = $query->with(['klasis:id,nama_klasis', 'jemaat:id,nama_jemaat'])
            ->latest('tanggal_sidang')->paginate(15)->withQueryString();
        $tingkatPilihan = $this->tingkatYangBoleh();

        // Pengguna sinode memilih klasis/jemaat pemilik risalah tingkat Klasis/Jemaat.
        $pilihWilayah = Wilayah::level() === 'sinode';
        $daftarKlasis = $pilihWilayah ? Wilayah::daftarKlasis() : collect();
        $daftarJemaat = $pilihWilayah ? Wilayah::daftarJemaat() : collect();

        return view('admin.tata_gereja.sidang.index', compact('sidangs', 'tingkatPilihan', 'pilihWilayah', 'daftarKlasis', 'daftarJemaat'));
    }

    public function store(Request $request)
    {
        $boleh = $this->tingkatYangBoleh();

        $data = $request->validate([
            'judul_sidang'        => 'required|string|max:255',
            'tanggal_sidang'      => 'required|date',
            'tingkat_sidang'      => 'required|in:'.implode(',', $boleh),
            'ringkasan_keputusan' => 'nullable|string',
            'file_risalah'        => 'nullable|file|mimes:pdf|max:10240',
            'klasis_id'           => 'nullable|exists:klasis,id',
            'jemaat_id'           => 'nullable|exists:jemaat,id',
        ]);

        if (Wilayah::level() === 'sinode') {
            // Sinode mengarsipkan atas nama klasis/jemaat yang dipilih.
            if ($data['tingkat_sidang'] === 'Klasis' && empty($data['klasis_id'])) {
                return back()->withInput()->withErrors(['klasis_id' => 'Pilih klasis pemilik risalah sidang klasis.']);
            }
            if ($data['tingkat_sidang'] === 'Jemaat') {
                if (empty($data['jemaat_id'])) {
                    return back()->withInput()->withErrors(['jemaat_id' => 'Pilih jemaat pemilik risalah sidang jemaat.']);
                }
                $data['klasis_id'] = Wilayah::klasisDariJemaat((int) $data['jemaat_id']);
            }
            $wilayah = ['klasis_id' => $data['klasis_id'] ?? null, 'jemaat_id' => $data['jemaat_id'] ?? null];
        } else {
            $wilayah = Wilayah::wilayahPencatat();
        }
        $data['klasis_id'] = $data['tingkat_sidang'] === 'Sinode' ? null : $wilayah['klasis_id'];
        $data['jemaat_id'] = $data['tingkat_sidang'] === 'Jemaat' ? $wilayah['jemaat_id'] : null;

        if ($request->hasFile('file_risalah')) {
            $data['file_risalah'] = $request->file('file_risalah')->store('risalah_sidang', 'public');
        }

        RisalahSidang::create($data);

        return back()->with('success', 'Risalah sidang berhasil diarsipkan.');
    }

    public function destroy(RisalahSidang $sidang)
    {
        Wilayah::pastikanRekaman($sidang);

        if ($sidang->file_risalah) {
            Storage::disk('public')->delete($sidang->file_risalah);
        }
        $sidang->delete();

        return back()->with('success', 'Arsip risalah sidang dihapus.');
    }

    /** Tingkat sidang yang boleh diarsipkan sesuai tingkat pengguna. */
    private function tingkatYangBoleh(): array
    {
        return match (Wilayah::level()) {
            'sinode' => ['Sinode', 'Klasis', 'Jemaat'],
            'klasis' => ['Klasis'],
            'jemaat' => ['Jemaat'],
            default  => [],
        };
    }

    private function scopeBaca(Builder $query): void
    {
        $level = Wilayah::level();
        if ($level === 'sinode') {
            return;
        }
        if ($level === 'none') {
            $query->whereRaw('1 = 0');
            return;
        }

        $klasisId = Wilayah::klasisId();
        $jemaatId = Wilayah::jemaatId();

        $query->where(function (Builder $q) use ($level, $klasisId, $jemaatId) {
            $q->where('tingkat_sidang', 'Sinode')
              ->orWhere(fn ($k) => $k->where('tingkat_sidang', 'Klasis')->where('klasis_id', $klasisId));

            if ($level === 'klasis') {
                $q->orWhere(fn ($j) => $j->where('tingkat_sidang', 'Jemaat')->where('klasis_id', $klasisId));
            } else {
                $q->orWhere(fn ($j) => $j->where('tingkat_sidang', 'Jemaat')->where('jemaat_id', $jemaatId));
            }
        });
    }
}
