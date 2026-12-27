<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SuratMasuk;
use App\Support\Wilayah;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Agenda Surat Masuk + Lembar Disposisi.
 * Alur: surat diterima → diagendakan (nomor agenda otomatis) → didisposisi
 * pimpinan ke bidang/pejabat terkait beserta instruksinya.
 */
class SuratMasukController extends Controller
{
    public const TUJUAN_DISPOSISI = [
        'Ketua Sinode', 'Sekretaris Umum', 'Bendahara',
        'Bidang 1 (Pelayanan & Pendidikan)', 'Bidang 2 (Keuangan & Pembangunan)',
        'Bidang 3 (Organisasi)', 'Bidang 4 (Kominfo)',
        'Ketua Klasis', 'Sekretaris Klasis', 'Ketua Majelis Jemaat', 'Sekretaris Jemaat', 'Arsip',
    ];

    public function index(Request $request)
    {
        $query = SuratMasuk::with('pendisposisi:id,name');
        Wilayah::scopeKolom($query);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('perihal', 'like', "%{$search}%")
                  ->orWhere('no_surat', 'like', "%{$search}%")
                  ->orWhere('asal_surat', 'like', "%{$search}%")
                  ->orWhere('no_agenda', 'like', "%{$search}%");
            });
        }
        if ($request->status === 'menunggu') {
            $query->whereNull('status_disposisi');
        } elseif ($request->status === 'selesai') {
            $query->whereNotNull('status_disposisi');
        }

        $surats = $query->latest('tanggal_terima')->latest('id')->paginate(15)->withQueryString();
        $tujuanDisposisi = self::TUJUAN_DISPOSISI;

        return view('admin.e_office.surat_masuk.index', compact('surats', 'tujuanDisposisi'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'no_surat'       => 'required|string|max:255',
            'tanggal_surat'  => 'required|date|before_or_equal:today',
            'tanggal_terima' => 'required|date|after_or_equal:tanggal_surat|before_or_equal:today',
            'asal_surat'     => 'required|string|max:255',
            'perihal'        => 'required|string|max:255',
            'sifat_surat'    => 'required|in:Biasa,Penting,Segera,Rahasia',
            'ringkasan'      => 'nullable|string',
            'file_surat'     => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ], [
            'tanggal_terima.after_or_equal' => 'Tanggal terima tidak boleh sebelum tanggal surat.',
        ]);

        $data = array_merge($data, Wilayah::wilayahPencatat());
        unset($data['file_surat']);

        if ($request->hasFile('file_surat')) {
            $data['file_path'] = $request->file('file_surat')->store('surat_masuk', 'privat');
        }

        $surat = DB::transaction(function () use ($data) {
            // Nomor agenda berurutan per tahun: SM-2026-0001
            $tahun = now()->year;
            $terakhir = SuratMasuk::where('no_agenda', 'like', "SM-{$tahun}-%")->lockForUpdate()->max('no_agenda');
            $urut = $terakhir ? ((int) substr($terakhir, -4)) + 1 : 1;
            $data['no_agenda'] = sprintf('SM-%d-%04d', $tahun, $urut);

            return SuratMasuk::create($data);
        });

        return redirect()->route('admin.e-office.surat-masuk.index')->with('success', "Surat masuk diagendakan dengan nomor {$surat->no_agenda}.");
    }

    public function disposisi(Request $request, SuratMasuk $surat)
    {
        Wilayah::pastikanRekaman($surat);

        $data = $request->validate([
            'disposisi_kepada'  => 'required|string|max:255',
            'disposisi_catatan' => 'nullable|string|max:2000',
        ]);

        $surat->update($data + [
            'status_disposisi' => 'Sudah',
            'disposisi_oleh'   => Auth::id(),
            'disposisi_at'     => now(),
        ]);

        return back()->with('success', "Surat {$surat->no_agenda} didisposisikan kepada {$data['disposisi_kepada']}.");
    }

    public function destroy(SuratMasuk $surat)
    {
        Wilayah::pastikanRekaman($surat);

        if ($surat->file_path) {
            \App\Support\BerkasPrivat::hapus($surat->file_path);
        }
        $surat->delete();

        return back()->with('success', 'Arsip surat masuk dihapus.');
    }
}
