<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AnggotaJemaat;
use App\Models\MutasiPendeta;
use App\Models\RiwayatAnggota;
use App\Models\Pegawai;
use App\Models\Klasis;
use App\Models\Jemaat;
use App\Models\UsulanMutasi;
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
        ]);
        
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

        DB::beginTransaction();
        try {
            $mutasi = MutasiPendeta::create($validatedData);
            $usulan?->update(['status' => 'Ditetapkan', 'mutasi_id' => $mutasi->id, 'diputuskan_oleh' => Auth::id(), 'diputuskan_pada' => now()]);

            $tujuanKlasisId = $mutasi->tujuan_klasis_id;
            $tujuanJemaatId = $mutasi->tujuan_jemaat_id;
            
            $penempatan = [
                'klasis_id' => $tujuanKlasisId,
                'jemaat_id' => $tujuanJemaatId,
            ];
            if ($keluarLayanan) {
                $penempatan['status_aktif'] = $jenis;
            }

            // Update penempatan di tabel pegawai
            $pegawai->update($penempatan);

            // Keluarga pendeta (kategori "Keluarga Pendeta") ikut pindah ke jemaat penempatan baru.
            $keluarga = \App\Models\AnggotaJemaat::where('pegawai_id', $pegawai->id)
                ->where('kategori_keanggotaan', 'Keluarga Pendeta')
                ->whereIn('status_keanggotaan', ['Aktif', 'Tidak Aktif'])
                ->get();
            $catatanKeluarga = '';
            if ($keluarga->isNotEmpty()) {
                if (! $keluarLayanan && $tujuanJemaatId) {
                    $ikut = $keluarga->filter(fn ($k) => (int) $k->jemaat_id !== (int) $tujuanJemaatId);
                    foreach ($ikut as $k) {
                        // Sektor dan unit jemaat lama tidak berlaku di jemaat baru.
                        $k->update(['jemaat_id' => $tujuanJemaatId, 'sektor_pelayanan' => null, 'unit_pelayanan' => null,
                            'tanggal_masuk_jemaat' => $mutasi->tanggal_efektif ?? now()->toDateString()]);
                    }
                    if ($ikut->isNotEmpty()) {
                        $catatanKeluarga = ' '.$ikut->count().' anggota keluarga pendeta ikut dipindahkan ke jemaat tujuan; sektor dan unitnya ditentukan di jemaat baru.';
                    }
                } else {
                    $catatanKeluarga = ' Tinjau kategori '.$keluarga->count().' anggota keluarga pendeta yang masih tercatat di jemaat lama.';
                }
            }

            // Update penempatan di tabel users (Akses Login)
            if ($pegawai->user) {
                $pegawai->user->update([
                    'klasis_id' => $tujuanKlasisId,
                    'jemaat_id' => $tujuanJemaatId,
                ]);
            }
            // Aturan akses sama dengan form edit pegawai (lihat Pegawai::STATUS_NONAKTIF).
            $pegawai->sinkronAksesLogin();

            DB::commit();
            
            return redirect()->route('admin.kepegawaian.pegawai.show', $pegawai->id)
                             ->with('success', 'Arsip mutasi dan penyesuaian wilayah kedinasan personel berhasil diproses.'.$catatanKeluarga)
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

        $mutasi->update($validatedData);

        return redirect()->route('admin.mutasi.show', $mutasi->id)->with('success', 'Data historis SK Mutasi berhasil dikoreksi.');
    }

    /** Sektor, unit, dan tanggal masuk warga sebelum ikut pindah lewat mutasi ini, dari riwayat perubahannya. */
    private function dataSebelumPindah(AnggotaJemaat $warga, MutasiPendeta $mutasi): array
    {
        if (! RiwayatAnggota::tersedia()) {
            return [];
        }
        $pindah = RiwayatAnggota::where('anggota_jemaat_id', $warga->id)->where('aksi', 'diubah')
            ->where('created_at', '>=', $mutasi->created_at)->latest('id')->get()
            ->first(fn ($r) => (int) ($r->perubahan['jemaat_id'][0] ?? 0) === (int) $mutasi->asal_jemaat_id
                && (int) ($r->perubahan['jemaat_id'][1] ?? 0) === (int) $mutasi->tujuan_jemaat_id);

        // Mutasi lama (sebelum sektor dikosongkan) tidak mencatat perubahan sektor: nilainya dibiarkan.
        $lama = [];
        foreach (['sektor_pelayanan', 'unit_pelayanan', 'tanggal_masuk_jemaat'] as $kolom) {
            if (isset($pindah->perubahan[$kolom])) {
                $lama[$kolom] = $pindah->perubahan[$kolom][0];
            }
        }

        return $lama;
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
            $catatan = DB::transaction(function () use ($mutasi) {
                $catatan = '';
                if ($pegawai = $mutasi->pegawai) {
                    $pemulihan = [
                        'klasis_id' => $mutasi->asal_klasis_id,
                        'jemaat_id' => $mutasi->asal_jemaat_id,
                    ];
                    // Mutasi keluar layanan (Emeritus/Pensiun/Keluar/Meninggal) mengubah status: kembalikan.
                    if ($mutasi->keluarLayanan()) {
                        $pemulihan['status_aktif'] = $mutasi->status_aktif_sebelum ?: 'Aktif';
                    }
                    $pegawai->update($pemulihan);
                    $pegawai->user?->update([
                        'klasis_id' => $mutasi->asal_klasis_id,
                        'jemaat_id' => $mutasi->asal_jemaat_id,
                    ]);
                    $pegawai->sinkronAksesLogin();

                    // Keluarga pendeta yang ikut pindah ke jemaat tujuan dikembalikan ke jemaat asal.
                    if (! $mutasi->keluarLayanan() && $mutasi->tujuan_jemaat_id && $mutasi->asal_jemaat_id) {
                        $jumlah = \App\Models\AnggotaJemaat::where('pegawai_id', $pegawai->id)
                            ->where('kategori_keanggotaan', 'Keluarga Pendeta')
                            ->where('jemaat_id', $mutasi->tujuan_jemaat_id)
                            ->get()
                            ->each(fn ($k) => $k->update(['jemaat_id' => $mutasi->asal_jemaat_id] + $this->dataSebelumPindah($k, $mutasi)))
                            ->count();
                        if ($jumlah) {
                            $catatan = ' '.$jumlah.' anggota keluarga pendeta dikembalikan ke jemaat asal.';
                        }
                    }
                }
                // Usulan MPK yang ditetapkan lewat SK ini kembali menunggu keputusan.
                if ($mutasi->usulan_mutasi_id && Sirkulasi::siap()) {
                    UsulanMutasi::whereKey($mutasi->usulan_mutasi_id)->update(['status' => 'Diusulkan', 'mutasi_id' => null, 'diputuskan_oleh' => null, 'diputuskan_pada' => null]);
                    $catatan .= ' Usulan MPK terkait kembali berstatus menunggu keputusan.';
                }
                $mutasi->delete();
                return $catatan;
            });
            return redirect()->route('admin.mutasi.index')->with('success', 'Mutasi dibatalkan; penempatan dan status personel dikembalikan seperti sebelum mutasi.'.$catatan)
                ->with('warning', implode(' ', \App\Support\JabatanOtomatis::ambilCatatan()) ?: null);
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Gagal menghapus mutasi.');
        }
    }
}