<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pegawai;
use App\Models\Klasis;
use App\Models\Jemaat;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Support\Akses;
use App\Support\Penempatan;
use App\Support\Wilayah;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class PegawaiController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $query = Pegawai::with(['klasis', 'jemaat', 'jemaatIbadah', 'user']);

        Wilayah::scopeKolom($query);

        $statsQuery = clone $query;
        $stats = $statsQuery->reorder()->selectRaw('
            count(*) as total,
            sum(case when jenis_pegawai = "Pendeta" then 1 else 0 end) as total_pendeta,
            sum(case when jenis_pegawai = "Pengajar" then 1 else 0 end) as total_pengajar,
            sum(case when jenis_pegawai not in ("Pendeta", "Pengajar") then 1 else 0 end) as total_pegawai,
            sum(case when status_aktif = "Aktif" then 1 else 0 end) as total_aktif
        ')->first();

        $this->terapkanFilter($query, $request);

        $pegawais = $query->latest()->paginate(15)->withQueryString();

        return view('admin.pegawai.index', compact('pegawais', 'stats'));
    }

    public function create()
    {
        $klasisList = Klasis::orderBy('nama_klasis')->get();
        return view('admin.pegawai.create', compact('klasisList'));
    }

    public function store(Request $request)
    {
        $data = $this->validasi($request);
        $passwordAwal = Str::password(10, symbols: false);

        try {
            $pegawai = DB::transaction(function () use ($request, $data, $passwordAwal) {
                $email = $request->email ?: strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $request->nipg) . '@gpipapua.org');
                if (User::where('email', $email)->exists()) {
                    throw ValidationException::withMessages(['email' => 'Email login ' . $email . ' sudah dipakai akun lain. Isi email lain secara manual.']);
                }

                $user = User::create([
                    'name' => $data['nama_lengkap'],
                    'email' => $email,
                    'password' => Hash::make($passwordAwal),
                    'klasis_id' => $data['klasis_id'] ?? null,
                    'jemaat_id' => $data['jemaat_id'] ?? null,
                ]);
                if ($request->hasFile('foto_diri')) {
                    $data['foto_diri'] = $request->file('foto_diri')->store('foto_pegawai', 'public');
                }

                $pegawai = Pegawai::create(array_merge($data, [
                    'user_id' => $user->id,
                    'email' => $email,
                    'status_aktif' => $data['status_aktif'] ?? 'Aktif',
                    'tanggal_pensiun' => Pegawai::hitungTanggalPensiun($data['tanggal_lahir'], $data['jenis_pegawai']),
                ]));

                $user->update(['pegawai_id' => $pegawai->id]);
                $pegawai->setRelation('user', $user);
                $pegawai->sinkronAksesLogin();

                return $pegawai;
            });
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::error('Gagal menyimpan pegawai: ' . $e->getMessage());
            return back()->withInput()->with('error', 'Gagal menyimpan data personel. Silakan coba lagi.');
        }

        return redirect()->route('admin.kepegawaian.pegawai.show', $pegawai->id)
            ->with('success', 'Data personel tersimpan. Akun login: ' . $pegawai->email . ' | Kata sandi awal: ' . $passwordAwal . ' (catat sekarang, hanya ditampilkan sekali; minta pegawai menggantinya setelah masuk).');
    }

    public function show(Pegawai $pegawai)
    {
        Wilayah::pastikanRekaman($pegawai);
        $pegawai->load([
            'keluarga', 'pendidikan', 'riwayatSk', 'klasis', 'jemaat',
            'mutasiHistory.asalKlasis', 'mutasiHistory.asalJemaat', 'mutasiHistory.tujuanKlasis', 'mutasiHistory.tujuanJemaat',
        ]);
        $bisaKelola = Akses::boleh('pegawai_kelola');
        $keluargaJemaat = \App\Models\AnggotaJemaat::with('jemaat')
            ->where('pegawai_id', $pegawai->id)
            ->where('kategori_keanggotaan', 'Keluarga Pendeta')
            ->orderBy('nama_lengkap')->get();

        $jabatanBagan = Penempatan::jabatanDitinggalkan($pegawai, true);
        $skMenunggu = Penempatan::menunggu($pegawai);

        return view('admin.pegawai.show', compact('pegawai', 'bisaKelola', 'keluargaJemaat', 'jabatanBagan', 'skMenunggu'));
    }

    public function edit(Pegawai $pegawai)
    {
        $klasisList = Klasis::orderBy('nama_klasis')->get();
        $jemaatList = Jemaat::where('klasis_id', $pegawai->klasis_id)->orderBy('nama_jemaat')->get();
        return view('admin.pegawai.edit', compact('pegawai', 'klasisList', 'jemaatList'));
    }

    public function update(Request $request, Pegawai $pegawai)
    {
        $data = $this->jagaPenempatan($pegawai, $this->validasi($request, $pegawai));
        $this->pastikanEmailBoleh($pegawai, $data['email'] ?? null);

        if ($request->hasFile('foto_diri')) {
            if ($pegawai->foto_diri && Storage::disk('public')->exists($pegawai->foto_diri)) {
                Storage::disk('public')->delete($pegawai->foto_diri);
            }
            $data['foto_diri'] = $request->file('foto_diri')->store('foto_pegawai', 'public');
        }

        // Sanitasi: Kosongkan tahbisan jika diubah menjadi non-Pendeta
        if ($data['jenis_pegawai'] !== 'Pendeta') {
            $data['tanggal_tahbisan'] = null;
            $data['tempat_tahbisan'] = null;
        }

        $data['tanggal_pensiun'] = Pegawai::hitungTanggalPensiun($data['tanggal_lahir'], $data['jenis_pegawai']);

        // Email dikosongkan di form = pertahankan email lama (akun login tetap memakainya).
        if (empty($data['email'])) {
            unset($data['email']);
        }
        $jenisLama = $pegawai->jenis_pegawai;

        DB::transaction(function () use ($pegawai, $data, $jenisLama) {
            $pegawai->update($data);

            if ($user = $pegawai->user) {
                $user->update(array_filter([
                    'name' => $data['nama_lengkap'],
                    'klasis_id' => $pegawai->klasis_id,
                    'jemaat_id' => $pegawai->jemaat_id,
                    'email' => $data['email'] ?? null,
                ], fn ($v, $k) => $k !== 'email' || $v, ARRAY_FILTER_USE_BOTH));
            }

            // Peran dasar mengikuti jenis pegawai; status nonaktif mencabut akses, aktif kembali memulihkannya.
            $pegawai->sinkronAksesLogin($jenisLama);
        });

        return redirect()->route('admin.kepegawaian.pegawai.show', $pegawai->id)->with('success', 'Data diperbarui dengan sukses.')
            ->with('warning', implode(' ', \App\Support\JabatanOtomatis::ambilCatatan()) ?: null);
    }

    public function destroy(Pegawai $pegawai)
    {
        if ($pegawai->user_id && (int) $pegawai->user_id === (int) Auth::id()) {
            return back()->with('error', 'Anda tidak dapat menghapus data kepegawaian akun Anda sendiri.');
        }
        if ($pegawai->user && $pegawai->user->hasAnyRole(['Super Admin'])) {
            return back()->with('error', 'Akun Super Admin tidak dapat dihapus melalui modul kepegawaian.');
        }

        if ($pegawai->user) $pegawai->user->delete();
        $pegawai->delete();
        return redirect()->route('admin.kepegawaian.pegawai.index')->with('success', 'Data pegawai diarsipkan dan akun login-nya dihapus.');
    }

    public function print($id)
    {
        $pegawai = Pegawai::with(['klasis', 'jemaat', 'riwayatSk'])->findOrFail($id);
        Wilayah::pastikanRekaman($pegawai);
        $setting = \App\Models\Setting::utama();
        $pdf = Pdf::loadView('admin.pegawai.pdf_biodata', compact('pegawai', 'setting'));
        $pdf->setPaper(\App\Support\Kertas::F4, 'portrait');
        $namaFile = 'Kutipan_Buku_Induk_' . str_replace(' ', '_', $pegawai->nama_lengkap) . '.pdf';
        return $pdf->stream($namaFile);
    }    

    /** Ekspor daftar pegawai (sesuai filter) ke CSV yang dapat dibuka di Excel. */
    public function showImportForm()
    {
        return view('admin.pegawai.import');
    }

    public function import(Request $request)
    {
        $request->validate(['import_file' => 'required|file|mimes:xlsx,xls,csv|max:10240'], [
            'import_file.mimes' => 'Format file harus berupa Excel (.xlsx, .xls) atau CSV.',
        ]);

        try {
            @set_time_limit(300);
            $import = new \App\Imports\PegawaiImport;
            \App\Support\Aktivitas::impor('Pegawai & Pendeta', null, $import, fn () => DB::transaction(fn () => Excel::import($import, $request->file('import_file'))));
        } catch (\Throwable $e) {
            Log::error('Impor pegawai gagal: '.$e->getMessage());

            return back()->with('error', 'Impor gagal diproses, tidak ada data yang disimpan. Gunakan templat resmi lalu coba lagi.');
        }

        $pesan = "Impor selesai: {$import->baru} pegawai baru, {$import->diperbarui} sudah terdaftar dan dilengkapi, {$import->keluarga} anggota keluarga ditambahkan."
            .($import->tanpaNipg ? " {$import->tanpaNipg} orang memakai NIPG sementara (BELUM-…); ganti dengan NIPG resmi." : '');
        $catatan = $import->dilewati;

        return redirect()->route('admin.kepegawaian.pegawai.index')->with('success', $pesan)
            ->with('warning', $catatan ? count($catatan).' catatan: '.implode(' ', array_slice($catatan, 0, 8)).(count($catatan) > 8 ? ' …' : '') : null);
    }

    public function export(Request $request)
    {
        if ($request->query('template') === 'yes') {
            return Excel::download(new \App\Exports\TemplatPegawaiExport, 'templat_impor_pegawai.xlsx');
        }

        $query = Pegawai::with(['klasis', 'jemaat', 'jemaatIbadah']);
        Wilayah::scopeKolom($query);
        $this->terapkanFilter($query, $request);

        $namaFile = 'Data_Pegawai_' . now()->format('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8
            fputcsv($out, \App\Support\Csv::baris(['NIPG', 'Nama Lengkap', 'Jenis Pegawai', 'Status Kepegawaian', 'Status Aktif', 'JK', 'Tempat Lahir', 'Tanggal Lahir', 'Tanggal Pensiun', 'Klasis', 'Jemaat', 'Jemaat Tempat Beribadah', 'No HP', 'Email']), ';');
            $query->orderBy('nama_lengkap')->chunk(500, function ($rows) use ($out) {
                foreach ($rows as $p) {
                    fputcsv($out, \App\Support\Csv::baris([
                        $p->nipg,
                        trim(($p->gelar_depan ? $p->gelar_depan . ' ' : '') . $p->nama_lengkap . ($p->gelar_belakang ? ', ' . $p->gelar_belakang : '')),
                        $p->jenis_pegawai,
                        $p->status_kepegawaian,
                        $p->status_aktif,
                        $p->jenis_kelamin,
                        $p->tempat_lahir,
                        $p->tanggal_lahir ? \Carbon\Carbon::parse($p->tanggal_lahir)->format('d-m-Y') : '',
                        $p->tanggal_pensiun ? \Carbon\Carbon::parse($p->tanggal_pensiun)->format('d-m-Y') : '',
                        $p->klasis->nama_klasis ?? 'Sinode',
                        $p->jemaat->nama_jemaat ?? '',
                        $p->jemaatIbadah->nama_jemaat ?? '',
                        $p->no_hp,
                        $p->email,
                    ]), ';');
                }
            });
            fclose($out);
        }, $namaFile, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Email adalah kunci atur ulang kata sandi. Untuk akun yang juga memegang peran kantor (Super Admin, Admin …),
     * hanya Super Admin yang boleh menggantinya; tanpa ini akun itu dapat diambil alih lewat data pegawai.
     */
    private function pastikanEmailBoleh(Pegawai $pegawai, ?string $email): void
    {
        $akun = $pegawai->user;
        if (! $akun || ! $email || strcasecmp($email, (string) $akun->email) === 0 || Auth::user()->hasRole('Super Admin')) {
            return;
        }
        if ($akun->roles->pluck('name')->diff(['Pendeta', 'Pegawai'])->isNotEmpty()) {
            throw ValidationException::withMessages(['email' => 'Pegawai ini memegang akun kantor. Email login-nya hanya dapat diganti oleh Super Admin.']);
        }
    }

    private function terapkanFilter($query, Request $request): void
    {
        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('nama_lengkap', 'like', '%' . $request->search . '%')
                  ->orWhere('nipg', 'like', '%' . $request->search . '%');
            });
        }
        if ($request->filled('kategori')) {
            $query->where('jenis_pegawai', (string) $request->kategori);
        }
        if ($request->filled('status')) {
            $query->where('status_aktif', (string) $request->status);
        }
    }

    /** Tempat tugas yang sudah terisi hanya berubah lewat SK mutasi, supaya riwayat dan masa tugasnya benar. */
    private function jagaPenempatan(Pegawai $pegawai, array $data): array
    {
        if (! Penempatan::terkunci($pegawai)) {
            return $data;
        }
        foreach (['klasis_id', 'jemaat_id'] as $kolom) {
            if (! empty($data[$kolom]) && (int) $data[$kolom] !== (int) $pegawai->{$kolom}) {
                throw ValidationException::withMessages(['jemaat_id' => 'Tempat tugas hanya dapat diubah lewat SK Mutasi.']);
            }
            unset($data[$kolom]);
        }

        return $data;
    }

    /** Validasi & ambil hanya field biodata yang boleh diisi dari form. */
    private function validasi(Request $request, ?Pegawai $pegawai = null): array
    {
        $rules = [
            'nama_lengkap' => 'required|string|max:255',
            'gelar_depan' => 'nullable|string|max:50',
            'gelar_belakang' => 'nullable|string|max:100',
            'nipg' => ['required', 'string', 'max:20', Rule::unique('pegawai', 'nipg')->ignore($pegawai?->id)],
            // Nilai lama di luar daftar (data hasil migrasi) tetap diterima agar rekaman bisa disunting.
            'jenis_pegawai' => ['required', Rule::in(array_filter([...array_keys(Pegawai::JENIS_PEGAWAI), $pegawai?->jenis_pegawai]))],
            'status_kepegawaian' => ['required', Rule::in(array_filter([...array_keys(Pegawai::STATUS_KEPEGAWAIAN), $pegawai?->status_kepegawaian]))],
            'status_aktif' => ['nullable', Rule::in(array_keys(Pegawai::STATUS_AKTIF))],
            'tempat_lahir' => 'nullable|string|max:100',
            'tanggal_lahir' => 'required|date|before:today',
            'jenis_kelamin' => 'required|in:L,P',
            'golongan_terakhir' => 'nullable|string|max:50',
            'jabatan_terakhir' => 'nullable|string|max:255',
            'tmt_pegawai' => 'nullable|date|after:tanggal_lahir',
            'npwp' => 'nullable|string|max:30',
            'no_bpjs_kesehatan' => 'nullable|string|max:30',
            'no_bpjs_ketenagakerjaan' => 'nullable|string|max:30',
            'nomor_sk_kependetaan' => 'nullable|string|max:255',
            'pendidikan_teologi_terakhir' => 'nullable|string|max:255',
            'institusi_pendidikan_teologi' => 'nullable|string|max:255',
            'catatan_khusus' => 'nullable|string|max:2000',
            'status_pernikahan' => 'nullable|string|max:50',
            'golongan_darah' => 'nullable|string|max:5',
            'nik_ktp' => 'nullable|digits:16',
            'alamat_domisili' => 'nullable|string|max:500',
            'no_hp' => 'nullable|string|max:20',
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($pegawai?->user_id ?? 0)],
            'klasis_id' => 'nullable|exists:klasis,id',
            'jemaat_id' => 'nullable|exists:jemaat,id',
            ...(Pegawai::adaKolomIbadah() ? ['jemaat_ibadah_id' => 'nullable|exists:jemaat,id'] : []),
            'foto_diri' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'tanggal_tahbisan' => 'nullable|date',
            'tempat_tahbisan' => 'nullable|string|max:255',
        ];

        if ($request->jenis_pegawai == 'Pendeta') {
            $rules['tanggal_tahbisan'] = 'required|date|after:tanggal_lahir';
            $rules['tempat_tahbisan'] = 'required|string|max:255';
        }

        $data = $request->validate($rules, [
            'nik_ktp.digits' => 'NIK KTP harus 16 digit angka.',
            'nipg.unique' => 'NIPG sudah terdaftar, termasuk pada arsip pegawai yang pernah dihapus.',
            'nipg.max' => 'NIPG maksimal 20 karakter.',
        ]);
        unset($data['foto_diri']);

        // Jemaat tugas harus berada di klasis yang dipilih (klasis diturunkan dari jemaat).
        if (! empty($data['jemaat_id'])) {
            $klasisJemaat = Wilayah::klasisDariJemaat((int) $data['jemaat_id']);
            if (! empty($data['klasis_id']) && (int) $data['klasis_id'] !== $klasisJemaat) {
                throw ValidationException::withMessages(['jemaat_id' => 'Jemaat yang dipilih tidak berada di klasis tersebut.']);
            }
            $data['klasis_id'] = $klasisJemaat;
        }

        return $data;
    }
}
