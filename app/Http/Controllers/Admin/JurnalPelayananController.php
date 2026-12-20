<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JurnalPelayanan;
use App\Models\Jemaat;
use App\Models\AnggotaJemaat;
use Illuminate\Validation\Rule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use App\Support\Wilayah;

class JurnalPelayananController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        $user = Auth::user();
        $query = JurnalPelayanan::with(['jemaat.klasis', 'pendeta'])->latest('tanggal_kegiatan');

        // Penyekatan data berjenjang: sinode semua, klasis jemaat bawahannya, pendeta jemaat tempat bertugas.
        if (Wilayah::level() === 'none') {
            return redirect()->route('admin.dashboard')->with('error', 'Akun Anda belum ditugaskan pada Jemaat/Klasis manapun.');
        }
        Wilayah::scopeKolom($query, 'jemaat_id', null);

        // Filter Kategori
        if ($request->filled('kategori')) {
            if ($request->kategori === 'penggembalaan') {
                $query->whereIn('kategori', array_keys(JurnalPelayanan::PENGGEMBALAAN));
            } else {
                $query->where('kategori', $request->kategori);
            }
        }
        if (JurnalPelayanan::adaKolomAnggota()) {
            $query->with('anggota:id,nama_lengkap');
            if ($request->filled('anggota')) {
                $query->where('anggota_jemaat_id', $request->integer('anggota'));
            }
        }

        $jurnals = $query->paginate(15)->withQueryString();
        return view('admin.jurnal.index', compact('jurnals'));
    }

    public function create()
    {
        $user = Auth::user();
        
        // HANYA Pendeta yang sedang bertugas yang boleh mengisi jurnal
        if (!$user->hasRole('Pendeta') || !$user->pegawai || !$user->pegawai->jemaat_id) {
            return redirect()->route('admin.jurnal.index')->with('error', 'Hanya Pendeta yang memiliki SK Penempatan yang diizinkan mengisi Jurnal Pelayanan.');
        }

        $jemaat = Jemaat::find($user->pegawai->jemaat_id);
        $anggotas = JurnalPelayanan::adaKolomAnggota()
            ? AnggotaJemaat::where('jemaat_id', $jemaat->id)->where('status_keanggotaan', 'Aktif')->orderBy('nama_lengkap')->get(['id', 'nama_lengkap', 'sektor_pelayanan'])
            : collect();
        $dipilih = request()->integer('anggota') ?: null;

        return view('admin.jurnal.create', compact('jemaat', 'anggotas', 'dipilih'));
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        
        if (!$user->hasRole('Pendeta') || !$user->pegawai || !$user->pegawai->jemaat_id) {
            return back()->with('error', 'Akses Ditolak: hanya Pendeta yang bertugas pada sebuah Jemaat yang dapat mengisi jurnal.');
        }

        $validated = $request->validate([
            'kategori' => ['required', 'string', 'max:100', Rule::in(array_keys(JurnalPelayanan::semuaKategori()))],
            'anggota_jemaat_id' => ['nullable', 'integer', Rule::exists('anggota_jemaat', 'id')->where('jemaat_id', $user->pegawai->jemaat_id)],
            'rahasia' => 'nullable|boolean',
            'tanggal_kegiatan' => 'required|date|before_or_equal:today',
            'konteks_situasi' => 'required|string|max:10000',
            'tindak_lanjut' => 'nullable|string|max:5000',
        ]);

        if (JurnalPelayanan::kategoriPenggembalaan($validated['kategori']) && empty($validated['anggota_jemaat_id'])) {
            return back()->withInput()->withErrors(['anggota_jemaat_id' => 'Catatan penggembalaan harus menyebut anggota yang digembalakan.']);
        }

        try {
            $tambahan = JurnalPelayanan::adaKolomAnggota() ? [
                'anggota_jemaat_id' => $validated['anggota_jemaat_id'] ?? null,
                // Penggembalaan selalu rahasia (PK 1 Pasal 3 ayat 3b).
                'rahasia' => JurnalPelayanan::kategoriPenggembalaan($validated['kategori']) || $request->boolean('rahasia'),
            ] : [];

            JurnalPelayanan::create($tambahan + [
                'jemaat_id' => $user->pegawai->jemaat_id,     // Kunci ke Jemaat saat ini
                'pegawai_id' => $user->pegawai->id,           // Kunci ke Pendeta penulis
                'kategori' => $validated['kategori'],
                'tanggal_kegiatan' => $validated['tanggal_kegiatan'],
                'konteks_situasi' => $validated['konteks_situasi'],
                'tindak_lanjut' => $validated['tindak_lanjut'] ?? null,
            ]);

            if ($request->expectsJson()) {
                return response()->json(['ok' => true]);
            }

            return redirect()->route('admin.jurnal.index')->with('success', 'Dokumen Jurnal Pelayanan berhasil diarsipkan ke Pangkalan Data Jemaat.');
        } catch (\Exception $e) {
            Log::error('Error Jurnal Pelayanan: ' . $e->getMessage());
            return back()->withInput()->with('error', 'Terjadi kesalahan sistem administrasi.');
        }
    }

    public function show(JurnalPelayanan $jurnal)
    {
        Wilayah::pastikanJemaat($jurnal->jemaat_id);
        abort_unless($jurnal->bolehDibaca(), 403, 'Catatan penggembalaan ini rahasia; hanya dapat dibaca pendeta yang melayani jemaat tersebut.');
        if (JurnalPelayanan::adaKolomAnggota()) {
            $jurnal->load('anggota:id,nama_lengkap');
        }

        return view('admin.jurnal.show', compact('jurnal'));
    }
}