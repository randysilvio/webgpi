<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AnggotaJemaat;
use App\Models\Jemaat;
use App\Models\Klasis;
use App\Models\Setting;
use App\Models\SakramenNikah;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str; 
use Barryvdh\DomPDF\Facade\Pdf; 
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\AnggotaJemaatExport;
use App\Imports\AnggotaJemaatImport;
use Maatwebsite\Excel\Validators\ValidationException;
use Illuminate\Validation\Rule;

class AnggotaJemaatController extends Controller
{
    public function __construct()
    {
         $this->middleware(['auth']);
         $this->middleware('can:view anggota jemaat')->only(['index', 'show', 'cetakKartuKeluarga', 'cetakFormulirKosong']);
         $this->middleware('can:create anggota jemaat')->only(['create', 'store']);
         $this->middleware('can:edit anggota jemaat')->only(['edit', 'update']);
         $this->middleware('can:delete anggota jemaat')->only(['destroy']);
         $this->middleware('can:import anggota jemaat')->only(['showImportForm', 'import']);
         $this->middleware('can:export anggota jemaat')->only(['export']);
    }

    // --- SEARCH SELECT2 (DENGAN PENAMBAHAN KEAMANAN RBAC) ---
    public function search(Request $request)
    {
        $user = Auth::user();
        $term = $request->get('q');
        
        $query = AnggotaJemaat::aktif()
            ->where(function($q) use ($term) {
                $q->where('nama_lengkap', 'LIKE', '%' . $term . '%')
                  ->orWhere('nik', 'LIKE', '%' . $term . '%');
            });

        // SAFEGUARD: Mencegah manipulasi pencarian beda wilayah
        if ($user->hasRole('Admin Jemaat')) {
            $query->where('jemaat_id', $user->jemaat_id);
        } elseif ($user->hasRole('Admin Klasis')) {
            $query->whereHas('jemaat', fn($q) => $q->where('klasis_id', $user->klasis_id));
        }

        $results = $query->limit(10)->get(['id', 'nama_lengkap', 'nik']);

        return response()->json($results->map(function($item){
            return [
                'id' => $item->id,
                'text' => $item->nama_lengkap . ' (' . ($item->nik ?? 'No NIK') . ')'
            ];
        }));
    }

    // --- INDEX ---
    public function index(Request $request)
    {
        $query = AnggotaJemaat::with(['jemaat', 'jemaat.klasis']);
        
        $user = Auth::user();
        $jemaatUser = null; 
        $klasisFilterOptions = collect();
        $jemaatFilterOptions = collect();

        // RBAC Scoping
        if ($user->hasRole('Admin Jemaat')) {
            $jemaatId = $user->jemaat_id;
            if ($jemaatId) {
                $query->where('jemaat_id', $jemaatId);
                $jemaatFilterOptions = Jemaat::where('id', $jemaatId)->pluck('nama_jemaat', 'id');
                $jemaatUser = Jemaat::find($jemaatId); 
                if ($jemaatUser && $jemaatUser->klasis_id) {
                    $klasisFilterOptions = Klasis::where('id', $jemaatUser->klasis_id)->pluck('nama_klasis', 'id');
                }
            } else {
                $query->whereRaw('1 = 0');
            }
        } elseif ($user->hasRole('Admin Klasis')) {
            $klasisId = $user->klasis_id;
            if ($klasisId) {
                $query->whereHas('jemaat', fn($q) => $q->where('klasis_id', $klasisId));
                $jemaatFilterOptions = Jemaat::where('klasis_id', $klasisId)->orderBy('nama_jemaat')->pluck('nama_jemaat', 'id');
                $klasisFilterOptions = Klasis::where('id', $klasisId)->pluck('nama_klasis', 'id');
            } else {
                $query->whereRaw('1 = 0');
            }
        } else { 
             $klasisFilterOptions = Klasis::orderBy('nama_klasis')->pluck('nama_klasis', 'id');
             if ($request->filled('klasis_id') && ($klasisFilterId = filter_var($request->klasis_id, FILTER_VALIDATE_INT))) {
                  if ($klasisFilterOptions->has($klasisFilterId)) {
                        $jemaatFilterOptions = Jemaat::where('klasis_id', $klasisFilterId)->orderBy('nama_jemaat')->pluck('nama_jemaat', 'id');
                  }
             }
        }

        // Filter Logic
        if ($request->filled('klasis_id') && ($klasisFilterId = filter_var($request->klasis_id, FILTER_VALIDATE_INT))) {
            if (($user->hasRole('Admin Klasis') && $user->klasis_id != $klasisFilterId) ||
                ($user->hasRole('Admin Jemaat') && $jemaatUser && $jemaatUser->klasis_id != $klasisFilterId)) {
            } else {
                 $query->whereHas('jemaat', fn($q) => $q->where('klasis_id', $klasisFilterId));
            }
        }
        if ($request->filled('jemaat_id') && ($jemaatFilterId = filter_var($request->jemaat_id, FILTER_VALIDATE_INT))) {
             if ($user->hasRole('Admin Jemaat') && $user->jemaat_id != $jemaatFilterId) {
             } else {
                 $query->where('jemaat_id', $jemaatFilterId);
             }
        }
        
        if ($request->filled('status_keanggotaan')) {
            $query->where('status_keanggotaan', $request->status_keanggotaan);
        }

        if ($request->filled('nomor_kk_filter')) {
            $query->where('nomor_kk', 'like', '%' . $request->nomor_kk_filter . '%');
        }

         if ($request->filled('search')) {
             $searchTerm = '%' . $request->search . '%';
             $query->where(function($q) use ($searchTerm) {
                 $q->where('nama_lengkap', 'like', $searchTerm)
                   ->orWhere('nik', 'like', $searchTerm)
                   ->orWhere('nomor_buku_induk', 'like', $searchTerm)
                   ->orWhere('nomor_kk', 'like', $searchTerm);
             });
         }

        // Stats
        $statsQuery = clone $query;
        $stats = $statsQuery->reorder()->selectRaw('
            count(*) as total,
            sum(case when status_keanggotaan = "Aktif" then 1 else 0 end) as total_aktif,
            sum(case when jenis_kelamin = "Laki-laki" then 1 else 0 end) as total_laki,
            sum(case when jenis_kelamin = "Perempuan" then 1 else 0 end) as total_perempuan,
            sum(case when status_dalam_keluarga = "Kepala Keluarga" and status_keanggotaan = "Aktif" then 1 else 0 end) as total_kk
        ')->first();

        $anggotaJemaatData = $query->latest()->paginate(20)->appends($request->query());
        
        return view('admin.anggota_jemaat.index', compact('anggotaJemaatData', 'klasisFilterOptions', 'jemaatFilterOptions', 'request', 'stats'));
    }

    // --- CREATE ---
    public function create(Request $request)
    {
         $jemaatOptionsQuery = Jemaat::orderBy('nama_jemaat');
         $user = Auth::user();

         if ($user->hasRole('Admin Jemaat')) {
             $jemaatId = $user->jemaat_id;
             if ($jemaatId) $jemaatOptionsQuery->where('id', $jemaatId);
             else return redirect()->route('admin.dashboard')->with('error', 'Akun Anda tidak terhubung ke Jemaat.');
         } elseif ($user->hasRole('Admin Klasis')) {
              $klasisId = $user->klasis_id;
              if ($klasisId) $jemaatOptionsQuery->where('klasis_id', $klasisId);
              else return redirect()->route('admin.dashboard')->with('error', 'Akun Anda tidak terhubung ke Klasis.');
         }
        $jemaatOptions = $jemaatOptionsQuery->pluck('nama_jemaat', 'id');
        
        if ($jemaatOptions->isEmpty() && !$user->hasAnyRole(['Super Admin', 'Admin Bidang 3'])) {
             return redirect()->back()->with('error', 'Tidak ada Jemaat tersedia dalam lingkup Anda.');
        }

        $prefillData = [
             'nomor_kk' => $request->query('nomor_kk'),
             'alamat_lengkap' => $request->query('alamat'),
             'jemaat_id' => $request->query('jemaat_id'),
             'sektor_pelayanan' => $request->query('sektor'),
             'unit_pelayanan' => $request->query('unit'),
        ];

        return view('admin.anggota_jemaat.create', compact('jemaatOptions', 'prefillData'));
    }

    // --- STORE ---
    public function store(Request $request)
    {
         $validatedData = $request->validate([
            'nama_lengkap' => 'required|string|max:255',
            'nik' => ['nullable', 'string', 'max:20', Rule::unique('anggota_jemaat', 'nik')->whereNull('deleted_at')],
            'jemaat_id' => 'required|exists:jemaat,id',
            'nomor_buku_induk' => ['nullable', 'string', 'max:50', Rule::unique('anggota_jemaat', 'nomor_buku_induk')->whereNull('deleted_at')],
            'nomor_kk' => 'nullable|string|max:50',
            'status_dalam_keluarga' => 'nullable|string|max:50',
            'tempat_lahir' => 'nullable|string|max:100',
            'tanggal_lahir' => 'nullable|date',
            'jenis_kelamin' => 'nullable|in:Laki-laki,Perempuan',
            'golongan_darah' => 'nullable|string|max:10',
            'disabilitas' => 'nullable|string|max:50',
            'status_pernikahan' => 'nullable|string|max:50',
            'nama_ayah' => 'nullable|string|max:255',
            'nama_ibu' => 'nullable|string|max:255',
            'pendidikan_terakhir' => 'nullable|string|max:50',
            'pekerjaan_utama' => 'nullable|string|max:100',
            'alamat_lengkap' => 'nullable|string',
            'telepon' => 'nullable|string|max:20',
            'punya_smartphone' => 'nullable|boolean',
            'akses_internet' => 'nullable|boolean',
            'email' => ['nullable', 'string', 'email', 'max:255', Rule::unique('anggota_jemaat', 'email')->whereNull('deleted_at')],
            'sektor_pelayanan' => 'nullable|string|max:50',
            'unit_pelayanan' => 'nullable|string|max:50',
            'tanggal_baptis' => 'nullable|date',
            'tempat_baptis' => 'nullable|string|max:150',
            'tanggal_sidi' => 'nullable|date',
            'tempat_sidi' => 'nullable|string|max:150',
            'tanggal_masuk_jemaat' => 'nullable|date',
            'status_keanggotaan' => 'required|in:Aktif,Tidak Aktif,Pindah,Meninggal',
            'asal_gereja_sebelumnya' => 'nullable|string|max:150',
            'nomor_atestasi' => 'nullable|string|max:50',
            'status_pekerjaan_kk' => 'nullable|string|max:100',
            'status_kepemilikan_rumah' => 'nullable|string|max:100',
            'kondisi_rumah' => 'nullable|string|max:50',
            'perkiraan_pendapatan_keluarga' => 'nullable|string|max:50',
            'rentang_pengeluaran' => 'nullable|string|max:50',
            'aset_ekonomi' => 'nullable|array',
            'catatan' => 'nullable|string',
            'jabatan_pelayan_khusus' => 'nullable|string|max:100',
            'wadah_kategorial' => 'nullable|string|max:100',
            'keterlibatan_lain' => 'nullable|string',
            'nama_kepala_keluarga' => 'nullable|string|max:255',
            'sektor_pekerjaan_kk' => 'nullable|string|max:100',
            'sumber_penerangan' => 'nullable|string|max:100',
            'sumber_air_minum' => 'nullable|string|max:100',
            'ayah_id' => 'nullable|exists:anggota_jemaat,id',
            'ibu_id' => 'nullable|exists:anggota_jemaat,id',
        ]);

        if (Auth::check()) {
            $user = Auth::user();
            if ($user->hasRole('Admin Jemaat')) {
                if ($user->jemaat_id != $validatedData['jemaat_id']) {
                    return redirect()->back()->with('error', 'Anda hanya bisa menambah anggota untuk Jemaat Anda.')->withInput();
                }
            } elseif ($user->hasRole('Admin Klasis')) {
                $jemaatDipilih = Jemaat::find($validatedData['jemaat_id']);
                if (!$jemaatDipilih || $jemaatDipilih->klasis_id != $user->klasis_id) {
                    return redirect()->back()->with('error', 'Anda hanya bisa menambah anggota untuk Jemaat dalam Klasis Anda.')->withInput();
                }
            }
        }

        try {
            // FIX: Simpan aset ekonomi sebagai comma-separated string
            if($request->has('aset_ekonomi')) {
                $validatedData['aset_ekonomi'] = implode(', ', $request->aset_ekonomi);
            }

            // FIX: Pastikan nama ayah/ibu yang diketik manual tersimpan jika dropdown kosong
            if (empty($validatedData['ayah_id']) && $request->filled('nama_ayah')) {
                $validatedData['nama_ayah'] = strtoupper($request->nama_ayah);
            }
            if (empty($validatedData['ibu_id']) && $request->filled('nama_ibu')) {
                $validatedData['nama_ibu'] = strtoupper($request->nama_ibu);
            }

            $anggota = AnggotaJemaat::create($validatedData);

            if ($request->has('save_and_add_another')) {
                return redirect()->route('admin.anggota-jemaat.create', [
                    'nomor_kk' => $anggota->nomor_kk,
                    'alamat' => $anggota->alamat_lengkap,
                    'jemaat_id' => $anggota->jemaat_id,
                    'sektor' => $anggota->sektor_pelayanan,
                    'unit' => $anggota->unit_pelayanan,
                ])->with('success', 'Data berhasil ditambahkan. Lanjut input anggota keluarga berikutnya.');
            } else {
                 return redirect()->route('admin.anggota-jemaat.index')
                                  ->with('success', 'Anggota Jemaat berhasil ditambahkan ke pangkalan data.');
            }

        } catch (\Exception $e) {
            Log::error('Gagal menyimpan data: ' . $e->getMessage());
            return redirect()->back()
                             ->with('error', 'Gagal menyimpan data. Error: ' . $e->getMessage())
                             ->withInput();
        }
    }

    // --- SHOW ---
    public function show(AnggotaJemaat $anggotaJemaat)
    {
         if (Auth::check()) {
             $user = Auth::user();
             if ($user->hasRole('Admin Jemaat') && $anggotaJemaat->jemaat_id != $user->jemaat_id) { abort(403); }
             elseif ($user->hasRole('Admin Klasis')) {
                 $anggotaJemaat->loadMissing('jemaat');
                 if (!$anggotaJemaat->jemaat || $anggotaJemaat->jemaat->klasis_id != $user->klasis_id) { abort(403); }
             }
         } else { abort(401); }

        $anggotaJemaat->load(['jemaat.klasis', 'keluarga', 'kepalaKeluarga', 'dataBaptis', 'dataSidi']);
        
        $dataNikah = SakramenNikah::where('suami_id', $anggotaJemaat->id)
                        ->orWhere('istri_id', $anggotaJemaat->id)
                        ->first();
        $anggotaJemaat->setRelation('dataPernikahan', $dataNikah);
        
        return view('admin.anggota_jemaat.show', [
            'anggotaJemaat' => $anggotaJemaat,
            'kepalaKeluarga' => $anggotaJemaat->kepalaKeluarga,
            'anggotaKeluargaLain' => $anggotaJemaat->keluarga
        ]);
    }

    // --- EDIT ---
    public function edit(AnggotaJemaat $anggotaJemaat)
    {
         if (Auth::check()) {
             $user = Auth::user();
             if ($user->hasRole('Admin Jemaat') && $anggotaJemaat->jemaat_id != $user->jemaat_id) { abort(403); }
             elseif ($user->hasRole('Admin Klasis')) {
                 $anggotaJemaat->loadMissing('jemaat');
                 if (!$anggotaJemaat->jemaat || $anggotaJemaat->jemaat->klasis_id != $user->klasis_id) { abort(403); }
             }
         } else { abort(401); }

         $jemaatOptionsQuery = Jemaat::orderBy('nama_jemaat');
         if (Auth::check()) {
             $user = Auth::user();
             if ($user->hasRole(['Admin Jemaat'])) {
                  $jemaatId = $user->jemaat_id;
                  if ($jemaatId) $jemaatOptionsQuery->where('id', $jemaatId); else $jemaatOptionsQuery->whereRaw('1 = 0');
             } elseif ($user->hasRole('Admin Klasis')) {
                  $klasisId = $user->klasis_id;
                  if ($klasisId) $jemaatOptionsQuery->where('klasis_id', $klasisId); else $jemaatOptionsQuery->whereRaw('1 = 0');
             }
         }
        $jemaatOptions = $jemaatOptionsQuery->pluck('nama_jemaat', 'id');

        return view('admin.anggota_jemaat.edit', compact('anggotaJemaat', 'jemaatOptions'));
    }

    // --- UPDATE ---
    public function update(Request $request, AnggotaJemaat $anggotaJemaat)
    {
         if (Auth::check()) {
            $user = Auth::user();
            if ($user->hasRole('Admin Jemaat') && $anggotaJemaat->jemaat_id != $user->jemaat_id) { abort(403); }
            elseif ($user->hasRole('Admin Klasis')) {
                $anggotaJemaat->loadMissing('jemaat');
                if (!$anggotaJemaat->jemaat || $anggotaJemaat->jemaat->klasis_id != $user->klasis_id) { abort(403); }
            }
         } else { abort(401); }

        $validatedData = $request->validate([
            'nama_lengkap' => 'required|string|max:255',
            'nik' => ['nullable', 'string', 'max:20', Rule::unique('anggota_jemaat', 'nik')->ignore($anggotaJemaat->id)->whereNull('deleted_at')],
            'jemaat_id' => 'required|exists:jemaat,id',
            'nomor_buku_induk' => ['nullable', 'string', 'max:50', Rule::unique('anggota_jemaat', 'nomor_buku_induk')->ignore($anggotaJemaat->id)->whereNull('deleted_at')],
            'nomor_kk' => 'nullable|string|max:50',
            'status_dalam_keluarga' => 'nullable|string|max:50',
            'tempat_lahir' => 'nullable|string|max:100',
            'tanggal_lahir' => 'nullable|date',
            'jenis_kelamin' => 'nullable|in:Laki-laki,Perempuan',
            'golongan_darah' => 'nullable|string|max:10',
            'disabilitas' => 'nullable|string|max:50',
            'status_pernikahan' => 'nullable|string|max:50',
            'nama_ayah' => 'nullable|string|max:255',
            'nama_ibu' => 'nullable|string|max:255',
            'pendidikan_terakhir' => 'nullable|string|max:50',
            'pekerjaan_utama' => 'nullable|string|max:100',
            'alamat_lengkap' => 'nullable|string',
            'telepon' => 'nullable|string|max:20',
            'punya_smartphone' => 'nullable|boolean',
            'akses_internet' => 'nullable|boolean',
            'email' => ['nullable', 'string', 'email', 'max:255', Rule::unique('anggota_jemaat', 'email')->ignore($anggotaJemaat->id)->whereNull('deleted_at')],
            'sektor_pelayanan' => 'nullable|string|max:50',
            'unit_pelayanan' => 'nullable|string|max:50',
            'tanggal_baptis' => 'nullable|date',
            'tempat_baptis' => 'nullable|string|max:150',
            'tanggal_sidi' => 'nullable|date',
            'tempat_sidi' => 'nullable|string|max:150',
            'tanggal_masuk_jemaat' => 'nullable|date',
            'status_keanggotaan' => 'required|in:Aktif,Tidak Aktif,Pindah,Meninggal',
            'asal_gereja_sebelumnya' => 'nullable|string|max:150',
            'nomor_atestasi' => 'nullable|string|max:50',
            'status_pekerjaan_kk' => 'nullable|string|max:100',
            'status_kepemilikan_rumah' => 'nullable|string|max:100',
            'kondisi_rumah' => 'nullable|string|max:50',
            'perkiraan_pendapatan_keluarga' => 'nullable|string|max:50',
            'rentang_pengeluaran' => 'nullable|string|max:50',
            'aset_ekonomi' => 'nullable|array',
            'catatan' => 'nullable|string',
            'jabatan_pelayan_khusus' => 'nullable|string|max:100',
            'wadah_kategorial' => 'nullable|string|max:100',
            'keterlibatan_lain' => 'nullable|string',
            'nama_kepala_keluarga' => 'nullable|string|max:255',
            'sektor_pekerjaan_kk' => 'nullable|string|max:100',
            'sumber_penerangan' => 'nullable|string|max:100',
            'sumber_air_minum' => 'nullable|string|max:100',
            'ayah_id' => 'nullable|exists:anggota_jemaat,id',
            'ibu_id' => 'nullable|exists:anggota_jemaat,id',
        ]);

         if (Auth::check()) {
             $user = Auth::user();
             if ($validatedData['jemaat_id'] != $anggotaJemaat->jemaat_id && !$user->hasAnyRole(['Super Admin', 'Admin Bidang 3'])) {
                  if ($user->hasRole('Admin Jemaat')) {
                      return redirect()->back()->with('error', 'Anda tidak bisa memindahkan anggota ke Jemaat lain.')->withInput();
                  } elseif ($user->hasRole('Admin Klasis')) {
                      $adminKlasisId = $user->klasis_id;
                      $jemaatTujuan = Jemaat::find($validatedData['jemaat_id']);
                      if (!$adminKlasisId || !$jemaatTujuan || $jemaatTujuan->klasis_id != $adminKlasisId) {
                           return redirect()->back()->with('error', 'Anda hanya bisa memindahkan anggota antar Jemaat dalam Klasis Anda.')->withInput();
                      }
                  }
             }
         }

        try {
            if($request->has('aset_ekonomi')) {
                $validatedData['aset_ekonomi'] = implode(', ', $request->aset_ekonomi);
            } else {
                $validatedData['aset_ekonomi'] = null; 
            }

            // FIX: Sama seperti di store, pastikan update menangkap teks manual
            if (empty($validatedData['ayah_id']) && $request->filled('nama_ayah')) {
                $validatedData['nama_ayah'] = strtoupper($request->nama_ayah);
            }
            if (empty($validatedData['ibu_id']) && $request->filled('nama_ibu')) {
                $validatedData['nama_ibu'] = strtoupper($request->nama_ibu);
            }

            $anggotaJemaat->update($validatedData);
             return redirect()->route('admin.anggota-jemaat.show', $anggotaJemaat->id)
                              ->with('success', 'Data Anggota Jemaat berhasil diperbarui.');
        } catch (\Exception $e) {
            Log::error('Gagal update data: ' . $e->getMessage());
            return redirect()->back()
                             ->with('error', 'Gagal memperbarui data. Error: ' . $e->getMessage())
                             ->withInput();
        }
    }

    // --- DESTROY ---
    public function destroy(AnggotaJemaat $anggotaJemaat)
    {
         if (Auth::check()) {
            $user = Auth::user();
            if ($user->hasRole('Admin Jemaat') && $anggotaJemaat->jemaat_id != $user->jemaat_id) { abort(403); }
            elseif ($user->hasRole('Admin Klasis')) {
                $anggotaJemaat->loadMissing('jemaat');
                if (!$anggotaJemaat->jemaat || $anggotaJemaat->jemaat->klasis_id != $user->klasis_id) { abort(403); }
            }
         } else { abort(401); }

        try {
            $namaAnggota = $anggotaJemaat->nama_lengkap;
            $nomorKkRedirect = $anggotaJemaat->nomor_kk;
            $anggotaJemaat->delete();

            $redirectParams = $nomorKkRedirect ? ['nomor_kk_filter' => $nomorKkRedirect] : [];
            return redirect()->route('admin.anggota-jemaat.index', $redirectParams)
                             ->with('success', 'Data Anggota Jemaat (' . $namaAnggota . ') berhasil dihapus.');

        } catch (\Exception $e) {
            Log::error('Gagal hapus data: ' . $e->getMessage());
            return redirect()->route('admin.anggota-jemaat.index')
                              ->with('error', 'Gagal menghapus data. Error: ' . $e->getMessage());
        }
    }

    // --- IMPORT FORM ---
    public function showImportForm()
    {
        $user = Auth::user();
        $klasisOptions = collect();
        $jemaatOptions = collect();

        if ($user->hasAnyRole(['Super Admin', 'Admin Sinode', 'Admin Bidang 3'])) {
            $klasisOptions = Klasis::orderBy('nama_klasis')->get();
            $jemaatOptions = Jemaat::orderBy('nama_jemaat')->pluck('nama_jemaat', 'id');
        } 
        elseif ($user->hasRole('Admin Klasis')) {
            $klasisOptions = Klasis::where('id', $user->klasis_id)->get();
            $jemaatOptions = Jemaat::where('klasis_id', $user->klasis_id)->orderBy('nama_jemaat')->pluck('nama_jemaat', 'id');
        } 
        elseif ($user->hasRole('Admin Jemaat')) {
            $jemaatOptions = Jemaat::where('id', $user->jemaat_id)->pluck('nama_jemaat', 'id');
        }

        return view('admin.anggota_jemaat.import', compact('klasisOptions', 'jemaatOptions'));
    }

    // --- IMPORT ACTION ---
    public function import(Request $request)
    {
        $request->validate([
            'import_file' => 'required|file|mimes:xlsx,xls,csv',
            'jemaat_id'   => 'required|exists:jemaat,id', 
        ], [
            'jemaat_id.required' => 'Anda wajib memilih Jemaat tujuan import data.',
            'import_file.mimes'  => 'Format file harus berupa Excel (.xlsx, .xls) atau CSV.',
        ]);

        try {
            $targetJemaatId = $request->jemaat_id;
            $import = new AnggotaJemaatImport($targetJemaatId);
            Excel::import($import, $request->file('import_file'));

            return redirect()->route('admin.anggota-jemaat.index')
                             ->with('success', 'Data Anggota Jemaat berhasil diimpor & diupdate (jika duplikat) ke Jemaat terpilih.');

        } catch (ValidationException $e) {
             return redirect()->back()->with('error', 'Validasi Gagal: ' . $e->getMessage());
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Terjadi kesalahan Import: ' . $e->getMessage());
        }
    }

    // --- EXPORT ---
    public function export(Request $request)
    {
         if ($request->has('template') && $request->template == 'yes') {
             $headings = [
                'id_jemaat_wajib_diisi_saat_import', 'nik', 'nomor_buku_induk', 'nama_lengkap_wajib',
                'nomor_kk', 'status_dalam_keluarga', 'tempat_lahir', 'tanggal_lahir_yyyymmdd',
                'jenis_kelamin_lakilakiperempuan', 'golongan_darah', 'status_pernikahan',
                'nama_ayah', 'nama_ibu', 'pendidikan_terakhir', 'pekerjaan_utama',
                'alamat_lengkap', 'telepon', 'email', 'sektor_pelayanan', 'unit_pelayanan',
                'tanggal_baptis_yyyymmdd', 'tempat_baptis', 'tanggal_sidi_yyyymmdd', 'tempat_sidi',
                'tanggal_masuk_jemaat_yyyymmdd', 'status_keanggotaan_aktif_tidak_aktif_pindah_meninggal',
                'asal_gereja_sebelumnya', 'nomor_atestasi', 'jabatan_pelayan_khusus', 'wadah_kategorial',
                'keterlibatan_lain', 'nama_kepala_keluarga', 'status_pekerjaan_kk', 'sektor_pekerjaan_kk',
                'status_kepemilikan_rumah', 'sumber_penerangan', 'sumber_air_minum',
                'perkiraan_pendapatan_keluarga', 'catatan'
             ];

             $fileName = 'template_import_anggota_jemaat.xlsx';
             $templateExport = new class($headings) implements \Maatwebsite\Excel\Concerns\FromArray, \Maatwebsite\Excel\Concerns\WithHeadings, \Maatwebsite\Excel\Concerns\ShouldAutoSize {
                 private $headings;
                 public function __construct($headings) { $this->headings = $headings; }
                 public function array(): array { return []; } 
                 public function headings(): array { return $this->headings; }
             };
             
             return Excel::download($templateExport, $fileName);
         }

        try {
            $fileName = 'anggota_jemaat_gpi_papua_' . date('YmdHis') . '.xlsx';
             $user = Auth::user();
             $jemaatId = $user->hasRole('Admin Jemaat') ? $user->jemaat_id : $request->query('jemaat_id');
             $klasisId = $user->hasRole('Admin Klasis') ? $user->klasis_id : $request->query('klasis_id');
             $search = $request->query('search');
             $nomorKkFilter = $request->query('nomor_kk_filter'); 

             $export = new AnggotaJemaatExport($search, $klasisId, $jemaatId, $nomorKkFilter);
             return Excel::download($export, $fileName);
        } catch (\Exception $e) {
             Log::error('Gagal export Anggota Jemaat: ' . $e->getMessage());
             return redirect()->route('admin.anggota-jemaat.index')
                              ->with('error', 'Gagal mengekspor data. Silakan coba lagi.');
        }
    }

    // --- CETAK KK ---
    public function cetakKartuKeluarga($id)
    {
        $anggota = AnggotaJemaat::with(['jemaat.klasis'])->findOrFail($id);
        
        $user = Auth::user();
        if ($user) {
            if ($user->hasRole('Admin Jemaat') && $anggota->jemaat_id != $user->jemaat_id) { abort(403); }
            elseif ($user->hasRole('Admin Klasis')) {
                if (!$anggota->jemaat || $anggota->jemaat->klasis_id != $user->klasis_id) { abort(403); }
            }
        }

        $keluarga = collect();

        if ($anggota->nomor_kk) {
            $keluarga = AnggotaJemaat::where('nomor_kk', $anggota->nomor_kk)
                        ->orderByRaw("FIELD(status_dalam_keluarga, 'Kepala Keluarga', 'Istri', 'Anak', 'Famili Lain')")
                        ->orderBy('tanggal_lahir')
                        ->get();
        } elseif ($anggota->kode_keluarga_internal) {
            $keluarga = AnggotaJemaat::where('kode_keluarga_internal', $anggota->kode_keluarga_internal)
                        ->orderByRaw("FIELD(status_dalam_keluarga, 'Kepala Keluarga', 'Istri', 'Anak', 'Famili Lain')")
                        ->orderBy('tanggal_lahir')
                        ->get();
        } else {
            $keluarga = collect([$anggota]);
        }

        $setting = Setting::first(); 

        $pdf = Pdf::loadView('admin.anggota_jemaat.cetak-kk', compact('anggota', 'keluarga', 'setting'))
                  ->setPaper('a4', 'landscape'); 

        return $pdf->stream('KK-' . Str::slug($anggota->nama_kepala_keluarga ?? $anggota->nama_lengkap) . '.pdf');
    }

    // --- CETAK FORMULIR SENSUS KOSONG ---
    public function cetakFormulirKosong()
    {
        $setting = Setting::first();
        
        $pdf = Pdf::loadView('admin.anggota_jemaat.formulir-sensus', compact('setting'))
                  ->setPaper('a4', 'portrait');

        return $pdf->stream('Formulir_Sensus_Jemaat_GPI.pdf');
    }
}