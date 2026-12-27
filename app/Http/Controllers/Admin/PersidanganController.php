<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RisalahSidang;
use App\Support\Wilayah;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * Sidang & Keputusan (pengganti arsip "Risalah Sidang").
 *
 * Mencatat hasil Persidangan, Persidangan Luar Biasa, dan Rapat Kerja di tiap lingkup, lalu
 * meneruskannya untuk disahkan secara berjenjang (lihat App\Models\RisalahSidang):
 *  - Jemaat  -> disahkan MPK (Admin Klasis klasis jemaat itu; PP 2 Pasal 7 ayat 14).
 *  - Klasis  -> disahkan MPS (Super Admin / Admin Bidang 1; PP 2 Pasal 3 ayat 11–13).
 *  - Sinode  -> berlaku tanpa pengesahan (lembaga tertinggi, Tata Dasar Pasal 2 ayat 4).
 * Keputusan Sinode terbuka untuk semua wilayah; keputusan klasis dibaca jemaat di klasis itu.
 */
class PersidanganController extends Controller
{
    /** Peran yang mewakili MPS dalam pengesahan hasil sidang klasis. */
    public const PERAN_MPS = ['Super Admin', 'Admin Bidang 1'];

    public function index(Request $request)
    {
        $lengkap = RisalahSidang::lengkap();
        $query = RisalahSidang::query();
        static::scopeBaca($query);

        if ($request->filled('tingkat')) {
            $query->where('tingkat_sidang', $request->tingkat);
        }
        if ($lengkap && $request->filled('status')) {
            $request->status === 'Arsip'
                ? $query->whereNull('status_pengesahan')
                : $query->where('status_pengesahan', $request->status);
        }
        if ($request->filled('search')) {
            $query->where(fn ($q) => $q->where('judul_sidang', 'like', '%'.$request->search.'%')
                ->when($lengkap, fn ($q) => $q->orWhere('nomor_keputusan', 'like', '%'.$request->search.'%')));
        }

        $sidangs = $query->with(['klasis:id,nama_klasis', 'jemaat:id,nama_jemaat'])
            ->latest('tanggal_sidang')->paginate(15)->withQueryString();

        // Antrean pengesahan milik pengguna ini (MPK untuk jemaat, MPS untuk klasis).
        $antrean = $lengkap ? $this->antreanPengesahan()->with(['klasis:id,nama_klasis', 'jemaat:id,nama_jemaat'])->orderBy('diajukan_pada')->get() : collect();

        $tingkatPilihan = $this->tingkatYangBoleh();
        $pilihWilayah = Wilayah::level() === 'sinode';
        $daftarKlasis = $pilihWilayah ? Wilayah::daftarKlasis() : collect();
        $daftarJemaat = $pilihWilayah ? Wilayah::daftarJemaat() : collect();
        $pengingat = $lengkap ? $this->pengingat() : [];

        return view('admin.tata_gereja.sidang.index', compact(
            'sidangs', 'tingkatPilihan', 'pilihWilayah', 'daftarKlasis', 'daftarJemaat', 'antrean', 'lengkap', 'pengingat'
        ));
    }

    public function store(Request $request)
    {
        $boleh = $this->tingkatYangBoleh();
        $lengkap = RisalahSidang::lengkap();

        $data = $request->validate([
            'judul_sidang'        => 'required|string|max:255',
            'tanggal_sidang'      => 'required|date|before_or_equal:today',
            'tingkat_sidang'      => ['required', Rule::in($boleh)],
            'jenis_sidang'        => [$lengkap ? 'required' : 'nullable', Rule::in(array_keys(RisalahSidang::JENIS))],
            'nomor_keputusan'     => 'nullable|string|max:150',
            'tempat_sidang'       => 'nullable|string|max:150',
            'ringkasan_keputusan' => 'nullable|string',
            'file_risalah'        => 'nullable|file|mimes:pdf|max:10240',
            'klasis_id'           => 'nullable|exists:klasis,id',
            'jemaat_id'           => 'nullable|exists:jemaat,id',
            'sudah_disahkan'      => 'nullable|boolean',
            'catatan_pengesahan'  => 'nullable|required_if:sudah_disahkan,1|string|max:1000',
        ], [
            'catatan_pengesahan.required_if' => 'Untuk arsip yang sudah disahkan, tulis nomor dan tanggal surat pengesahannya.',
            'tanggal_sidang.before_or_equal' => 'Catat hasil sidang setelah sidang dilaksanakan.',
        ], ['jenis_sidang' => 'jenis sidang']);


        if (Wilayah::level() === 'sinode') {
            if ($data['tingkat_sidang'] === 'Klasis' && empty($data['klasis_id'])) {
                return back()->withInput()->withErrors(['klasis_id' => 'Pilih klasis yang bersidang.']);
            }
            if ($data['tingkat_sidang'] === 'Jemaat') {
                if (empty($data['jemaat_id'])) {
                    return back()->withInput()->withErrors(['jemaat_id' => 'Pilih jemaat yang bersidang.']);
                }
                $data['klasis_id'] = Wilayah::klasisDariJemaat((int) $data['jemaat_id']);
            }
            $wilayah = ['klasis_id' => $data['klasis_id'] ?? null, 'jemaat_id' => $data['jemaat_id'] ?? null];
        } else {
            $wilayah = Wilayah::wilayahPencatat();
        }
        $data['klasis_id'] = $data['tingkat_sidang'] === 'Sinode' ? null : $wilayah['klasis_id'];
        $data['jemaat_id'] = $data['tingkat_sidang'] === 'Jemaat' ? $wilayah['jemaat_id'] : null;

        if ($request->hasFile('file_risalah')) {
            $data['file_risalah'] = $request->file('file_risalah')->store('risalah_sidang', 'privat');
        }

        $sudah = (bool) ($data['sudah_disahkan'] ?? false);
        unset($data['sudah_disahkan']);

        if ($lengkap) {
            if ($data['tingkat_sidang'] === 'Sinode') {
                $data['status_pengesahan'] = 'Berlaku';
                $data['catatan_pengesahan'] = null;
            } elseif ($sudah) {
                // Arsip keputusan yang sudah disahkan di luar sistem (surat pengesahan dicatat).
                $data['status_pengesahan'] = 'Disahkan';
                $data['diputuskan_oleh'] = Auth::id();
                $data['diputuskan_pada'] = now();
            } else {
                // Langsung diteruskan ke lembaga pengesah agar tidak perlu klik tambahan.
                $data['status_pengesahan'] = 'Diajukan';
                $data['diajukan_pada'] = now();
                $data['catatan_pengesahan'] = null;
            }
        } else {
            foreach (['jenis_sidang', 'nomor_keputusan', 'tempat_sidang', 'catatan_pengesahan'] as $kolom) {
                unset($data[$kolom]); // sebelum migrate di server
            }
        }

        $sidang = RisalahSidang::create($data);

        $pesan = match ($sidang->status_pengesahan) {
            'Diajukan' => 'Hasil sidang dicatat dan diteruskan ke '.$sidang->pengesah.' untuk disahkan.',
            'Disahkan' => 'Hasil sidang dicatat sebagai keputusan yang sudah disahkan.',
            'Berlaku' => 'Keputusan Sidang Sinode dicatat dan berlaku.',
            default => 'Hasil sidang dicatat.',
        };

        return back()->with('success', $pesan)->with('warning', $this->peringatanJenis($sidang));
    }

    /** Ajukan (ulang) hasil sidang ke lembaga pengesah; boleh sekaligus mengganti berkas/ringkasan. */
    public function ajukan(Request $request, RisalahSidang $sidang)
    {
        abort_unless(RisalahSidang::lengkap(), 404);
        Wilayah::pastikanRekaman($sidang);
        if (! in_array($sidang->status_pengesahan, ['Dicatat', 'Dikembalikan'], true)) {
            return back()->with('error', 'Hasil sidang ini tidak sedang menunggu diajukan.');
        }

        $data = $request->validate([
            'ringkasan_keputusan' => 'nullable|string',
            'file_risalah' => 'nullable|file|mimes:pdf|max:10240',
        ]);
        if ($request->hasFile('file_risalah')) {
            if ($sidang->file_risalah) {
                \App\Support\BerkasPrivat::hapus($sidang->file_risalah);
            }
            $sidang->file_risalah = $request->file('file_risalah')->store('risalah_sidang', 'privat');
        }
        if (filled($data['ringkasan_keputusan'] ?? null)) {
            $sidang->ringkasan_keputusan = $data['ringkasan_keputusan'];
        }

        $sidang->fill(['status_pengesahan' => 'Diajukan', 'diajukan_pada' => now()])->save();

        return back()->with('success', 'Hasil sidang diajukan ke '.$sidang->pengesah.'.');
    }

    /** MPK/MPS mengesahkan atau mengembalikan hasil sidang. */
    public function putuskan(Request $request, RisalahSidang $sidang)
    {
        abort_unless(RisalahSidang::lengkap(), 404);
        Wilayah::pastikan(static::bolehMengesahkan($sidang), 'Hanya '.($sidang->pengesah ?? 'lembaga berwenang').' yang dapat mengesahkan hasil sidang ini.');
        if ($sidang->status_pengesahan !== 'Diajukan') {
            return back()->with('error', 'Hasil sidang ini tidak sedang menunggu pengesahan.');
        }

        $data = $request->validate([
            'aksi' => 'required|in:sahkan,kembalikan',
            'catatan_pengesahan' => 'nullable|required_if:aksi,kembalikan|string|max:1000',
        ], ['catatan_pengesahan.required_if' => 'Tulis alasan pengembalian agar dapat diperbaiki.']);

        $sidang->fill([
            'status_pengesahan' => $data['aksi'] === 'sahkan' ? 'Disahkan' : 'Dikembalikan',
            'catatan_pengesahan' => $data['catatan_pengesahan'] ?? null,
            'diputuskan_oleh' => Auth::id(),
            'diputuskan_pada' => now(),
        ])->save();

        return back()->with('success', $data['aksi'] === 'sahkan'
            ? $sidang->nama_jenis.' disahkan '.$sidang->pengesah.'.'
            : 'Hasil sidang dikembalikan dengan catatan.');
    }

    public function destroy(RisalahSidang $sidang)
    {
        Wilayah::pastikanRekaman($sidang);
        if (RisalahSidang::lengkap() && $sidang->status_pengesahan === 'Disahkan' && ! Auth::user()->hasRole('Super Admin')) {
            return back()->with('error', 'Keputusan yang sudah disahkan tidak dapat dihapus. Hubungi Super Admin bila ada kekeliruan.');
        }

        if ($sidang->file_risalah) {
            \App\Support\BerkasPrivat::hapus($sidang->file_risalah);
        }
        $sidang->delete();

        return back()->with('success', 'Catatan sidang dihapus.');
    }

    /** Siapa yang mewakili lembaga pengesah untuk hasil sidang ini. */
    public static function bolehMengesahkan(RisalahSidang $sidang, $user = null): bool
    {
        $user ??= Auth::user();
        if (! $user) {
            return false;
        }

        return match ($sidang->tingkat_sidang) {
            'Jemaat' => $user->hasRole('Super Admin')
                || ($user->hasRole('Admin Klasis') && Wilayah::level() === 'klasis' && (int) Wilayah::klasisId() === (int) $sidang->klasis_id),
            'Klasis' => $user->hasAnyRole(self::PERAN_MPS),
            default => false,
        };
    }

    /** Lencana menu: hasil sidang yang menunggu pengesahan pengguna ini. */
    public static function jumlahMenunggu(): int
    {
        if (! RisalahSidang::lengkap()) {
            return 0;
        }

        return (new static())->antreanPengesahan()->count();
    }

    private function antreanPengesahan(): Builder
    {
        $user = Auth::user();
        $query = RisalahSidang::query()->where('status_pengesahan', 'Diajukan');

        $bolehKlasis = $user && $user->hasAnyRole(self::PERAN_MPS);
        $bolehJemaat = $user && $user->hasRole('Admin Klasis') && Wilayah::level() === 'klasis';
        $superAdmin = $user && $user->hasRole('Super Admin');

        return $query->where(function (Builder $q) use ($bolehKlasis, $bolehJemaat, $superAdmin) {
            $q->whereRaw('1 = 0');
            if ($bolehKlasis) {
                $q->orWhere('tingkat_sidang', 'Klasis');
            }
            if ($superAdmin) {
                $q->orWhere('tingkat_sidang', 'Jemaat');
            } elseif ($bolehJemaat) {
                $q->orWhere(fn ($j) => $j->where('tingkat_sidang', 'Jemaat')->where('klasis_id', Wilayah::klasisId()));
            }
        });
    }

    /** Pengingat jadwal sidang untuk wilayah pengguna (Rapat Kerja setahun sekali, Persidangan 5 tahun). */
    private function pengingat(): array
    {
        $level = Wilayah::level();
        if (! in_array($level, ['jemaat', 'klasis'], true)) {
            return [];
        }
        $tingkat = $level === 'jemaat' ? 'Jemaat' : 'Klasis';
        $kolom = $level === 'jemaat' ? 'jemaat_id' : 'klasis_id';
        $id = $level === 'jemaat' ? Wilayah::jemaatId() : Wilayah::klasisId();
        $dasar = RisalahSidang::where('tingkat_sidang', $tingkat)->where($kolom, $id);

        $raker = (clone $dasar)->where('jenis_sidang', 'Rapat Kerja')->max('tanggal_sidang');
        $sidang = (clone $dasar)->where('jenis_sidang', 'Persidangan')->max('tanggal_sidang');
        $catatan = [];
        $tahunRaker = $raker ? (int) substr((string) $raker, 0, 4) : null;
        if ($tahunRaker !== (int) now()->year) {
            $catatan[] = 'Rapat Kerja '.$tingkat.' tahun '.now()->year.' belum tercatat'.($tahunRaker ? ' (terakhir '.$tahunRaker.')' : '').'. Rapat Kerja dilaksanakan sekali setahun.';
        }
        if (! $sidang || (int) substr((string) $sidang, 0, 4) <= now()->year - 5) {
            $catatan[] = 'Persidangan '.$tingkat.' terakhir '.($sidang ? 'tahun '.substr((string) $sidang, 0, 4) : 'belum tercatat').'. Persidangan dilaksanakan sekali dalam 5 tahun.';
        }

        return $catatan;
    }

    private function peringatanJenis(RisalahSidang $sidang): ?string
    {
        if ($sidang->jenis_sidang === 'Persidangan Luar Biasa' && $sidang->tingkat_sidang === 'Jemaat') {
            return 'Ingat: Persidangan Jemaat Luar Biasa diadakan khusus untuk memilih Penatua dan Diaken (PP 1 Pasal 16 ayat 8). Proses pemilihannya dicatat di menu Pemilihan Majelis.';
        }
        if ($sidang->tingkat_sidang === 'Klasis' && $sidang->status_pengesahan === 'Diajukan' && $sidang->tanggal_sidang
            && now()->startOfDay()->gt($sidang->tanggal_sidang->copy()->addMonthsNoOverflow(RisalahSidang::BATAS_AJUKAN_BULAN))) {
            return 'Hasil sidang klasis seharusnya disampaikan ke MPS paling lambat 1 bulan sesudah sidang (PP 2 Pasal 3 ayat 11).';
        }

        return null;
    }

    /** Tingkat sidang yang boleh dicatat sesuai tingkat pengguna. */
    private function tingkatYangBoleh(): array
    {
        return match (Wilayah::level()) {
            'sinode' => ['Sinode', 'Klasis', 'Jemaat'],
            'klasis' => ['Klasis'],
            'jemaat' => ['Jemaat'],
            default  => [],
        };
    }

    public static function scopeBaca(Builder $query): void
    {
        $level = Wilayah::level();
        if ($level === 'sinode') {
            return;
        }
        if ($level === 'none') {
            $query->whereRaw('1 = 0');

            return;
        }

        $klasisId = Wilayah::klasisId();
        $jemaatId = Wilayah::jemaatId();

        $query->where(function (Builder $q) use ($level, $klasisId, $jemaatId) {
            $q->where('tingkat_sidang', 'Sinode')
              ->orWhere(fn ($k) => $k->where('tingkat_sidang', 'Klasis')->where('klasis_id', $klasisId));

            if ($level === 'klasis') {
                $q->orWhere(fn ($j) => $j->where('tingkat_sidang', 'Jemaat')->where('klasis_id', $klasisId));
            } else {
                $q->orWhere(fn ($j) => $j->where('tingkat_sidang', 'Jemaat')->where('jemaat_id', $jemaatId));
            }
        });
    }
}
