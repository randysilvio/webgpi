<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AnggotaJemaat;
use App\Models\Pegawai;
use App\Models\SakramenNikah;
use App\Models\Setting;
use App\Support\Wilayah;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Peneguhan & Pemberkatan Nikah.
 * Aturan yang ditegakkan di server:
 *  - calon suami laki-laki & calon istri perempuan, keduanya anggota aktif;
 *  - keduanya tidak sedang berstatus menikah (monogami);
 *  - usia minimal 19 tahun pada tanggal nikah (UU No. 16/2019);
 *  - keduanya berada dalam wilayah pelayanan pencatat.
 *
 * "Data lama" dipakai untuk pasangan yang sudah menikah sebelum sistem berjalan:
 * nomor akta, tempat, dan pendeta boleh kosong, status "Menikah" diterima, dan
 * susunan keluarga tidak diubah (sudah tercatat dari data KK).
 */
class SakramenNikahController extends Controller
{
    /** Status yang boleh menikah (belum menikah / sudah tidak terikat perkawinan). */
    private const BOLEH_MENIKAH = ['Belum Menikah', 'Cerai Mati', 'Cerai Hidup'];

    private const USIA_MINIMAL = 19;

    /** Kolom anggota yang diubah saat pemberkatan nikah baru (dicatat untuk pemulihan). */
    private const KOLOM_KELUARGA = ['status_pernikahan', 'status_dalam_keluarga', 'kode_keluarga_internal', 'nama_kepala_keluarga', 'nomor_kk',
        'jemaat_id', 'sektor_pelayanan', 'unit_pelayanan', 'tanggal_masuk_jemaat'];

    public function index(Request $request)
    {
        $query = SakramenNikah::with(['suami.jemaat', 'istri.jemaat']);
        // Tampil di wilayah suami MAUPUN istri (sama dengan aturan buka/ubah di ambil()).
        if (! Wilayah::isSinode()) {
            $query->where(fn ($q) => $q
                ->where(fn ($s) => Wilayah::scopeRelasi($s, 'suami'))
                ->orWhere(fn ($i) => Wilayah::scopeRelasi($i, 'istri')));
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->whereHas('suami', fn ($sub) => $sub->where('nama_lengkap', 'like', "%{$search}%"))
                  ->orWhereHas('istri', fn ($sub) => $sub->where('nama_lengkap', 'like', "%{$search}%"))
                  ->orWhere('no_akta_nikah', 'like', "%{$search}%");
            });
        }

        if ($request->input('sumber') === 'historis') {
            $query->where('sumber', 'historis');
        } elseif ($request->input('sumber') === 'lengkapi') {
            $query->where('sumber', 'historis')->whereNull('no_akta_nikah');
        }

        $nikahs = $query->latest('tanggal_nikah')->paginate(15)->withQueryString();

        return view('admin.sakramen.nikah.index', compact('nikahs'));
    }

    public function create(Request $request)
    {
        $anggotaTerpilih = $request->integer('anggota') ?: null;
        $lama = $request->boolean('lama');

        $anggotaBase = AnggotaJemaat::where('status_keanggotaan', 'Aktif');
        if ($lama) {
            // Sudah berstatus menikah tetapi belum memiliki catatan nikah.
            $anggotaBase->where('status_pernikahan', 'Menikah')
                ->whereNotIn('id', SakramenNikah::select('suami_id'))
                ->whereNotIn('id', SakramenNikah::select('istri_id'));
        } else {
            $anggotaBase->where(fn ($q) => $q->whereIn('status_pernikahan', self::BOLEH_MENIKAH)->orWhereNull('status_pernikahan')->orWhere('status_pernikahan', ''));
        }
        Wilayah::scopeKolom($anggotaBase, 'jemaat_id', null);

        $pria = (clone $anggotaBase)->where('jenis_kelamin', 'Laki-laki')->with('jemaat:id,nama_jemaat')->orderBy('nama_lengkap')->get();
        $wanita = (clone $anggotaBase)->where('jenis_kelamin', 'Perempuan')->with('jemaat:id,nama_jemaat')->orderBy('nama_lengkap')->get();

        $pendetas = Pegawai::where('jenis_pegawai', 'Pendeta')
            ->where('status_aktif', 'Aktif')
            ->orderBy('nama_lengkap')
            ->get();

        return view('admin.sakramen.nikah.create', compact('pria', 'wanita', 'pendetas', 'anggotaTerpilih', 'lama'));
    }

    public function store(Request $request)
    {
        $lama = $request->boolean('data_lama');
        $data = $request->validate($this->aturan($lama) + [
            'suami_id'        => 'required|exists:anggota_jemaat,id|different:istri_id',
            'istri_id'        => 'required|exists:anggota_jemaat,id',
            'no_kk_baru'      => 'nullable|string|max:50',
        ], [
            'suami_id.different' => 'Calon suami dan calon istri tidak boleh orang yang sama.',
        ]);

        $suami = AnggotaJemaat::findOrFail($data['suami_id']);
        $istri = AnggotaJemaat::findOrFail($data['istri_id']);

        Wilayah::pastikanJemaat($suami->jemaat_id);
        Wilayah::pastikanJemaat($istri->jemaat_id);

        $errors = array_merge(
            $this->cekCalon($suami, 'Laki-laki', 'suami_id', 'Calon suami', $data['tanggal_nikah'], $lama),
            $this->cekCalon($istri, 'Perempuan', 'istri_id', 'Calon istri', $data['tanggal_nikah'], $lama)
        );
        if ($errors) {
            return back()->withInput()->withErrors($errors);
        }

        if ($lama) {
            DB::transaction(function () use ($data, $suami, $istri) {
                foreach ([$suami, $istri] as $pihak) {
                    if ($pihak->status_pernikahan !== 'Menikah') {
                        $pihak->update(['status_pernikahan' => 'Menikah']);
                    }
                }
                SakramenNikah::create([
                    'suami_id'        => $suami->id,
                    'istri_id'        => $istri->id,
                    'no_akta_nikah'   => $data['no_akta_nikah'] ?? null,
                    'tanggal_nikah'   => $data['tanggal_nikah'],
                    'tempat_nikah'    => $data['tempat_nikah'] ?? null,
                    'pendeta_pelayan' => $data['pendeta_pelayan'] ?? null,
                    'sumber'          => 'historis',
                ]);
            });

            return redirect()->route('admin.sakramen.nikah.index')->with('success', 'Data lama pernikahan '.$suami->nama_lengkap.' & '.$istri->nama_lengkap.' berhasil dicatat.');
        }

        DB::transaction(function () use ($data, $suami, $istri) {
            // Jejak keadaan sebelum menikah, untuk dipulihkan bila akta dibatalkan karena salah input.
            $keadaanSebelum = [
                'suami' => $suami->only(self::KOLOM_KELUARGA),
                'istri' => $istri->only(self::KOLOM_KELUARGA),
            ];

            // Suami yang sudah kepala keluarga (mis. duda) tetap memakai keluarga & KK-nya.
            // Suami yang masih tercatat di KK orang tua membentuk keluarga baru: KK orang tua tidak dipakai.
            $sudahKepala = $suami->status_dalam_keluarga === 'Kepala Keluarga';
            $nomorKk = ($data['no_kk_baru'] ?? null) ?: ($sudahKepala ? $suami->nomor_kk : null);
            $kodeKeluargaBaru = ($data['no_kk_baru'] ?? null)
                ?: ($sudahKepala && $suami->kode_keluarga_internal ? $suami->kode_keluarga_internal : 'KK-'.now()->format('Ymd').'-'.strtoupper(Str::random(4)));

            // Suami menjadi kepala keluarga baru; istri bergabung dalam keluarga suami.
            $suami->update([
                'status_dalam_keluarga'  => 'Kepala Keluarga',
                'status_pernikahan'      => 'Menikah',
                'kode_keluarga_internal' => $kodeKeluargaBaru,
                'nama_kepala_keluarga'   => $suami->nama_lengkap,
                'nomor_kk'               => $nomorKk,
            ]);

            // Istri bergabung dalam keluarga suami, termasuk jemaat & sektor/unitnya.
            $ikutSuami = [
                'status_dalam_keluarga'  => 'Istri',
                'status_pernikahan'      => 'Menikah',
                'kode_keluarga_internal' => $kodeKeluargaBaru,
                'nama_kepala_keluarga'   => $suami->nama_lengkap,
                'nomor_kk'               => $nomorKk,
                'sektor_pelayanan'       => $suami->sektor_pelayanan,
                'unit_pelayanan'         => $suami->unit_pelayanan,
            ];
            if ((int) $istri->jemaat_id !== (int) $suami->jemaat_id) {
                $ikutSuami['jemaat_id'] = $suami->jemaat_id;
                $ikutSuami['tanggal_masuk_jemaat'] = $data['tanggal_nikah'];
            }
            $istri->update($ikutSuami);

            SakramenNikah::create([
                'suami_id'        => $suami->id,
                'istri_id'        => $istri->id,
                'no_akta_nikah'   => $data['no_akta_nikah'],
                'tanggal_nikah'   => $data['tanggal_nikah'],
                'tempat_nikah'    => $data['tempat_nikah'],
                'pendeta_pelayan' => $data['pendeta_pelayan'],
                'sumber'          => 'baru',
                'keadaan_sebelum' => $keadaanSebelum,
            ]);
        });

        $catatan = $istri->wasChanged('jemaat_id') ? ' '.$istri->nama_lengkap.' kini tercatat di jemaat suami.' : '';
        $catatan .= $suami->nomor_kk ? '' : ' Nomor KK keluarga baru dapat diisi setelah KK dari Dukcapil terbit.';
        $catatan .= rtrim(' '.implode(' ', \App\Support\JabatanOtomatis::ambilCatatan()));

        return redirect()->route('admin.sakramen.nikah.index')->with('success', 'Pernikahan '.$suami->nama_lengkap.' & '.$istri->nama_lengkap.' berhasil dicatat. Status keluarga keduanya sudah diperbarui.'.$catatan);
    }

    public function edit($id)
    {
        $nikah = $this->ambil($id);
        $pendetas = Pegawai::where('jenis_pegawai', 'Pendeta')->orderBy('nama_lengkap')->get();

        return view('admin.sakramen.nikah.edit', compact('nikah', 'pendetas'));
    }

    public function update(Request $request, $id)
    {
        $nikah = $this->ambil($id);

        $data = $request->validate($this->aturan($nikah->data_lama, $nikah->id));

        // Tanggal yang dikoreksi tetap harus memenuhi usia minimal kedua mempelai.
        foreach (['suami' => 'Suami', 'istri' => 'Istri'] as $pihak => $label) {
            $orang = $nikah->{$pihak};
            if ($orang?->tanggal_lahir && Carbon::parse($orang->tanggal_lahir)->diffInYears(Carbon::parse($data['tanggal_nikah'])) < self::USIA_MINIMAL) {
                return back()->withInput()->withErrors(['tanggal_nikah' => "{$label} ({$orang->nama_lengkap}) belum berusia ".self::USIA_MINIMAL.' tahun pada tanggal tersebut.']);
            }
        }

        $nikah->update($data);

        return redirect()->route('admin.sakramen.nikah.index')->with('success', 'Data pernikahan diperbarui.');
    }

    /**
     * Menghapus akta dipakai untuk koreksi data yang salah input. Status pernikahan
     * kedua pihak dikembalikan ke "Belum Menikah" agar dapat dicatat ulang dengan benar.
     * Untuk data lama, status tidak diubah karena pernikahannya sendiri tetap ada.
     */
    public function destroy($id)
    {
        $nikah = $this->ambil($id);

        if ($nikah->data_lama) {
            $nikah->delete();

            return redirect()->route('admin.sakramen.nikah.index')->with('success', 'Catatan data lama pernikahan dihapus. Status pernikahan kedua pihak tidak diubah.');
        }

        $sebelum = $nikah->keadaan_sebelum;

        DB::transaction(function () use ($nikah, $sebelum) {
            foreach (['suami', 'istri'] as $peran) {
                $pihak = $nikah->{$peran};
                if (! $pihak) {
                    continue;
                }
                if (! empty($sebelum[$peran])) {
                    // Kembalikan status & susunan keluarga persis seperti sebelum pemberkatan.
                    $pihak->update(array_intersect_key($sebelum[$peran], array_flip(self::KOLOM_KELUARGA)));
                } elseif (in_array($pihak->status_pernikahan, ['Menikah', 'Kawin'], true)) {
                    $pihak->update(['status_pernikahan' => 'Belum Menikah']);
                }
            }
            $nikah->delete();
        });

        $pesan = $sebelum
            ? 'Akta pernikahan dihapus. Status pernikahan dan susunan keluarga kedua pihak dikembalikan seperti sebelum pemberkatan.'
            : 'Akta pernikahan dihapus. Status pernikahan kedua pihak dikembalikan ke "Belum Menikah"; periksa kembali susunan keluarganya.';

        return redirect()->route('admin.sakramen.nikah.index')->with('success', $pesan);
    }

    public function cetakSurat($id)
    {
        $data = $this->ambil($id, ['suami.jemaat.klasis', 'istri.jemaat']);
        $setting = Setting::first();

        return view('admin.sakramen.cetak.nikah', compact('data', 'setting'));
    }

    /** Data lama boleh tanpa nomor akta, tempat, dan pendeta; pemberkatan baru wajib lengkap. */
    private function aturan(bool $lama, ?int $abaikan = null): array
    {
        $wajib = $lama ? 'nullable' : 'required';

        return [
            'no_akta_nikah'   => [$wajib, 'string', 'max:100', Rule::unique('sakramen_nikah', 'no_akta_nikah')->ignore($abaikan)],
            'tanggal_nikah'   => 'required|date|before_or_equal:today',
            'tempat_nikah'    => $wajib.'|string|max:150',
            'pendeta_pelayan' => $wajib.'|string|max:150',
        ];
    }

    /** @return array<string,string> pesan kesalahan per field */
    private function cekCalon(AnggotaJemaat $orang, string $kelamin, string $field, string $label, string $tanggalNikah, bool $lama = false): array
    {
        if ($orang->jenis_kelamin !== $kelamin) {
            return [$field => "{$label} harus berjenis kelamin {$kelamin}."];
        }
        if ($orang->status_keanggotaan !== 'Aktif') {
            return [$field => "{$label} bukan anggota aktif."];
        }
        if ($lama) {
            if (SakramenNikah::where('suami_id', $orang->id)->orWhere('istri_id', $orang->id)->exists()) {
                return [$field => "{$orang->nama_lengkap} sudah memiliki catatan pernikahan."];
            }
        } elseif ($orang->status_pernikahan && ! in_array($orang->status_pernikahan, self::BOLEH_MENIKAH, true)) {
            return [$field => "{$label} ({$orang->nama_lengkap}) masih berstatus \"{$orang->status_pernikahan}\"."];
        }
        if ($orang->tanggal_lahir && Carbon::parse($orang->tanggal_lahir)->diffInYears(Carbon::parse($tanggalNikah)) < self::USIA_MINIMAL) {
            return [$field => "{$label} belum mencapai usia minimal ".self::USIA_MINIMAL.' tahun pada tanggal nikah (UU No. 16/2019).'];
        }

        return [];
    }

    private function ambil($id, array $with = ['suami', 'istri']): SakramenNikah
    {
        $nikah = SakramenNikah::with($with)->findOrFail($id);
        $boleh = ($nikah->suami && Wilayah::bolehJemaat($nikah->suami->jemaat_id))
            || ($nikah->istri && Wilayah::bolehJemaat($nikah->istri->jemaat_id));
        Wilayah::pastikan($boleh);

        return $nikah;
    }
}
