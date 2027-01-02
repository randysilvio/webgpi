<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Jemaat;
use App\Models\Klasis;
use App\Models\Pegawai;
use App\Models\UsulanMutasi;
use App\Support\Akses;
use App\Support\Kop;
use App\Support\Sirkulasi;
use App\Support\Wilayah;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

/**
 * Sirkulasi kepegawaian (Peraturan Pokok No. 4 Pasal 7–11):
 * peta masa tugas, kebutuhan formasi, usulan mutasi MPK → penetapan MPS, dan Daftar Urut Golongan.
 */
class SirkulasiController extends Controller
{
    private function filter(Request $request): array
    {
        return array_filter([
            'status' => $request->input('status'),
            'klasis_id' => Wilayah::level() === 'sinode' ? $request->integer('klasis_id') : null,
            'jenis' => $request->input('jenis'),
            'q' => $request->input('q'),
            'semua' => $request->boolean('semua'),
        ]);
    }

    public function index(Request $request)
    {
        $filter = $this->filter($request);
        $semua = Sirkulasi::daftar(array_diff_key($filter, ['status' => 1]) + ['semua' => true]);
        $daftar = Sirkulasi::daftar($filter);
        $hitung = $semua->countBy(fn ($r) => $r->a->kode);

        $usulan = collect();
        // Usulan yang belum diputuskan hanya untuk pengusul (klasis) dan penetap (sinode), bukan kantor jemaat.
        if (Sirkulasi::siap() && Wilayah::level() !== 'jemaat') {
            $q = UsulanMutasi::with(['pegawai', 'asalJemaat', 'asalKlasis', 'tujuanJemaat', 'tujuanKlasis', 'pengusul'])->terbuka()->latest('id');
            if (Wilayah::level() !== 'sinode') {
                $q->where(fn ($w) => $w->where('klasis_pengusul_id', Wilayah::klasisId())->orWhere('asal_klasis_id', Wilayah::klasisId()));
            }
            $usulan = $q->get();
        }

        return view('admin.kepegawaian.sirkulasi', [
            'daftar' => $daftar,
            'hitung' => $hitung,
            'filter' => $filter,
            'usulan' => $usulan,
            'tanpaPendeta' => Sirkulasi::jemaatTanpaPendeta(),
            'klasisList' => Wilayah::level() === 'sinode' ? Klasis::orderBy('nama_klasis')->pluck('nama_klasis', 'id') : collect(),
            'bolehUsul' => Akses::boleh('mutasi_usul'),
            'bolehTetapkan' => Akses::boleh('pegawai_kelola'),
            'siap' => Sirkulasi::siap(),
        ]);
    }

    /** Cetak rencana sirkulasi (F4) untuk bahan rapat MPS/MPK. */
    public function cetak(Request $request)
    {
        return view('admin.kepegawaian.sirkulasi-cetak', [
            'daftar' => Sirkulasi::daftar($this->filter($request)),
            'kop' => Kop::wilayahPengguna(),
            'ttd' => Kop::ttd(Wilayah::level() === 'jemaat' ? Jemaat::find(Wilayah::jemaatId()) : null, Wilayah::level() === 'klasis' ? Klasis::find(Wilayah::klasisId()) : null),
        ]);
    }

    /** Daftar Urut Golongan (Pasal 9 ayat 5–6). */
    public function dug(Request $request)
    {
        return view($request->boolean('cetak') ? 'admin.kepegawaian.dug-cetak' : 'admin.kepegawaian.dug', [
            'daftar' => Sirkulasi::dug(['jenis' => $request->input('jenis')]),
            'kop' => Kop::wilayahPengguna(),
            'ttd' => Kop::ttd(null, Wilayah::level() === 'klasis' ? Klasis::find(Wilayah::klasisId()) : null),
        ]);
    }

    // ---------------- Usulan mutasi (MPK → MPS) ----------------

    private function pastikanSiap(): void
    {
        abort_unless(Sirkulasi::siap(), 503, 'Jalankan php artisan migrate terlebih dahulu.');
    }

    private function pastikanWilayahPegawai(Pegawai $pegawai): void
    {
        Wilayah::pastikan(Wilayah::bolehRekaman($pegawai->klasis_id, $pegawai->jemaat_id), 'Pegawai ini di luar wilayah Anda.');
    }

    public function usulan(Request $request)
    {
        $this->pastikanSiap();
        $q = UsulanMutasi::with(['pegawai', 'asalJemaat', 'asalKlasis', 'tujuanJemaat', 'tujuanKlasis', 'pengusul', 'pemutus', 'mutasi'])->latest('id');
        if (Wilayah::level() !== 'sinode') {
            $q->where(fn ($w) => $w->where('klasis_pengusul_id', Wilayah::klasisId())->orWhere('asal_klasis_id', Wilayah::klasisId()));
        }
        if ($request->filled('status')) {
            $q->where('status', $request->status);
        }

        return view('admin.kepegawaian.usulan-index', [
            'usulan' => $q->paginate(30)->withQueryString(),
            'bolehTetapkan' => Akses::boleh('pegawai_kelola'),
        ]);
    }

    public function buatUsulan(Pegawai $pegawai)
    {
        $this->pastikanSiap();
        $this->pastikanWilayahPegawai($pegawai);
        $a = Sirkulasi::analisa($pegawai);
        if (! $a->boleh_mutasi) {
            return back()->with('error', 'Pegawai ini tidak dapat diusulkan mutasi: '.$a->label.'. '.$a->saran);
        }

        return view('admin.kepegawaian.usulan-form', [
            'pegawai' => $pegawai->load(['klasis', 'jemaat']),
            'a' => $a,
            'klasisList' => Klasis::orderBy('nama_klasis')->get(['id', 'nama_klasis']),
            'jemaatList' => Jemaat::orderBy('nama_jemaat')->get(['id', 'nama_jemaat', 'klasis_id']),
            'kosong' => Sirkulasi::jemaatTanpaPendeta()->pluck('id')->all(),
            'terbuka' => $pegawai->usulanMutasi()->terbuka()->first(),
        ]);
    }

    public function simpanUsulan(Request $request, Pegawai $pegawai)
    {
        $this->pastikanSiap();
        $this->pastikanWilayahPegawai($pegawai);
        $data = $request->validate([
            'jenis' => ['required', Rule::in(['Reguler', 'Khusus'])],
            'alasan_khusus' => ['nullable', 'required_if:jenis,Khusus', Rule::in(config('kepegawaian.alasan_mutasi_khusus'))],
            'tujuan_klasis_id' => 'nullable|exists:klasis,id',
            'tujuan_jemaat_id' => 'nullable|exists:jemaat,id',
            'rencana_tmt' => 'nullable|date',
            'pertimbangan' => 'required|string|max:3000',
        ], ['alasan_khusus.required_if' => 'Mutasi khusus wajib menyebut alasannya (Penjelasan Pasal 10 ayat 4).',
            'pertimbangan.required' => 'Tuliskan pertimbangan usulan untuk bahan keputusan MPS.']);

        $a = Sirkulasi::analisa($pegawai);
        $galat = $this->periksaAturan($pegawai, $a, $data['jenis'], $data);
        if ($galat) {
            return back()->withInput()->withErrors($galat);
        }
        if ($menunggu = \App\Support\Penempatan::menunggu($pegawai)) {
            return back()->withInput()->with('error', 'SK mutasi '.$menunggu->nomor_sk.' untuk pegawai ini sudah ditetapkan dan mulai berlaku '.$menunggu->tanggal_efektif->translatedFormat('d F Y').'.');
        }
        if ($pegawai->usulanMutasi()->terbuka()->exists()) {
            return back()->withInput()->with('error', 'Masih ada usulan mutasi yang belum diputuskan untuk pegawai ini.');
        }

        UsulanMutasi::create([
            'pegawai_id' => $pegawai->id,
            'jenis' => $data['jenis'],
            'alasan_khusus' => $data['jenis'] === 'Khusus' ? $data['alasan_khusus'] : null,
            'asal_klasis_id' => $pegawai->klasis_id,
            'asal_jemaat_id' => $pegawai->jemaat_id,
            'tujuan_klasis_id' => $data['tujuan_klasis_id'] ?? null,
            'tujuan_jemaat_id' => $data['tujuan_jemaat_id'] ?? null,
            'rencana_tmt' => $data['rencana_tmt'] ?? null,
            'pertimbangan' => $data['pertimbangan'],
            'status' => 'Diusulkan',
            'diusulkan_oleh' => Auth::id(),
            'klasis_pengusul_id' => Wilayah::level() === 'sinode' ? null : Wilayah::klasisId(),
        ]);

        return redirect()->route('admin.kepegawaian.sirkulasi')->with('success', "Usulan mutasi {$pegawai->nama_lengkap} dikirim kepada Majelis Pekerja Sinode untuk ditetapkan.");
    }

    /**
     * Aturan Pasal 10–11 untuk mutasi reguler/khusus; dipakai juga saat MPS mencatat SK mutasi.
     * Mengisi $data['tujuan_klasis_id'] dari jemaat tujuan agar tidak bertentangan.
     *
     * @return array<string, string> galat per kolom (kosong = lolos)
     */
    public static function periksaAturan(Pegawai $pegawai, object $a, string $jenis, array &$data, ?\Carbon\Carbon $tmt = null): array
    {
        $jenis = $jenis === 'Rutin' ? 'Reguler' : $jenis;
        if (in_array($jenis, ['Reguler', 'Khusus', 'Struktural', 'Penempatan Awal'], true) && ! $a->boleh_mutasi) {
            return ['jenis' => 'Pegawai ini '.$a->label.': '.$a->saran];
        }
        // SK lama yang dicatat belakangan (TMT sebelum penempatan sekarang): aturan masa tugas tidak diterapkan.
        $riwayat = $tmt && $a->sejak && $tmt->lt($a->sejak);
        if ($jenis === 'Reguler' && ! $riwayat) {
            $min = (int) config('kepegawaian.mutasi_reguler.min_tahun', 2);
            $bulan = $a->sejak ? (int) $a->sejak->diffInMonths($tmt ?? now()) : null;
            if ($bulan !== null && $bulan < 12 * $min) {
                return ['jenis' => "Mutasi reguler baru boleh setelah {$min} tahun di penempatan (Pasal 10 ayat 3); masa tugas sekarang ".Sirkulasi::masa($bulan).'. Gunakan Mutasi Khusus dengan alasan bila mendesak.'];
            }
            if ($a->kode === 'pra_pensiun') {
                return ['jenis' => 'Pegawai dalam masa persiapan pensiun ('.Sirkulasi::masa($a->bulan_ke_pensiun).' lagi); tidak dimutasi reguler. Gunakan Mutasi Khusus bila mendesak.'];
            }
        }

        if (! empty($data['tujuan_jemaat_id'])) {
            $klasisJemaat = Wilayah::klasisDariJemaat((int) $data['tujuan_jemaat_id']);
            if (! empty($data['tujuan_klasis_id']) && (int) $data['tujuan_klasis_id'] !== $klasisJemaat) {
                return ['tujuan_jemaat_id' => 'Jemaat tujuan tidak berada di klasis tujuan yang dipilih.'];
            }
            $data['tujuan_klasis_id'] = $klasisJemaat;
        }
        if (in_array($jenis, ['Reguler', 'Khusus', 'Penempatan Awal'], true)) {
            if (empty($data['tujuan_klasis_id']) && empty($data['tujuan_jemaat_id']) && $pegawai->jenis_pegawai === 'Pendeta') {
                return ['tujuan_jemaat_id' => 'Tentukan klasis/jemaat tujuan penempatan.'];
            }
            if ((int) ($data['tujuan_jemaat_id'] ?? 0) === (int) $pegawai->jemaat_id && (int) ($data['tujuan_klasis_id'] ?? 0) === (int) $pegawai->klasis_id) {
                return ['tujuan_jemaat_id' => 'Tujuan mutasi sama dengan penempatan saat ini.'];
            }
        }

        return [];
    }

    public function tolakUsulan(Request $request, UsulanMutasi $usulan)
    {
        $this->pastikanSiap();
        abort_unless($usulan->status === 'Diusulkan', 422, 'Usulan ini sudah diputuskan.');
        $data = $request->validate(['catatan_keputusan' => 'required|string|max:2000'], ['catatan_keputusan.required' => 'Tuliskan alasan penolakan agar MPK mengetahuinya.']);

        $usulan->update(['status' => 'Ditolak', 'catatan_keputusan' => $data['catatan_keputusan'], 'diputuskan_oleh' => Auth::id(), 'diputuskan_pada' => now()]);

        return back()->with('success', 'Usulan mutasi '.$usulan->pegawai?->nama_lengkap.' ditolak; catatan tampil bagi pengusul.');
    }

    public function batalUsulan(UsulanMutasi $usulan)
    {
        $this->pastikanSiap();
        abort_unless($usulan->status === 'Diusulkan', 422, 'Usulan ini sudah diputuskan.');
        abort_unless((int) $usulan->diusulkan_oleh === (int) Auth::id() || Akses::boleh('pegawai_kelola'), 403, 'Hanya pengusul yang dapat membatalkan usulan.');
        $usulan->update(['status' => 'Dibatalkan', 'diputuskan_pada' => now()]);

        return back()->with('success', 'Usulan mutasi dibatalkan.');
    }
}
