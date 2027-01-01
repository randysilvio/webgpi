<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AnggotaJemaat;
use App\Models\Atestasi;
use App\Models\DisiplinGereja;
use App\Models\Jemaat;
use App\Models\Setting;
use App\Support\Wilayah;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Atestasi (pindah keanggotaan).
 *
 *  Antar jemaat GPI Papua : jemaat asal menerbitkan surat -> jemaat tujuan menerima atau menolak.
 *                           Anggota baru berpindah jemaat saat surat diterima.
 *  Keluar GPI Papua       : surat langsung selesai, status anggota menjadi "Keluar".
 *
 * Hak ubah mengikuti data anggota (kantor klasis/jemaat, Super Admin); peran lain hanya membaca.
 */
class AtestasiController extends Controller
{
    /** Status keanggotaan yang masih dapat dipindahkan. */
    private const BISA_PINDAH = ['Aktif', 'Tidak Aktif'];

    public function __construct()
    {
        $this->middleware('can:edit anggota jemaat')->only(['create', 'store', 'terima', 'tolak', 'batal']);
    }

    public function index(Request $request)
    {
        $masukMenunggu = Wilayah::scopeKolom(Atestasi::terbuka()->whereNotNull('jemaat_tujuan_id'), 'jemaat_tujuan_id', null)->count();

        $arah = $request->get('arah');
        if (! in_array($arah, ['masuk', 'keluar'], true)) {
            $arah = $masukMenunggu ? 'masuk' : 'keluar';
        }

        $query = Atestasi::with(['jemaatAsal.klasis', 'jemaatTujuan.klasis', 'anggota:anggota_jemaat.id,nama_lengkap'])->withCount('anggota');
        if ($arah === 'masuk') {
            $query->whereNotNull('jemaat_tujuan_id');
            Wilayah::scopeKolom($query, 'jemaat_tujuan_id', null);
        } else {
            Wilayah::scopeKolom($query, 'jemaat_asal_id', null);
        }

        if ($request->filled('status') && isset(Atestasi::STATUS[$request->status])) {
            $query->where('status', $request->status);
        }
        if ($request->filled('cari')) {
            $cari = mb_substr((string) $request->cari, 0, 100);
            $query->where(function ($q) use ($cari) {
                $q->where('nomor_surat', 'like', "%{$cari}%")
                  ->orWhereHas('anggota', fn ($a) => $a->where('nama_lengkap', 'like', "%{$cari}%"));
            });
        }

        $data = $query->latest('id')->paginate(20)->withQueryString();

        return view('admin.atestasi.index', compact('data', 'arah', 'masukMenunggu'));
    }

    public function create(Request $request)
    {
        $anggota = null;
        $keluarga = collect();

        if ($request->filled('anggota')) {
            $anggota = AnggotaJemaat::with('jemaat.klasis')->findOrFail((int) $request->anggota);
            Wilayah::pastikanJemaat($anggota->jemaat_id);

            if ($alasan = $this->tidakBisaPindah($anggota)) {
                return redirect()->route('admin.anggota-jemaat.show', $anggota->id)->with('error', $alasan);
            }

            // Satu keluarga = No. KK yang sama, atau kode keluarga bila No. KK Dukcapil belum ada.
            if ($anggota->nomor_kk || $anggota->kode_keluarga_internal) {
                $kolom = $anggota->nomor_kk ? 'nomor_kk' : 'kode_keluarga_internal';
                $keluarga = AnggotaJemaat::where('jemaat_id', $anggota->jemaat_id)
                    ->where($kolom, $anggota->{$kolom})
                    ->whereKeyNot($anggota->id)
                    ->whereIn('status_keanggotaan', self::BISA_PINDAH)
                    ->whereDoesntHave('atestasi', fn ($q) => $q->where('status', 'diajukan'))
                    ->orderBy('tanggal_lahir')
                    ->get(['id', 'nama_lengkap', 'status_dalam_keluarga', 'tanggal_lahir']);
            }
        }

        $jemaatTujuan = $anggota
            ? Jemaat::with('klasis:id,nama_klasis')->whereKeyNot($anggota->jemaat_id)->orderBy('nama_jemaat')->get(['id', 'nama_jemaat', 'klasis_id'])
                ->groupBy(fn ($j) => $j->klasis->nama_klasis ?? 'Tanpa klasis')->sortKeys()
            : collect();

        return view('admin.atestasi.create', compact('anggota', 'keluarga', 'jemaatTujuan') + [
            'peringatanDisiplin' => $anggota ? DisiplinGereja::peringatanPindah($keluarga->pluck('id')->push($anggota->id)->all()) : null,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'anggota_id'       => 'required|integer|exists:anggota_jemaat,id',
            'keluarga'         => 'nullable|array',
            'keluarga.*'       => 'integer|exists:anggota_jemaat,id',
            'jenis'            => 'required|in:antar_jemaat,keluar_gpi',
            'jemaat_tujuan_id' => 'required_if:jenis,antar_jemaat|nullable|integer|exists:jemaat,id',
            'gereja_tujuan'    => 'required_if:jenis,keluar_gpi|nullable|string|max:200',
            'alamat_tujuan'    => 'nullable|string|max:255',
            'tanggal_surat'    => 'required|date|before_or_equal:today',
            'alasan'           => 'nullable|string|max:1000',
        ], [
            'jemaat_tujuan_id.required_if' => 'Pilih jemaat tujuan.',
            'gereja_tujuan.required_if'    => 'Isi nama gereja tujuan.',
        ]);

        $utama = AnggotaJemaat::with('jemaat')->findOrFail($data['anggota_id']);
        Wilayah::pastikanJemaat($utama->jemaat_id);

        $ids = collect($data['keluarga'] ?? [])->map(fn ($id) => (int) $id)->push($utama->id)->unique();
        $semua = AnggotaJemaat::whereKey($ids)->get();

        foreach ($semua as $a) {
            if ((int) $a->jemaat_id !== (int) $utama->jemaat_id) {
                return back()->withInput()->with('error', 'Semua anggota dalam satu surat harus berasal dari jemaat yang sama.');
            }
            if ($alasan = $this->tidakBisaPindah($a)) {
                return back()->withInput()->with('error', $alasan);
            }
        }

        $antarJemaat = $data['jenis'] === 'antar_jemaat';
        if ($antarJemaat && (int) $data['jemaat_tujuan_id'] === (int) $utama->jemaat_id) {
            return back()->withInput()->withErrors(['jemaat_tujuan_id' => 'Jemaat tujuan tidak boleh sama dengan jemaat asal.']);
        }

        $atestasi = DB::transaction(function () use ($data, $utama, $semua, $antarJemaat) {
            $tanggal = \Carbon\Carbon::parse($data['tanggal_surat']);

            $atestasi = Atestasi::create([
                'nomor_surat'      => Atestasi::nomorBaru($utama->jemaat, $tanggal),
                'jenis'            => $data['jenis'],
                'jemaat_asal_id'   => $utama->jemaat_id,
                'jemaat_tujuan_id' => $antarJemaat ? $data['jemaat_tujuan_id'] : null,
                'gereja_tujuan'    => $antarJemaat ? null : $data['gereja_tujuan'],
                'alamat_tujuan'    => $data['alamat_tujuan'] ?? null,
                'tanggal_surat'    => $tanggal->toDateString(),
                'alasan'           => $data['alasan'] ?? null,
                'status'           => $antarJemaat ? 'diajukan' : 'selesai',
                'dibuat_oleh'      => Auth::id(),
                'diproses_oleh'    => $antarJemaat ? null : Auth::id(),
                'diproses_pada'    => $antarJemaat ? null : now(),
            ]);
            $atestasi->anggota()->attach($semua->pluck('id'));
            $atestasi->arsipkan($utama->jemaat, $semua->pluck('nama_lengkap')->all());

            // Ke gereja lain: keanggotaan di GPI Papua berakhir sekarang (status "Keluar").
            if (! $antarJemaat) {
                foreach ($semua as $a) {
                    $a->update(['status_keanggotaan' => 'Keluar']);
                }
            }

            return $atestasi;
        });

        $pesan = $antarJemaat
            ? 'Surat atestasi diterbitkan dan dikirim ke jemaat tujuan. Anggota pindah setelah jemaat tujuan menerima. Surat juga tercatat di Surat Keluar.'
            : 'Surat atestasi diterbitkan. Status keanggotaan diubah menjadi "Keluar" (pindah ke gereja lain). Surat juga tercatat di Surat Keluar.';

        return redirect()->route('admin.atestasi.show', $atestasi->id)->with('success', $pesan)
            ->with('warning', implode(' ', \App\Support\JabatanOtomatis::ambilCatatan()) ?: null);
    }

    public function show(Atestasi $atestasi)
    {
        $this->pastikanTerlibat($atestasi);
        $atestasi->load(['jemaatAsal.klasis', 'jemaatTujuan.klasis', 'anggota.jemaat', 'pembuat:id,name', 'pemroses:id,name']);

        $pihakTujuan = $atestasi->jemaat_tujuan_id && Wilayah::bolehJemaat($atestasi->jemaat_tujuan_id);
        $pihakAsal = Wilayah::bolehJemaat($atestasi->jemaat_asal_id);

        return view('admin.atestasi.show', compact('atestasi', 'pihakTujuan', 'pihakAsal') + [
            'peringatanDisiplin' => in_array($atestasi->status, ['diajukan', 'diterima'], true) ? DisiplinGereja::peringatanPindah($atestasi->anggota->modelKeys()) : null,
        ]);
    }

    public function cetak(Atestasi $atestasi)
    {
        $this->pastikanTerlibat($atestasi);
        $atestasi->load(['jemaatAsal.klasis', 'jemaatTujuan.klasis', 'anggota']);
        $setting = Setting::first();

        return view('admin.atestasi.cetak', compact('atestasi', 'setting'));
    }

    /** Jemaat tujuan menerima: anggota dipindahkan ke jemaat tujuan. */
    public function terima(Atestasi $atestasi)
    {
        $this->pastikanMenunggu($atestasi);
        abort_unless($atestasi->jemaat_tujuan_id && Wilayah::bolehJemaat($atestasi->jemaat_tujuan_id), 403, 'Hanya jemaat tujuan yang dapat menerima atestasi ini.');

        DB::transaction(function () use ($atestasi) {
            $asal = $atestasi->jemaatAsal;
            foreach ($atestasi->anggota()->get() as $a) {
                // Anggota yang sudah berubah (pindah lewat jalur lain, meninggal) tidak ikut dipindahkan.
                if ((int) $a->jemaat_id !== (int) $atestasi->jemaat_asal_id || ! in_array($a->status_keanggotaan, self::BISA_PINDAH, true)) {
                    continue;
                }
                $a->update([
                    'jemaat_id'              => $atestasi->jemaat_tujuan_id,
                    // Anggota keluarga yang beda agama ikut pindah bersama KK, tetapi tetap tidak dihitung.
                    'status_keanggotaan'     => $a->alasan_tidak_aktif === 'Beda agama' ? 'Tidak Aktif' : 'Aktif',
                    // Sektor dan unit jemaat lama tidak berlaku di jemaat baru.
                    'sektor_pelayanan'       => null,
                    'unit_pelayanan'         => null,
                    'nomor_atestasi'         => $atestasi->nomor_surat,
                    'asal_gereja_sebelumnya' => 'GPI Papua - Jemaat '.($asal->nama_jemaat ?? '-'),
                    'tanggal_masuk_jemaat'   => now()->toDateString(),
                ]);
            }

            $atestasi->update(['status' => 'diterima', 'diproses_oleh' => Auth::id(), 'diproses_pada' => now()]);
        });

        return redirect()->route('admin.atestasi.show', $atestasi->id)->with('success', 'Atestasi diterima. Anggota kini tercatat di jemaat Anda; tentukan sektor dan unitnya.')
            ->with('warning', implode(' ', \App\Support\JabatanOtomatis::ambilCatatan()) ?: null);
    }

    public function tolak(Request $request, Atestasi $atestasi)
    {
        $this->pastikanMenunggu($atestasi);
        abort_unless($atestasi->jemaat_tujuan_id && Wilayah::bolehJemaat($atestasi->jemaat_tujuan_id), 403, 'Hanya jemaat tujuan yang dapat menolak atestasi ini.');

        $data = $request->validate(['catatan_proses' => 'required|string|min:5|max:1000'], [], ['catatan_proses' => 'alasan penolakan']);
        $atestasi->update(['status' => 'ditolak', 'catatan_proses' => $data['catatan_proses'], 'diproses_oleh' => Auth::id(), 'diproses_pada' => now()]);

        return redirect()->route('admin.atestasi.show', $atestasi->id)->with('success', 'Atestasi ditolak. Anggota tetap tercatat di jemaat asal.');
    }

    /** Jemaat asal menarik kembali surat yang belum diproses. */
    public function batal(Atestasi $atestasi)
    {
        $this->pastikanMenunggu($atestasi);
        abort_unless(Wilayah::bolehJemaat($atestasi->jemaat_asal_id), 403, 'Hanya jemaat asal yang dapat membatalkan atestasi ini.');

        $atestasi->update(['status' => 'dibatalkan', 'diproses_oleh' => Auth::id(), 'diproses_pada' => now()]);
        $atestasi->tandaiArsip('Dibatalkan jemaat asal pada '.now()->translatedFormat('d F Y').'.');

        return redirect()->route('admin.atestasi.show', $atestasi->id)->with('success', 'Atestasi dibatalkan.');
    }

    /** Alasan anggota tidak dapat dibuatkan atestasi, atau null bila bisa. */
    private function tidakBisaPindah(AnggotaJemaat $anggota): ?string
    {
        if (! in_array($anggota->status_keanggotaan, self::BISA_PINDAH, true)) {
            return $anggota->nama_lengkap.' berstatus "'.$anggota->status_keanggotaan.'" sehingga tidak dapat dibuatkan atestasi.';
        }
        if ($anggota->atestasi()->where('status', 'diajukan')->exists()) {
            return $anggota->nama_lengkap.' masih memiliki atestasi yang menunggu jemaat tujuan.';
        }

        return null;
    }

    private function pastikanTerlibat(Atestasi $atestasi): void
    {
        abort_unless(
            Wilayah::bolehJemaat($atestasi->jemaat_asal_id) || ($atestasi->jemaat_tujuan_id && Wilayah::bolehJemaat($atestasi->jemaat_tujuan_id)),
            403,
            Wilayah::PESAN_TOLAK
        );
    }

    private function pastikanMenunggu(Atestasi $atestasi): void
    {
        if ($atestasi->status !== 'diajukan') {
            abort(409, 'Atestasi ini sudah diproses ('.$atestasi->status_label.').');
        }
    }
}
