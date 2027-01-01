<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AnggotaJemaat;
use App\Models\DisiplinGereja;
use App\Models\Jemaat;
use App\Models\JurnalPelayanan;
use App\Models\Klasis;
use App\Models\Pegawai;
use App\Support\JabatanOtomatis;
use App\Support\Wilayah;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Penggembalaan & Disiplin Gereja (Peraturan Khusus No. 1).
 *
 *  - Pendeta (Ketua Majelis Jemaat) mencatat keputusan Majelis Jemaat atas anggota jemaatnya.
 *  - Admin Klasis (MPK) menerima/menolak keputusan Majelis Jemaat dan menetapkan disiplin pegawai.
 *  - Sinode (MPS) mengukuhkan atau membatalkan.
 * Admin Jemaat tidak membuka modul ini (kerahasiaan penggembalaan).
 */
class DisiplinGerejaController extends Controller
{
    public function index(Request $request)
    {
        if (Wilayah::level() === 'none') {
            return redirect()->route('admin.dashboard')->with('error', 'Akun Anda belum ditugaskan pada Jemaat/Klasis manapun.');
        }

        $query = $this->lingkup(DisiplinGereja::with(['jemaat:id,nama_jemaat', 'klasis:id,nama_klasis']));

        $tampil = $request->query('tampil', 'berjalan');
        if ($tampil === 'berjalan') {
            $query->whereIn('status', DisiplinGereja::BERJALAN);
        } elseif ($tampil === 'menunggu') {
            $query->whereIn('status', $this->statusMenungguSaya());
        } elseif ($tampil === 'selesai') {
            $query->whereNotIn('status', DisiplinGereja::BERJALAN);
        }
        if ($request->filled('cari')) {
            $query->where('nama', 'like', '%'.$request->cari.'%');
        }

        $data = $query->orderByRaw("FIELD(status, 'menunggu_mpk', 'menunggu_mps', 'dikukuhkan') DESC")->latest('tanggal_keputusan')->paginate(20)->withQueryString();

        $ringkas = $this->lingkup(DisiplinGereja::query())->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');
        $menunggu = $this->lingkup(DisiplinGereja::query())->whereIn('status', $this->statusMenungguSaya())->count();

        return view('admin.disiplin.index', [
            'data' => $data,
            'tampil' => $tampil,
            'ringkas' => $ringkas,
            'menunggu' => $menunggu,
            'bolehCatat' => $this->bolehCatatAnggota() || $this->bolehCatatPegawai(),
        ]);
    }

    public function create(Request $request)
    {
        $subjek = $request->query('subjek', $this->bolehCatatAnggota() ? 'anggota' : 'pegawai');
        abort_unless(in_array($subjek, ['anggota', 'pegawai'], true), 404);
        $this->pastikanBolehCatat($subjek);

        $pilihan = $subjek === 'anggota' ? $this->pilihanAnggota() : $this->pilihanPegawai();

        return view('admin.disiplin.create', [
            'subjek' => $subjek,
            'pilihan' => $pilihan,
            'dipilih' => $request->query('anggota'),
            'bolehAnggota' => $this->bolehCatatAnggota(),
            'bolehPegawai' => $this->bolehCatatPegawai(),
        ]);
    }

    public function store(Request $request)
    {
        $subjek = $request->input('subjek');
        abort_unless(in_array($subjek, ['anggota', 'pegawai'], true), 422);
        $this->pastikanBolehCatat($subjek);

        $data = $request->validate([
            'subjek_id' => 'required|integer',
            'pelanggaran' => ['required', Rule::in(array_keys(DisiplinGereja::PELANGGARAN))],
            'bentuk' => 'required|array|min:1',
            'bentuk.*' => [Rule::in(array_keys(DisiplinGereja::BENTUK))],
            'didengar_pada' => 'required|date|before_or_equal:tanggal_keputusan',
            'tanggal_keputusan' => 'required|date|before_or_equal:today',
            'nomor_keputusan' => 'nullable|string|max:100',
            'mulai' => 'required|date',
            'lama_bulan' => 'required|integer|min:'.DisiplinGereja::MIN_BULAN.'|max:'.DisiplinGereja::MAKS_BULAN,
            'pertimbangan' => 'required|string|min:10|max:5000',
        ], [
            'didengar_pada.required' => 'Pasal 6 ayat 1: tindakan disiplin diambil setelah mendengar yang bersangkutan. Isi tanggal percakapan/pemanggilan.',
            'didengar_pada.before_or_equal' => 'Yang bersangkutan harus didengar sebelum keputusan diambil.',
            'lama_bulan.min' => 'Tenggang waktu paling singkat 3 bulan (Pasal 4 ayat 2).',
            'lama_bulan.max' => 'Tenggang waktu paling lama 3 tahun (Pasal 4 ayat 2); bila perlu, perpanjang kemudian.',
        ]);

        if ($subjek === 'anggota') {
            $orang = AnggotaJemaat::findOrFail($data['subjek_id']);
            Wilayah::pastikanJemaat($orang->jemaat_id);
            if (array_intersect($data['bentuk'], ['f'])) {
                throw ValidationException::withMessages(['bentuk' => 'Pencabutan hak pegawai (huruf f) ditetapkan MPK terhadap pegawai, bukan oleh Majelis Jemaat.']);
            }
            $wilayah = ['anggota_jemaat_id' => $orang->id, 'jemaat_id' => $orang->jemaat_id, 'klasis_id' => Wilayah::klasisDariJemaat($orang->jemaat_id)];
            $status = 'menunggu_mpk';
        } else {
            $orang = Pegawai::findOrFail($data['subjek_id']);
            if (! Wilayah::isSinode() && (int) $orang->klasis_id !== (int) Wilayah::klasisId()) {
                abort(403, Wilayah::PESAN_TOLAK);
            }
            $wilayah = ['pegawai_id' => $orang->id, 'jemaat_id' => $orang->jemaat_id, 'klasis_id' => $orang->klasis_id];
            $status = 'menunggu_mps';
        }

        $ganda = DisiplinGereja::query()->berlaku()
            ->where($subjek === 'anggota' ? 'anggota_jemaat_id' : 'pegawai_id', $orang->id)->exists();
        if ($ganda) {
            throw ValidationException::withMessages(['subjek_id' => $orang->nama_lengkap.' masih menjalani tindakan disiplin. Gunakan perpanjangan pada catatan yang ada.']);
        }

        $mulai = Carbon::parse($data['mulai']);
        $d = new DisiplinGereja($wilayah + [
            'subjek' => $subjek,
            'nama' => $orang->nama_lengkap,
            'pelanggaran' => $data['pelanggaran'],
            'bentuk' => array_values(array_unique($data['bentuk'])),
            'didengar_pada' => $data['didengar_pada'],
            'tanggal_keputusan' => $data['tanggal_keputusan'],
            'nomor_keputusan' => $data['nomor_keputusan'] ?? null,
            'mulai' => $mulai,
            'selesai' => $mulai->copy()->addMonthsNoOverflow((int) $data['lama_bulan'])->subDay(),
            'status' => $status,
            'pertimbangan' => $data['pertimbangan'],
            'dibuat_oleh' => Auth::id(),
        ]);
        $d->catat($subjek === 'anggota' ? 'Ditetapkan Majelis Jemaat (sementara)' : 'Ditetapkan MPK (sementara)', $data['nomor_keputusan'] ?? null);
        $d->save();

        $pesan = $subjek === 'anggota'
            ? 'Keputusan disiplin sementara dicatat dan diteruskan ke MPK untuk diterima atau ditolak.'
            : 'Keputusan disiplin sementara dicatat. Selama belum selesai, pegawai ini dilarang berfungsi pada jabatannya (Pasal 6 ayat 2d). Menunggu MPS.';

        return redirect()->route('admin.disiplin.show', $d)->with('success', $pesan);
    }

    public function show(DisiplinGereja $disiplin)
    {
        $this->pastikanLihat($disiplin);
        $disiplin->load(['jemaat', 'klasis', 'anggota', 'pegawai']);

        // Penggembalaan tetap berjalan selama disiplin (Pasal 4 ayat 4): tampilkan jurnal yang terkait.
        $jurnal = collect();
        if ($disiplin->anggota_jemaat_id && JurnalPelayanan::adaKolomAnggota()) {
            $jurnal = JurnalPelayanan::with('pendeta:id,nama_lengkap')
                ->where('anggota_jemaat_id', $disiplin->anggota_jemaat_id)
                ->latest('tanggal_kegiatan')->limit(20)->get();
        }

        return view('admin.disiplin.show', [
            'd' => $disiplin,
            'jurnal' => $jurnal,
            'bolehMpk' => $this->bolehMpk($disiplin),
            'bolehMps' => $this->bolehMps($disiplin),
            'bolehKelola' => $this->bolehKelola($disiplin),
            'bolehTulisJurnal' => $this->bolehTulisJurnal($disiplin),
            'bolehHapus' => $this->bolehHapus($disiplin),
        ]);
    }

    /** Keputusan MPK (terima/tolak) atau MPS (kukuhkan/batalkan). */
    public function putuskan(Request $request, DisiplinGereja $disiplin)
    {
        $this->pastikanLihat($disiplin);
        $data = $request->validate([
            'keputusan' => 'required|in:terima,tolak',
            'nomor' => 'nullable|string|max:100',
            'catatan' => 'required_if:keputusan,tolak|nullable|string|max:2000',
        ], ['catatan.required_if' => 'Tuliskan alasan penolakan/pembatalan.']);

        if ($disiplin->status === 'menunggu_mpk') {
            abort_unless($this->bolehMpk($disiplin), 403, 'Keputusan ini wewenang MPK klasis yang bersangkutan.');
            $disiplin->status = $data['keputusan'] === 'terima' ? 'menunggu_mps' : 'ditolak_mpk';
            $disiplin->catat($data['keputusan'] === 'terima' ? 'Diterima MPK, diteruskan ke MPS' : 'Ditolak MPK', trim(($data['nomor'] ?? '').' '.($data['catatan'] ?? '')) ?: null);
        } elseif ($disiplin->status === 'menunggu_mps') {
            abort_unless($this->bolehMps($disiplin), 403, 'Keputusan ini wewenang Majelis Pekerja Sinode.');
            $disiplin->status = $data['keputusan'] === 'terima' ? 'dikukuhkan' : 'dibatalkan';
            $disiplin->catat($data['keputusan'] === 'terima' ? 'Dikukuhkan MPS' : 'Dibatalkan MPS', trim(($data['nomor'] ?? '').' '.($data['catatan'] ?? '')) ?: null);
        } else {
            return back()->with('error', 'Catatan ini tidak sedang menunggu keputusan.');
        }
        $jabatan = DB::transaction(function () use ($disiplin) {
            $jabatan = JabatanOtomatis::dariDisiplin($disiplin);
            if ($jabatan) {
                $disiplin->catat('Jabatan dihentikan', implode(', ', $jabatan));
            }
            $disiplin->save();

            return $jabatan;
        });

        return back()->with('success', 'Keputusan dicatat: '.$disiplin->label.'.'.($jabatan ? ' Jabatan yang dihentikan: '.implode(', ', $jabatan).'.' : ''))
            ->with('warning', implode(' ', JabatanOtomatis::ambilCatatan()) ?: null);
    }

    /** Perpanjangan bila belum tampak perubahan (Pasal 4 ayat 3). */
    public function perpanjang(Request $request, DisiplinGereja $disiplin)
    {
        $this->pastikanLihat($disiplin);
        abort_unless($this->bolehKelola($disiplin) && $disiplin->berjalan, 403);
        $data = $request->validate([
            'lama_bulan' => 'required|integer|min:'.DisiplinGereja::MIN_BULAN.'|max:'.DisiplinGereja::MAKS_BULAN,
            'catatan' => 'required|string|min:5|max:2000',
        ]);

        $lama = $disiplin->selesai->copy();
        $disiplin->selesai = $lama->copy()->addMonthsNoOverflow((int) $data['lama_bulan']);
        $disiplin->diperpanjang = (int) $disiplin->diperpanjang + 1;
        $disiplin->catat('Diperpanjang '.$data['lama_bulan'].' bulan (s.d. '.$disiplin->selesai->translatedFormat('d M Y').')', $data['catatan']);
        $disiplin->save();

        return back()->with('success', 'Tenggang waktu diperpanjang sampai '.$disiplin->selesai->translatedFormat('d F Y').'.');
    }

    /** Pemulihan: tindakan disiplin diakhiri karena sudah tampak perubahan. */
    public function pulihkan(Request $request, DisiplinGereja $disiplin)
    {
        $this->pastikanLihat($disiplin);
        abort_unless($this->bolehKelola($disiplin) && $disiplin->berjalan, 403);
        $data = $request->validate(['catatan' => 'required|string|min:5|max:2000']);

        $disiplin->status = 'dipulihkan';
        if ($disiplin->selesai->isFuture()) {
            $disiplin->selesai = now()->startOfDay();
        }
        $disiplin->catat('Dipulihkan', $data['catatan']);
        $disiplin->save();

        return back()->with('success', $disiplin->nama.' dinyatakan dipulihkan.');
    }

    public function destroy(DisiplinGereja $disiplin)
    {
        $this->pastikanLihat($disiplin);
        abort_unless($this->bolehHapus($disiplin), 403, 'Catatan yang sudah diputuskan badan di atasnya tidak dapat dihapus.');

        $disiplin->delete();

        return redirect()->route('admin.disiplin.index')->with('success', 'Catatan disiplin dihapus.');
    }

    /** Surat keputusan (F4) untuk diarsipkan/ditandatangani. */
    public function cetak(DisiplinGereja $disiplin)
    {
        $this->pastikanLihat($disiplin);
        $disiplin->load(['jemaat.klasis', 'klasis', 'anggota', 'pegawai']);

        return view('admin.disiplin.cetak', ['d' => $disiplin]);
    }

    // ---------------------------------------------------------------- aturan

    private function lingkup($query)
    {
        $level = Wilayah::level();
        if ($level === 'sinode') {
            return $query;
        }
        if ($level === 'klasis') {
            return $query->where('klasis_id', Wilayah::klasisId());
        }
        if ($level === 'jemaat') {
            // Pendeta hanya melihat disiplin anggota jemaatnya, tidak termasuk disiplin pegawai.
            return $query->where('jemaat_id', Wilayah::jemaatId())->where('subjek', 'anggota');
        }

        return $query->whereRaw('1 = 0');
    }

    private function pastikanLihat(DisiplinGereja $d): void
    {
        abort_unless($this->lingkup(DisiplinGereja::query())->whereKey($d->id)->exists(), 403, Wilayah::PESAN_TOLAK);
    }

    private function user()
    {
        return Auth::user();
    }

    private function bolehCatatAnggota(): bool
    {
        return $this->user()->hasRole('Super Admin') || ($this->user()->hasRole('Pendeta') && Wilayah::level() === 'jemaat');
    }

    private function bolehCatatPegawai(): bool
    {
        return $this->user()->hasRole('Super Admin') || Wilayah::level() === 'klasis';
    }

    private function pastikanBolehCatat(string $subjek): void
    {
        $boleh = $subjek === 'anggota' ? $this->bolehCatatAnggota() : $this->bolehCatatPegawai();
        abort_unless($boleh, 403, $subjek === 'anggota'
            ? 'Disiplin anggota ditetapkan Majelis Jemaat dan dicatat oleh Pendeta (Ketua Majelis).'
            : 'Disiplin pegawai ditetapkan Majelis Pekerja Klasis.');
    }

    private function bolehMpk(DisiplinGereja $d): bool
    {
        return $d->status === 'menunggu_mpk' && ($this->user()->hasRole('Super Admin')
            || (Wilayah::level() === 'klasis' && (int) $d->klasis_id === (int) Wilayah::klasisId()));
    }

    private function bolehMps(DisiplinGereja $d): bool
    {
        if ($d->status !== 'menunggu_mps') {
            return false;
        }
        $peran = $d->subjek === 'pegawai'
            ? ['Super Admin', 'Admin Sinode', 'Admin Bidang 3']
            : ['Super Admin', 'Admin Sinode', 'Admin Bidang 1'];

        return $this->user()->hasAnyRole($peran);
    }

    /** Perpanjang/pulihkan: badan yang menetapkan (Majelis Jemaat untuk anggota, MPK untuk pegawai) atau sinode. */
    private function bolehKelola(DisiplinGereja $d): bool
    {
        $u = $this->user();
        if ($u->hasAnyRole(['Super Admin', 'Admin Sinode'])) {
            return true;
        }
        if ($d->subjek === 'anggota') {
            return $u->hasRole('Pendeta') && (int) Wilayah::jemaatId() === (int) $d->jemaat_id;
        }

        return Wilayah::level() === 'klasis' && (int) Wilayah::klasisId() === (int) $d->klasis_id;
    }

    /** Hapus hanya untuk salah input, sebelum badan di atasnya memutuskan. */
    private function bolehHapus(DisiplinGereja $d): bool
    {
        return $this->user()->hasRole('Super Admin')
            || ($this->bolehKelola($d) && $d->status === ($d->subjek === 'anggota' ? 'menunggu_mpk' : 'menunggu_mps'));
    }

    private function bolehTulisJurnal(DisiplinGereja $d): bool
    {
        $u = $this->user();

        return $d->subjek === 'anggota' && $u->hasRole('Pendeta') && $u->pegawai && (int) $u->pegawai->jemaat_id === (int) $d->jemaat_id;
    }

    /** Status yang menunggu keputusan pengguna ini. */
    private function statusMenungguSaya(): array
    {
        if ($this->user()->hasRole('Super Admin')) {
            return ['menunggu_mpk', 'menunggu_mps'];
        }
        if (Wilayah::level() === 'klasis') {
            return ['menunggu_mpk'];
        }
        if (Wilayah::isSinode()) {
            return ['menunggu_mps'];
        }

        return [];
    }

    private function pilihanAnggota()
    {
        $q = AnggotaJemaat::query()->where('status_keanggotaan', 'Aktif');
        Wilayah::scopeKolom($q, 'jemaat_id', null);

        return $q->with('jemaat:id,nama_jemaat')->orderBy('nama_lengkap')->limit(5000)
            ->get(['id', 'nama_lengkap', 'jemaat_id', 'tanggal_sidi', 'sektor_pelayanan'])
            ->map(fn ($a) => ['id' => $a->id, 'label' => $a->nama_lengkap.($a->sektor_pelayanan ? ' · '.$a->sektor_pelayanan : '').(Wilayah::level() !== 'jemaat' ? ' · '.optional($a->jemaat)->nama_jemaat : '').($a->tanggal_sidi ? '' : ' (belum sidi)')]);
    }

    private function pilihanPegawai()
    {
        $q = Pegawai::query()->where(fn ($w) => $w->whereNull('status_aktif')->orWhereIn('status_aktif', ['Aktif', 'Cuti']));
        if (! Wilayah::isSinode()) {
            $q->where('klasis_id', Wilayah::klasisId());
        }

        return $q->orderBy('nama_lengkap')->get(['id', 'nama_lengkap', 'jenis_pegawai', 'jabatan_terakhir'])
            ->map(fn ($p) => ['id' => $p->id, 'label' => $p->nama_lengkap.' · '.($p->jabatan_terakhir ?: $p->jenis_pegawai)]);
    }

    /** Untuk menu & pengingat: jumlah keputusan yang menunggu pengguna saat ini. */
    public static function jumlahMenunggu(): int
    {
        if (! DisiplinGereja::tersedia() || ! Auth::check()) {
            return 0;
        }
        $c = new static;
        $status = $c->statusMenungguSaya();
        if (! $status) {
            return 0;
        }

        return $c->lingkup(DisiplinGereja::query())->whereIn('status', $status)->count();
    }
}
