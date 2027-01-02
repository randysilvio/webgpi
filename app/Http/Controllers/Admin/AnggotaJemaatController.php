<?php

namespace App\Http\Controllers\Admin;

use App\Support\CocokAnggota;
use App\Support\KolomAnggota;
use App\Support\KolomSensus;
use App\Support\SuntingBersama;
use App\Support\Wilayah;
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
        $term = trim((string) $request->get('q'));
        if (mb_strlen($term) < 2) {
            return response()->json([]);
        }

        $query = AnggotaJemaat::aktif()
            ->where(function($q) use ($term) {
                $q->where('nama_lengkap', 'LIKE', '%' . $term . '%')
                  ->orWhere('nik', 'LIKE', '%' . $term . '%');
            });

        // SAFEGUARD: pencarian dibatasi wilayah pelayanan pengguna
        Wilayah::scopeKolom($query, 'jemaat_id', null);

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

        // Pembatasan wilayah (Pendeta & Admin Jemaat: jemaatnya; Admin Klasis: klasisnya)
        Wilayah::scopeKolom($query, 'jemaat_id', null);

        $level = Wilayah::level();
        $klasisFilterOptions = $level === 'none' ? collect() : Wilayah::daftarKlasis()->pluck('nama_klasis', 'id');
        if ($level === 'sinode') {
            $jemaatFilterOptions = $request->filled('klasis_id')
                ? Jemaat::where('klasis_id', (int) $request->klasis_id)->orderBy('nama_jemaat')->pluck('nama_jemaat', 'id')
                : collect();
        } else {
            $jemaatFilterOptions = Wilayah::daftarJemaat()->pluck('nama_jemaat', 'id');
        }

        // Filter (selalu beririsan dengan batas wilayah di atas)
        if ($request->filled('klasis_id') && ($klasisFilterId = filter_var($request->klasis_id, FILTER_VALIDATE_INT))) {
            $query->whereHas('jemaat', fn($q) => $q->where('klasis_id', $klasisFilterId));
        }
        if ($request->filled('jemaat_id') && ($jemaatFilterId = filter_var($request->jemaat_id, FILTER_VALIDATE_INT))) {
            $query->where('jemaat_id', $jemaatFilterId);
        }

        if ($request->filled('status_keanggotaan')) {
            $query->where('status_keanggotaan', $request->status_keanggotaan);
        }

        if ($request->filled('kategori') && in_array($request->kategori, AnggotaJemaat::KATEGORI, true)) {
            $query->where('kategori_keanggotaan', $request->kategori);
        }
        // Jemaat tamu dari gereja lain yang sudah lebih dari 6 bulan belum didata sebagai anggota (PP 1 Pasal 3 ayat 6).
        if ($request->boolean('tamu_lama')) {
            $query->where('status_keanggotaan', 'Aktif')->where('kategori_keanggotaan', 'Jemaat Tamu')
                ->whereRaw('COALESCE(tanggal_masuk_jemaat, DATE(created_at)) < ?', [now()->subMonths(AnggotaJemaat::BATAS_TAMU_BULAN)->toDateString()]);
        }

        // Pengingat pelayanan dari beranda (mis. ?perlu=belum_sidi).
        $perlu = isset(\App\Support\Pengingat::JENIS[$request->perlu]) ? $request->perlu : null;
        if ($perlu) {
            \App\Support\Pengingat::terapkan($query, $perlu);
        }

        if ($request->filled('sektor')) {
            $query->where('sektor_pelayanan', $request->sektor);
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
                   ->orWhere('nomor_kk', 'like', $searchTerm)
                   ->orWhere('kode_keluarga_internal', 'like', $searchTerm);
             });
         }

        // Stats
        $statsQuery = clone $query;
        $stats = $statsQuery->reorder()->selectRaw('
            count(*) as total,
            sum(case when status_keanggotaan = "Aktif" and kategori_keanggotaan = "Anggota" then 1 else 0 end) as total_dihitung,
            sum(case when status_keanggotaan = "Aktif" and kategori_keanggotaan = "Anggota" and jenis_kelamin = "Laki-laki" then 1 else 0 end) as total_laki,
            sum(case when status_keanggotaan = "Aktif" and kategori_keanggotaan = "Anggota" and jenis_kelamin = "Perempuan" then 1 else 0 end) as total_perempuan,
            sum(case when status_dalam_keluarga = "Kepala Keluarga" and status_keanggotaan = "Aktif" and kategori_keanggotaan = "Anggota" then 1 else 0 end) as total_kk,
            sum(case when status_keanggotaan = "Aktif" and kategori_keanggotaan = "Jemaat Tamu" then 1 else 0 end) as total_tamu,
            sum(case when status_keanggotaan = "Aktif" and kategori_keanggotaan = "Keluarga Pendeta" then 1 else 0 end) as total_keluarga_pendeta,
            sum(case when status_keanggotaan = "Aktif" and kategori_keanggotaan = "Jemaat Tamu" and COALESCE(tanggal_masuk_jemaat, DATE(created_at)) < ? then 1 else 0 end) as tamu_lama
        ', [now()->subMonths(AnggotaJemaat::BATAS_TAMU_BULAN)->toDateString()])->first();

        $anggotaJemaatData = $query->latest()->paginate(20)->appends($request->query());
        
        return view('admin.anggota_jemaat.index', compact('anggotaJemaatData', 'klasisFilterOptions', 'jemaatFilterOptions', 'request', 'stats', 'perlu'));
    }

    // --- CREATE ---
    public function create(Request $request)
    {
        $jemaatOptions = Wilayah::daftarJemaat()->pluck('nama_jemaat', 'id');

        if ($jemaatOptions->isEmpty()) {
             return redirect()->route('admin.dashboard')->with('error', 'Akun Anda belum terhubung ke Jemaat/Klasis, atau belum ada Jemaat yang terdaftar.');
        }

        $prefillData = [
             'nomor_kk' => $request->query('nomor_kk'),
             'alamat_lengkap' => $request->query('alamat'),
             'jemaat_id' => $jemaatOptions->has($request->query('jemaat_id')) ? $request->query('jemaat_id') : null,
             'sektor_pelayanan' => $request->query('sektor'),
             'unit_pelayanan' => $request->query('unit'),
        ];

        $pendetaList = $this->daftarPendeta();

        return view('admin.anggota_jemaat.create', compact('jemaatOptions', 'prefillData', 'pendetaList'));
    }

    // --- STORE ---
    /** Pendeta (pegawai) untuk pilihan "Keluarga Pendeta". */
    private function daftarPendeta()
    {
        return \App\Models\Pegawai::with('jemaat:id,nama_jemaat')->where('jenis_pegawai', 'Pendeta')
            ->orderBy('nama_lengkap')->get(['id', 'nama_lengkap', 'gelar_depan', 'gelar_belakang', 'jemaat_id']);
    }

    public function store(Request $request)
    {
         $validatedData = $request->validate([
            'nama_lengkap' => 'required|string|max:255',
            'nik' => ['nullable', 'string', 'max:20', Rule::unique('anggota_jemaat', 'nik')->whereNull('deleted_at')],
            'jemaat_id' => 'required|integer|exists:jemaat,id',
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
            'tanggal_meninggal' => 'nullable|required_if:status_keanggotaan,Meninggal|date|before_or_equal:today',
            'tempat_pemakaman' => 'nullable|string|max:150',
            'status_keanggotaan' => 'required|in:Aktif,Tidak Aktif,Pindah,Keluar,Meninggal',
            'alasan_tidak_aktif' => ['nullable', Rule::in(AnggotaJemaat::ALASAN_TIDAK_AKTIF)],
            'tempat_rantau' => 'nullable|string|max:100',
            'asal_gereja_sebelumnya' => 'nullable|string|max:150',
            'nomor_atestasi' => 'nullable|string|max:50',
            'kategori_keanggotaan' => 'nullable|in:Anggota,Jemaat Tamu,Keluarga Pendeta',
            'keterangan_kategori' => 'nullable|required_if:kategori_keanggotaan,Jemaat Tamu|string|max:255',
            'pegawai_id' => ['nullable', 'required_if:kategori_keanggotaan,Keluarga Pendeta', Rule::exists('pegawai', 'id')->where('jenis_pegawai', 'Pendeta')->whereNull('deleted_at')],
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

        if (! \Illuminate\Support\Facades\Schema::hasColumn('anggota_jemaat', 'tanggal_meninggal')) {
            unset($validatedData['tanggal_meninggal'], $validatedData['tempat_pemakaman']); // sebelum migrate di server
        }

        if (! \App\Support\Sensus::adaKolomAlasan()) {
            unset($validatedData['alasan_tidak_aktif'], $validatedData['tempat_rantau']); // sebelum migrate di server
        }
        $this->pastikanOrangTua($validatedData);
        if (! Wilayah::bolehJemaat($validatedData['jemaat_id'])) {
            return redirect()->back()->with('error', 'Anda hanya bisa menambah anggota untuk Jemaat dalam wilayah pelayanan Anda.')->withInput();
        }

        return CocokAnggota::bergiliran((int) $validatedData['jemaat_id'], fn () => $this->simpanBaru($request, $validatedData));
    }

    private function simpanBaru(Request $request, array $validatedData)
    {
        // Orang yang mungkin sudah terdaftar ditanyakan dulu; yang senama dengan tanggal lahir lain memang orang lain.
        if (! $request->boolean('bukan_sama')) {
            $hasil = (new CocokAnggota((int) $validatedData['jemaat_id']))->satu($validatedData);
            $lahir = $validatedData['tanggal_lahir'] ?? null;
            $sama = AnggotaJemaat::whereKey($hasil['id'] ? [$hasil['id']] : $hasil['calon'])->get()
                ->filter(fn ($a) => ! $lahir || ! $a->tanggal_lahir || KolomSensus::sama('tanggal_lahir', $a->tanggal_lahir, date('Y-m-d', strtotime($lahir))));
            if ($sama->isNotEmpty()) {
                $nama = $sama->map(fn ($a) => $a->nama_lengkap.($a->tanggal_lahir ? ' (lahir '.date('d-m-Y', strtotime($a->tanggal_lahir)).')' : ''))->implode(', ');

                return back()->withInput()->with('mungkinSama', $sama->pluck('nama_lengkap', 'id')->all())
                    ->with('error', "Belum disimpan. Sudah terdaftar: $nama. Bila orangnya sama, perbarui biodatanya. Bila memang orang lain, centang “orang yang berbeda” di formulir lalu simpan lagi.");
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
                             ->with('error', 'Gagal menyimpan data. Silakan periksa isian lalu coba lagi.')
                             ->withInput();
        }
    }

    // --- SHOW ---
    public function show(AnggotaJemaat $anggotaJemaat)
    {
        Wilayah::pastikanJemaat($anggotaJemaat->jemaat_id);

        $anggotaJemaat->load(['jemaat.klasis', 'keluarga', 'kepalaKeluarga', 'dataBaptis', 'dataSidi']);
        
        // Pernikahan terbaru (bila pernah menikah lebih dari sekali, mis. setelah cerai mati).
        $dataNikah = SakramenNikah::where(fn ($q) => $q->where('suami_id', $anggotaJemaat->id)->orWhere('istri_id', $anggotaJemaat->id))
                        ->latest('tanggal_nikah')
                        ->first();
        $anggotaJemaat->setRelation('dataPernikahan', $dataNikah);

        $riwayat = \App\Models\RiwayatAnggota::tersedia()
            ? \App\Models\RiwayatAnggota::with('user:id,name')->where('anggota_jemaat_id', $anggotaJemaat->id)->latest('id')->limit(30)->get()
            : collect();

        return view('admin.anggota_jemaat.show', [
            'anggotaJemaat' => $anggotaJemaat,
            'kepalaKeluarga' => $anggotaJemaat->kepalaKeluarga,
            'anggotaKeluargaLain' => $anggotaJemaat->keluarga,
            'riwayat' => $riwayat,
        ]);
    }

    // --- EDIT ---
    public function edit(AnggotaJemaat $anggotaJemaat)
    {
        Wilayah::pastikanJemaat($anggotaJemaat->jemaat_id);

        $jemaatOptions = Wilayah::daftarJemaat()->pluck('nama_jemaat', 'id');

        $pendetaList = $this->daftarPendeta();

        return view('admin.anggota_jemaat.edit', compact('anggotaJemaat', 'jemaatOptions', 'pendetaList'));
    }

    // --- UPDATE ---
    public function update(Request $request, AnggotaJemaat $anggotaJemaat)
    {
        Wilayah::pastikanJemaat($anggotaJemaat->jemaat_id);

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
            'tanggal_meninggal' => 'nullable|date|before_or_equal:today',
            'tempat_pemakaman' => 'nullable|string|max:150',
            'status_keanggotaan' => 'required|in:Aktif,Tidak Aktif,Pindah,Keluar,Meninggal',
            'alasan_tidak_aktif' => ['nullable', Rule::in(AnggotaJemaat::ALASAN_TIDAK_AKTIF)],
            'tempat_rantau' => 'nullable|string|max:100',
            'tanggal_pernyataan_keluar' => 'nullable|date|before_or_equal:today',
            'tanggal_diumumkan_keluar' => 'nullable|date|before_or_equal:today|after_or_equal:tanggal_pernyataan_keluar',
            'asal_gereja_sebelumnya' => 'nullable|string|max:150',
            'nomor_atestasi' => 'nullable|string|max:50',
            'kategori_keanggotaan' => 'nullable|in:Anggota,Jemaat Tamu,Keluarga Pendeta',
            'keterangan_kategori' => 'nullable|required_if:kategori_keanggotaan,Jemaat Tamu|string|max:255',
            'pegawai_id' => ['nullable', 'required_if:kategori_keanggotaan,Keluarga Pendeta', Rule::exists('pegawai', 'id')->where('jenis_pegawai', 'Pendeta')->whereNull('deleted_at')],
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
        ], [
            'tanggal_diumumkan_keluar.after_or_equal' => 'Pengumuman dalam Ibadah Minggu dilakukan sesudah pernyataan tertulis diterima.',
        ]);

        // Keluar atas kemauan sendiri (pindah gereja/agama lain): wajib pernyataan tertulis dan diumumkan
        // dalam Ibadah Minggu (PP 1 Pasal 2 ayat 2b, Pasal 3 ayat 5). Data lama berstatus Keluar tidak terpengaruh.
        if (! \App\Support\Sensus::adaKolomAlasan()) {
            unset($validatedData['alasan_tidak_aktif'], $validatedData['tempat_rantau']); // sebelum migrate di server
        }
        $this->pastikanOrangTua($validatedData, $anggotaJemaat);
        $kolomKeluar = \Illuminate\Support\Facades\Schema::hasColumn('anggota_jemaat', 'tanggal_pernyataan_keluar');
        if ($kolomKeluar && $validatedData['status_keanggotaan'] === 'Keluar' && $anggotaJemaat->status_keanggotaan !== 'Keluar') {
            $kurang = [];
            if (empty($validatedData['tanggal_pernyataan_keluar'])) {
                $kurang['tanggal_pernyataan_keluar'] = 'Isi tanggal surat pernyataan tertulis keluar dari keanggotaan GPI Papua.';
            }
            if (empty($validatedData['tanggal_diumumkan_keluar'])) {
                $kurang['tanggal_diumumkan_keluar'] = 'Isi tanggal diumumkan dalam Ibadah Minggu. Bila pindah ke gereja lain dengan atestasi, terbitkan Surat Atestasi lewat menu Pindah & Atestasi.';
            }
            if ($kurang) {
                return redirect()->back()->withInput()->withErrors($kurang);
            }
        }
        if (! $kolomKeluar) {
            unset($validatedData['tanggal_pernyataan_keluar'], $validatedData['tanggal_diumumkan_keluar']); // sebelum migrate di server
        } elseif ($validatedData['status_keanggotaan'] !== 'Keluar') {
            $validatedData['tanggal_pernyataan_keluar'] = null;
            $validatedData['tanggal_diumumkan_keluar'] = null;
        } elseif ($anggotaJemaat->status_keanggotaan === 'Keluar') {
            // Sudah keluar sebelumnya: pertahankan catatan lama bila isian dikosongkan.
            $validatedData['tanggal_pernyataan_keluar'] ??= $anggotaJemaat->tanggal_pernyataan_keluar;
            $validatedData['tanggal_diumumkan_keluar'] ??= $anggotaJemaat->tanggal_diumumkan_keluar;
        }

        if ((int) $validatedData['jemaat_id'] !== (int) $anggotaJemaat->jemaat_id) {
            // Perpindahan antar jemaat: tingkat jemaat tidak boleh; klasis hanya di dalam klasisnya.
            if (Wilayah::level() === 'jemaat' || ! Wilayah::bolehJemaat($validatedData['jemaat_id'])) {
                return redirect()->back()->with('error', 'Anggota tidak dapat dipindahkan ke jemaat di luar wilayah Anda dari formulir ini. Terbitkan surat atestasi lewat tombol "Atestasi" di halaman anggota.')->withInput();
            }
            // Sektor/unit jemaat lama tidak berlaku di jemaat baru; isian yang sengaja diganti tetap dipakai.
            foreach (['sektor_pelayanan', 'unit_pelayanan'] as $kolom) {
                if (($validatedData[$kolom] ?? null) === $anggotaJemaat->{$kolom}) {
                    $validatedData[$kolom] = null;
                }
            }
        }

        // Status baru "Meninggal" wajib disertai tanggal meninggal (data lama tanpa tanggal tetap bisa disimpan).
        if ($validatedData['status_keanggotaan'] === 'Meninggal' && $anggotaJemaat->status_keanggotaan !== 'Meninggal' && empty($validatedData['tanggal_meninggal'])) {
            return redirect()->back()->withInput()->withErrors(['tanggal_meninggal' => 'Isi tanggal meninggal.']);
        }
        if ($validatedData['status_keanggotaan'] !== 'Meninggal') {
            $validatedData['tanggal_meninggal'] = null;
            $validatedData['tempat_pemakaman'] = null;
        }
        if (! \Illuminate\Support\Facades\Schema::hasColumn('anggota_jemaat', 'tanggal_meninggal')) {
            unset($validatedData['tanggal_meninggal'], $validatedData['tempat_pemakaman']); // sebelum migrate di server
        }

        // Anggota yang memiliki catatan nikah tidak dapat dikembalikan ke "Belum Menikah" dari formulir ini.
        if (($validatedData['status_pernikahan'] ?? null) === 'Belum Menikah'
            && SakramenNikah::where('suami_id', $anggotaJemaat->id)->orWhere('istri_id', $anggotaJemaat->id)->exists()) {
            return redirect()->back()->withInput()->withErrors(['status_pernikahan' => 'Anggota ini memiliki catatan pernikahan. Pilih "Cerai Hidup" atau "Cerai Mati", atau koreksi catatannya di modul Pernikahan.']);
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

            // Yang sudah diubah orang lain selama formulir ini terbuka tidak dikembalikan ke isi lama.
            $anggotaJemaat->refresh();
            [$validatedData, $bentrok] = SuntingBersama::saring($anggotaJemaat, $validatedData, $request->input('_awal'));
            if ($bentrok) {
                return redirect()->route('admin.anggota-jemaat.edit', $anggotaJemaat)->withInput($request->except('_awal'))
                    ->with('error', 'Belum disimpan. Selama formulir ini terbuka, pengguna lain sudah mengubah: '.implode(', ', array_map(fn ($k) => \App\Models\RiwayatAnggota::LABEL[$k] ?? KolomAnggota::KOLOM[$k][0] ?? $k, $bentrok)).'. Lihat isi terbarunya di biodata, lalu simpan lagi bila isian Anda yang benar.');
            }

            $anggotaJemaat->update($validatedData);
             return redirect()->route('admin.anggota-jemaat.show', $anggotaJemaat->id)
                              ->with('success', 'Data Anggota Jemaat berhasil diperbarui.')
                              ->with('warning', implode(' ', array_filter([...\App\Support\JabatanOtomatis::ambilCatatan(), \App\Support\Keluarga::perluKepala($anggotaJemaat)])) ?: null);
        } catch (\Exception $e) {
            Log::error('Gagal update data: ' . $e->getMessage());
            return redirect()->back()
                             ->with('error', 'Gagal memperbarui data. Silakan periksa isian lalu coba lagi.')
                             ->withInput();
        }
    }

    // --- DESTROY ---
    public function destroy(AnggotaJemaat $anggotaJemaat)
    {
        Wilayah::pastikanJemaat($anggotaJemaat->jemaat_id);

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
                              ->with('error', 'Gagal menghapus data. Data ini mungkin masih dipakai di catatan sakramen.');
        }
    }

    // --- IMPORT FORM ---
    /** Ayah/ibu yang ditautkan harus warga di wilayah pengguna (tautan lama tetap boleh dipertahankan). */
    private function pastikanOrangTua(array $data, ?AnggotaJemaat $lama = null): void
    {
        foreach (['ayah_id', 'ibu_id'] as $kolom) {
            $id = $data[$kolom] ?? null;
            if ($id && (int) $id !== (int) $lama?->{$kolom} && ! Wilayah::bolehJemaat(AnggotaJemaat::whereKey($id)->value('jemaat_id'))) {
                throw \Illuminate\Validation\ValidationException::withMessages([$kolom => Wilayah::PESAN_TOLAK]);
            }
        }
    }

    public function showImportForm()
    {
        $jemaat = Wilayah::daftarJemaat()->load('klasis');
        // Nama jemaat yang sama ada di beberapa klasis; nama klasisnya disertakan supaya berkas tidak masuk ke jemaat yang keliru.
        $banyakKlasis = $jemaat->pluck('klasis_id')->unique()->count() > 1;
        $jemaatOptions = $jemaat->mapWithKeys(fn ($j) => [$j->id => $j->nama_jemaat.($banyakKlasis && $j->klasis ? ' ('.$j->klasis->nama_klasis.')' : '')]);

        return view('admin.anggota_jemaat.import', compact('jemaatOptions'));
    }

    // --- IMPORT ACTION ---
    public function import(Request $request)
    {
        $request->validate([
            'import_file' => 'required|file|mimes:xlsx,xls,csv|max:10240',
            'jemaat_id'   => 'required|exists:jemaat,id', 
            'cara'        => 'nullable|in:lengkapi,timpa',
            'mirip_baru'  => 'nullable|boolean',
        ], [
            'jemaat_id.required' => 'Anda wajib memilih Jemaat tujuan import data.',
            'import_file.mimes'  => 'Format file harus berupa Excel (.xlsx, .xls) atau CSV.',
        ]);

        Wilayah::pastikanJemaat($request->jemaat_id);

        try {
            $targetJemaatId = (int) $request->jemaat_id;
            @set_time_limit(600); // jemaat besar: ribuan baris
            $import = new AnggotaJemaatImport($targetJemaatId, $request->input('cara') !== 'timpa', $request->boolean('mirip_baru'));
            CocokAnggota::bergiliran($targetJemaatId, fn () => \App\Support\Aktivitas::impor('Anggota Jemaat', \App\Models\Jemaat::whereKey($targetJemaatId)->value('nama_jemaat'), $import, fn () => Excel::import($import, $request->file('import_file'))), 660);

            $pesan = "Impor selesai: {$import->baru} anggota baru, {$import->diperbarui} sudah terdaftar dan diperbarui.".($import->sektorBaru ? " {$import->sektorBaru} sektor/unit didaftarkan dari berkas." : '');
            $redirect = redirect()->route('admin.anggota-jemaat.index', ['jemaat_id' => $targetJemaatId])->with('success', $pesan);
            if ($import->dilewati) {
                $redirect->with('catatanImpor', $import->dilewati);
            }

            return $redirect;

        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e; // jemaat ini sedang diproses pengguna lain
        } catch (ValidationException $e) {
             return redirect()->back()->with('error', 'Validasi gagal: periksa kolom dan format tanggal pada berkas impor.');
        } catch (\Exception $e) {
            Log::error('Impor anggota gagal: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Impor gagal diproses. Gunakan templat resmi lalu coba lagi.');
        }
    }

    // --- EXPORT ---
    public function export(Request $request)
    {
         if ($request->query('template') === 'yes') {
             // Templat resmi: kolom sama dengan ekspor & impor, dengan lembar Petunjuk.
             return Excel::download(new \App\Exports\TemplatAnggotaExport(), 'templat_impor_anggota_jemaat.xlsx');
         }

        try {
            $fileName = 'anggota_jemaat_gpi_papua_' . date('YmdHis') . '.xlsx';
             $jemaatId = $request->query('jemaat_id') ? (int) $request->query('jemaat_id') : null;
             $klasisId = $request->query('klasis_id') ? (int) $request->query('klasis_id') : null;
             switch (Wilayah::level()) {
                 case 'jemaat':
                     $jemaatId = Wilayah::jemaatId();
                     $klasisId = null;
                     break;
                 case 'klasis':
                     $klasisId = Wilayah::klasisId();
                     if ($jemaatId && ! Wilayah::bolehJemaat($jemaatId)) {
                         abort(403, Wilayah::PESAN_TOLAK);
                     }
                     break;
                 case 'sinode':
                     break;
                 default:
                     abort(403, Wilayah::PESAN_TOLAK);
             }
             $search = $request->query('search');
             $nomorKkFilter = $request->query('nomor_kk_filter'); 

             $status = in_array($request->query('status_keanggotaan'), \App\Support\KolomAnggota::PILIHAN['status_keanggotaan'], true) ? $request->query('status_keanggotaan') : null;
             $export = new AnggotaJemaatExport($search, $klasisId, $jemaatId, $nomorKkFilter, $status);

             return \App\Support\XlsxAlir::unduh($fileName, $export->headings(), $export->baris());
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
        
        Wilayah::pastikanJemaat($anggota->jemaat_id);

        $keluarga = collect();

        if ($anggota->nomor_kk) {
            $keluarga = AnggotaJemaat::where('nomor_kk', $anggota->nomor_kk)
                        ->where('jemaat_id', $anggota->jemaat_id)
                        ->orderByRaw("FIELD(status_dalam_keluarga, 'Kepala Keluarga', 'Istri', 'Anak', 'Famili Lain')")
                        ->orderBy('tanggal_lahir')
                        ->get();
        } elseif ($anggota->kode_keluarga_internal) {
            $keluarga = AnggotaJemaat::where('kode_keluarga_internal', $anggota->kode_keluarga_internal)
                        ->where('jemaat_id', $anggota->jemaat_id)
                        ->orderByRaw("FIELD(status_dalam_keluarga, 'Kepala Keluarga', 'Istri', 'Anak', 'Famili Lain')")
                        ->orderBy('tanggal_lahir')
                        ->get();
        } else {
            $keluarga = collect([$anggota]);
        }

        $setting = Setting::first(); 

        $pdf = Pdf::loadView('admin.anggota_jemaat.cetak-kk', compact('anggota', 'keluarga', 'setting'))
                  ->setPaper(\App\Support\Kertas::F4, 'landscape'); 

        return $pdf->stream('KK-' . Str::slug($anggota->nama_kepala_keluarga ?? $anggota->nama_lengkap) . '.pdf');
    }

    // --- CETAK FORMULIR SENSUS KOSONG ---
    public function cetakFormulirKosong()
    {
        $setting = Setting::first();
        
        $pdf = Pdf::loadView('admin.anggota_jemaat.formulir-sensus', compact('setting'))
                  ->setPaper(\App\Support\Kertas::F4, 'portrait');

        return $pdf->stream('Formulir_Sensus_Jemaat_GPI.pdf');
    }
}