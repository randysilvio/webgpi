<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SuratKeluar;
use App\Support\Wilayah;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class SuratKeluarController extends Controller
{
    public function index(Request $request)
    {
        $query = SuratKeluar::query();
        Wilayah::scopeKolom($query);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('perihal', 'like', "%{$search}%")
                  ->orWhere('no_surat', 'like', "%{$search}%")
                  ->orWhere('tujuan_surat', 'like', "%{$search}%");
            });
        }

        $surats = $query->latest('tanggal_surat')->latest('id')->paginate(15)->withQueryString();

        return view('admin.e_office.surat_keluar.index', compact('surats'));
    }

    public function store(Request $request)
    {
        $wilayah = Wilayah::wilayahPencatat();

        $data = $request->validate([
            // Nomor surat unik di dalam satu kantor (sinode / klasis / jemaat).
            'no_surat'      => ['required', 'string', 'max:255', Rule::unique('surat_keluar', 'no_surat')
                ->where(fn ($q) => $q->where('klasis_id', $wilayah['klasis_id'])->where('jemaat_id', $wilayah['jemaat_id']))],
            'tanggal_surat' => 'required|date',
            'tujuan_surat'  => 'required|string|max:255',
            'perihal'       => 'required|string|max:255',
            'sifat_surat'    => 'required|in:Biasa,Penting,Segera,Rahasia',
            'ringkasan'     => 'nullable|string',
            'file_surat'    => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ], [
            'no_surat.unique' => 'Nomor surat ini sudah dipakai di kantor Anda.',
        ]);

        unset($data['file_surat']);
        $data = array_merge($data, $wilayah);

        if ($request->hasFile('file_surat')) {
            $data['file_path'] = $request->file('file_surat')->store('surat_keluar', 'privat');
        }

        SuratKeluar::create($data);

        return back()->with('success', 'Surat keluar berhasil diarsipkan.');
    }

    public function destroy(SuratKeluar $surat_keluar)
    {
        Wilayah::pastikanRekaman($surat_keluar);

        if ($surat_keluar->file_path) {
            \App\Support\BerkasPrivat::hapus($surat_keluar->file_path);
        }
        $surat_keluar->delete();

        return back()->with('success', 'Arsip surat keluar dihapus.');
    }
}
