<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AnggotaJemaat;
use App\Models\Jemaat;
use App\Models\SektorUnit;
use App\Support\Akses;
use App\Support\CocokAnggota;
use App\Support\Keluarga;
use App\Support\KolomSensus;
use App\Support\Nik;
use App\Support\Sensus;
use App\Support\Wilayah;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Pindai KTP elektronik (OCR di peramban, foto tidak diunggah):
 * - bila pemilik KTP sudah terdaftar → tampilkan perbedaan, petugas pilih kolom yang diperbarui;
 * - bila belum → tambahkan ke keluarga yang ada, atau buat keluarga baru;
 * - sekaligus perbarui data keluarga (alamat, No. KK, sektor, unit) untuk seluruh anggota serumah.
 * Agama & kewarganegaraan di KTP tidak disimpan (tidak ada kolomnya); hanya ditampilkan sebagai catatan.
 */
class PindaiKtpController extends Controller
{
    /** Kolom yang tercetak di KTP. */
    public const KOLOM_KTP = ['nik', 'nama_lengkap', 'tempat_lahir', 'tanggal_lahir', 'jenis_kelamin', 'golongan_darah', 'status_pernikahan', 'pekerjaan_utama'];

    private function izin(): void
    {
        abort_unless(Akses::bolehUbah('anggota'), 403, 'Pindai KTP mengubah data anggota; hanya kantor jemaat/klasis/sinode.');
    }

    private function jemaat(Request $request): ?Jemaat
    {
        if (Wilayah::level() === 'jemaat') {
            return Jemaat::find(Wilayah::jemaatId());
        }
        $id = $request->integer('jemaat_id');

        return $id && Wilayah::bolehJemaat($id) ? Jemaat::find($id) : null;
    }

    public function index(Request $request)
    {
        $this->izin();

        // Dibuka dari halaman anggota (?anggota=) atau setelah menyimpan (?keluarga=): jemaat mengikuti orangnya.
        $target = $request->filled('anggota') ? AnggotaJemaat::find($request->integer('anggota')) : null;
        $konteks = $request->filled('keluarga') ? AnggotaJemaat::find($request->integer('keluarga')) : $target;
        if ($konteks) {
            Wilayah::pastikanJemaat($konteks->jemaat_id);
        }
        $jemaat = $konteks ? $konteks->jemaat : $this->jemaat($request);
        $jemaatList = Wilayah::level() === 'jemaat' ? collect() : Wilayah::scopeKolom(Jemaat::query(), 'id', 'klasis_id')->orderBy('nama_jemaat')->get(['id', 'nama_jemaat']);

        return view('admin.sensus.pindai-ktp', [
            'jemaat' => $jemaat,
            'jemaatList' => $jemaatList,
            'target' => $target ? $this->ringkas($target) : null,
            'keluarga' => $konteks ? $this->ringkas($konteks) : null,
            'pilihan' => KolomSensus::PILIHAN,
            'label' => collect(self::KOLOM_KTP)->mapWithKeys(fn ($k) => [$k => KolomSensus::label($k)]),
            'sektorPeta' => SektorUnit::peta($jemaat?->id),
        ]);
    }

    /** Cari pemilik KTP di jemaat terpilih (aturannya di CocokAnggota); yang meragukan dikirim sebagai calon. */
    public function cocok(Request $request)
    {
        $this->izin();
        $jemaatId = $request->integer('jemaat_id');
        Wilayah::pastikanJemaat($jemaatId);

        $nik = Nik::bersihkan((string) $request->input('nik'));
        $nama = trim((string) $request->input('nama'));
        $ref = $request->filled('keluarga_id') ? AnggotaJemaat::where('jemaat_id', $jemaatId)->find($request->integer('keluarga_id')) : null;
        $tgl = KolomSensus::rapikan('tanggal_lahir', $request->input('tanggal_lahir'));

        if (strlen($nik) === 16) {
            $pemilik = AnggotaJemaat::where('nik', $nik)->first();
            if ($pemilik && (int) $pemilik->jemaat_id !== $jemaatId) {
                return response()->json(['anggota' => null, 'lain' => $pemilik->nama_lengkap.' di '.($pemilik->jemaat->nama_jemaat ?? 'jemaat lain')]);
            }
        }
        $jk = KolomSensus::rapikan('jenis_kelamin', $request->input('jenis_kelamin')) ?? (Nik::urai($nik)['jenis_kelamin'] ?? null);
        $hasil = (new CocokAnggota($jemaatId))->satu(
            ['nik' => strlen($nik) === 16 ? $nik : null, 'nama_lengkap' => $nama, 'tanggal_lahir' => $tgl, 'jenis_kelamin' => $jk],
            $ref ? Keluarga::anggota($ref)->pluck('id')->all() : [],
        );
        $calon = AnggotaJemaat::whereKey($hasil['calon'])->get()->map(fn ($c) => $this->ringkas($c))->values();

        return response()->json([
            'anggota' => $hasil['id'] ? $this->ringkas(AnggotaJemaat::find($hasil['id'])) : ($calon[0] ?? null),
            'kemungkinan' => $calon->isNotEmpty(), 'calon' => $calon, 'lain' => null,
        ]);
    }

    /** Kotak cari keluarga tujuan (nama anggota, No. KK, atau NIK). */
    public function cariKeluarga(Request $request)
    {
        $this->izin();
        $jemaatId = $request->integer('jemaat_id');
        Wilayah::pastikanJemaat($jemaatId);
        $q = trim((string) $request->input('q'));
        if (mb_strlen($q) < 2) {
            return response()->json([]);
        }

        $hasil = AnggotaJemaat::where('jemaat_id', $jemaatId)->whereIn('status_keanggotaan', Keluarga::STATUS_DI_RUMAH)
            ->where(fn ($w) => $w->where('nama_lengkap', 'like', '%'.$q.'%')->orWhere('nomor_kk', 'like', $q.'%')->orWhere('nik', 'like', $q.'%'))
            ->orderByRaw(Keluarga::URUTAN)->orderBy('nama_lengkap')->limit(15)
            ->get(['id', 'nama_lengkap', 'status_dalam_keluarga', 'alamat_lengkap', 'nomor_kk', 'sektor_pelayanan', 'unit_pelayanan']);

        return response()->json($hasil->map(fn ($a) => [
            'id' => $a->id,
            'teks' => $a->nama_lengkap,
            'sektor' => (string) $a->sektor_pelayanan,
            'unit' => (string) $a->unit_pelayanan,
            'info' => collect([$a->status_dalam_keluarga, $a->nomor_kk ? 'KK '.$a->nomor_kk : null, \Illuminate\Support\Str::limit((string) $a->alamat_lengkap, 40)])->filter()->implode(' · '),
        ]));
    }

    public function simpan(Request $request)
    {
        $this->izin();
        $request->validate([
            'jemaat_id' => 'required|integer|exists:jemaat,id',
            'anggota_id' => 'nullable|integer|exists:anggota_jemaat,id',
            'tujuan' => 'nullable|in:keluarga,baru',
            'keluarga_id' => 'nullable|integer|exists:anggota_jemaat,id',
            'status_dalam_keluarga' => 'nullable|in:Kepala Keluarga,Istri,Anak,Famili Lain',
            'keadaan' => 'nullable|in:'.implode(',', array_keys(Keluarga::KEADAAN)),
            'tempat_rantau' => 'nullable|string|max:100',
            'sektor_lain' => 'nullable|string|max:50',
            'unit_lain' => 'nullable|string|max:50',
            'alamat_lengkap' => 'nullable|string|max:500',
            'nomor_kk' => 'nullable|string|max:30',
            'sektor_pelayanan' => 'nullable|string|max:50',
            'unit_pelayanan' => 'nullable|string|max:50',
        ]);
        Wilayah::pastikanJemaat($request->integer('jemaat_id'));

        return CocokAnggota::bergiliran($request->integer('jemaat_id'), fn () => $this->simpanKtp($request));
    }

    private function simpanKtp(Request $request)
    {
        $jemaatId = $request->integer('jemaat_id');
        // Nilai dari KTP (sudah diperiksa petugas), dirapikan ke pilihan resmi aplikasi.
        $nilai = [];
        foreach (self::KOLOM_KTP as $k) {
            $v = KolomSensus::rapikan($k, $request->input("nilai.$k"));
            if ($v !== null && (! KolomSensus::pilihan($k) || in_array($v, KolomSensus::pilihan($k), true))) {
                $nilai[$k] = $v;
            }
        }
        if (isset($nilai['nik']) && strlen($nilai['nik']) !== 16) {
            return back()->withInput()->with('error', 'NIK harus 16 angka. Periksa kembali angka NIK pada kartu.');
        }

        $anggota = $request->filled('anggota_id') ? AnggotaJemaat::find($request->integer('anggota_id')) : null;
        if ($anggota) {
            Wilayah::pastikanJemaat($anggota->jemaat_id);
            abort_unless((int) $anggota->jemaat_id === $jemaatId, 422, 'Anggota bukan warga jemaat ini.');
            $dipilih = (array) $request->input('kolom', []);
            $nilai = array_intersect_key($nilai, array_flip($dipilih));
        } elseif (empty($nilai['nama_lengkap'])) {
            return back()->withInput()->with('error', 'Nama pada KTP wajib diisi.');
        }

        // Tanggal lahir & jenis kelamin dari NIK bila belum ada (isian manual / tidak terbaca).
        if (! empty($nilai['nik']) && ($urai = Nik::urai($nilai['nik']))) {
            if (! $anggota?->tanggal_lahir) {
                $nilai['tanggal_lahir'] ??= $urai['tanggal_lahir'];
            }
            if (! $anggota?->jenis_kelamin) {
                $nilai['jenis_kelamin'] ??= $urai['jenis_kelamin'];
            }
        }

        if (! empty($nilai['nik'])) {
            $pemilik = AnggotaJemaat::where('nik', $nilai['nik'])->when($anggota, fn ($q) => $q->whereKeyNot($anggota->id))->first();
            if ($pemilik) {
                $di = (int) $pemilik->jemaat_id === $jemaatId ? '' : ' di '.($pemilik->jemaat->nama_jemaat ?? 'jemaat lain').' (gunakan atestasi untuk perpindahan)';

                return back()->withInput()->with('error', "NIK {$nilai['nik']} sudah tercatat atas nama {$pemilik->nama_lengkap}{$di}.");
            }
        }

        // Orang baru menurut perangkat (mis. disimpan tanpa sinyal): periksa sekali lagi supaya tidak tercatat dua kali.
        $sudahAda = false;
        if (! $anggota) {
            $ref = $request->input('tujuan') === 'keluarga' && $request->filled('keluarga_id') ? AnggotaJemaat::where('jemaat_id', $jemaatId)->find($request->integer('keluarga_id')) : null;
            $hasil = (new CocokAnggota($jemaatId))->satu($nilai, $ref ? Keluarga::anggota($ref)->pluck('id')->all() : []);
            if ($hasil['id']) {
                // Sudah terdaftar: hanya kolom yang masih kosong yang dilengkapi.
                $anggota = AnggotaJemaat::find($hasil['id']);
                $nilai = array_filter($nilai, fn ($v, $k) => ! $anggota->{$k}, ARRAY_FILTER_USE_BOTH);
                $sudahAda = true;
            } elseif ($hasil['calon'] && ! $request->boolean('bukan_sama')) {
                $nama = AnggotaJemaat::whereKey($hasil['calon'])->pluck('nama_lengkap')->unique()->implode(', ');

                return back()->withInput()->with('error', "Belum disimpan. Sudah ada warga yang mungkin orang yang sama: $nama. Pindai lagi, lalu pilih “Ya, orang ini” atau “Bukan”.");
            }
        }

        $catatan = [];
        if ($sudahAda) {
            $catatan[] = "{$anggota->nama_lengkap} sudah terdaftar, jadi datanya dilengkapi dan tidak dibuat baru.";
        }
        $keadaan = $sudahAda ? null : $request->input('keadaan');
        $status = Keluarga::statusDari($keadaan, $request->input('tempat_rantau'));
        $orang = DB::transaction(function () use ($request, $anggota, $nilai, $jemaatId, $keadaan, $status, &$catatan) {
            if ($anggota) {
                // Keadaan hanya diubah bila dipilih, dan hanya untuk yang masih tercatat serumah.
                if ($keadaan && in_array($anggota->status_keanggotaan, Keluarga::STATUS_DI_RUMAH, true)) {
                    $nilai += $status;
                }
                if ($nilai) {
                    $anggota->update($nilai);
                }
                $orang = $anggota;
            } else {
                $dasar = $status + ['jemaat_id' => $jemaatId, 'kategori_keanggotaan' => AnggotaJemaat::KATEGORI_DIHITUNG, 'tanggal_masuk_jemaat' => $keadaan === 'beda_agama' ? null : now()->toDateString()];
                $ref = $request->input('tujuan') === 'keluarga' && $request->filled('keluarga_id') ? AnggotaJemaat::find($request->integer('keluarga_id')) : null;
                if ($ref && (int) $ref->jemaat_id === $jemaatId) {
                    // Ikut keluarga yang ada: No. KK / kode keluarga, alamat, sektor, unit.
                    $serumah = Keluarga::anggota($ref);
                    $kepala = Keluarga::kepala($serumah);
                    if (! $kepala->nomor_kk && ! $kepala->kode_keluarga_internal) {
                        $kode = Keluarga::kodeBaru();
                        AnggotaJemaat::whereKey($serumah->pluck('id'))->update(['kode_keluarga_internal' => $kode]);
                        $kepala->kode_keluarga_internal = $kode;
                    }
                    $peran = $request->input('status_dalam_keluarga') ?: 'Anak';
                    $jadiKepala = $peran === 'Kepala Keluarga';
                    if ($jadiKepala && ($kepalaAktif = Keluarga::kepalaAktif($serumah))) {
                        // Ayah masih aktif: kepala keluarga tidak diganti dari sini.
                        $catatan[] = "{$kepalaAktif->nama_lengkap} masih tercatat sebagai kepala keluarga yang aktif, jadi kepala keluarga tidak diganti. Perbarui dulu statusnya bila sudah meninggal atau pindah.";
                        $jadiKepala = false;
                    } elseif ($jadiKepala && $status['status_keanggotaan'] !== 'Aktif') {
                        $catatan[] = 'Yang merantau atau beda agama tidak dapat menjadi kepala keluarga di data jemaat.';
                        $jadiKepala = false;
                    }
                    if ($peran === 'Kepala Keluarga' && ! $jadiKepala) {
                        $peran = ($nilai['jenis_kelamin'] ?? null) === 'Perempuan' ? 'Istri' : 'Famili Lain';
                    }
                    $orang = AnggotaJemaat::create($nilai + $dasar + [
                        'status_dalam_keluarga' => $peran,
                        'nomor_kk' => $kepala->nomor_kk, 'kode_keluarga_internal' => $kepala->kode_keluarga_internal,
                        'alamat_lengkap' => $kepala->alamat_lengkap, 'sektor_pelayanan' => $kepala->sektor_pelayanan, 'unit_pelayanan' => $kepala->unit_pelayanan,
                    ]);
                    if ($jadiKepala) {
                        Keluarga::jadikanKepala($orang);
                    }
                } else {
                    // Keluarga baru: pemilik KTP sebagai kepala keluarga.
                    $orang = AnggotaJemaat::create($nilai + $dasar + ['status_dalam_keluarga' => 'Kepala Keluarga', 'kode_keluarga_internal' => Keluarga::kodeBaru()]);
                }
            }

            // Data keluarga: alamat (seluruh keluarga atau orang ini saja), No. KK, sektor, unit.
            $serumah = Keluarga::anggota($orang);
            $ids = $serumah->pluck('id');
            $keluarga = [];
            $nomorKk = KolomSensus::rapikan('nomor_kk', $request->input('nomor_kk'));
            if ($nomorKk && strlen($nomorKk) === 16 && $nomorKk !== $orang->nomor_kk) {
                $lain = AnggotaJemaat::where('jemaat_id', $jemaatId)->where('nomor_kk', $nomorKk)->whereKeyNot($ids)->first();
                if ($lain) {
                    $catatan[] = "No. KK $nomorKk sudah dipakai keluarga {$lain->nama_lengkap}; No. KK tidak diubah (gabungkan keluarga lewat menu anggota bila memang satu KK).";
                } else {
                    $keluarga['nomor_kk'] = $nomorKk;
                }
            } elseif ($nomorKk && strlen($nomorKk) !== 16) {
                $catatan[] = 'No. KK harus 16 angka; tidak disimpan.';
            }
            $alamat = trim((string) $request->input('alamat_lengkap'));
            if ($alamat !== '' && $request->input('terapkan_alamat') === 'keluarga') {
                $keluarga['alamat_lengkap'] = $alamat;
            } elseif ($alamat !== '' && $request->input('terapkan_alamat') === 'sendiri' && $alamat !== $orang->alamat_lengkap) {
                $orang->update(['alamat_lengkap' => $alamat]);
            }
            // Sektor & unit berlaku serumah, kecuali untuk anggota yang dicatat tinggal di sektor lain.
            $kepala = clone Keluarga::kepala($serumah);
            $sektorLain = $keadaan === 'sektor_lain' && trim((string) $request->input('sektor_lain')) !== '';
            $sendiri = ! $sektorLain && Keluarga::sektorSendiri($orang, $kepala);
            foreach ($serumah as $s) {
                $iniOrangnya = $s->id === $orang->id;
                $isi = $keluarga;
                if ($iniOrangnya && $sektorLain) {
                    $isi += Keluarga::isiSektor($request->input('sektor_lain'), $request->input('unit_lain'), $s);
                } elseif ($iniOrangnya || (! $sendiri && ! Keluarga::sektorSendiri($s, $kepala))) {
                    $isi += Keluarga::isiSektor($request->input('sektor_pelayanan'), $request->input('unit_pelayanan'), $s);
                }
                if ($isi) {
                    $s->update($isi);
                }
            }
            if ($perlu = Keluarga::perluKepala($orang->fresh())) {
                $catatan[] = $perlu;
            }

            if (Sensus::adaKolomVerifikasi()) {
                AnggotaJemaat::whereKey($orang->id)->update(['terakhir_diverifikasi' => now()->toDateString()]);
            }

            return $orang->fresh();
        });

        $pesan = $anggota
            ? "KTP {$orang->nama_lengkap} tersimpan: ".(count($nilai) ? count($nilai).' kolom diperbarui.' : 'data pribadi sudah sesuai.')
            : "{$orang->nama_lengkap} ditambahkan sebagai {$orang->status_dalam_keluarga}.";

        return redirect()->route('admin.sensus.ktp', ['keluarga' => $orang->id])
            ->with('success', $pesan.' Lanjutkan dengan KTP anggota keluarga berikutnya, atau buka data anggota.')
            ->with('warning', $catatan ? implode(' ', $catatan) : null);
    }

    /** Data seorang anggota + keluarganya untuk ditampilkan di halaman pindai. */
    private function ringkas(AnggotaJemaat $a): array
    {
        $serumah = Keluarga::anggota($a);
        $kepala = Keluarga::kepala($serumah);
        $nilai = [];
        foreach (self::KOLOM_KTP as $k) {
            $v = $a->{$k};
            $nilai[$k] = $v instanceof \DateTimeInterface ? $v->format('Y-m-d') : (string) ($v ?? '');
        }

        return [
            'id' => $a->id,
            'nama' => $a->nama_lengkap,
            'hubungan' => $a->status_dalam_keluarga,
            'status' => $a->status_keanggotaan,
            'keadaan' => match (true) {
                $a->status_keanggotaan === 'Aktif' => Keluarga::sektorSendiri($a, $kepala) ? 'sektor_lain' : 'tinggal',
                $a->alasan_tidak_aktif === 'Merantau' => 'merantau',
                $a->alasan_tidak_aktif === 'Beda agama' => 'beda_agama',
                default => '',
            },
            'tempat_rantau' => (string) $a->tempat_rantau,
            'adaKepala' => (bool) Keluarga::kepalaAktif($serumah),
            'url' => route('admin.anggota-jemaat.show', $a->id),
            'nilai' => $nilai,
            'alamat' => (string) $a->alamat_lengkap,
            'nomor_kk' => (string) $a->nomor_kk,
            'sektor' => (string) ($kepala?->sektor_pelayanan ?: $a->sektor_pelayanan),
            'unit' => (string) ($kepala?->sektor_pelayanan ? $kepala->unit_pelayanan : $a->unit_pelayanan),
            'sektor_lain' => (string) $a->sektor_pelayanan,
            'unit_lain' => (string) $a->unit_pelayanan,
            'kepala' => $kepala?->nama_lengkap,
            'keluarga' => $serumah->map(fn ($s) => [
                'id' => $s->id, 'nama' => $s->nama_lengkap, 'hubungan' => $s->status_dalam_keluarga,
                'nik_ok' => strlen((string) $s->nik) === 16, 'url' => route('admin.anggota-jemaat.show', $s->id),
            ])->values()->all(),
        ];
    }
}
