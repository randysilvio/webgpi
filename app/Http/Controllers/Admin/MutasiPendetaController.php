<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MutasiPendeta;
use App\Models\Pegawai;
use App\Models\Klasis;
use App\Models\Jemaat;
use App\Models\UsulanMutasi;
use App\Support\Penempatan;
use App\Support\Sirkulasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;

class MutasiPendetaController extends Controller
{
    // Hak akses diatur di routes/web.php melalui Akses::role('pegawai_kelola').

    /**
     * Tampilkan daftar semua riwayat mutasi personel.
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        
        $query = MutasiPendeta::with([
                    'pegawai',
                    'asalKlasis', 'asalJemaat',
                    'tujuanKlasis', 'tujuanJemaat'
                 ])->latest('tanggal_sk');

        // RBAC WILAYAH
        if ($user->hasRole('Admin Klasis') && $user->klasis_id) {
            $query->where(function($q) use ($user) {
                $q->where('asal_klasis_id', $user->klasis_id)
                  ->orWhere('tujuan_klasis_id', $user->klasis_id);
            });
        } elseif ($user->hasRole('Admin Jemaat') && $user->jemaat_id) {
            $query->where(function($q) use ($user) {
                $q->where('asal_jemaat_id', $user->jemaat_id)
                  ->orWhere('tujuan_jemaat_id', $user->jemaat_id);
            });
        }

        // FILTER PENCARIAN
        if ($request->filled('search')) {
            $searchTerm = '%' . $request->search . '%';
            $query->where(function($q) use ($searchTerm) {
                $q->where('nomor_sk', 'like', $searchTerm)
                  ->orWhereHas('pegawai', function($subQ) use ($searchTerm) {
                      $subQ->where('nama_lengkap', 'like', $searchTerm)
                           ->orWhere('nipg', 'like', $searchTerm);
                  });
            });
        }
        if ($request->filled('jenis_mutasi')) {
            $query->where('jenis_mutasi', $request->jenis_mutasi);
        }

        $mutasiHistory = $query->paginate(20)->appends($request->query());
        $jenisMutasiOptions = MutasiPendeta::select('jenis_mutasi')->distinct()->pluck('jenis_mutasi', 'jenis_mutasi');

        return view('admin.mutasi.index', compact('mutasiHistory', 'jenisMutasiOptions', 'request'));
    }

    /**
     * Form penambahan mutasi baru untuk spesifik Pegawai
     */
    public function create(Request $request, Pegawai $pegawai)
    {
        if ($menunggu = Penempatan::menunggu($pegawai)) {
            return redirect()->route('admin.mutasi.show', $menunggu->id)->with('warning', self::pesanMenunggu($menunggu));
        }
        // Menetapkan usulan MPK: isian diambil dari usulan (sedikit klik).
        $usulan = null;
        if ($request->filled('usulan') && Sirkulasi::siap()) {
            $usulan = UsulanMutasi::where('pegawai_id', $pegawai->id)->terbuka()->find($request->integer('usulan'));
        }

        return view('admin.mutasi.create', [
            'pegawai' => $pegawai->load(['klasis', 'jemaat']),
            'a' => Sirkulasi::analisa($pegawai),
            'usulan' => $usulan,
            'klasisList' => Klasis::orderBy('nama_klasis')->get(['id', 'nama_klasis']),
            'jemaatList' => Jemaat::orderBy('nama_jemaat')->get(['id', 'nama_jemaat', 'klasis_id']),
            'kosong' => Sirkulasi::jemaatTanpaPendeta()->pluck('id')->all(),
            'siap' => Sirkulasi::siap(),
            'penempatanSiap' => Penempatan::tersedia(),
            'jabatanLama' => Penempatan::jabatanDitinggalkan($pegawai, false),
            'jabatanSemua' => Penempatan::jabatanDitinggalkan($pegawai, true),
            'kmj' => \App\Models\StrukturOrganisasi::tersedia()
                ? \App\Models\StrukturOrganisasi::with(['pegawai', 'anggota'])->where('lingkup', 'jemaat')->where('badan', 'Majelis Jemaat')->where('jabatan', 'Ketua')->where('aktif', true)
                    ->get()->filter(fn ($s) => $s->nama && (int) $s->pegawai_id !== $pegawai->id)->mapWithKeys(fn ($s) => [$s->jemaat_id => $s->nama])
                : collect(),
        ]);
    }

    /**
     * Simpan Mutasi Baru dan Lakukan Update Wilayah pada Pegawai & User
     */
    public function store(Request $request, Pegawai $pegawai)
    {
        $validatedData = $request->validate([
            'tanggal_sk' => 'required|date',
            'nomor_sk' => 'required|string|max:255|unique:mutasi_pendeta,nomor_sk',
            'jenis_mutasi' => 'required|string|max:100',
            'asal_klasis_id' => 'nullable|exists:klasis,id',
            'asal_jemaat_id' => 'nullable|exists:jemaat,id',
            'tujuan_klasis_id' => 'nullable|exists:klasis,id',
            'tujuan_jemaat_id' => 'nullable|exists:jemaat,id',
            'tanggal_efektif' => 'nullable|date',
            'keterangan' => 'nullable|string',
            'alasan_khusus' => ['nullable', \Illuminate\Validation\Rule::in(config('kepegawaian.alasan_mutasi_khusus'))],
            'usulan_mutasi_id' => 'nullable|integer',
            'akhiri_jabatan' => 'nullable|boolean',
            'jadikan_kmj' => 'nullable|boolean',
            'tempat_ibadah' => ['nullable', fn ($k, $v, $gagal) => $v === 'tetap' || Jemaat::whereKey($v)->exists() ? null : $gagal('Jemaat tempat beribadah tidak ditemukan.')],
        ]);
        $tempatIbadah = $validatedData['tempat_ibadah'] ?? null;
        $akibat = ['akhiri_jabatan' => $request->boolean('akhiri_jabatan'), 'jadikan_kmj' => $request->boolean('jadikan_kmj')];
        unset($validatedData['tempat_ibadah'], $validatedData['akhiri_jabatan'], $validatedData['jadikan_kmj']);

        if ($menunggu = Penempatan::menunggu($pegawai)) {
            return back()->withInput()->with('error', self::pesanMenunggu($menunggu));
        }
        if ($pegawai->sudahNonaktif()) {
            return back()->withInput()->with('error', 'Pegawai ini sudah berstatus '.$pegawai->status_aktif.'. Ubah statusnya terlebih dahulu bila perlu dimutasi.');
        }

        $validatedData['pegawai_id'] = $pegawai->id;
        $validatedData['tanggal_efektif'] = $validatedData['tanggal_efektif'] ?? $validatedData['tanggal_sk'];
        $validatedData['status_aktif_sebelum'] = $pegawai->status_aktif;

        // Asal selalu diambil dari penempatan saat ini (bukan dari isian form).
        $validatedData['asal_klasis_id'] = $pegawai->klasis_id;
        $validatedData['asal_jemaat_id'] = $pegawai->jemaat_id;

        $jenis = ucfirst(strtolower($validatedData['jenis_mutasi']));
        if (in_array($validatedData['jenis_mutasi'], ['Penempatan Awal', 'Rutin'], true)) {
            $jenis = $validatedData['jenis_mutasi'] === 'Rutin' ? 'Reguler' : 'Penempatan Awal';
            $validatedData['jenis_mutasi'] = $jenis;
        }
        $keluarLayanan = in_array($jenis, MutasiPendeta::JENIS_KELUAR_LAYANAN, true);
        if (in_array($jenis, ['Emeritus', 'Pensiun'], true)) {
            // Emeritus khusus pendeta, Pensiun untuk pegawai lain.
            $validatedData['jenis_mutasi'] = $jenis = $pegawai->statusPurnabakti();
        }

        // Usulan MPK yang ditetapkan lewat SK ini.
        $usulan = null;
        if (! empty($validatedData['usulan_mutasi_id']) && Sirkulasi::siap()) {
            $usulan = UsulanMutasi::where('pegawai_id', $pegawai->id)->terbuka()->find($validatedData['usulan_mutasi_id']);
            if (! $usulan) {
                return back()->withInput()->with('error', 'Usulan mutasi tidak ditemukan atau sudah diputuskan.');
            }
        }
        unset($validatedData['usulan_mutasi_id']);

        if (! $keluarLayanan) {
            if ($jenis === 'Khusus' && empty($validatedData['alasan_khusus']) && Sirkulasi::siap()) {
                return back()->withInput()->withErrors(['alasan_khusus' => 'Mutasi khusus wajib menyebut alasannya (Penjelasan Pasal 10 ayat 4).']);
            }
            // Aturan Pasal 10–11 (masa tugas 2–4 tahun, persiapan pensiun) dan tujuan yang sah.
            $tmt = \Carbon\Carbon::parse($validatedData['tanggal_efektif']);
            $galat = SirkulasiController::periksaAturan($pegawai, Sirkulasi::analisa($pegawai, $tmt->copy()->startOfDay()), $jenis, $validatedData, $tmt);
            if ($galat) {
                return back()->withInput()->withErrors(isset($galat['jenis']) ? ['jenis_mutasi' => $galat['jenis']] : $galat);
            }
        } else {
            $validatedData['tujuan_klasis_id'] = null;
            $validatedData['tujuan_jemaat_id'] = null;
        }

        if ($jenis !== 'Khusus' || ! Sirkulasi::siap()) {
            unset($validatedData['alasan_khusus']);
        }
        if ($usulan) {
            $validatedData['usulan_mutasi_id'] = $usulan->id;
        }

        if (Penempatan::tersedia()) {
            $jemaatTujuan = $validatedData['tujuan_jemaat_id'] ?? null;
            $akibat['jadikan_kmj'] = $akibat['jadikan_kmj'] && $jemaatTujuan && $pegawai->jenis_pegawai === 'Pendeta';
            $akibat['menunggu'] = \Carbon\Carbon::parse($validatedData['tanggal_efektif'])->startOfDay()->isAfter(today());
            // Tempat beribadah ikut ke jemaat tujuan, kecuali petugas memilih lain.
            $akibat['jemaat_ibadah_id'] = $keluarLayanan || $tempatIbadah === 'tetap' ? null : ($tempatIbadah ?: $jemaatTujuan);
            if ($akibat['jadikan_kmj'] && ! $akibat['menunggu'] && ($lain = Penempatan::kmjLain((int) $jemaatTujuan, $pegawai))) {
                return back()->withInput()->withErrors(['jadikan_kmj' => 'Ketua Majelis Jemaat di jemaat tujuan masih '.$lain.'. Akhiri dulu jabatannya lewat SK mutasinya atau di Struktur Organisasi, atau hapus centang ini.']);
            }
            $validatedData += $akibat;
        }

        DB::beginTransaction();
        try {
            $mutasi = MutasiPendeta::create($validatedData);
            $usulan?->update(['status' => 'Ditetapkan', 'mutasi_id' => $mutasi->id, 'diputuskan_oleh' => Auth::id(), 'diputuskan_pada' => now()]);

            $catatan = $mutasi->menunggu ? '' : Penempatan::berlakukan($mutasi);

            DB::commit();
            
            return redirect()->route('admin.kepegawaian.pegawai.show', $pegawai->id)
                             ->with('success', $mutasi->menunggu
                                 ? 'SK mutasi disimpan dan mulai berlaku '.$mutasi->tanggal_efektif->translatedFormat('d F Y').'. Sampai tanggal itu penempatan pegawai tidak berubah.'
                                 : trim('SK mutasi disimpan dan langsung berlaku. '.$catatan))
                             ->with('warning', implode(' ', \App\Support\JabatanOtomatis::ambilCatatan()) ?: null);
                             
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Gagal simpan mutasi (Pegawai ID: {$pegawai->id}). Error: " . $e->getMessage());
            return redirect()->back()
                             ->with('error', 'Gagal memproses surat mutasi. Silakan coba lagi atau hubungi admin sistem.')
                             ->withInput();
        }
    }

    /**
     * Tampilkan detail dokumen Mutasi
     */
    public function show($id)
    {
        $mutasi = MutasiPendeta::with(['pegawai', 'asalKlasis', 'asalJemaat', 'tujuanKlasis', 'tujuanJemaat'])->findOrFail($id);
        
        return view('admin.mutasi.show', compact('mutasi'));
    }

    /**
     * Tampilkan Form Koreksi Data Historis Mutasi
     */
    public function edit($id)
    {
        $mutasi = MutasiPendeta::with('pegawai')->findOrFail($id);
        
        return view('admin.mutasi.edit', compact('mutasi'));
    }

    /**
     * Update data SK (Tanpa memicu trigger pemindahan lokasi, hanya mengubah label historis)
     */
    public function update(Request $request, $id)
    {
        $mutasi = MutasiPendeta::findOrFail($id);
        
        $validatedData = $request->validate([
            'nomor_sk' => 'required|string|max:255|unique:mutasi_pendeta,nomor_sk,' . $mutasi->id,
            'tanggal_sk' => 'required|date',
            'tanggal_efektif' => 'nullable|date',
            'keterangan' => 'nullable|string',
        ]);
        $mulai = \Carbon\Carbon::parse($validatedData['tanggal_efektif'] ?? $validatedData['tanggal_sk'])->startOfDay();
        if (! $mutasi->menunggu && $mulai->isAfter(today())) {
            return back()->withInput()->withErrors(['tanggal_efektif' => 'SK ini sudah berlaku. Untuk menundanya, batalkan SK ini lalu catat ulang dengan tanggal yang baru.']);
        }
        $validatedData['tanggal_efektif'] = $mulai->toDateString();

        $catatan = DB::transaction(function () use ($mutasi, $validatedData, $mulai) {
            $mutasi->update($validatedData);

            return $mutasi->menunggu && ! $mulai->isAfter(today()) ? 'SK mulai berlaku. '.Penempatan::berlakukan($mutasi) : '';
        });

        return redirect()->route('admin.mutasi.show', $mutasi->id)->with('success', trim('Data SK Mutasi berhasil dikoreksi. '.$catatan))
            ->with('warning', implode(' ', \App\Support\JabatanOtomatis::ambilCatatan()) ?: null);
    }

    private static function pesanMenunggu(MutasiPendeta $m): string
    {
        return 'Masih ada SK '.$m->nomor_sk.' yang mulai berlaku '.$m->tanggal_efektif->translatedFormat('d F Y').'. Batalkan SK itu dahulu bila ingin mencatat mutasi lain.';
    }

    /**
     * Membatalkan/Menghapus Mutasi
     */
    public function destroy($id)
    {
        $mutasi = MutasiPendeta::findOrFail($id);
        
        // Hanya mutasi terakhir yang boleh dibatalkan, dan penempatan dikembalikan ke asal.
        $terakhir = MutasiPendeta::where('pegawai_id', $mutasi->pegawai_id)
            ->orderByDesc('tanggal_sk')->orderByDesc('id')->value('id');
        if ((int) $terakhir !== (int) $mutasi->id) {
            return back()->with('error', 'Hanya mutasi terakhir yang dapat dibatalkan, agar riwayat penempatan tetap runtut.');
        }

        try {
            $menunggu = $mutasi->menunggu;
            $catatan = DB::transaction(fn () => Penempatan::batalkan($mutasi));

            return redirect()->route('admin.mutasi.index')->with('success', trim(($menunggu
                ? 'SK mutasi yang belum berlaku dibatalkan; penempatan pegawai tidak berubah. '
                : 'Mutasi dibatalkan; penempatan dan status personel dikembalikan seperti sebelum mutasi. ').$catatan))
                ->with('warning', implode(' ', \App\Support\JabatanOtomatis::ambilCatatan()) ?: null);
        } catch (\Exception $e) {
            report($e);

            return redirect()->back()->with('error', 'Gagal menghapus mutasi.');
        }
    }
}