<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AnggotaJemaat;
use App\Models\DisiplinGereja;
use App\Models\Jemaat;
use App\Models\PejabatGerejawi;
use App\Models\PemilihanCalon;
use App\Models\PemilihanMajelis;
use App\Models\PemilihanPemilih;
use App\Support\Akses;
use App\Support\Wilayah;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Pemilihan Penatua & Diaken (Peraturan Khusus No. 5).
 * Majelis Jemaat (Pendeta / Admin Jemaat) menjalankan tahap jemaat; MPK (Admin Klasis) mengesahkan DPT.
 */
class PemilihanMajelisController extends Controller
{
    public function index()
    {
        if (Wilayah::level() === 'none') {
            return redirect()->route('admin.dashboard')->with('error', 'Akun Anda belum ditugaskan pada Jemaat/Klasis manapun.');
        }
        $q = PemilihanMajelis::with(['jemaat:id,nama_jemaat', 'klasis:id,nama_klasis'])->withCount([
            'pemilih as jumlah_pemilih' => fn ($w) => $w->where('memenuhi', true),
            'calon as jumlah_calon' => fn ($w) => $w->whereIn('status', ['diajukan', 'tetap', 'terpilih', 'tidak_terpilih']),
        ]);
        Wilayah::scopeKolom($q, 'jemaat_id', 'klasis_id');

        return view('admin.pemilihan.index', [
            'data' => $q->orderByRaw("tahap = 'dpt_diajukan' desc")->latest('tahun')->latest('id')->paginate(20),
            'bolehMulai' => $this->bolehJemaatLevel() && Akses::bolehUbah('pemilihan'),
            'tahunUsul' => now()->month >= 10 ? now()->year + 1 : now()->year,
        ]);
    }

    public function store(Request $request)
    {
        abort_unless($this->bolehJemaatLevel() && Akses::bolehUbah('pemilihan'), 403);
        $jemaatId = Wilayah::level() === 'jemaat' ? Wilayah::jemaatId() : $request->integer('jemaat_id');
        abort_unless($jemaatId && Wilayah::bolehJemaat($jemaatId), 403, Wilayah::PESAN_TOLAK);

        $data = $request->validate([
            'tahun' => 'required|integer|min:'.(now()->year - 1).'|max:'.(now()->year + 2),
            'kuota_penatua' => 'required|integer|min:0|max:200',
            'kuota_diaken' => 'required|integer|min:0|max:200',
        ]);
        if (PemilihanMajelis::where('jemaat_id', $jemaatId)->where('tahun', $data['tahun'])->exists()) {
            throw ValidationException::withMessages(['tahun' => 'Pemilihan tahun '.$data['tahun'].' untuk jemaat ini sudah dibuat.']);
        }

        $p = PemilihanMajelis::create($data + ['jemaat_id' => $jemaatId, 'klasis_id' => Wilayah::klasisDariJemaat($jemaatId), 'tahap' => 'dps']);
        $n = $this->susunDps($p);
        $p->catat('Pemilihan dibuat; daftar pemilih sementara disusun otomatis', $n.' anggota sidi diperiksa');
        $p->save();

        return redirect()->route('admin.pemilihan.show', $p)->with('success', 'Daftar pemilih sementara disusun otomatis dari data anggota sidi. Periksa yang tidak memenuhi syarat, lalu umumkan.');
    }

    public function show(PemilihanMajelis $pemilihan)
    {
        $this->pastikanLihat($pemilihan);
        $p = $pemilihan->load(['jemaat', 'klasis']);
        $pemilih = $p->pemilih()->orderByDesc('memenuhi')->orderBy('sektor')->orderBy('nama')->get();
        $calon = $p->calon()->orderBy('jabatan')->orderByDesc('suara')->orderBy('nama')->get();

        return view('admin.pemilihan.show', [
            'p' => $p,
            'pemilih' => $pemilih,
            'calon' => $calon,
            'jemaatBoleh' => $this->bolehUrusJemaat($p),
            'mpkBoleh' => $this->bolehMpk($p),
            'minPengusul' => $p->minimalPengusul(),
            'calonPilihan' => $pemilih->where('memenuhi', true)->whereNotIn('anggota_jemaat_id', $calon->pluck('anggota_jemaat_id'))->values(),
            'panitia' => AnggotaJemaat::whereIn('id', (array) $p->panitia)->orderBy('nama_lengkap')->get(['id', 'nama_lengkap']),
            'calonPanitia' => AnggotaJemaat::where('jemaat_id', $p->jemaat_id)->aktif()->whereNotNull('tanggal_sidi')->orderBy('nama_lengkap')->get(['id', 'nama_lengkap']),
        ]);
    }

    /** Tambahkan anggota sidi baru ke DPS / buang yang sudah tidak aktif (status lama tetap). */
    public function perbaruiDps(PemilihanMajelis $pemilihan)
    {
        $this->pastikanJemaat($pemilihan);
        abort_unless($pemilihan->tahap === 'dps', 422, 'Daftar hanya dapat diperbarui sebelum ditetapkan.');
        $n = $this->susunDps($pemilihan);
        $pemilihan->catat('Daftar pemilih diperbarui dari data anggota');
        $pemilihan->save();

        return back()->with('success', 'Daftar pemilih diperbarui ('.$n.' anggota sidi).');
    }

    /** Hasil penelitian keberatan/usul perubahan: ubah status seorang pemilih (Pasal 4–5). */
    public function ubahPemilih(Request $request, PemilihanMajelis $pemilihan, PemilihanPemilih $pemilih)
    {
        $this->pastikanJemaat($pemilihan);
        abort_unless((int) $pemilih->pemilihan_id === $pemilihan->id, 404);
        abort_unless($pemilihan->tahap === 'dps', 422, 'Daftar pemilih sudah ditetapkan.');
        $data = $request->validate(['memenuhi' => 'required|boolean', 'alasan' => 'required|string|min:3|max:200'], ['alasan.required' => 'Tuliskan dasar perubahan (hasil penelitian Majelis).']);

        $pemilih->update(['memenuhi' => (bool) $data['memenuhi'], 'alasan' => 'Majelis: '.$data['alasan']]);
        $pemilihan->catat(($data['memenuhi'] ? 'Dimasukkan' : 'Dicoret').' dari daftar pemilih: '.$pemilih->nama, $data['alasan']);
        $pemilihan->save();

        return back()->with('success', $pemilih->nama.($data['memenuhi'] ? ' dimasukkan ke' : ' dicoret dari').' daftar pemilih.');
    }

    /** Satu pintu untuk perpindahan tahap. */
    public function langkah(Request $request, PemilihanMajelis $pemilihan)
    {
        $this->pastikanLihat($pemilihan);
        $p = $pemilihan;
        $aksi = $request->input('aksi');
        $hariIni = now()->startOfDay();

        switch ($aksi) {
            case 'umumkan_dps':
                $this->pastikanJemaat($p);
                $this->wajibTahap($p, 'dps');
                $tgl = Carbon::parse($request->validate(['tanggal' => 'required|date|before_or_equal:today'])['tanggal']);
                $p->dps_diumumkan = $tgl;
                $p->catat('DPS diumumkan', 'Keberatan dibuka 14 hari s.d. '.$tgl->copy()->addDays(PemilihanMajelis::HARI_KEBERATAN)->translatedFormat('d M Y'));
                $pesan = 'Tanggal pengumuman dicatat. Daftar dapat ditetapkan mulai '.$tgl->copy()->addDays(PemilihanMajelis::HARI_KEBERATAN)->translatedFormat('d F Y').'.';
                break;

            case 'ajukan_dpt':
                $this->pastikanJemaat($p);
                $this->wajibTahap($p, 'dps');
                if (! $p->dps_diumumkan) {
                    return back()->with('error', 'Umumkan daftar pemilih sementara lebih dulu (Pasal 4 ayat 2).');
                }
                $boleh = $p->dps_diumumkan->copy()->addDays(PemilihanMajelis::HARI_KEBERATAN);
                if ($hariIni->lt($boleh)) {
                    return back()->with('error', 'Masa keberatan 14 hari belum selesai. Daftar dapat ditetapkan mulai '.$boleh->translatedFormat('d F Y').' (Pasal 4 ayat 3–4).');
                }
                $p->tahap = 'dpt_diajukan';
                $p->dpt_ditetapkan = $hariIni;
                $p->catat('Majelis Jemaat menetapkan DPT dan mengirim ke MPK', $p->pemilih()->where('memenuhi', true)->count().' pemilih');
                $pesan = 'Daftar Pemilih Tetap dikirim ke MPK untuk disahkan.';
                break;

            case 'sahkan_dpt':
            case 'kembalikan_dpt':
                abort_unless($this->bolehMpk($p), 403, 'Pengesahan DPT wewenang Majelis Pekerja Klasis (Pasal 2 ayat 6).');
                $this->wajibTahap($p, 'dpt_diajukan');
                if ($aksi === 'sahkan_dpt') {
                    $p->tahap = 'pencalonan';
                    $p->dpt_disahkan = $hariIni;
                    $p->dpt_disahkan_oleh = Auth::id();
                    $p->catat('DPT disahkan MPK');
                    $pesan = 'DPT disahkan. Majelis Jemaat dapat membuka pencalonan.';
                } else {
                    $catatan = $request->validate(['catatan' => 'required|string|min:5|max:1000'])['catatan'];
                    $p->tahap = 'dps';
                    $p->catat('DPT dikembalikan MPK', $catatan);
                    $pesan = 'DPT dikembalikan ke Majelis Jemaat.';
                }
                break;

            case 'umumkan_calon':
                $this->pastikanJemaat($p);
                $this->wajibTahap($p, 'pencalonan');
                $tgl = Carbon::parse($request->validate(['tanggal' => 'required|date|before_or_equal:today'])['tanggal']);
                if (! $p->calon()->where('status', 'diajukan')->exists()) {
                    return back()->with('error', 'Belum ada calon yang diterima.');
                }
                $p->tahap = 'calon';
                $p->calon_diumumkan = $tgl;
                $p->catat('Nama calon diumumkan; pekan orientasi & masa keberatan 14 hari dimulai');
                $pesan = 'Nama calon diumumkan. Catat kehadiran pekan orientasi; daftar calon dapat ditetapkan mulai '.$tgl->copy()->addDays(PemilihanMajelis::HARI_KEBERATAN)->translatedFormat('d F Y').'.';
                break;

            case 'tetapkan_calon':
                $this->pastikanJemaat($p);
                $this->wajibTahap($p, 'calon');
                $boleh = $p->calon_diumumkan->copy()->addDays(PemilihanMajelis::HARI_KEBERATAN);
                if ($hariIni->lt($boleh)) {
                    return back()->with('error', 'Masa keberatan atas daftar calon belum selesai (sampai '.$boleh->translatedFormat('d F Y').', Pasal 7 ayat 10).');
                }
                $gugur = $p->calon()->where('status', 'diajukan')->where('orientasi', false)->update(['status' => 'gugur', 'alasan' => 'Tidak setia mengikuti pekan orientasi (Pasal 7 ayat 9)']);
                $p->calon()->where('status', 'diajukan')->update(['status' => 'tetap']);
                $p->tahap = 'pemungutan';
                $p->catat('Daftar calon tetap ditetapkan', $gugur ? $gugur.' calon gugur karena orientasi' : null);
                $pesan = 'Daftar calon tetap ditetapkan'.($gugur ? '; '.$gugur.' calon gugur karena tidak mengikuti orientasi.' : '.');
                break;

            case 'tetapkan_hasil':
                $this->pastikanJemaat($p);
                $this->wajibTahap($p, 'pemungutan');
                $pesan = $this->tetapkanHasil($request, $p);
                break;

            case 'tahbiskan':
                $this->pastikanJemaat($p);
                $this->wajibTahap($p, 'selesai');
                $tgl = Carbon::parse($request->validate(['tanggal' => 'required|date'])['tanggal']);
                $pesan = $this->tahbiskan($p, $tgl);
                break;

            default:
                abort(422);
        }

        $p->save();

        return back()->with('success', $pesan);
    }

    /** Panitia pemilihan: diketuai Ketua Majelis, paling banyak 10 orang (Pasal 6). */
    public function panitia(Request $request, PemilihanMajelis $pemilihan)
    {
        $this->pastikanJemaat($pemilihan);
        abort_if($pemilihan->sudah('selesai'), 422);
        $data = $request->validate([
            'panitia' => 'nullable|array|max:'.PemilihanMajelis::MAKS_PANITIA,
            'panitia.*' => ['integer', Rule::exists('anggota_jemaat', 'id')->where('jemaat_id', $pemilihan->jemaat_id)],
            'panitia_dilantik' => 'nullable|date',
        ], ['panitia.max' => 'Anggota panitia paling banyak 10 orang (Pasal 6 ayat 3).']);

        $ids = array_values(array_unique(array_map('intval', $data['panitia'] ?? [])));
        $bentrok = $pemilihan->calon()->whereIn('anggota_jemaat_id', $ids)->whereNotIn('status', ['ditolak', 'gugur'])->pluck('nama');
        if ($bentrok->isNotEmpty()) {
            throw ValidationException::withMessages(['panitia' => 'Anggota panitia yang dicalonkan harus diganti (Pasal 6 ayat 4): '.$bentrok->implode(', ')]);
        }
        $pemilihan->update(['panitia' => $ids, 'panitia_dilantik' => $data['panitia_dilantik'] ?? null]);

        return back()->with('success', 'Susunan panitia disimpan.');
    }

    public function tambahCalon(Request $request, PemilihanMajelis $pemilihan)
    {
        $this->pastikanJemaat($pemilihan);
        $this->wajibTahap($pemilihan, 'pencalonan');
        $min = $pemilihan->minimalPengusul();
        $data = $request->validate([
            'anggota_jemaat_id' => 'required|integer',
            'jabatan' => 'required|in:Penatua,Diaken',
            'jumlah_pengusul' => 'required|integer|min:'.$min,
            'bersedia' => 'accepted',
        ], [
            'jumlah_pengusul.min' => 'Daftar calon harus ditandatangani sekurang-kurangnya '.$min.' pemilih (Pasal 7 ayat 3).',
            'bersedia.accepted' => 'Calon wajib menandatangani surat pernyataan kesediaan (Pasal 7 ayat 4).',
        ]);

        $baris = $pemilihan->pemilih()->where('anggota_jemaat_id', $data['anggota_jemaat_id'])->where('memenuhi', true)->first();
        if (! $baris) {
            throw ValidationException::withMessages(['anggota_jemaat_id' => 'Calon harus terdaftar dalam Daftar Pemilih Tetap (Pasal 3 ayat 6).']);
        }
        if (in_array((int) $data['anggota_jemaat_id'], (array) $pemilihan->panitia, true)) {
            throw ValidationException::withMessages(['anggota_jemaat_id' => $baris->nama.' anggota panitia; ganti dulu di susunan panitia (Pasal 6 ayat 4).']);
        }
        if (DisiplinGereja::anggotaTerbatas([(int) $data['anggota_jemaat_id']])) {
            throw ValidationException::withMessages(['anggota_jemaat_id' => $baris->nama.' sedang menjalani disiplin gereja (Pasal 3 ayat 4).']);
        }
        if ($pemilihan->calon()->where('anggota_jemaat_id', $data['anggota_jemaat_id'])->exists()) {
            throw ValidationException::withMessages(['anggota_jemaat_id' => $baris->nama.' sudah tercatat sebagai calon.']);
        }

        PemilihanCalon::create([
            'pemilihan_id' => $pemilihan->id, 'anggota_jemaat_id' => $baris->anggota_jemaat_id, 'nama' => $baris->nama,
            'jabatan' => $data['jabatan'], 'sektor' => $baris->sektor, 'jumlah_pengusul' => $data['jumlah_pengusul'],
            'bersedia' => true, 'status' => 'diajukan',
        ]);

        return back()->with('success', $baris->nama.' dicatat sebagai calon '.$data['jabatan'].'.');
    }

    /** Tolak/terima kembali calon, centang orientasi, atau hapus (salah input). */
    public function ubahCalon(Request $request, PemilihanMajelis $pemilihan, PemilihanCalon $calon)
    {
        $this->pastikanJemaat($pemilihan);
        abort_unless((int) $calon->pemilihan_id === $pemilihan->id, 404);
        $aksi = $request->input('aksi');

        if ($aksi === 'orientasi') {
            $this->wajibTahap($pemilihan, 'calon');
            $calon->update(['orientasi' => ! $calon->orientasi]);

            return back();
        }
        abort_unless(in_array($pemilihan->tahap, ['pencalonan', 'calon'], true), 422, 'Daftar calon sudah ditetapkan.');
        if ($aksi === 'tolak') {
            $alasan = $request->validate(['alasan' => 'required|string|min:3|max:200'])['alasan'];
            $calon->update(['status' => 'ditolak', 'alasan' => $alasan]);
        } elseif ($aksi === 'terima') {
            $calon->update(['status' => 'diajukan', 'alasan' => null]);
        } elseif ($aksi === 'hapus' && $pemilihan->tahap === 'pencalonan') {
            $calon->delete();
        } else {
            abort(422);
        }

        return back()->with('success', 'Data calon diperbarui.');
    }

    /** Catat perolehan suara (Pasal 9). */
    public function suara(Request $request, PemilihanMajelis $pemilihan)
    {
        $this->pastikanJemaat($pemilihan);
        $this->wajibTahap($pemilihan, 'pemungutan');
        $data = $request->validate([
            'tanggal_pemilihan' => 'required|date|before_or_equal:today',
            'tempat_pemilihan' => 'nullable|string|max:150',
            'surat_suara_sah' => 'required|integer|min:0',
            'surat_suara_batal' => 'required|integer|min:0',
            'suara' => 'required|array',
            'suara.*' => 'nullable|integer|min:0',
        ]);
        $pemilih = $pemilihan->pemilih()->where('memenuhi', true)->count();
        if ($data['surat_suara_sah'] + $data['surat_suara_batal'] > $pemilih) {
            throw ValidationException::withMessages(['surat_suara_sah' => 'Jumlah surat suara ('.($data['surat_suara_sah'] + $data['surat_suara_batal']).') melebihi jumlah pemilih terdaftar ('.$pemilih.').']);
        }
        DB::transaction(function () use ($pemilihan, $data) {
            foreach ($pemilihan->calon()->where('status', 'tetap')->get() as $c) {
                $c->update(['suara' => (int) ($data['suara'][$c->id] ?? 0)]);
            }
            $pemilihan->update(collect($data)->except('suara')->all());
        });

        return back()->with('success', 'Perolehan suara disimpan. Periksa lalu tekan “Tetapkan hasil”.');
    }

    public function cetak(PemilihanMajelis $pemilihan, string $jenis)
    {
        $this->pastikanLihat($pemilihan);
        abort_unless(in_array($jenis, ['dpt', 'calon', 'laporan'], true), 404);
        $pemilihan->load(['jemaat.klasis']);

        return view('admin.pemilihan.cetak', [
            'p' => $pemilihan,
            'jenis' => $jenis,
            'pemilih' => $pemilihan->pemilih()->where('memenuhi', true)->orderBy('sektor')->orderBy('nama')->get(),
            'calon' => $pemilihan->calon()->whereIn('status', $jenis === 'laporan' ? ['terpilih', 'tidak_terpilih'] : ['diajukan', 'tetap', 'terpilih', 'tidak_terpilih'])
                ->orderBy('jabatan')->orderByDesc('suara')->orderBy('nama')->get(),
            'panitia' => AnggotaJemaat::whereIn('id', (array) $pemilihan->panitia)->orderBy('nama_lengkap')->pluck('nama_lengkap'),
        ]);
    }

    // ---------------------------------------------------------------- inti

    /**
     * Susun daftar pemilih sementara dari anggota sidi aktif (Pasal 2):
     * domisili ≥ 6 bulan sebelum tahun pemilihan, tidak sedang disiplin gereja, anggota jemaat ini.
     */
    private function susunDps(PemilihanMajelis $p): int
    {
        $batasMasuk = Carbon::create((int) $p->tahun, 1, 1)->subMonthsNoOverflow(6)->toDateString();
        $anggota = AnggotaJemaat::where('jemaat_id', $p->jemaat_id)->aktif()->whereNotNull('tanggal_sidi')
            ->get(['id', 'nama_lengkap', 'sektor_pelayanan', 'tanggal_masuk_jemaat', 'kategori_keanggotaan']);
        $terbatas = DisiplinGereja::anggotaTerbatas($anggota->pluck('id')->all());
        $ada = $p->pemilih()->get()->keyBy('anggota_jemaat_id');

        DB::transaction(function () use ($anggota, $terbatas, $ada, $p, $batasMasuk) {
            foreach ($anggota as $a) {
                $alasan = null;
                if (in_array($a->id, $terbatas, true)) {
                    $alasan = 'Sedang menjalani disiplin gereja (Pasal 2 ayat 4)';
                } elseif ($a->kategori_keanggotaan && $a->kategori_keanggotaan !== AnggotaJemaat::KATEGORI_DIHITUNG) {
                    $alasan = $a->kategori_keanggotaan.' — bukan anggota jemaat setempat (Pasal 2 ayat 3)';
                } elseif ($a->tanggal_masuk_jemaat && $a->tanggal_masuk_jemaat > $batasMasuk) {
                    $alasan = 'Berdomisili kurang dari 6 bulan sebelum tahun pemilihan (Pasal 2 ayat 3)';
                }

                if ($baris = $ada->get($a->id)) {
                    // Keputusan Majelis atas keberatan tidak ditimpa.
                    $nilai = ['nama' => $a->nama_lengkap, 'sektor' => $a->sektor_pelayanan];
                    if (! str_starts_with((string) $baris->alasan, 'Majelis:')) {
                        $nilai += ['memenuhi' => $alasan === null, 'alasan' => $alasan];
                    }
                    $baris->update($nilai);
                } else {
                    PemilihanPemilih::create([
                        'pemilihan_id' => $p->id, 'anggota_jemaat_id' => $a->id, 'nama' => $a->nama_lengkap,
                        'sektor' => $a->sektor_pelayanan, 'memenuhi' => $alasan === null, 'alasan' => $alasan,
                    ]);
                }
            }
            // Yang tidak lagi aktif/sidi di jemaat ini dikeluarkan dari daftar.
            $p->pemilih()->whereNotIn('anggota_jemaat_id', $anggota->pluck('id'))->delete();
        });

        return $anggota->count();
    }

    private function tetapkanHasil(Request $request, PemilihanMajelis $p): string
    {
        if (! $p->tanggal_pemilihan) {
            throw ValidationException::withMessages(['suara' => 'Simpan perolehan suara lebih dulu.']);
        }
        $ringkas = [];
        foreach (['Penatua' => $p->kuota_penatua, 'Diaken' => $p->kuota_diaken] as $jabatan => $kuota) {
            $calon = $p->calon()->where('jabatan', $jabatan)->whereIn('status', ['tetap', 'terpilih', 'tidak_terpilih'])->orderByDesc('suara')->get();
            if ($kuota > 0 && $calon->count() > $kuota) {
                $batas = (int) $calon[$kuota - 1]->suara;
                if ((int) $calon[$kuota]->suara === $batas) {
                    throw ValidationException::withMessages(['suara' => "Suara calon {$jabatan} sama ({$batas}) di batas kuota. Selesaikan sesuai keputusan panitia/Majelis, lalu perbarui perolehan suara."]);
                }
            }
            foreach ($calon->values() as $i => $c) {
                $c->update(['status' => $i < $kuota ? 'terpilih' : 'tidak_terpilih']);
            }
            $ringkas[] = min($kuota, $calon->count()).' '.$jabatan;
        }
        $p->tahap = 'selesai';
        $p->catat('Hasil pemilihan ditetapkan', implode(', ', $ringkas).' terpilih');

        return 'Hasil ditetapkan: '.implode(' dan ', $ringkas).' terpilih. Cetak laporan untuk Majelis Jemaat, MPK, dan MPS (Pasal 10).';
    }

    /** Pentahbisan (Pasal 11): pejabat baru masuk register Pejabat Gerejawi, majelis lama demisioner. */
    private function tahbiskan(PemilihanMajelis $p, Carbon $tgl): string
    {
        $terpilih = $p->calon()->where('status', 'terpilih')->get();
        DB::transaction(function () use ($p, $terpilih, $tgl) {
            $lama = PejabatGerejawi::whereIn('jabatan', ['Penatua', 'Diaken'])->where('status_aktif', 'Aktif')
                ->whereHas('anggotaJemaat', fn ($q) => $q->where('jemaat_id', $p->jemaat_id))->pluck('id');
            PejabatGerejawi::whereIn('id', $lama)->update(['status_aktif' => 'Demisioner']);
            foreach ($terpilih as $c) {
                PejabatGerejawi::create([
                    'anggota_jemaat_id' => $c->anggota_jemaat_id, 'jabatan' => $c->jabatan,
                    'periode_mulai' => $tgl->year, 'periode_selesai' => $tgl->year + 5, 'status_aktif' => 'Aktif',
                ]);
            }
            $p->tahap = 'ditahbiskan';
            $p->tanggal_pentahbisan = $tgl;
            $p->catat('Pentahbisan dicatat', $terpilih->count().' pejabat baru; '.$lama->count().' pejabat lama menjadi demisioner');
        });
        Jemaat::whereKey($p->jemaat_id)->update([
            'jumlah_penatua' => $terpilih->where('jabatan', 'Penatua')->count(),
            'jumlah_diaken' => $terpilih->where('jabatan', 'Diaken')->count(),
            'periode_majelis' => $tgl->year.'-'.($tgl->year + 5),
        ]);

        return $terpilih->count().' Penatua/Diaken masuk register Pejabat Gerejawi (masa bakti 5 tahun); majelis lama menjadi demisioner.';
    }

    // ---------------------------------------------------------------- aturan

    private function bolehJemaatLevel(): bool
    {
        return Wilayah::level() === 'jemaat' || Auth::user()->hasRole('Super Admin');
    }

    private function bolehUrusJemaat(PemilihanMajelis $p): bool
    {
        if (Auth::user()->hasRole('Super Admin')) {
            return true;
        }

        return Wilayah::level() === 'jemaat' && (int) Wilayah::jemaatId() === (int) $p->jemaat_id && Akses::bolehUbah('pemilihan');
    }

    private function bolehMpk(PemilihanMajelis $p): bool
    {
        $u = Auth::user();

        return $u->hasRole('Super Admin') || (Wilayah::level() === 'klasis' && (int) $p->klasis_id === (int) Wilayah::klasisId());
    }

    private function pastikanLihat(PemilihanMajelis $p): void
    {
        abort_unless(Wilayah::bolehJemaat($p->jemaat_id), 403, Wilayah::PESAN_TOLAK);
    }

    private function pastikanJemaat(PemilihanMajelis $p): void
    {
        $this->pastikanLihat($p);
        abort_unless($this->bolehUrusJemaat($p), 403, 'Tahap ini dijalankan Majelis Jemaat.');
    }

    private function wajibTahap(PemilihanMajelis $p, string $tahap): void
    {
        if ($p->tahap !== $tahap) {
            throw ValidationException::withMessages(['tahap' => 'Langkah ini hanya untuk tahap “'.(PemilihanMajelis::TAHAP[$tahap][0] ?? $tahap).'”. Tahap sekarang: '.$p->label.'.']);
        }
    }
}
