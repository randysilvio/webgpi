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
use App\Support\BaganStruktur;
use App\Support\CariNama;
use App\Support\Kop;
use App\Support\LembarBagan;
use App\Support\Wilayah;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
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
    /** Nilai `kantor` untuk template Kantor Perwakilan yang wilayahnya belum terdaftar. */
    public const KANTOR_TEMPLAT = '_templat';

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

        $daftarKlasis = Wilayah::level() === 'sinode' ? Klasis::orderBy('nama_klasis')->get(['id', 'nama_klasis']) : collect();
        $daftarJemaat = in_array(Wilayah::level(), ['sinode', 'klasis'], true) && $klasis
            ? Jemaat::where('klasis_id', $klasis->id)->orderBy('nama_jemaat')->get(['id', 'nama_jemaat'])
            : collect();

        $periodeBaku = $baris->where('aktif', true)->whereNotNull('periode_mulai')->sortByDesc('periode_mulai')->first();
        // Data lama yang terlanjur ganda ditampilkan agar dirapikan.
        $ganda = $baris->where('aktif', true)->filter(fn ($s) => StrukturOrganisasi::bentrok($s->only([
            'lingkup', 'klasis_id', 'jemaat_id', 'badan', 'jabatan', 'bidang', 'pegawai_id', 'anggota_jemaat_id', 'aktif',
        ]), $s->id))->map(fn ($s) => $s->sebutan().($s->nama ? ' ('.$s->nama.')' : ''))->unique()->values();
        $kop = Kop::untuk($jemaat, $klasis);
        $ttd = Kop::ttd($jemaat, $klasis);

        return view('admin.struktur.index', compact(
            'lingkup', 'klasis', 'jemaat', 'perBadan', 'bolehUbah',
            'daftarKlasis', 'daftarJemaat', 'periodeBaku', 'kop', 'ttd', 'ganda'
        ));
    }

    /**
     * Lengkapi jabatan yang belum ada menurut Tata Gereja. Aman diulang: jabatan yang sudah ada
     * (beserta namanya) tidak digandakan dan tidak dihapus.
     */
    public function siapkan(Request $request)
    {
        [$lingkup, $klasis, $jemaat] = $this->sasaran($request);
        $this->pastikanUbah($lingkup, $klasis, $jemaat);
        $request->validate(['periode_mulai' => 'nullable|integer|min:1950|max:'.(now()->year + 10)]);

        $jumlah = $this->terkunci(fn () => $this->lengkapi($lingkup, $klasis, $jemaat, $request->integer('periode_mulai') ?: null));
        Kop::lupakan();

        return $jumlah
            ? back()->with('success', $jumlah.' penyesuaian susunan disimpan. Pilih nama pejabat pada baris yang masih kosong.')
            : back()->with('success', 'Susunan sudah lengkap menurut Tata Gereja.');
    }

    private function lengkapi(string $lingkup, ?Klasis $klasis, ?Jemaat $jemaat, ?int $mulai): int
    {
        $pemilik = ['lingkup' => $lingkup, 'klasis_id' => $klasis?->id, 'jemaat_id' => $jemaat?->id];
        $semua = fn () => StrukturOrganisasi::lingkup($lingkup, $klasis?->id, $jemaat?->id)->where('aktif', true)->orderBy('urutan')->orderBy('id')->get();
        $majelis = StrukturOrganisasi::MAJELIS[$lingkup];
        $jumlah = 0;

        $ada = $semua();
        // Data lama: Bendahara di bawah majelis dipindahkan ke bagiannya sendiri (bukan dibuat baru).
        $lama = $ada->where('badan', $majelis)->firstWhere('jabatan', 'Bendahara');
        if ($lama && ! $ada->where('badan', StrukturOrganisasi::BADAN_BENDAHARA)->firstWhere('jabatan', 'Bendahara')) {
            $lama->update(['badan' => StrukturOrganisasi::BADAN_BENDAHARA]);
            $jumlah++;
        }
        // KOMINFO dibina Wakil Ketua III, bukan Wakil Sekretaris (Petunjuk Teknis).
        foreach ($ada->where('badan', $majelis)->where('jabatan', 'Wakil Sekretaris') as $s) {
            if (preg_match('/kominfo|komunikasi/i', (string) $s->bidang)) {
                $s->update(['bidang' => null]);
                $jumlah++;
            }
        }
        foreach ($ada->where('badan', $majelis) as $s) {
            $baku = StrukturOrganisasi::BIDANG_WAKIL[$s->jabatan] ?? null;
            if ($baku && (! $s->bidang || ($s->jabatan === 'Wakil Ketua III' && $s->bidang === 'Bidang Organisasi'))) {
                $s->update(['bidang' => $baku]);
                $jumlah++;
            }
        }

        $ada = $semua();
        $acuan = $ada->where('badan', $majelis)->whereNotNull('periode_mulai')->sortByDesc('periode_mulai')->first();
        $mulai ??= $acuan->periode_mulai ?? now()->year;
        $selesai = $acuan && $acuan->periode_mulai == $mulai && $acuan->periode_selesai ? $acuan->periode_selesai : $mulai + StrukturOrganisasi::MASA;

        foreach (StrukturOrganisasi::susunanLengkap($lingkup) as $badan => $susunan) {
            $sisa = $ada->where('badan', $badan)->groupBy('jabatan');
            foreach ($susunan as $i => [$jabatan, $bidang]) {
                $urutan = ($i + 1) * 10;
                if ($baris = $sisa->get($jabatan)?->shift()) {
                    if ($badan === $majelis && $baris->urutan !== $urutan) {
                        $baris->update(['urutan' => $urutan]);
                    }

                    continue;
                }
                $tetap = $badan === StrukturOrganisasi::BADAN_BENDAHARA; // pegawai dengan SK, tidak berperiode
                $baru = $pemilik + ['badan' => $badan, 'jabatan' => $jabatan, 'bidang' => $bidang, 'urutan' => $urutan, 'aktif' => true,
                    'periode_mulai' => $tetap ? null : $mulai, 'periode_selesai' => $tetap ? null : $selesai];
                // Ketua MPK yang sudah tercatat di data klasis dipakai langsung, tidak diinput ulang.
                if ($badan === 'MPK' && $jabatan === 'Ketua' && $klasis->ketua_mpk_pendeta_id) {
                    $isi = $baru + ['pegawai_id' => $klasis->ketua_mpk_pendeta_id];
                    $baru = StrukturOrganisasi::bentrok($isi) ? $baru : $isi;
                }
                StrukturOrganisasi::create($baru);
                $jumlah++;
            }
        }

        return $jumlah;
    }

    /**
     * Ganti periode semua jabatan aktif sekaligus (seluruh susunan atau satu bagian). Nama pejabat tidak disentuh.
     * Jabatan tidak aktif adalah riwayat; bendahara diangkat dengan SK dan tidak berperiode, jadi keduanya dilewati.
     */
    public function periode(Request $request)
    {
        [$lingkup, $klasis, $jemaat] = $this->sasaran($request);
        $this->pastikanUbah($lingkup, $klasis, $jemaat);
        $data = $request->validateWithBag('periode', [
            'mulai' => 'required|integer|min:1950|max:'.(now()->year + 10),
            'selesai' => 'required|integer|gte:mulai|max:'.(now()->year + 15),
            'bagian' => ['nullable', Rule::in(array_keys(StrukturOrganisasi::BADAN[$lingkup]))],
        ], ['selesai.gte' => 'Tahun selesai tidak boleh sebelum tahun mulai.'], ['mulai' => 'tahun mulai', 'selesai' => 'tahun selesai']);

        $jumlah = $this->terkunci(fn () => StrukturOrganisasi::lingkup($lingkup, $klasis?->id, $jemaat?->id)->where('aktif', true)
            ->where('badan', '!=', StrukturOrganisasi::BADAN_BENDAHARA)
            ->when($data['bagian'] ?? null, fn ($q, $b) => $q->where('badan', $b))
            ->update(['periode_mulai' => $data['mulai'], 'periode_selesai' => $data['selesai']]));
        $masa = $data['selesai'] - $data['mulai'];

        return back()->with('success', "Periode $jumlah jabatan diubah menjadi {$data['mulai']}–{$data['selesai']}. Nama pejabat tidak berubah.")
            ->with('warning', $masa !== StrukturOrganisasi::MASA ? "Periksa kembali: masa pelayanan $masa tahun, sedangkan menurut Tata Gereja ".StrukturOrganisasi::MASA.' tahun.' : null);
    }

    /** Tambah satu Kantor Perwakilan Sinode Wilayah beserta jabatannya (bagan hal. 190). */
    public function kantor(Request $request)
    {
        $this->pastikanUbah('sinode', null, null);
        $wilayah = Str::squish($request->validate(['wilayah' => 'required|string|max:100'])['wilayah']);

        $dibuat = $this->terkunci(function () use ($wilayah) {
            if (StrukturOrganisasi::lingkup('sinode')->where('badan', StrukturOrganisasi::BADAN_KANTOR)->where('aktif', true)->where('bidang', $wilayah)->exists()) {
                return false;
            }
            foreach (StrukturOrganisasi::SUSUNAN_KANTOR as $i => $jabatan) {
                StrukturOrganisasi::create(['lingkup' => 'sinode', 'badan' => StrukturOrganisasi::BADAN_KANTOR, 'jabatan' => $jabatan, 'bidang' => $wilayah,
                    'urutan' => ($i + 1) * 10, 'periode_mulai' => now()->year, 'periode_selesai' => now()->year + StrukturOrganisasi::MASA, 'aktif' => true]);
            }

            return true;
        });

        return $dibuat
            ? back()->with('success', 'Kantor Perwakilan '.$wilayah.' ditambahkan.')
            : back()->withErrors(['wilayah' => 'Kantor Perwakilan '.$wilayah.' sudah ada.']);
    }

    /**
     * Bagan struktur siap cetak, dari F4 sampai spanduk 2 x 3 m, dengan atau tanpa foto.
     * Jabatan yang belum ada pengisinya tetap tampil; isi=kosong menghasilkan template untuk ditulisi.
     */
    public function cetak(Request $request)
    {
        [$lingkup, $klasis, $jemaat] = $this->sasaran($request);
        $this->pastikanLihat($lingkup, $klasis, $jemaat);

        $kertas = array_key_exists((string) $request->query('kertas'), LembarBagan::UKURAN) ? (string) $request->query('kertas') : 'a3';
        $foto = $request->query('foto') !== '0';
        $kantor = $lingkup === 'sinode' ? trim((string) $request->query('kantor')) : '';
        $kantorBaru = $kantor === self::KANTOR_TEMPLAT;
        $kosong = $kantorBaru || $request->query('isi') === 'kosong';

        $baris = StrukturOrganisasi::with(['pegawai', 'anggota'])->lingkup($lingkup, $klasis?->id, $jemaat?->id)
            ->where('aktif', true)->orderBy('urutan')->orderBy('id')->get();
        if ($kantor !== '') {
            $baris = $baris->where('badan', StrukturOrganisasi::BADAN_KANTOR)->where('bidang', $kantor)->values();
            abort_if($baris->isEmpty() && ! $kantorBaru, 404);
        }

        $nama = $kantor !== '' ? 'Kantor Perwakilan Sinode Wilayah '.($kantorBaru ? '....................' : $kantor) : Kop::ttd($jemaat, $klasis)['badan'];
        $periode = $kosong ? '........ – ........' : $baris->whereNotNull('periode_mulai')->sortByDesc('periode_mulai')->first()?->periode;
        $baris = StrukturOrganisasi::genapi($baris, $lingkup, $lingkup === 'klasis' ? $klasis : null, $kantor !== '' ? $kantor : null);
        if ($kosong) {
            $baris = $baris->map(fn ($s) => new StrukturOrganisasi($s->only(['lingkup', 'badan', 'jabatan', 'bidang', 'urutan'])));
            // Jumlah staf tidak ditetapkan Tata Gereja: sediakan beberapa ruang isian.
            [$badan, $staf, $ruang] = $kantor === '' ? [StrukturOrganisasi::BADAN_BIDANG, 'Staf Tata Usaha', 2] : [StrukturOrganisasi::BADAN_KANTOR, 'Staf', 3];
            for ($n = $baris->where('jabatan', $staf)->count(); $n < $ruang; $n++) {
                $baris->push(new StrukturOrganisasi(['lingkup' => $lingkup, 'badan' => $badan, 'jabatan' => $staf]));
            }
        }
        $lembar = LembarBagan::buat($kertas, Kop::untuk($jemaat, $klasis), 'Bagan Struktur '.$nama.($periode ? ' Periode '.$periode : ''),
            fn (float $rasio) => $kantor !== '' ? BaganStruktur::kantor($baris, $foto, $rasio, $kosong) : BaganStruktur::majelis($baris, $lingkup, $foto, $rasio, $kosong));

        return view('admin.struktur.cetak', [
            'lembar' => $lembar, 'nama' => ($kosong ? 'Template Struktur ' : 'Struktur ').$nama.($periode && ! $kosong ? ' '.$periode : ''),
            'kertas' => $kertas, 'foto' => $foto, 'kosong' => $kosong, 'kantorBaru' => $kantorBaru,
            'param' => array_filter(['lingkup' => $lingkup, 'klasis_id' => $klasis?->id, 'jemaat_id' => $jemaat?->id, 'kantor' => $kantor]),
        ]);
    }

    public function store(Request $request)
    {
        [$lingkup, $klasis, $jemaat] = $this->sasaran($request);
        $this->pastikanUbah($lingkup, $klasis, $jemaat);

        $data = $this->validasi($request, $lingkup);
        $data += ['lingkup' => $lingkup, 'klasis_id' => $klasis?->id, 'jemaat_id' => $jemaat?->id];
        $data['urutan'] ??= (int) StrukturOrganisasi::lingkup($lingkup, $klasis?->id, $jemaat?->id)->where('badan', $data['badan'])->max('urutan') + 10;

        $hasil = $this->terkunci(fn () => $this->cekAturan($data, $lingkup) ?: StrukturOrganisasi::bentrok($data) ?: StrukturOrganisasi::create($data));
        if (is_array($hasil)) {
            return back()->withInput()->withErrors($hasil);
        }
        $this->simpanFoto($request, $hasil);
        Kop::lupakan();

        return back()->with('success', $hasil->jabatan.' disimpan.')->with('warning', $this->peringatan($hasil));
    }

    public function update(Request $request, StrukturOrganisasi $struktur)
    {
        $this->pastikanUbah($struktur->lingkup, $struktur->klasis, $struktur->jemaat);

        $data = $this->validasi($request, $struktur->lingkup, $struktur);
        $penuh = $data + $struktur->only(['lingkup', 'klasis_id', 'jemaat_id', 'pegawai_id', 'anggota_jemaat_id']);
        $galat = $this->terkunci(function () use ($data, $penuh, $struktur) {
            $galat = $this->cekAturan($penuh, $struktur->lingkup) ?: StrukturOrganisasi::bentrok($penuh, $struktur->id);
            if (! $galat) {
                $struktur->update($data);
            }

            return $galat;
        });
        if ($galat) {
            return back()->withInput()->withErrors($galat);
        }
        $struktur = $struktur->fresh(['pegawai', 'anggota']);
        $this->simpanFoto($request, $struktur);
        Kop::lupakan();

        return back()->with('success', $struktur->jabatan.' diperbarui.')->with('warning', $this->peringatan($struktur));
    }

    public function destroy(StrukturOrganisasi $struktur)
    {
        $this->pastikanUbah($struktur->lingkup, $struktur->klasis, $struktur->jemaat);
        $struktur->delete();
        Kop::lupakan();

        return back()->with('success', 'Jabatan dihapus dari struktur.');
    }

    // ---------------------------------------------------------------------

    /** Pemeriksaan ganda dan penyimpanan berjalan bergantian (klik dua kali / dua admin bersamaan). */
    private function terkunci(\Closure $kerja)
    {
        return Cache::lock('struktur-organisasi', 15)->block(10, fn () => DB::transaction($kerja));
    }

    /** Foto warga disimpan di data anggota (sekali per orang). Foto pegawai/pendeta dikelola di data pegawai. */
    private function simpanFoto(Request $request, StrukturOrganisasi $s): void
    {
        if (! $request->hasFile('foto') || $s->pegawai_id || ! $s->anggota || ! Wilayah::bolehJemaat($s->anggota->jemaat_id)) {
            return;
        }
        $lama = $s->anggota->foto_path;
        $s->anggota->forceFill(['foto_path' => $request->file('foto')->store('foto_warga', 'public')])->saveQuietly();
        if ($lama) {
            Storage::disk('public')->delete($lama);
        }
    }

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

    private function validasi(Request $request, string $lingkup, ?StrukturOrganisasi $lama = null): array
    {
        // "ketua " dan "Ketua" dianggap sama agar tidak lolos sebagai dua jabatan.
        $pilihan = StrukturOrganisasi::pilihanJabatan($lingkup, (string) $request->input('badan'));
        if ($lama) {
            $pilihan[] = $lama->jabatan; // nama jabatan lama di luar daftar tetap boleh disimpan
        }
        $ketik = Str::squish((string) $request->input('jabatan'));
        $request->merge(['jabatan' => collect($pilihan)->first(fn ($j) => mb_strtolower($j) === mb_strtolower($ketik)) ?? $ketik, 'bidang' => Str::squish((string) $request->input('bidang')) ?: null]);

        $tahun = now()->year + 10;

        $data = $request->validate([
            'badan' => ['required', Rule::in(array_keys(StrukturOrganisasi::BADAN[$lingkup]))],
            'jabatan' => ['required', Rule::in($pilihan)],
            'bidang' => [Rule::requiredIf($request->input('badan') === StrukturOrganisasi::BADAN_KANTOR), 'nullable', 'string', 'max:120'],
            'urutan' => 'nullable|integer|min:0|max:9999',
            'pegawai_id' => 'nullable|integer|exists:pegawai,id',
            'anggota_jemaat_id' => 'nullable|integer|exists:anggota_jemaat,id',
            'periode_mulai' => "nullable|integer|min:1950|max:$tahun",
            'periode_selesai' => "nullable|integer|min:1950|max:$tahun|gte:periode_mulai",
            'aktif' => 'nullable|boolean',
            'foto' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ], ['jabatan.in' => 'Pilih jabatan dari daftar.', 'bidang.required' => 'Isi wilayah kantor perwakilan.']);
        unset($data['foto']);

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
            $data['pegawai_id'] = null;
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
        // Pendeta yang hanya beribadah di jemaat ini bukan pendeta jemaatnya.
        if ($s->aktif && $s->lingkup === 'jemaat' && $s->badan === 'Majelis Jemaat' && $s->jabatan === 'Ketua' && $s->pegawai && (int) $s->pegawai->jemaat_id !== (int) $s->jemaat_id) {
            $catatan[] = $s->nama.' belum tercatat bertugas di jemaat ini (data pegawai, Penempatan Jemaat)';
        }
        // Rangkap di lingkup lain (mis. majelis jemaat sekaligus anggota MPK) dimungkinkan Tata Gereja, tetapi diingatkan.
        if ($s->aktif && ($s->pegawai_id || $s->anggota_jemaat_id)) {
            $lain = StrukturOrganisasi::milikOrang($s->pegawai_id, $s->anggota_jemaat_id)->with(['klasis', 'jemaat'])->whereKeyNot($s->id)
                ->where(fn ($q) => $q->where('lingkup', '!=', $s->lingkup)->orWhere('klasis_id', '!=', $s->klasis_id)->orWhere('jemaat_id', '!=', $s->jemaat_id))->get();
            foreach ($lain as $l) {
                $catatan[] = $s->nama.' juga tercatat sebagai '.$l->sebutan().' '.($l->jemaat->nama_jemaat ?? $l->klasis->nama_klasis ?? '');
            }
        }
        if ($s->badan !== StrukturOrganisasi::BADAN_BENDAHARA && $s->periode_mulai && $s->periode_selesai && $s->periode_selesai - $s->periode_mulai !== StrukturOrganisasi::MASA) {
            $catatan[] = 'masa pelayanan '.$s->periode.' tidak sama dengan '.StrukturOrganisasi::MASA.' tahun';
        }

        return $catatan ? 'Periksa kembali: '.implode('; ', $catatan).'.' : null;
    }

    private function pilihanPegawai(string $lingkup, ?Klasis $klasis, ?Jemaat $jemaat)
    {
        $ibadah = Pegawai::adaKolomIbadah();

        return Pegawai::with(['jemaat:id,nama_jemaat', 'klasis:id,nama_klasis', ...($ibadah ? ['jemaatIbadah:id,nama_jemaat'] : [])])
            ->where('status_aktif', 'Aktif')
            ->when($lingkup === 'jemaat', fn ($q) => $q->where(fn ($w) => $w->where('jemaat_id', $jemaat->id)->orWhere('jenis_pegawai', 'Pendeta')))
            // Yang bertugas di jemaat ini paling atas.
            ->when($lingkup === 'jemaat', fn ($q) => $q->orderByRaw('coalesce(jemaat_id, 0) = ? DESC', [$jemaat->id]))
            ->orderByRaw("jenis_pegawai = 'Pendeta' DESC")->orderBy('nama_lengkap')
            ->get(['id', 'nama_lengkap', 'gelar_depan', 'gelar_belakang', 'nipg', 'jenis_pegawai', 'jabatan_terakhir', 'jemaat_id', 'klasis_id', ...($ibadah ? ['jemaat_ibadah_id'] : [])]);
    }

    /** Banyaknya nama yang ditampilkan sekali cari. */
    private const HASIL_CARI = 20;

    /** Cari pendeta/pegawai: nama, NIPG, atau tempat tugas. Tanpa kata cari: yang paling mungkin lebih dulu. */
    public function cariPegawai(Request $request)
    {
        [$lingkup, $klasis, $jemaat] = $this->sasaran($request);
        abort_unless($this->bolehUbah($lingkup, $klasis, $jemaat), 403, Wilayah::PESAN_TOLAK);

        $semua = $this->pilihanPegawai($lingkup, $klasis, $jemaat)->filter(fn ($p) => match ((string) $request->query('saring')) {
            'pendeta' => $p->jenis_pegawai === 'Pendeta',
            'pegawai' => $p->jenis_pegawai !== 'Pendeta',
            'tugas' => $jemaat && (int) $p->jemaat_id === $jemaat->id,
            'ibadah' => $jemaat && (int) $p->jemaat_ibadah_id === $jemaat->id,
            'klasis' => $klasis && (int) $p->klasis_id === $klasis->id,
            default => true,
        });
        $tempat = fn ($p) => match (true) {
            (bool) $p->jemaat => 'bertugas di '.$p->jemaat->nama_jemaat,
            $p->belumDitempatkan() => 'beribadah di '.($p->jemaatIbadah->nama_jemaat ?? 'jemaat lain'),
            default => $p->klasis->nama_klasis ?? 'Kantor Sinode',
        };

        return $this->hasilCari($request, $semua, fn ($p) => [$p->nama_lengkap, implode(' ', [$p->jemaat?->nama_jemaat, $p->jemaatIbadah?->nama_jemaat, $p->klasis?->nama_klasis, $p->jenis_pegawai]), $p->nipg], 'pegawai_id',
            fn ($p) => ['teks' => StrukturOrganisasi::namaPegawai($p), 'info' => $p->jenis_pegawai.' · '.$tempat($p).($p->nipg && ! str_starts_with($p->nipg, 'BELUM-') ? ' · NIPG '.$p->nipg : '')],
            'Belum ada pendeta atau pegawai aktif pada pilihan ini.');
    }

    /** Saring, urutkan, dan beri tanda jabatan yang sedang dipegang. */
    private function hasilCari(Request $request, $semua, \Closure $isi, string $kolom, \Closure $baris, string $kosong)
    {
        $kata = trim((string) $request->query('q'));
        $mirip = false;
        if (CariNama::kata($kata)) {
            ['hasil' => $semua, 'mirip' => $mirip] = CariNama::saring($kata, $semua, $isi);
        }
        $jumlah = $semua->count();
        $tampil = $semua->take(self::HASIL_CARI)->values();
        $menjabat = StrukturOrganisasi::with(['klasis:id,nama_klasis', 'jemaat:id,nama_jemaat'])->where('aktif', true)->whereIn($kolom, $tampil->pluck('id'))->get()->groupBy($kolom);

        return response()->json([
            'hasil' => $tampil->map(fn ($o) => ['id' => $o->id] + $baris($o) + [
                'menjabat' => isset($menjabat[$o->id]) ? 'Sedang menjabat: '.$menjabat[$o->id]->map(fn ($s) => trim($s->sebutan().' '.($s->jemaat->nama_jemaat ?? $s->klasis->nama_klasis ?? '')))->implode('; ') : null,
            ]),
            'pesan' => match (true) {
                $jumlah === 0 => $kata === '' ? $kosong : 'Tidak ditemukan. Coba sebagian nama saja, atau pilih “Semua”.',
                $mirip => 'Tidak ada yang persis. Ini nama yang mirip:',
                $jumlah > self::HASIL_CARI => 'Menampilkan '.self::HASIL_CARI.' dari '.$jumlah.'. Ketik nama untuk mempersempit.',
                default => '',
            },
        ]);
    }

    /**
     * Cari warga jemaat untuk diisi pada struktur (majelis jemaat atau warga terpilih).
     * Lingkup jemaat: warga jemaat itu; klasis: warga jemaat-jemaat klasis itu; sinode: seluruh warga.
     */
    public function cariWarga(Request $request)
    {
        [$lingkup, $klasis, $jemaat] = $this->sasaran($request);
        abort_unless($this->bolehUbah($lingkup, $klasis, $jemaat), 403, Wilayah::PESAN_TOLAK);

        $q = AnggotaJemaat::query()->aktif()
            ->when($request->query('saring') === 'sidi', fn ($q) => $q->whereNotNull('tanggal_sidi'))
            ->when($request->query('saring') === 'majelis', fn ($q) => $q->whereIn('id', PejabatGerejawi::where('status_aktif', 'Aktif')->select('anggota_jemaat_id')));
        if ($lingkup === 'jemaat') {
            $q->where('jemaat_id', $jemaat->id);
        } elseif ($lingkup === 'klasis') {
            $q->whereIn('jemaat_id', Jemaat::where('klasis_id', $klasis->id)->select('id'));
        }

        $semua = $this->calonWarga($q, CariNama::kata((string) $request->query('q')));
        $namaJemaat = Jemaat::whereIn('id', $semua->pluck('jemaat_id')->unique())->pluck('nama_jemaat', 'id');
        $jabatan = PejabatGerejawi::where('status_aktif', 'Aktif')->whereIn('anggota_jemaat_id', $semua->pluck('id'))->pluck('jabatan', 'anggota_jemaat_id');
        // Yang sedang menjadi majelis paling atas bila sama cocoknya.
        $semua = $semua->sortByDesc(fn ($a) => isset($jabatan[$a->id]))->values();

        return $this->hasilCari($request, $semua, fn ($a) => [$a->nama_lengkap, $namaJemaat[$a->jemaat_id] ?? '', $a->nomor_buku_induk], 'anggota_jemaat_id',
            fn ($a) => ['teks' => $a->nama_lengkap, 'info' => implode(' · ', array_filter([$jabatan[$a->id] ?? null, $namaJemaat[$a->jemaat_id] ?? null, $a->tanggal_lahir ? 'lahir '.substr($a->tanggal_lahir, 0, 4) : null, $a->tanggal_sidi ? null : 'belum tercatat sidi']))],
            'Ketik nama warga yang dicari.');
    }

    /** Warga yang mungkin dimaksud; wilayah kecil dibaca semua, wilayah besar dipersempit dulu di database. */
    private function calonWarga($q, array $kata)
    {
        $kolom = ['id', 'nama_lengkap', 'jemaat_id', 'nomor_buku_induk', 'tanggal_sidi', 'tanggal_lahir'];
        $q->orderBy('nama_lengkap');
        if (! $kata) {
            // Belum mengetik: tawarkan penatua, diaken, dan pengajar.
            return (clone $q)->whereIn('id', PejabatGerejawi::where('status_aktif', 'Aktif')->select('anggota_jemaat_id'))->toBase()->limit(200)->get($kolom);
        }
        if ((clone $q)->count() <= 5000) {
            return $q->toBase()->get($kolom);
        }
        $tepat = clone $q;
        foreach ($kata as $k) {
            $tepat->where(fn ($w) => $w->where('nama_lengkap', 'like', "%$k%")->orWhere('nomor_buku_induk', 'like', "%$k%")
                ->orWhereIn('jemaat_id', Jemaat::where('nama_jemaat', 'like', "%$k%")->select('id')));
        }
        $hasil = $tepat->toBase()->limit(500)->get($kolom);

        // Tidak ada: ambil yang awal atau akhir salah satu katanya sama, lalu dinilai kemiripannya.
        return $hasil->isNotEmpty() ? $hasil : $q->where(function ($w) use ($kata) {
            foreach ($kata as $k) {
                $w->orWhere('nama_lengkap', 'like', '%'.substr($k, 0, 3).'%')->orWhere('nama_lengkap', 'like', '%'.substr($k, -3).'%');
            }
        })->toBase()->limit(5000)->get($kolom);
    }
}
