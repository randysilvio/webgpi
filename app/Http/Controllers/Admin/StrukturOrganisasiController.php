<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AnggotaJemaat;
use App\Models\Jemaat;
use App\Models\Klasis;
use App\Models\Pegawai;
use App\Models\PejabatGerejawi;
use App\Models\StrukturOrganisasi;
use App\Support\Akses;
use App\Support\Kop;
use App\Support\Wilayah;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/**
 * Struktur organisasi MPS / MPK / Majelis Jemaat.
 * Nama, gelar, dan NIPG diambil dari data pegawai/pendeta atau anggota jemaat,
 * lalu otomatis dipakai di kop & tanda tangan surat (App\Support\Kop).
 *
 * Mengubah: lingkup sinode -> Super Admin, Admin Bidang 3 (organisasi);
 *           lingkup klasis -> Admin Klasis untuk klasisnya (juga pengguna sinode);
 *           lingkup jemaat -> Admin Jemaat untuk jemaatnya (juga klasis/sinode di atasnya).
 */
class StrukturOrganisasiController extends Controller
{
    public function index(Request $request)
    {
        [$lingkup, $klasis, $jemaat] = $this->sasaran($request);
        $this->pastikanLihat($lingkup, $klasis, $jemaat);

        $baris = StrukturOrganisasi::with(['pegawai', 'anggota'])
            ->lingkup($lingkup, $klasis?->id, $jemaat?->id)
            ->orderByDesc('aktif')->orderBy('badan')->orderBy('urutan')->orderBy('id')
            ->get();
        $perBadan = $baris->groupBy('badan');

        $bolehUbah = $this->bolehUbah($lingkup, $klasis, $jemaat);
        $pegawai = $bolehUbah ? $this->pilihanPegawai($lingkup, $klasis, $jemaat) : collect();

        $daftarKlasis = Wilayah::level() === 'sinode' ? Klasis::orderBy('nama_klasis')->get(['id', 'nama_klasis']) : collect();
        $daftarJemaat = in_array(Wilayah::level(), ['sinode', 'klasis'], true) && $klasis
            ? Jemaat::where('klasis_id', $klasis->id)->orderBy('nama_jemaat')->get(['id', 'nama_jemaat'])
            : collect();

        $periodeBaku = $baris->where('aktif', true)->whereNotNull('periode_mulai')->sortByDesc('periode_mulai')->first();
        $kop = Kop::untuk($jemaat, $klasis);
        $ttd = Kop::ttd($jemaat, $klasis);

        return view('admin.struktur.index', compact(
            'lingkup', 'klasis', 'jemaat', 'perBadan', 'bolehUbah', 'pegawai',
            'daftarKlasis', 'daftarJemaat', 'periodeBaku', 'kop', 'ttd'
        ));
    }

    /** Siapkan jabatan baku menurut Tata Gereja (sekali klik), nama dipilih kemudian. */
    public function siapkan(Request $request)
    {
        [$lingkup, $klasis, $jemaat] = $this->sasaran($request);
        $this->pastikanUbah($lingkup, $klasis, $jemaat);

        $badan = array_key_first(StrukturOrganisasi::BADAN[$lingkup]);
        $ada = StrukturOrganisasi::lingkup($lingkup, $klasis?->id, $jemaat?->id)->where('badan', $badan)->where('aktif', true)->exists();
        if ($ada) {
            return back()->with('warning', 'Susunan '.$badan.' sudah ada. Tambahkan jabatan satu per satu bila perlu.');
        }

        $mulai = (int) $request->input('periode_mulai', now()->year);
        foreach (StrukturOrganisasi::SUSUNAN_BAKU[$lingkup] as $i => [$jabatan, $bidang]) {
            StrukturOrganisasi::create([
                'lingkup' => $lingkup, 'klasis_id' => $klasis?->id, 'jemaat_id' => $jemaat?->id,
                'badan' => $badan, 'jabatan' => $jabatan, 'bidang' => $bidang, 'urutan' => ($i + 1) * 10,
                'periode_mulai' => $mulai, 'periode_selesai' => $mulai + StrukturOrganisasi::MASA, 'aktif' => true,
            ]);
        }

        // Bendahara disiapkan terpisah: pegawai yang ditunjuk dengan SK, bukan anggota majelis (PP 5).
        $adaBendahara = StrukturOrganisasi::lingkup($lingkup, $klasis?->id, $jemaat?->id)->where('jabatan', 'Bendahara')->where('aktif', true)->exists();
        if (! $adaBendahara) {
            StrukturOrganisasi::create([
                'lingkup' => $lingkup, 'klasis_id' => $klasis?->id, 'jemaat_id' => $jemaat?->id,
                'badan' => StrukturOrganisasi::BADAN_BENDAHARA, 'jabatan' => 'Bendahara', 'urutan' => 10, 'aktif' => true,
            ]);
        }

        return back()->with('success', 'Jabatan baku '.$badan.' disiapkan. Pilih nama pejabat pada setiap baris.');
    }

    public function store(Request $request)
    {
        [$lingkup, $klasis, $jemaat] = $this->sasaran($request);
        $this->pastikanUbah($lingkup, $klasis, $jemaat);

        $data = $this->validasi($request, $lingkup);
        $data += ['lingkup' => $lingkup, 'klasis_id' => $klasis?->id, 'jemaat_id' => $jemaat?->id];
        $data['urutan'] ??= (int) StrukturOrganisasi::lingkup($lingkup, $klasis?->id, $jemaat?->id)->where('badan', $data['badan'])->max('urutan') + 10;

        if ($galat = $this->cekAturan($data, $lingkup)) {
            return back()->withInput()->withErrors($galat);
        }

        $baris = StrukturOrganisasi::create($data);
        Kop::lupakan();

        return back()->with('success', $baris->jabatan.' disimpan.')->with('warning', $this->peringatan($baris));
    }

    public function update(Request $request, StrukturOrganisasi $struktur)
    {
        $this->pastikanUbah($struktur->lingkup, $struktur->klasis, $struktur->jemaat);

        $data = $this->validasi($request, $struktur->lingkup);
        if ($galat = $this->cekAturan($data, $struktur->lingkup)) {
            return back()->withInput()->withErrors($galat);
        }

        $struktur->update($data);
        Kop::lupakan();

        return back()->with('success', $struktur->jabatan.' diperbarui.')->with('warning', $this->peringatan($struktur->fresh(['pegawai', 'anggota'])));
    }

    public function destroy(StrukturOrganisasi $struktur)
    {
        $this->pastikanUbah($struktur->lingkup, $struktur->klasis, $struktur->jemaat);
        $struktur->delete();

        return back()->with('success', 'Jabatan dihapus dari struktur.');
    }

    // ---------------------------------------------------------------------

    /** @return array{0:string, 1:?Klasis, 2:?Jemaat} */
    private function sasaran(Request $request): array
    {
        $level = Wilayah::level();
        $lingkup = $request->input('lingkup');

        if (! isset(StrukturOrganisasi::LINGKUP[$lingkup])) {
            $lingkup = match ($level) {
                'jemaat' => 'jemaat',
                'klasis' => 'klasis',
                default => 'sinode',
            };
        }

        $klasis = null;
        $jemaat = null;
        if ($lingkup === 'jemaat') {
            $jemaatId = $request->filled('jemaat_id') ? (int) $request->jemaat_id : Wilayah::jemaatId();
            $jemaat = $jemaatId ? Jemaat::with('klasis')->find($jemaatId) : null;
            if (! $jemaat) {
                $lingkup = $level === 'klasis' ? 'klasis' : 'sinode';
            } else {
                $klasis = $jemaat->klasis;
            }
        }
        if ($lingkup === 'klasis') {
            $klasisId = $request->filled('klasis_id') ? (int) $request->klasis_id : Wilayah::klasisId();
            $klasis = $klasisId ? Klasis::find($klasisId) : null;
            if (! $klasis) {
                $lingkup = 'sinode';
            }
        }

        return [$lingkup, $klasis, $jemaat];
    }

    private function pastikanLihat(string $lingkup, ?Klasis $klasis, ?Jemaat $jemaat): void
    {
        $boleh = match ($lingkup) {
            'sinode' => true,
            // Klasis: pengguna sinode, kantor klasis itu, dan jemaat di dalamnya.
            'klasis' => Wilayah::isSinode() || (int) Wilayah::klasisId() === (int) $klasis?->id,
            'jemaat' => Wilayah::bolehJemaat($jemaat?->id),
            default => false,
        };
        Wilayah::pastikan($boleh);
    }

    private function bolehUbah(string $lingkup, ?Klasis $klasis, ?Jemaat $jemaat): bool
    {
        if (! Akses::bolehUbah('struktur')) {
            return false;
        }

        return match ($lingkup) {
            'sinode' => (bool) auth()->user()?->hasAnyRole(['Super Admin', 'Admin Bidang 3']),
            'klasis' => Wilayah::bolehKlasis($klasis?->id) && ! auth()->user()?->hasRole('Admin Jemaat'),
            'jemaat' => Wilayah::bolehJemaat($jemaat?->id),
            default => false,
        };
    }

    private function pastikanUbah(string $lingkup, ?Klasis $klasis, ?Jemaat $jemaat): void
    {
        abort_unless($this->bolehUbah($lingkup, $klasis, $jemaat), 403, 'Anda tidak berwenang mengubah struktur organisasi ini.');
    }

    private function validasi(Request $request, string $lingkup): array
    {
        $tahun = now()->year + 10;

        $data = $request->validate([
            'badan' => ['required', Rule::in(array_keys(StrukturOrganisasi::BADAN[$lingkup]))],
            'jabatan' => 'required|string|max:80',
            'bidang' => 'nullable|string|max:120',
            'urutan' => 'nullable|integer|min:0|max:9999',
            'pegawai_id' => 'nullable|integer|exists:pegawai,id',
            'anggota_jemaat_id' => 'nullable|integer|exists:anggota_jemaat,id',
            'periode_mulai' => "nullable|integer|min:1950|max:$tahun",
            'periode_selesai' => "nullable|integer|min:1950|max:$tahun|gte:periode_mulai",
            'aktif' => 'nullable|boolean',
        ]);

        $data['aktif'] = $request->boolean('aktif', true);
        $warga = $data['anggota_jemaat_id'] ?? null;
        if ($warga && (int) $warga !== (int) $request->route('struktur')?->anggota_jemaat_id && ! Wilayah::bolehJemaat(AnggotaJemaat::whereKey($warga)->value('jemaat_id'))) {
            throw \Illuminate\Validation\ValidationException::withMessages(['anggota_jemaat_id' => Wilayah::PESAN_TOLAK]);
        }
        // Satu sumber nama: pegawai > anggota. Nama ketik manual tidak lagi diterima; isian lama terhapus saat diganti.
        if (! empty($data['pegawai_id'])) {
            $data['anggota_jemaat_id'] = null;
            $data['nama_manual'] = null;
        } elseif (! empty($data['anggota_jemaat_id'])) {
            $data['nama_manual'] = null;
        }

        return $data;
    }

    /** Aturan Tata Gereja yang wajib: Ketua & Sekretaris MPS harus Pendeta (PP 3 Ps. 5 ayat 3). */
    private function cekAturan(array $data, string $lingkup): array
    {
        $wajib = StrukturOrganisasi::WAJIB_PENDETA[$lingkup] ?? [];
        if ($data['badan'] === 'MPS' && in_array($data['jabatan'], $wajib, true) && (! empty($data['anggota_jemaat_id']) || ! empty($data['pegawai_id']))) {
            $pendeta = ! empty($data['pegawai_id']) && Pegawai::whereKey($data['pegawai_id'])->where('jenis_pegawai', 'Pendeta')->exists();
            if (! $pendeta) {
                return ['pegawai_id' => 'Menurut Tata Gereja, '.$data['jabatan'].' Majelis Pekerja Sinode harus seorang Pendeta. Pilih dari daftar pendeta.'];
            }
        }

        return [];
    }

    /** Peringatan (tidak menolak): usia saat dipilih & masa pelayanan. */
    private function peringatan(StrukturOrganisasi $s): ?string
    {
        $catatan = [];
        $lahir = $s->pegawai->tanggal_lahir ?? $s->anggota->tanggal_lahir ?? null;
        if ($lahir && $s->periode_mulai && in_array($s->badan, ['MPS', 'MPK'], true)) {
            $usia = $s->periode_mulai - Carbon::parse($lahir)->year;
            if ($usia > StrukturOrganisasi::USIA_MAKS) {
                $catatan[] = 'usia '.$s->nama.' sekitar '.$usia.' tahun saat dipilih (Tata Gereja: maks. '.StrukturOrganisasi::USIA_MAKS.' tahun)';
            }
        }
        if ($s->badan === StrukturOrganisasi::BADAN_BENDAHARA) {
            return null; // pegawai yang ditunjuk: tidak terikat masa pelayanan majelis
        }
        if ($s->badan !== StrukturOrganisasi::BADAN_BENDAHARA && $s->jabatan === 'Bendahara' && in_array($s->badan, ['Majelis Jemaat', 'MPK', 'MPS'], true)) {
            $catatan[] = 'Bendahara bukan unsur '.$s->badan.' menurut Tata Gereja; catat pada bagian Bendahara (pegawai yang ditunjuk dengan SK, PP No. 5)';
        }
        if ($s->periode_mulai && $s->periode_selesai && $s->periode_selesai - $s->periode_mulai !== StrukturOrganisasi::MASA) {
            $catatan[] = 'masa pelayanan '.$s->periode.' tidak sama dengan '.StrukturOrganisasi::MASA.' tahun';
        }

        return $catatan ? 'Periksa kembali: '.implode('; ', $catatan).'.' : null;
    }

    private function pilihanPegawai(string $lingkup, ?Klasis $klasis, ?Jemaat $jemaat)
    {
        return Pegawai::with(['jemaat:id,nama_jemaat', 'klasis:id,nama_klasis'])
            ->where('status_aktif', 'Aktif')
            ->when($lingkup === 'jemaat', fn ($q) => $q->where(fn ($w) => $w->where('jemaat_id', $jemaat->id)->orWhere('jenis_pegawai', 'Pendeta')))
            ->orderByRaw("jenis_pegawai = 'Pendeta' DESC")->orderBy('nama_lengkap')
            ->get(['id', 'nama_lengkap', 'gelar_depan', 'gelar_belakang', 'nipg', 'jenis_pegawai', 'jemaat_id', 'klasis_id']);
    }

    /** Anggota yang menjabat penatua/diaken/pengajar di wilayah (untuk Majelis/MPK/MPS unsur non-pendeta). */
    /**
     * Cari warga jemaat untuk diisi pada struktur (majelis jemaat atau warga terpilih).
     * Lingkup jemaat: warga jemaat itu; klasis: warga jemaat-jemaat klasis itu; sinode: seluruh warga.
     */
    public function cariWarga(Request $request)
    {
        [$lingkup, $klasis, $jemaat] = $this->sasaran($request);
        abort_unless($this->bolehUbah($lingkup, $klasis, $jemaat), 403, Wilayah::PESAN_TOLAK);

        $kata = trim((string) $request->query('q'));
        if (mb_strlen($kata) < 2) {
            return response()->json([]);
        }

        $q = AnggotaJemaat::query()->aktif()->with('jemaat:id,nama_jemaat')
            ->where(fn ($w) => $w->where('nama_lengkap', 'like', '%'.$kata.'%')->orWhere('nomor_buku_induk', $kata));
        if ($lingkup === 'jemaat') {
            $q->where('jemaat_id', $jemaat->id);
        } elseif ($lingkup === 'klasis') {
            $q->whereIn('jemaat_id', Jemaat::where('klasis_id', $klasis->id)->select('id'));
        }

        $hasil = $q->orderBy('nama_lengkap')->limit(15)->get(['id', 'nama_lengkap', 'jemaat_id', 'tanggal_sidi', 'tanggal_lahir']);
        $jabatan = PejabatGerejawi::where('status_aktif', 'Aktif')->whereIn('anggota_jemaat_id', $hasil->pluck('id'))->pluck('jabatan', 'anggota_jemaat_id');

        return response()->json($hasil->map(fn ($a) => [
            'id' => $a->id,
            'teks' => $a->nama_lengkap.($a->jemaat ? ' · '.$a->jemaat->nama_jemaat : ''),
            'info' => trim(($jabatan[$a->id] ?? '').($a->tanggal_sidi ? '' : ' (belum tercatat sidi)')),
        ])->sortByDesc(fn ($a) => $a['info'] !== '' && ! str_contains($a['info'], 'belum'))->values());
    }
}
