<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MutasiPendeta;
use App\Models\Pegawai;
use App\Models\Klasis;
use App\Models\Jemaat;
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
    public function create(Pegawai $pegawai)
    {
        $klasisOptions = Klasis::orderBy('nama_klasis')->pluck('nama_klasis', 'id');
        $jemaatOptions = Jemaat::orderBy('nama_jemaat')->pluck('nama_jemaat', 'id');
        
        $asalKlasisId = $pegawai->klasis_id;
        $asalJemaatId = $pegawai->jemaat_id;

        return view('admin.mutasi.create', compact(
            'pegawai',
            'klasisOptions',
            'jemaatOptions',
            'asalKlasisId',
            'asalJemaatId'
        ));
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
        $keluarLayanan = in_array($jenis, MutasiPendeta::JENIS_KELUAR_LAYANAN, true);
        if (in_array($jenis, ['Emeritus', 'Pensiun'], true)) {
            // Emeritus khusus pendeta, Pensiun untuk pegawai lain.
            $validatedData['jenis_mutasi'] = $jenis = $pegawai->statusPurnabakti();
        }

        if (! $keluarLayanan) {
            // Klasis tujuan diturunkan dari jemaat tujuan agar tidak pernah bertentangan.
            if (! empty($validatedData['tujuan_jemaat_id'])) {
                $klasisJemaat = \App\Support\Wilayah::klasisDariJemaat((int) $validatedData['tujuan_jemaat_id']);
                if (! empty($validatedData['tujuan_klasis_id']) && (int) $validatedData['tujuan_klasis_id'] !== $klasisJemaat) {
                    return back()->withInput()->withErrors(['tujuan_jemaat_id' => 'Jemaat tujuan tidak berada di Klasis tujuan yang dipilih.']);
                }
                $validatedData['tujuan_klasis_id'] = $klasisJemaat;
            }
            if (empty($validatedData['tujuan_klasis_id']) && empty($validatedData['tujuan_jemaat_id']) && $pegawai->jenis_pegawai === 'Pendeta') {
                return back()->withInput()->withErrors(['tujuan_jemaat_id' => 'Tentukan Klasis/Jemaat tujuan penempatan.']);
            }
            if ((int) $validatedData['tujuan_jemaat_id'] === (int) $pegawai->jemaat_id && (int) $validatedData['tujuan_klasis_id'] === (int) $pegawai->klasis_id) {
                return back()->withInput()->withErrors(['tujuan_jemaat_id' => 'Tujuan mutasi sama dengan penempatan saat ini.']);
            }
        } else {
            $validatedData['tujuan_klasis_id'] = null;
            $validatedData['tujuan_jemaat_id'] = null;
        }

        DB::beginTransaction();
        try {
            $mutasi = MutasiPendeta::create($validatedData);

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
                    foreach ($keluarga as $k) {
                        $k->update(['jemaat_id' => $tujuanJemaatId, 'tanggal_masuk_jemaat' => $mutasi->tanggal_efektif ?? now()->toDateString()]);
                    }
                    $catatanKeluarga = ' '.$keluarga->count().' anggota keluarga pendeta ikut dipindahkan ke jemaat tujuan.';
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
                             ->with('success', 'Arsip mutasi dan penyesuaian wilayah kedinasan personel berhasil diproses.'.$catatanKeluarga);
                             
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
                            ->each(fn ($k) => $k->update(['jemaat_id' => $mutasi->asal_jemaat_id]))
                            ->count();
                        if ($jumlah) {
                            $catatan = ' '.$jumlah.' anggota keluarga pendeta dikembalikan ke jemaat asal.';
                        }
                    }
                }
                $mutasi->delete();
                return $catatan;
            });
            return redirect()->route('admin.mutasi.index')->with('success', 'Mutasi dibatalkan; penempatan dan status personel dikembalikan seperti sebelum mutasi.'.$catatan);
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Gagal menghapus mutasi.');
        }
    }
}