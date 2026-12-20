<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AnggotaJemaat;
use App\Models\Jemaat;
use App\Models\SektorUnit;
use App\Support\Akses;
use App\Support\Wilayah;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Sektor & Unit Pelayanan (PP No. 1 Pasal 22–23).
 * Satu halaman: daftar sektor/unit dengan jumlah KK, peringatan batas KK, dan penempatan KK yang belum bersektor.
 */
class SektorUnitController extends Controller
{
    public function index(Request $request)
    {
        $level = Wilayah::level();
        if ($level === 'none') {
            return redirect()->route('admin.dashboard')->with('error', 'Akun Anda belum ditugaskan pada Jemaat/Klasis manapun.');
        }

        $jemaatId = $level === 'jemaat' ? Wilayah::jemaatId() : $request->integer('jemaat_id');
        if (! $jemaatId) {
            return view('admin.sektor.ringkasan', ['baris' => $this->ringkasan()]);
        }
        abort_unless(Wilayah::bolehJemaat($jemaatId), 403, Wilayah::PESAN_TOLAK);
        $jemaat = Jemaat::findOrFail($jemaatId);

        $hitung = $this->hitung($jemaatId);
        $sektor = SektorUnit::with(['unit.koordinator:id,nama_lengkap', 'koordinator:id,nama_lengkap'])
            ->where('jemaat_id', $jemaatId)->where('jenis', 'sektor')->get()
            ->sortBy('nama', SORT_NATURAL | SORT_FLAG_CASE)->values();

        foreach ($sektor as $s) {
            $s->kk = 0;
            $s->jiwa = 0;
            foreach ($hitung as $h) {
                if ($this->sama($h->sektor, $s->nama)) {
                    $s->kk += (int) $h->kk;
                    $s->jiwa += (int) $h->jiwa;
                }
            }
            foreach ($s->unit as $u) {
                $u->kk = (int) $hitung->filter(fn ($h) => $this->sama($h->sektor, $s->nama) && $this->sama($h->unit, $u->nama))->sum('kk');
                $u->jiwa = (int) $hitung->filter(fn ($h) => $this->sama($h->sektor, $s->nama) && $this->sama($h->unit, $u->nama))->sum('jiwa');
            }
            $s->tanpa_unit = (int) $hitung->filter(fn ($h) => $this->sama($h->sektor, $s->nama) && trim((string) $h->unit) === '')->sum('kk');
        }

        // Nama sektor di data anggota yang belum ada di daftar baku.
        $dikenal = $sektor->pluck('nama')->map(fn ($n) => $this->kunci($n))->all();
        $asing = $hitung->filter(fn ($h) => trim((string) $h->sektor) !== '' && ! in_array($this->kunci($h->sektor), $dikenal, true))
            ->groupBy(fn ($h) => trim($h->sektor))->map(fn ($g) => (int) $g->sum('kk'));

        $tanpaSektor = $this->keluargaTanpaSektor($jemaatId);

        return view('admin.sektor.index', [
            'jemaat' => $jemaat,
            'sektor' => $sektor,
            'asing' => $asing,
            'tanpaSektor' => $tanpaSektor,
            'totalKk' => (int) $hitung->sum('kk'),
            'bolehUbah' => Akses::bolehUbah('anggota'),
            'calonKoordinator' => AnggotaJemaat::where('jemaat_id', $jemaatId)->aktif()->whereNotNull('tanggal_sidi')
                ->orderBy('nama_lengkap')->get(['id', 'nama_lengkap', 'sektor_pelayanan']),
            'pilihJemaat' => $level !== 'jemaat',
        ]);
    }

    /** Buat daftar baku dari nama sektor/unit yang sudah dipakai di data anggota (satu klik). */
    public function sinkron(Jemaat $jemaat)
    {
        $this->pastikanUbah($jemaat->id);
        $hitung = $this->hitung($jemaat->id);
        $baru = 0;

        DB::transaction(function () use ($hitung, $jemaat, &$baru) {
            $ada = SektorUnit::where('jemaat_id', $jemaat->id)->get();
            $cariSektor = function (string $nama) use (&$ada, $jemaat, &$baru) {
                $s = $ada->first(fn ($x) => $x->jenis === 'sektor' && $this->sama($x->nama, $nama));
                if (! $s) {
                    $s = SektorUnit::create(['jemaat_id' => $jemaat->id, 'jenis' => 'sektor', 'nama' => Str::limit(trim($nama), 50, '')]);
                    $ada->push($s);
                    $baru++;
                }

                return $s;
            };
            foreach ($hitung as $h) {
                if (trim((string) $h->sektor) === '') {
                    continue;
                }
                $s = $cariSektor($h->sektor);
                if (trim((string) $h->unit) !== '' && ! $ada->first(fn ($x) => $x->jenis === 'unit' && (int) $x->induk_id === $s->id && $this->sama($x->nama, $h->unit))) {
                    $ada->push(SektorUnit::create(['jemaat_id' => $jemaat->id, 'jenis' => 'unit', 'induk_id' => $s->id, 'nama' => Str::limit(trim($h->unit), 50, '')]));
                    $baru++;
                }
            }
        });
        SektorUnit::segarkanJemaat($jemaat->id);

        return back()->with('success', $baru ? $baru.' sektor/unit ditambahkan dari data anggota.' : 'Semua sektor/unit di data anggota sudah terdaftar.');
    }

    public function store(Request $request, Jemaat $jemaat)
    {
        $this->pastikanUbah($jemaat->id);
        $data = $request->validate([
            'jenis' => 'required|in:sektor,unit',
            'nama' => 'required|string|max:50',
            'induk_id' => ['required_if:jenis,unit', 'nullable', Rule::exists('sektor_unit', 'id')->where('jemaat_id', $jemaat->id)->where('jenis', 'sektor')],
            'koordinator_id' => ['nullable', Rule::exists('anggota_jemaat', 'id')->where('jemaat_id', $jemaat->id)],
        ], ['induk_id.required_if' => 'Pilih sektor tempat unit ini berada.']);

        $data['nama'] = trim($data['nama']);
        $data['induk_id'] = $data['jenis'] === 'unit' ? $data['induk_id'] : null;
        $this->tolakGanda($jemaat->id, $data['jenis'], $data['nama'], $data['induk_id']);

        SektorUnit::create($data + ['jemaat_id' => $jemaat->id]);
        SektorUnit::segarkanJemaat($jemaat->id);

        return back()->with('success', ucfirst($data['jenis']).' '.$data['nama'].' ditambahkan.');
    }

    /** Ubah nama (data anggota ikut diperbarui), koordinator, dan tanggal rapat sektor. */
    public function update(Request $request, SektorUnit $sektor)
    {
        $this->pastikanUbah($sektor->jemaat_id);
        $data = $request->validate([
            'nama' => 'required|string|max:50',
            'koordinator_id' => ['nullable', Rule::exists('anggota_jemaat', 'id')->where('jemaat_id', $sektor->jemaat_id)],
            'rapat_terakhir' => 'nullable|date|before_or_equal:today',
            'keterangan' => 'nullable|string|max:255',
        ]);
        $data['nama'] = trim($data['nama']);
        $lama = $sektor->nama;

        DB::transaction(function () use ($sektor, $data, $lama) {
            if ($lama !== $data['nama']) {
                $this->tolakGanda($sektor->jemaat_id, $sektor->jenis, $data['nama'], $sektor->induk_id, $sektor->id);
                $q = AnggotaJemaat::where('jemaat_id', $sektor->jemaat_id);
                if ($sektor->jenis === 'sektor') {
                    $this->cocok($q, 'sektor_pelayanan', $lama)->update(['sektor_pelayanan' => $data['nama']]);
                } else {
                    $this->cocok($this->cocok($q, 'sektor_pelayanan', optional($sektor->induk)->nama), 'unit_pelayanan', $lama)->update(['unit_pelayanan' => $data['nama']]);
                }
            }
            $sektor->update($data);
        });

        return back()->with('success', 'Perubahan disimpan'.($lama !== $data['nama'] ? '; data anggota ikut diperbarui.' : '.'));
    }

    public function destroy(SektorUnit $sektor)
    {
        $this->pastikanUbah($sektor->jemaat_id);
        $q = AnggotaJemaat::where('jemaat_id', $sektor->jemaat_id);
        $dipakai = $sektor->jenis === 'sektor'
            ? $this->cocok($q, 'sektor_pelayanan', $sektor->nama)->exists() || $sektor->unit()->exists()
            : $this->cocok($this->cocok($q, 'sektor_pelayanan', optional($sektor->induk)->nama), 'unit_pelayanan', $sektor->nama)->exists();
        if ($dipakai) {
            return back()->with('error', $sektor->nama.' masih berisi anggota/unit. Pindahkan dulu anggotanya.');
        }
        $id = $sektor->jemaat_id;
        $sektor->delete();
        SektorUnit::segarkanJemaat($id);

        return back()->with('success', 'Dihapus.');
    }

    /** Tempatkan banyak KK sekaligus ke sektor/unit (seluruh anggota keluarga ikut). */
    public function tempatkan(Request $request, Jemaat $jemaat)
    {
        $this->pastikanUbah($jemaat->id);
        $data = $request->validate([
            'kepala' => 'required|array|min:1',
            'kepala.*' => 'integer',
            'tujuan' => ['required', Rule::exists('sektor_unit', 'id')->where('jemaat_id', $jemaat->id)],
        ], ['kepala.required' => 'Centang minimal satu keluarga.']);

        $tujuan = SektorUnit::with('induk')->findOrFail($data['tujuan']);
        $nilai = $tujuan->jenis === 'unit'
            ? ['sektor_pelayanan' => $tujuan->induk->nama, 'unit_pelayanan' => $tujuan->nama]
            : ['sektor_pelayanan' => $tujuan->nama];

        $kepala = AnggotaJemaat::where('jemaat_id', $jemaat->id)->whereIn('id', $data['kepala'])->get(['id', 'nomor_kk', 'kode_keluarga_internal']);
        $n = 0;
        foreach ($kepala as $k) {
            $n += AnggotaJemaat::where('jemaat_id', $jemaat->id)->where(function ($q) use ($k) {
                $q->whereKey($k->id);
                if (trim((string) $k->nomor_kk) !== '') {
                    $q->orWhere('nomor_kk', $k->nomor_kk);
                }
                if (trim((string) $k->kode_keluarga_internal) !== '') {
                    $q->orWhere('kode_keluarga_internal', $k->kode_keluarga_internal);
                }
            })->update($nilai);
        }

        return back()->with('success', $kepala->count().' KK ('.$n.' jiwa) ditempatkan di '.($tujuan->jenis === 'unit' ? $tujuan->induk->nama.' / ' : '').$tujuan->nama.'.');
    }

    // ---------------------------------------------------------------- bantuan

    private function pastikanUbah(int $jemaatId): void
    {
        abort_unless(Akses::bolehUbah('anggota') && Wilayah::bolehJemaat($jemaatId), 403, Wilayah::PESAN_TOLAK);
    }

    /** Cocokkan nama tanpa memedulikan huruf besar/kecil dan spasi tepi. */
    private function cocok($q, string $kolom, ?string $nama)
    {
        return $q->whereRaw('LOWER(TRIM('.$kolom.')) = ?', [$this->kunci($nama)]);
    }

    private function kunci(?string $nama): string
    {
        return Str::lower(preg_replace('/\s+/', ' ', trim((string) $nama)));
    }

    private function sama(?string $a, ?string $b): bool
    {
        return $this->kunci($a) === $this->kunci($b);
    }

    private function tolakGanda(int $jemaatId, string $jenis, string $nama, ?int $indukId, ?int $kecuali = null): void
    {
        $ganda = SektorUnit::where('jemaat_id', $jemaatId)->where('jenis', $jenis)
            ->when($jenis === 'unit', fn ($q) => $q->where('induk_id', $indukId))
            ->when($kecuali, fn ($q) => $q->where('id', '!=', $kecuali))
            ->get(['nama'])->contains(fn ($x) => $this->sama($x->nama, $nama));
        if ($ganda) {
            throw ValidationException::withMessages(['nama' => 'Nama '.$jenis.' "'.$nama.'" sudah ada.']);
        }
    }

    /** KK & jiwa aktif per pasangan sektor/unit. */
    private function hitung(int $jemaatId)
    {
        return AnggotaJemaat::where('jemaat_id', $jemaatId)->aktif()
            ->selectRaw("sektor_pelayanan as sektor, unit_pelayanan as unit, sum(case when status_dalam_keluarga = 'Kepala Keluarga' then 1 else 0 end) as kk, count(*) as jiwa")
            ->groupBy('sektor_pelayanan', 'unit_pelayanan')->get();
    }

    private function keluargaTanpaSektor(int $jemaatId)
    {
        return AnggotaJemaat::where('jemaat_id', $jemaatId)->aktif()
            ->where('status_dalam_keluarga', 'Kepala Keluarga')
            ->where(fn ($q) => $q->whereNull('sektor_pelayanan')->orWhere('sektor_pelayanan', ''))
            ->orderBy('nama_lengkap')->limit(300)->get(['id', 'nama_lengkap', 'alamat_lengkap', 'nomor_kk']);
    }

    /** Ringkasan per jemaat untuk kantor klasis/sinode. */
    private function ringkasan()
    {
        $jemaat = Wilayah::daftarJemaat();
        $ids = $jemaat->pluck('id');
        $sektor = SektorUnit::tersedia() ? SektorUnit::whereIn('jemaat_id', $ids)->where('jenis', 'sektor')->selectRaw('jemaat_id, count(*) as n')->groupBy('jemaat_id')->pluck('n', 'jemaat_id') : collect();
        $kk = AnggotaJemaat::whereIn('jemaat_id', $ids)->aktif()->where('status_dalam_keluarga', 'Kepala Keluarga')
            ->selectRaw("jemaat_id, count(*) as kk, sum(case when sektor_pelayanan is null or sektor_pelayanan = '' then 1 else 0 end) as tanpa")
            ->groupBy('jemaat_id')->get()->keyBy('jemaat_id');

        return $jemaat->map(fn ($j) => (object) [
            'jemaat' => $j,
            'sektor' => (int) ($sektor[$j->id] ?? 0),
            'kk' => (int) optional($kk->get($j->id))->kk,
            'tanpa' => (int) optional($kk->get($j->id))->tanpa,
        ]);
    }
}
