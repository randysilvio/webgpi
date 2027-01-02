<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AnggotaJemaat;
use App\Models\Jemaat;
use App\Models\Klasis;
use App\Models\SektorUnit;
use App\Models\TautanKeluarga;
use App\Models\UsulanPerubahan;
use App\Support\Akses;
use App\Support\CocokAnggota;
use App\Support\Keluarga;
use App\Support\KolomSensus;
use App\Support\Nik;
use App\Support\Sensus;
use App\Support\Wilayah;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Sensus & pembaruan data warga:
 * - progres per sektor/jemaat/klasis dan daftar keluarga,
 * - link pembaruan data per keluarga (dikirim lewat WhatsApp),
 * - antrean verifikasi usulan warga,
 * - pindai Kartu Keluarga (OCR di peramban) lalu simpan.
 */
class SensusController extends Controller
{
    /** Jemaat yang dilihat: milik pengguna, atau pilihan pengguna klasis/sinode. */
    private function jemaatTerpilih(Request $request): ?Jemaat
    {
        if (Wilayah::level() === 'jemaat') {
            return Jemaat::find(Wilayah::jemaatId());
        }
        $id = $request->integer('jemaat_id');
        if ($id && Wilayah::bolehJemaat($id)) {
            return Jemaat::find($id);
        }

        return null;
    }

    private function idsJemaatWilayah(): array
    {
        return Wilayah::scopeKolom(Jemaat::query(), 'id', 'klasis_id')->pluck('id')->all();
    }

    public function index(Request $request)
    {
        $jemaat = $this->jemaatTerpilih($request);
        $level = Wilayah::level();

        if ($jemaat) {
            $progres = Sensus::progres([$jemaat->id], 'sektor');
            $judulProgres = 'Per sektor pelayanan';
        } elseif ($level === 'sinode' && ! $request->filled('klasis_id')) {
            $progres = Sensus::progres($this->idsJemaatWilayah(), 'klasis');
            $judulProgres = 'Per klasis';
        } else {
            $klasisId = $level === 'klasis' ? Wilayah::klasisId() : $request->integer('klasis_id');
            $progres = Sensus::progres(Jemaat::where('klasis_id', $klasisId)->pluck('id')->all(), 'jemaat');
            $judulProgres = 'Per jemaat';
        }
        $total = (object) ['kk' => $progres->sum('kk'), 'sudah' => $progres->sum('sudah')];
        $total->persen = $total->kk ? round($total->sudah * 100 / $total->kk) : 0;

        $keluarga = null;
        if ($jemaat) {
            $q = AnggotaJemaat::where('jemaat_id', $jemaat->id)->where('status_keanggotaan', 'Aktif')->where('status_dalam_keluarga', 'Kepala Keluarga');
            if ($request->filled('sektor')) {
                $q->where('sektor_pelayanan', $request->sektor);
            }
            if ($request->filled('q')) {
                $q->where('nama_lengkap', 'like', '%'.$request->q.'%');
            }
            if ($request->boolean('belum') && Sensus::adaKolomVerifikasi()) {
                $q->where(fn ($w) => $w->whereNull('terakhir_diverifikasi')->orWhere('terakhir_diverifikasi', '<', now()->startOfYear()->toDateString()));
            }
            $keluarga = $q->orderBy('sektor_pelayanan')->orderBy('nama_lengkap')->paginate(30)->withQueryString();
            $tautanTerakhir = TautanKeluarga::tersedia()
                ? TautanKeluarga::whereIn('anggota_jemaat_id', $keluarga->pluck('id'))->latest('id')->get()->unique('anggota_jemaat_id')->keyBy('anggota_jemaat_id')
                : collect();
            $sektorList = AnggotaJemaat::where('jemaat_id', $jemaat->id)->whereNotNull('sektor_pelayanan')->where('sektor_pelayanan', '<>', '')->distinct()->orderBy('sektor_pelayanan')->pluck('sektor_pelayanan');
        }

        $jumlahAntrean = TautanKeluarga::tersedia() ? Wilayah::scopeKolom(UsulanPerubahan::menunggu(), 'jemaat_id', null)->count() : 0;
        $klasisList = $level === 'sinode' ? Klasis::orderBy('nama_klasis')->get(['id', 'nama_klasis']) : collect();
        $jemaatList = match (true) {
            $level === 'klasis' => Jemaat::where('klasis_id', Wilayah::klasisId())->orderBy('nama_jemaat')->get(['id', 'nama_jemaat']),
            $level === 'sinode' && $request->filled('klasis_id') => Jemaat::where('klasis_id', $request->integer('klasis_id'))->orderBy('nama_jemaat')->get(['id', 'nama_jemaat']),
            default => collect(),
        };

        return view('admin.sensus.index', [
            'jemaat' => $jemaat, 'progres' => $progres, 'judulProgres' => $judulProgres, 'total' => $total,
            'tanpaKepala' => $jemaat ? Keluarga::tanpaKepala($jemaat->id) : collect(),
            'keluarga' => $keluarga, 'tautanTerakhir' => $tautanTerakhir ?? collect(), 'sektorList' => $sektorList ?? collect(),
            'jumlahAntrean' => $jumlahAntrean, 'klasisList' => $klasisList, 'jemaatList' => $jemaatList,
            'siap' => TautanKeluarga::tersedia(), 'bolehUbah' => Akses::bolehUbah('sensus'), 'bolehPindai' => Akses::bolehUbah('anggota'),
        ]);
    }

    /** Buat (atau pakai ulang) link keluarga, lalu kembali dengan tombol kirim WhatsApp. */
    public function tautan(AnggotaJemaat $anggota)
    {
        Wilayah::pastikanJemaat($anggota->jemaat_id);
        abort_unless(TautanKeluarga::tersedia(), 503, 'Jalankan php artisan migrate terlebih dahulu.');

        $keluarga = Keluarga::anggota($anggota);
        $kepala = Keluarga::kepala($keluarga);
        $tautan = TautanKeluarga::untuk($kepala, Auth::id());
        $tautan->forceFill(['dikirim_pada' => now()])->save();

        $telepon = $keluarga->pluck('telepon')->filter()->first(fn ($t) => Keluarga::nomorWa($t));
        $pesan = "Syalom Bapak/Ibu {$kepala->nama_lengkap},\n\n"
            .'Majelis Jemaat '.preg_replace('/^Jemaat\s+/i', '', $anggota->jemaat->nama_jemaat)." sedang memperbarui data warga jemaat. "
            ."Mohon periksa dan lengkapi data keluarga Bapak/Ibu melalui link berikut (berlaku sampai ".$tautan->kedaluwarsa_pada->locale('id')->isoFormat('D MMMM Y')."):\n\n"
            .$tautan->url()."\n\nJika semua data sudah benar, cukup tekan tombol \"Data kami sudah benar\".\n\n"
            .'Link ini khusus untuk keluarga Bapak/Ibu, mohon tidak diteruskan.'."\n\nTuhan memberkati.";

        return back()->with('tautan', [
            'nama' => $kepala->nama_lengkap,
            'url' => $tautan->url(),
            'wa' => 'https://wa.me/'.(Keluarga::nomorWa($telepon) ?? '').'?text='.rawurlencode($pesan),
            'adaNomor' => (bool) Keluarga::nomorWa($telepon),
            'pesan' => $pesan,
        ]);
    }

    /** Kunjungan rumah / pemeriksaan kantor: tandai seluruh keluarga sudah diverifikasi tahun ini. */
    public function tandai(AnggotaJemaat $anggota)
    {
        Wilayah::pastikanJemaat($anggota->jemaat_id);
        $n = Sensus::tandaiKeluarga($anggota);

        return back()->with('success', "Data keluarga {$anggota->nama_lengkap} ditandai sudah diverifikasi ($n orang).");
    }

    /** Tetapkan kepala keluarga, mis. ibu setelah ayah meninggal atau merantau. */
    public function kepala(Request $request)
    {
        abort_unless(Akses::bolehUbah('anggota'), 403, 'Mengubah kepala keluarga hanya oleh kantor jemaat/klasis.');
        $anggota = AnggotaJemaat::findOrFail($request->validate(['anggota_id' => 'required|integer'])['anggota_id']);
        Wilayah::pastikanJemaat($anggota->jemaat_id);
        if ($anggota->status_keanggotaan !== 'Aktif') {
            return back()->with('error', 'Kepala keluarga harus berstatus Aktif di jemaat ini.');
        }
        $aktif = Keluarga::kepalaAktif(Keluarga::anggota($anggota));
        if ($aktif && $aktif->id !== $anggota->id) {
            return back()->with('error', "{$aktif->nama_lengkap} masih tercatat sebagai kepala keluarga yang aktif. Perbarui dulu statusnya (meninggal, pindah, atau tidak aktif).");
        }
        Keluarga::jadikanKepala($anggota);

        return back()->with('success', "{$anggota->nama_lengkap} sekarang tercatat sebagai kepala keluarga.");
    }

    public function antrean(Request $request)
    {
        abort_unless(TautanKeluarga::tersedia(), 503, 'Jalankan php artisan migrate terlebih dahulu.');
        $q = UsulanPerubahan::menunggu()->with(['anggota', 'kepala', 'jemaat']);
        Wilayah::scopeKolom($q, 'jemaat_id', null);
        $usulan = $q->orderBy('kepala_id')->orderBy('id')->limit(200)->get();

        $perKeluarga = $usulan->groupBy(fn ($u) => $u->kepala_id ?: 'u'.$u->id);

        // Anggota baru yang mungkin sudah tercatat (misalnya lewat pindai KK) ditunjukkan sebelum disetujui.
        $mungkinSama = $usulan->filter(fn ($u) => ! $u->anggota_jemaat_id)->mapWithKeys(fn ($u) => [$u->id => Sensus::mungkinSama($u)])->filter();

        return view('admin.sensus.antrean', ['perKeluarga' => $perKeluarga, 'mungkinSama' => $mungkinSama, 'bolehUbah' => Akses::bolehUbah('sensus')]);
    }

    public function setujui(Request $request, UsulanPerubahan $usulan)
    {
        Wilayah::pastikanJemaat($usulan->jemaat_id);
        abort_unless($usulan->status === 'menunggu', 422, 'Usulan ini sudah diproses.');

        // Petugas boleh mengoreksi nilai usulan sebelum menyetujui.
        $data = $usulan->data ?? [];
        foreach ((array) $request->input('nilai', []) as $k => $v) {
            foreach (['ubah', 'keluarga'] as $bagian) {
                if (! array_key_exists($k, $data[$bagian] ?? [])) {
                    continue;
                }
                $v2 = KolomSensus::rapikan($k, $v);
                $pilihan = KolomSensus::pilihan($k);
                if ($v2 !== null && (! $pilihan || in_array($v2, $pilihan, true)) && ($k !== 'nik' || strlen($v2) === 16)) {
                    $data[$bagian][$k] = $v2;
                }
            }
        }
        $usulan->data = $data;

        $catatan = Sensus::terapkan($usulan, $request->has('kolom') ? (array) $request->input('kolom') : null, Auth::id(), $request->boolean('orang_baru'));
        if ($usulan->fresh()->status === 'menunggu') {
            return back()->with('warning', implode(' ', $catatan));
        }
        $pesan = 'Usulan untuk '.($usulan->fresh('anggota')->anggota->nama_lengkap ?? 'anggota baru').' disetujui.';
        if ($usulan->laporan === 'pindah') {
            $pesan .= ' Untuk perpindahan, lanjutkan dengan surat atestasi.';
        }

        return back()->with('success', $pesan)->with('warning', $catatan ? implode(' ', $catatan) : null);
    }

    public function setujuiSemua(Request $request)
    {
        $ids = collect((array) $request->input('ids'))->map(fn ($i) => (int) $i);
        $catatan = [];
        $n = 0;
        foreach (UsulanPerubahan::menunggu()->whereKey($ids)->orderBy('id')->get() as $u) {
            if (! Wilayah::bolehJemaat($u->jemaat_id)) {
                continue;
            }
            $catatan = array_merge($catatan, Sensus::terapkan($u, null, Auth::id()));
            $n += $u->fresh()->status === 'disetujui' ? 1 : 0;
        }

        return back()->with('success', "$n usulan disetujui.")->with('warning', $catatan ? implode(' ', $catatan) : null);
    }

    public function tolak(UsulanPerubahan $usulan)
    {
        Wilayah::pastikanJemaat($usulan->jemaat_id);
        abort_unless($usulan->status === 'menunggu', 422, 'Usulan ini sudah diproses.');
        $usulan->forceFill(['status' => 'ditolak', 'diproses_oleh' => Auth::id(), 'diproses_pada' => now()])->save();

        return back()->with('success', 'Usulan ditolak; data resmi tidak berubah.');
    }

    /** Halaman pindai KK: OCR berjalan di peramban (foto tidak dikirim ke server mana pun). */
    public function pindai(Request $request)
    {
        abort_unless(Akses::bolehUbah('anggota'), 403, 'Pindai KK menambah data anggota; hanya kantor jemaat/klasis.');
        // Dibuka dari biodata (?keluarga=): KK ini melengkapi keluarga orang tersebut.
        $idKeluarga = (int) old('keluarga_id', $request->integer('keluarga'));
        $orang = $idKeluarga ? AnggotaJemaat::find($idKeluarga) : null;
        if ($orang) {
            Wilayah::pastikanJemaat($orang->jemaat_id);
        }
        $jemaat = $orang ? $orang->jemaat : $this->jemaatTerpilih($request);
        $jemaatList = Wilayah::level() === 'jemaat' ? collect() : Wilayah::scopeKolom(Jemaat::query(), 'id', 'klasis_id')->orderBy('nama_jemaat')->get(['id', 'nama_jemaat']);

        return view('admin.sensus.pindai', [
            'tujuan' => $orang ? $this->ringkasKeluarga($orang) : null,
            'jemaat' => $jemaat, 'jemaatList' => $jemaatList,
            'pilihan' => KolomSensus::PILIHAN,
            'sektorPeta' => SektorUnit::peta($jemaat?->id),
        ]);
    }

    /** Keluarga tujuan untuk layar pindai KK. */
    private function ringkasKeluarga(AnggotaJemaat $a): array
    {
        $serumah = Keluarga::anggota($a);
        $kepala = Keluarga::kepala($serumah);

        return [
            'id' => $a->id, 'teks' => $kepala->nama_lengkap, 'anggota' => $serumah->pluck('nama_lengkap')->all(),
            'sektor' => (string) $kepala->sektor_pelayanan, 'unit' => (string) $kepala->unit_pelayanan,
            'nomor_kk' => (string) $kepala->nomor_kk, 'alamat' => (string) ($kepala->alamat_lengkap ?: $serumah->first(fn ($o) => $o->alamat_lengkap)?->alamat_lengkap),
        ];
    }

    /** Nilai satu baris KK yang dirapikan ke pilihan resmi aplikasi; tanggal lahir & jenis kelamin dilengkapi dari NIK. */
    private function nilaiPindai(array $isi): array
    {
        $nilai = [];
        foreach (array_keys(KolomSensus::KOLOM) as $k) {
            $v = KolomSensus::rapikan($k, $isi[$k] ?? null);
            if ($v !== null && (! KolomSensus::pilihan($k) || in_array($v, KolomSensus::pilihan($k), true))) {
                $nilai[$k] = $v;
            }
        }
        if (isset($nilai['nik']) && strlen($nilai['nik']) !== 16) {
            unset($nilai['nik']);
        }
        if (isset($nilai['nik']) && ($urai = Nik::urai($nilai['nik']))) {
            $nilai['tanggal_lahir'] ??= $urai['tanggal_lahir'];
            $nilai['jenis_kelamin'] ??= $urai['jenis_kelamin'];
        }

        return $nilai + ['pilihan' => $isi['pilihan'] ?? null];
    }

    /** Sebelum disimpan: baris mana yang memperbarui data lama, mana yang baru, dan mana yang perlu dipastikan. */
    public function cocokPindai(Request $request)
    {
        abort_unless(Akses::bolehUbah('anggota'), 403);
        $request->validate(['jemaat_id' => 'required|integer', 'keluarga_id' => 'nullable|integer', 'anggota' => 'required|array|max:20', 'anggota.*' => 'array']);
        $jemaatId = $request->integer('jemaat_id');
        Wilayah::pastikanJemaat($jemaatId);

        $cocokan = new CocokAnggota($jemaatId);
        $nilai = collect($request->input('anggota'))->map(fn ($a) => $this->nilaiPindai($a));
        $nomorKk = KolomSensus::rapikan('nomor_kk', $request->input('nomor_kk'));
        $hasil = $cocokan->kk($nilai, $nomorKk, $request->integer('keluarga_id') ?: null);
        $wakil = $hasil['serumah'] ? AnggotaJemaat::whereKey($hasil['serumah'])->whereIn('status_keanggotaan', Keluarga::STATUS_DI_RUMAH)->first() : null;

        return response()->json(['keluarga' => $wakil ? $this->ringkasKeluarga($wakil) : null, 'bentrok' => $cocokan->pemakaiKk($nomorKk, $hasil['serumah']), 'baris' => $nilai->map(fn ($n, $i) => [
            'ada' => $hasil['baris'][$i]['id'] ? $cocokan->keterangan($hasil['baris'][$i]['id']) : null,
            'calon' => array_map(fn ($id) => $cocokan->keterangan($id), $hasil['baris'][$i]['calon']),
        ])->values()]);
    }

    /** Simpan hasil pindai KK yang sudah diperiksa petugas: buat anggota baru atau perbarui yang cocok. */
    public function simpanPindai(Request $request)
    {
        abort_unless(Akses::bolehUbah('anggota'), 403, 'Pindai KK menambah data anggota; hanya kantor jemaat/klasis.');
        $data = $request->validate([
            'jemaat_id' => 'required|integer|exists:jemaat,id',
            'nomor_kk' => 'nullable|string|max:30',
            'alamat_lengkap' => 'nullable|string|max:500',
            'sektor_pelayanan' => 'nullable|string|max:50',
            'unit_pelayanan' => 'nullable|string|max:50',
            'anggota' => 'required|array|min:1|max:20',
            'anggota.*.nama_lengkap' => 'nullable|string|max:255',
            'keluarga_id' => 'nullable|integer|exists:anggota_jemaat,id',
            'anggota.*.pilihan' => 'nullable|string|max:20',
            'anggota.*.keadaan' => 'nullable|in:'.implode(',', array_keys(Keluarga::KEADAAN)),
            'anggota.*.tempat_rantau' => 'nullable|string|max:100',
            'anggota.*.sektor_pelayanan' => 'nullable|string|max:50',
            'anggota.*.unit_pelayanan' => 'nullable|string|max:50',
            'anggota.*.ganti' => 'nullable|array',
            'ganti_alamat' => 'nullable|boolean',
        ], ['anggota.required' => 'Belum ada anggota keluarga yang terbaca.']);
        Wilayah::pastikanJemaat((int) $data['jemaat_id']);

        return CocokAnggota::bergiliran((int) $data['jemaat_id'], fn () => $this->simpanKk($request, $data));
    }

    private function simpanKk(Request $request, array $data)
    {
        $jemaatId = (int) $data['jemaat_id'];
        $nomorKk = KolomSensus::rapikan('nomor_kk', $data['nomor_kk'] ?? null);
        $baris = collect((array) $request->input('anggota'))->filter(fn ($a) => is_array($a) && trim((string) ($a['nama_lengkap'] ?? '')) !== '');
        if ($baris->isEmpty()) {
            return back()->withInput()->with('error', 'Isi minimal satu nama anggota keluarga.');
        }

        $tidakTinggal = fn ($a) => in_array($a['keadaan'] ?? '', ['merantau', 'beda_agama'], true);
        $peranKepala = fn ($a) => KolomSensus::rapikan('status_dalam_keluarga', $a['status_dalam_keluarga'] ?? null) === 'Kepala Keluarga';
        if ($baris->filter(fn ($a) => $peranKepala($a) && ! $tidakTinggal($a))->count() > 1) {
            return back()->withInput()->with('error', 'Satu KK hanya punya satu kepala keluarga. Ubah kolom Hubungan pada baris yang lain.');
        }

        // Cocokkan dulu dengan data jemaat: yang sudah ada diperbarui, yang meragukan ditanyakan, sisanya baru.
        $nilaiBaris = $baris->map(fn ($a) => $this->nilaiPindai($a));
        $tujuan = ! empty($data['keluarga_id']) ? AnggotaJemaat::find($data['keluarga_id']) : null;
        if ($tujuan && (int) $tujuan->jemaat_id !== $jemaatId) {
            return back()->withInput($request->except('keluarga_id'))->with('error', 'Keluarga tujuan bukan warga jemaat ini. Pilih keluarganya kembali.');
        }
        $cocokan = new CocokAnggota($jemaatId);
        $cocok = $cocokan->kk($nilaiBaris, $nomorKk, $tujuan?->id);
        if ($tujuan && ($pemakai = $cocokan->pemakaiKk($nomorKk, $cocok['serumah']))) {
            return back()->withInput()->with('error', "Belum disimpan. No. KK $nomorKk sudah dipakai keluarga $pemakai, bukan keluarga yang Anda pilih. Periksa nomornya, atau pilih keluarga $pemakai.");
        }
        $ragu = $nilaiBaris->filter(fn ($n, $i) => $cocok['baris'][$i]['calon'])->pluck('nama_lengkap');
        if ($ragu->isNotEmpty()) {
            return back()->withInput()->with('error', 'Belum disimpan. Sudah ada warga yang mungkin orang yang sama dengan '.$ragu->implode(', ').'. Pilih “perbarui” atau “orang baru” di bawah namanya, lalu simpan lagi.');
        }

        $dilewati = [];
        $baru = 0;
        $diperbarui = 0;
        $kepalaId = null;

        DB::transaction(function () use ($baris, $nilaiBaris, $cocok, $tujuan, $jemaatId, $nomorKk, $data, $peranKepala, &$dilewati, &$baru, &$diperbarui, &$kepalaId) {
            // Keadaan sebelum disimpan: kepala yang aktif dan sektor acuan keluarga ini.
            $serumahLama = AnggotaJemaat::whereKey($cocok['serumah'])->whereIn('status_keanggotaan', Keluarga::STATUS_DI_RUMAH)->orderByRaw(Keluarga::URUTAN)->get();
            $dikenal = collect($cocok['baris'])->pluck('id')->filter();
            $nomorLama = $serumahLama->first(fn ($a) => $a->nomor_kk)?->nomor_kk;
            $nomorKk = $nomorKk ?: $nomorLama;
            $kepalaLama = Keluarga::kepalaAktif($serumahLama);
            $acuan = $serumahLama->isNotEmpty() ? clone Keluarga::kepala($serumahLama) : null;
            $kepalaBaru = null;
            // Satu keluarga satu alamat: tanpa centang, yang masih kosong mengikuti alamat keluarga yang tercatat, bukan alamat di KK.
            $alamatKk = trim((string) ($data['alamat_lengkap'] ?? '')) ?: null;
            $alamatLama = $acuan?->alamat_lengkap ?: $serumahLama->first(fn ($a) => $a->alamat_lengkap)?->alamat_lengkap;
            $alamat = $alamatLama && empty($data['ganti_alamat']) ? $alamatLama : $alamatKk;
            $alamatBeda = $alamatLama && $alamatKk && empty($data['ganti_alamat']) && ! KolomSensus::sama('alamat_lengkap', $alamatLama, $alamatKk);
            $pertama = null;
            $kode = $serumahLama->first(fn ($a) => $a->kode_keluarga_internal)?->kode_keluarga_internal // No. KK jemaat tetap walau KK Dukcapil berganti
                ?? ($nomorKk ? AnggotaJemaat::where('jemaat_id', $jemaatId)->where('nomor_kk', $nomorKk)->whereNotNull('kode_keluarga_internal')->value('kode_keluarga_internal') : null)
                ?? Keluarga::kodeBaru();

            // Anggota keluarga ini yang tidak tertulis di KK tetap satu keluarga: No. KK dan kodenya ikut disamakan.
            $tertinggal = $serumahLama->whereNotIn('id', $dikenal);
            $beda = $tertinggal->filter(fn ($a) => $a->nomor_kk !== $nomorKk || $a->kode_keluarga_internal !== $kode);
            $beda->each(fn ($a) => $a->update(['nomor_kk' => $nomorKk, 'kode_keluarga_internal' => $kode]));
            if ($tertinggal->isNotEmpty() && ($tujuan || $nomorLama !== $nomorKk)) {
                $dilewati[] = $tertinggal->pluck('nama_lengkap')->implode(', ').' tercatat di keluarga ini tetapi tidak ada di KK yang dipindai. Periksa apakah sudah pindah, meninggal, atau membuat KK sendiri.';
            }

            foreach ($baris as $i => $isi) {
                $nilai = $nilaiBaris[$i];
                unset($nilai['pilihan']);
                $ada = $cocok['baris'][$i]['id'] ? AnggotaJemaat::find($cocok['baris'][$i]['id']) : null;
                if (isset($nilai['nik']) && ($pemilik = AnggotaJemaat::where('nik', $nilai['nik'])->when($ada, fn ($q) => $q->whereKeyNot($ada->id))->first())) {
                    if ((int) $pemilik->jemaat_id !== $jemaatId) {
                        $dilewati[] = $nilai['nama_lengkap'].': NIK sudah terdaftar di jemaat lain ('.($pemilik->jemaat->nama_jemaat ?? '-').'). Gunakan atestasi.';
                        continue;
                    }
                    $dilewati[] = "{$nilai['nama_lengkap']}: NIK {$nilai['nik']} sudah dipakai {$pemilik->nama_lengkap}; NIK tidak disimpan.";
                    unset($nilai['nik']);
                }

                $keluarga = array_filter([
                    'nomor_kk' => $nomorKk,
                    'kode_keluarga_internal' => $kode,
                    'alamat_lengkap' => $alamat,
                ], fn ($v) => $v !== null && $v !== '');

                $keadaan = $isi['keadaan'] ?? 'tinggal';
                $status = Keluarga::statusDari($keadaan, $isi['tempat_rantau'] ?? null);
                $nama = $nilai['nama_lengkap'];

                // Sektor & unit: milik keluarga, kecuali orang ini memang tinggal di sektor lain.
                if ($keadaan === 'sektor_lain' && trim((string) ($isi['sektor_pelayanan'] ?? '')) !== '') {
                    $keluarga += Keluarga::isiSektor($isi['sektor_pelayanan'], $isi['unit_pelayanan'] ?? null, $ada);
                } elseif ($ada && Keluarga::sektorSendiri($ada, $acuan)) {
                    if (($data['sektor_pelayanan'] ?? null) && $ada->sektor_pelayanan !== $data['sektor_pelayanan']) {
                        $dilewati[] = "$nama tetap di {$ada->sektor_pelayanan} (dicatat berbeda dari keluarganya).";
                    }
                } else {
                    $keluarga += Keluarga::isiSektor($data['sektor_pelayanan'] ?? null, $data['unit_pelayanan'] ?? null, $ada);
                }

                if ($ada) {
                    if (! in_array($ada->status_keanggotaan, Keluarga::STATUS_DI_RUMAH, true)) {
                        $dilewati[] = "$nama tercatat {$ada->status_keanggotaan}; statusnya tidak diubah oleh pindai KK.";
                        $status = [];
                    } elseif ($status['status_keanggotaan'] === 'Aktif') {
                        if ($ada->status_keanggotaan === 'Tidak Aktif') {
                            $dilewati[] = "$nama tetap Tidak Aktif".($ada->keterangan_status ? " ({$ada->keterangan_status})" : '').'. Bila sudah kembali, ubah statusnya lewat Modifikasi.';
                        }
                        $status = [];
                    }
                    // KK lama masih menulis ayah sebagai kepala: peran yang sudah ditetapkan di jemaat tidak dibalik.
                    if ($kepalaLama && $ada->id === $kepalaLama->id && ! $peranKepala($isi) && isset($nilai['status_dalam_keluarga'])) {
                        $peranDiKk = $nilai['status_dalam_keluarga'];
                        unset($nilai['status_dalam_keluarga']);
                    }
                    // Isi lama hanya diganti bila petugas mencentangnya; yang kosong dilengkapi.
                    $ganti = (array) ($isi['ganti'] ?? []);
                    $tetap = array_filter($nilai, fn ($v, $k) => $ada->{$k} !== null && $ada->{$k} !== '' && ! in_array($k, $ganti, true)
                        && ! ($k === 'status_dalam_keluarga' && in_array('Kepala Keluarga', [$v, $ada->{$k}], true)), ARRAY_FILTER_USE_BOTH);
                    $beda = array_filter($tetap, fn ($v, $k) => ! KolomSensus::sama($k, $ada->{$k}, $v), ARRAY_FILTER_USE_BOTH);
                    if ($beda) {
                        $dilewati[] = "{$ada->nama_lengkap}: isi lama dipertahankan untuk ".implode(', ', array_map(fn ($k) => KolomSensus::label($k), array_keys($beda))).' (di KK berbeda).';
                    }
                    if ($ada->alamat_lengkap && empty($data['ganti_alamat'])) {
                        unset($keluarga['alamat_lengkap']);
                    }
                    $ada->update(array_diff_key($nilai, $tetap) + $keluarga + $status);
                    $diperbarui++;
                    $orang = $ada;
                } else {
                    $orang = AnggotaJemaat::create($nilai + $keluarga + [
                        'jemaat_id' => $jemaatId,
                        'kategori_keanggotaan' => AnggotaJemaat::KATEGORI_DIHITUNG,
                        'tanggal_masuk_jemaat' => $keadaan === 'beda_agama' ? null : now()->toDateString(),
                    ] + $status);
                    $baru++;
                }
                if (Sensus::adaKolomVerifikasi()) {
                    AnggotaJemaat::whereKey($orang->id)->update(['terakhir_diverifikasi' => now()->toDateString()]);
                }
                $pertama ??= $orang;
                if ($peranKepala($isi) && $orang->status_keanggotaan === 'Aktif') {
                    $kepalaBaru = $orang;
                }
            }

            if ($alamatBeda) {
                $dilewati[] = 'Alamat lama dipertahankan karena berbeda dari alamat di KK.';
            }

            // Satu KK satu kepala yang aktif; ibu boleh menjadi kepala bila ayah sudah tidak ada.
            $kepala = $kepalaBaru ?? $kepalaLama?->fresh();
            if ($kepala && $kepala->status_keanggotaan === 'Aktif') {
                $diKk = $baris->pluck('nama_lengkap')->map(fn ($n) => KolomSensus::rapikan('nama_lengkap', $n));
                foreach (Keluarga::jadikanKepala($kepala, $kepalaLama && $kepala->id !== $kepalaLama->id ? ($peranDiKk ?? 'Famili Lain') : 'Famili Lain') as $lama) {
                    if ($lama->status_keanggotaan === 'Aktif' && ! $diKk->contains($lama->nama_lengkap)) {
                        $dilewati[] = "{$lama->nama_lengkap} (kepala keluarga sebelumnya) tidak ada di KK ini tetapi masih tercatat Aktif. Bila sudah meninggal atau pindah, perbarui statusnya.";
                    }
                }
                $kepalaId = $kepala->id;
            } elseif ($pertama) {
                $kepalaId = $pertama->id;
                if ($perlu = Keluarga::perluKepala($pertama)) {
                    $dilewati[] = $perlu;
                }
            }
        });

        $pesan = "KK tersimpan: $baru anggota baru, $diperbarui diperbarui.";
        $tujuan = $kepalaId ? redirect()->route('admin.anggota-jemaat.show', $kepalaId) : redirect()->route('admin.sensus.pindai', ['jemaat_id' => $jemaatId]);

        return $tujuan->with('success', $pesan.' Lengkapi data gerejawi (baptis, sidi, sektor) bila perlu.')
            ->with('warning', $dilewati ? implode(' ', $dilewati) : null);
    }
}
