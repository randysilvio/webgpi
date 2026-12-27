<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AnggotaJemaat;
use App\Models\Jemaat;
use App\Models\Klasis;
use App\Models\TautanKeluarga;
use App\Models\UsulanPerubahan;
use App\Support\Akses;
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
            .$tautan->url()."\n\nJika semua data sudah benar, cukup tekan tombol \"Data kami sudah benar\". Tuhan memberkati.";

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

    public function antrean(Request $request)
    {
        abort_unless(TautanKeluarga::tersedia(), 503, 'Jalankan php artisan migrate terlebih dahulu.');
        $q = UsulanPerubahan::menunggu()->with(['anggota', 'kepala', 'jemaat']);
        Wilayah::scopeKolom($q, 'jemaat_id', null);
        $usulan = $q->orderBy('kepala_id')->orderBy('id')->limit(200)->get();

        $perKeluarga = $usulan->groupBy(fn ($u) => $u->kepala_id ?: 'u'.$u->id);

        return view('admin.sensus.antrean', ['perKeluarga' => $perKeluarga, 'bolehUbah' => Akses::bolehUbah('sensus')]);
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

        $catatan = Sensus::terapkan($usulan, $request->has('kolom') ? (array) $request->input('kolom') : null, Auth::id());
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
            $n++;
        }

        return back()->with('success', "$n usulan disetujui.")->with('warning', $catatan ? implode(' ', $catatan) : null);
    }

    public function tolak(UsulanPerubahan $usulan)
    {
        Wilayah::pastikanJemaat($usulan->jemaat_id);
        $usulan->forceFill(['status' => 'ditolak', 'diproses_oleh' => Auth::id(), 'diproses_pada' => now()])->save();

        return back()->with('success', 'Usulan ditolak; data resmi tidak berubah.');
    }

    /** Halaman pindai KK: OCR berjalan di peramban (foto tidak dikirim ke server mana pun). */
    public function pindai(Request $request)
    {
        abort_unless(Akses::bolehUbah('anggota'), 403, 'Pindai KK menambah data anggota; hanya kantor jemaat/klasis.');
        $jemaat = $this->jemaatTerpilih($request);
        $jemaatList = Wilayah::level() === 'jemaat' ? collect() : Wilayah::scopeKolom(Jemaat::query(), 'id', 'klasis_id')->orderBy('nama_jemaat')->get(['id', 'nama_jemaat']);

        return view('admin.sensus.pindai', [
            'jemaat' => $jemaat, 'jemaatList' => $jemaatList,
            'pilihan' => KolomSensus::PILIHAN,
            'sektorList' => $jemaat ? AnggotaJemaat::where('jemaat_id', $jemaat->id)->whereNotNull('sektor_pelayanan')->where('sektor_pelayanan', '<>', '')->distinct()->orderBy('sektor_pelayanan')->pluck('sektor_pelayanan') : collect(),
        ]);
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
        ], ['anggota.required' => 'Belum ada anggota keluarga yang terbaca.']);
        Wilayah::pastikanJemaat((int) $data['jemaat_id']);

        $jemaatId = (int) $data['jemaat_id'];
        $nomorKk = KolomSensus::rapikan('nomor_kk', $data['nomor_kk'] ?? null);
        $baris = collect((array) $request->input('anggota'))->filter(fn ($a) => is_array($a) && trim((string) ($a['nama_lengkap'] ?? '')) !== '');
        if ($baris->isEmpty()) {
            return back()->withInput()->with('error', 'Isi minimal satu nama anggota keluarga.');
        }

        $dilewati = [];
        $baru = 0;
        $diperbarui = 0;
        $kepalaId = null;

        DB::transaction(function () use ($baris, $jemaatId, $nomorKk, $data, &$dilewati, &$baru, &$diperbarui, &$kepalaId) {
            $kode = ($nomorKk ? AnggotaJemaat::where('jemaat_id', $jemaatId)->where('nomor_kk', $nomorKk)->whereNotNull('kode_keluarga_internal')->value('kode_keluarga_internal') : null)
                ?? Keluarga::kodeBaru();

            foreach ($baris as $isi) {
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
                // Tanggal lahir & jenis kelamin dari NIK bila tidak terbaca.
                if (isset($nilai['nik']) && ($urai = Nik::urai($nilai['nik']))) {
                    $nilai['tanggal_lahir'] ??= $urai['tanggal_lahir'];
                    $nilai['jenis_kelamin'] ??= $urai['jenis_kelamin'];
                }

                $ada = null;
                if (isset($nilai['nik'])) {
                    $pemilik = AnggotaJemaat::where('nik', $nilai['nik'])->first();
                    if ($pemilik && (int) $pemilik->jemaat_id !== $jemaatId) {
                        $dilewati[] = $nilai['nama_lengkap'].': NIK sudah terdaftar di jemaat lain ('.($pemilik->jemaat->nama_jemaat ?? '-').'). Gunakan atestasi.';
                        continue;
                    }
                    $ada = $pemilik;
                }
                $ada ??= AnggotaJemaat::where('jemaat_id', $jemaatId)->where('nama_lengkap', $nilai['nama_lengkap'])
                    ->when(isset($nilai['tanggal_lahir']), fn ($q) => $q->whereDate('tanggal_lahir', $nilai['tanggal_lahir']))->first();

                $keluarga = array_filter([
                    'nomor_kk' => $nomorKk,
                    'kode_keluarga_internal' => $kode,
                    'alamat_lengkap' => trim((string) ($data['alamat_lengkap'] ?? '')) ?: null,
                    'sektor_pelayanan' => $data['sektor_pelayanan'] ?? null,
                    'unit_pelayanan' => $data['unit_pelayanan'] ?? null,
                ], fn ($v) => $v !== null && $v !== '');

                if ($ada) {
                    $ada->update($nilai + $keluarga);
                    $diperbarui++;
                    $orang = $ada;
                } else {
                    $orang = AnggotaJemaat::create($nilai + $keluarga + [
                        'jemaat_id' => $jemaatId, 'status_keanggotaan' => 'Aktif',
                        'kategori_keanggotaan' => AnggotaJemaat::KATEGORI_DIHITUNG, 'tanggal_masuk_jemaat' => now()->toDateString(),
                    ]);
                    $baru++;
                }
                if (Sensus::adaKolomVerifikasi()) {
                    AnggotaJemaat::whereKey($orang->id)->update(['terakhir_diverifikasi' => now()->toDateString()]);
                }
                if (($nilai['status_dalam_keluarga'] ?? null) === 'Kepala Keluarga' || ! $kepalaId) {
                    $kepalaId = ($nilai['status_dalam_keluarga'] ?? null) === 'Kepala Keluarga' ? $orang->id : ($kepalaId ?? $orang->id);
                }
            }
        });

        $pesan = "KK tersimpan: $baru anggota baru, $diperbarui diperbarui.";
        $tujuan = $kepalaId ? redirect()->route('admin.anggota-jemaat.show', $kepalaId) : redirect()->route('admin.sensus.pindai', ['jemaat_id' => $jemaatId]);

        return $tujuan->with('success', $pesan.' Lengkapi data gerejawi (baptis, sidi, sektor) bila perlu.')
            ->with('warning', $dilewati ? implode(' ', $dilewati) : null);
    }
}
