<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BukuSidang;
use App\Models\BukuSidangBagian;
use App\Models\Klasis;
use App\Models\RisalahSidang;
use App\Support\Akses;
use App\Support\BukuSidangTemplat;
use App\Support\Wilayah;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Buku hasil Rapat Kerja Klasis / Sidang Klasis.
 *
 * Alur sekretaris klasis (sedikit klik):
 *  1. Buat buku -> susunan bagian otomatis (disalin dari buku tahun lalu bila ada).
 *  2. Per bagian: unduh templat Word (sudah terisi data sistem, kertas F4) -> cetak & tandatangani
 *     -> pindai -> unggah PDF (cukup pilih berkas, langsung terkirim).
 *  3. "Susun Buku": peramban menggabungkan PDF sesuai urutan daftar isi, membuat halaman daftar isi,
 *     memberi nomor halaman (i, ii, ... lalu 1, 2, ...) dan menyimpannya ke server.
 *  4. "Tetapkan": buku dikunci, dicatat di Sidang & Keputusan (tingkat klasis), dan diajukan ke MPS untuk disahkan.
 */
class BukuSidangController extends Controller
{
    private const DISK = 'local';
    private const MAKS_KB = 51200; // 50 MB per berkas

    public function index()
    {
        $query = BukuSidang::with('klasis')->withCount([
            'bagian',
            'bagian as bagian_siap_count' => fn ($q) => $q->where(fn ($w) => $w->whereNotNull('file_pdf')->orWhere('daftar_isi', true)),
        ]);
        $this->scopeLihat($query);

        $daftarBuku = $query->orderByDesc('tahun')->orderByDesc('id')->paginate(15);
        $bolehBuat = Akses::bolehUbah('buku_sidang') && Wilayah::level() !== 'jemaat';

        return view('admin.buku_sidang.index', [
            'daftarBuku' => $daftarBuku,
            'bolehBuat' => $bolehBuat,
            'daftarKlasis' => $bolehBuat ? Wilayah::daftarKlasis() : collect(),
            'usulan' => $bolehBuat ? $this->usulanBukuBaru() : [],
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->aturanBuku() + [
            'klasis_id' => ['required', Rule::exists('klasis', 'id')],
        ]);
        Wilayah::pastikan(Wilayah::bolehKlasis($data['klasis_id']));

        $buku = DB::transaction(function () use ($data) {
            $buku = BukuSidang::create($data + ['status' => 'draft', 'created_by' => Auth::id()]);
            $buku->isiBagianAwal();

            return $buku;
        });

        return redirect()->route('admin.buku-sidang.show', $buku)
            ->with('success', 'Buku dibuat. Unduh templat tiap bagian, unggah PDF yang sudah ditandatangani, lalu tekan "Susun Buku".');
    }

    public function show(BukuSidang $buku)
    {
        $this->pastikanLihat($buku);
        $buku->load(['klasis', 'bagian', 'risalah']);

        return view('admin.buku_sidang.show', [
            'buku' => $buku,
            'bolehUbah' => $this->bolehUbah($buku),
            'bolehBuka' => $buku->final && $this->bolehKelola($buku),
        ]);
    }

    public function update(Request $request, BukuSidang $buku)
    {
        $this->pastikanUbah($buku);
        $buku->update($request->validate($this->aturanBuku()));

        return back()->with('success', 'Keterangan buku diperbarui. Templat yang diunduh sesudah ini memakai keterangan baru.');
    }

    public function destroy(BukuSidang $buku)
    {
        $this->pastikanUbah($buku);
        Storage::disk(self::DISK)->deleteDirectory($this->folder($buku));
        $buku->delete();

        return redirect()->route('admin.buku-sidang.index')->with('success', 'Buku (draf) dihapus.');
    }

    // ---------------------------------------------------------------- bagian

    public function bagianStore(Request $request, BukuSidang $buku)
    {
        $this->pastikanUbah($buku);
        $data = $request->validate($this->aturanBagian());

        // Bagian baru ditaruh di akhir kelompoknya (sebelum kelompok berikutnya).
        $urutanKelompok = ['sampul' => 0, 'depan' => 1, 'isi' => 2];
        $sesudah = $buku->bagian()->get()->filter(fn ($b) => $urutanKelompok[$b->kelompok] <= $urutanKelompok[$data['kelompok']])->max('urutan') ?? 0;
        $buku->bagian()->where('urutan', '>', $sesudah)->increment('urutan', 10);

        $buku->bagian()->create($data + ['urutan' => $sesudah + 5, 'sub' => $request->boolean('sub')]);
        $this->rapikanUrutan($buku);
        $this->bukuBerubah($buku);

        return back()->with('success', 'Bagian "'.$data['judul'].'" ditambahkan.');
    }

    public function bagianUpdate(Request $request, BukuSidangBagian $bagian)
    {
        $this->pastikanUbah($bagian->buku);
        $data = $request->validate($this->aturanBagian());
        $bagian->update($data + ['sub' => $request->boolean('sub')]);
        $this->bukuBerubah($bagian->buku);

        return back()->with('success', 'Bagian diperbarui.');
    }

    public function bagianGeser(Request $request, BukuSidangBagian $bagian)
    {
        $buku = $bagian->buku;
        $this->pastikanUbah($buku);
        $naik = $request->input('arah') === 'naik';

        $tetangga = $buku->bagian()
            ->where('urutan', $naik ? '<' : '>', $bagian->urutan)
            ->reorder('urutan', $naik ? 'desc' : 'asc')
            ->first();

        if ($tetangga) {
            [$a, $b] = [$bagian->urutan, $tetangga->urutan];
            $bagian->update(['urutan' => $b]);
            $tetangga->update(['urutan' => $a]);
            $this->bukuBerubah($buku);
        }

        return back();
    }

    public function bagianDestroy(BukuSidangBagian $bagian)
    {
        $this->pastikanUbah($bagian->buku);
        if ($bagian->file_pdf) {
            Storage::disk(self::DISK)->delete($bagian->file_pdf);
        }
        $bagian->delete();
        $this->bukuBerubah($bagian->buku);

        return back()->with('success', 'Bagian dihapus dari buku.');
    }

    /** Unggah PDF yang sudah disahkan. Jumlah halaman & ukuran kertas dibaca peramban; server menebak bila kosong. */
    public function unggah(Request $request, BukuSidangBagian $bagian)
    {
        $buku = $bagian->buku;
        $this->pastikanUbah($buku);
        abort_if($bagian->daftar_isi, 422, 'Halaman daftar isi dibuat otomatis oleh sistem.');

        $request->validate([
            'berkas' => 'required|file|mimes:pdf|max:'.self::MAKS_KB,
            'jumlah_halaman' => 'nullable|integer|min:1|max:5000',
            'catatan_ukuran' => 'nullable|string|max:255',
        ], [
            'berkas.mimes' => 'Berkas harus PDF. Simpan/ekspor dokumen yang sudah dipindai sebagai PDF.',
            'berkas.max' => 'Berkas melebihi 50 MB. Pindai ulang dengan resolusi 150–200 dpi.',
        ]);

        $file = $request->file('berkas');
        if ($bagian->file_pdf) {
            Storage::disk(self::DISK)->delete($bagian->file_pdf);
        }
        $path = $file->storeAs($this->folder($buku), 'bagian-'.$bagian->id.'-'.Str::random(6).'.pdf', self::DISK);

        $bagian->update([
            'file_pdf' => $path,
            'nama_file_asli' => Str::limit($file->getClientOriginalName(), 250, ''),
            'jumlah_halaman' => $request->integer('jumlah_halaman') ?: $this->hitungHalaman($file->getRealPath()),
            'catatan_ukuran' => $request->input('catatan_ukuran') ?: null,
            'diunggah_oleh' => Auth::id(),
            'diunggah_pada' => now(),
        ]);
        $this->bukuBerubah($buku);

        return back()->with('success', '"'.$bagian->judul.'" terunggah ('.($bagian->jumlah_halaman ?? '?').' halaman).');
    }

    public function hapusBerkas(BukuSidangBagian $bagian)
    {
        $this->pastikanUbah($bagian->buku);
        if ($bagian->file_pdf) {
            Storage::disk(self::DISK)->delete($bagian->file_pdf);
        }
        $bagian->update(['file_pdf' => null, 'nama_file_asli' => null, 'jumlah_halaman' => null, 'catatan_ukuran' => null]);
        $this->bukuBerubah($bagian->buku);

        return back()->with('success', 'Berkas "'.$bagian->judul.'" dihapus.');
    }

    public function berkas(BukuSidangBagian $bagian)
    {
        $buku = $bagian->buku;
        $this->pastikanLihat($buku);
        abort_unless($this->bolehLihatDraf($buku), 403);
        abort_unless($bagian->file_pdf && Storage::disk(self::DISK)->exists($bagian->file_pdf), 404);

        return Storage::disk(self::DISK)->response($bagian->file_pdf, Str::slug($bagian->judul).'.pdf', [
            'Content-Type' => 'application/pdf',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function templat(BukuSidangBagian $bagian, BukuSidangTemplat $templat)
    {
        $buku = $bagian->buku;
        $this->pastikanLihat($buku);
        abort_unless($bagian->kode_template && $templat->ada($bagian->kode_template), 404);

        $nama = sprintf('%02d-%s.doc', $buku->bagian->search(fn ($b) => $b->id === $bagian->id) + 1, Str::slug(Str::limit($bagian->judul, 60, '')));

        return response($templat->buat($bagian), 200, [
            'Content-Type' => 'application/msword; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$nama.'"',
        ]);
    }

    // ---------------------------------------------------------------- buku jadi

    /** Simpan hasil susunan peramban (satu PDF utuh). */
    public function simpanBuku(Request $request, BukuSidang $buku)
    {
        $this->pastikanUbah($buku);
        $request->validate([
            'buku' => 'required|file|mimes:pdf|max:'.(self::MAKS_KB * 4),
            'jumlah_halaman' => 'nullable|integer|min:1|max:10000',
        ]);

        if ($buku->file_buku) {
            Storage::disk(self::DISK)->delete($buku->file_buku);
        }
        $path = $request->file('buku')->storeAs($this->folder($buku), 'buku-'.now()->format('YmdHis').'.pdf', self::DISK);
        $buku->update([
            'file_buku' => $path,
            'jumlah_halaman_buku' => $request->integer('jumlah_halaman') ?: null,
            'disusun_pada' => now(),
        ]);

        return response()->json([
            'pesan' => 'Buku tersimpan di server ('.$buku->jumlah_halaman_buku.' halaman).',
            'unduh' => route('admin.buku-sidang.unduh', $buku),
        ]);
    }

    public function unduhBuku(BukuSidang $buku)
    {
        $this->pastikanLihat($buku);
        abort_unless($buku->final || $this->bolehLihatDraf($buku), 403);
        abort_unless($buku->file_buku && Storage::disk(self::DISK)->exists($buku->file_buku), 404, 'Buku belum disusun.');

        $nama = Str::slug('Buku Hasil '.$buku->judul).'.pdf';

        return Storage::disk(self::DISK)->response($buku->file_buku, $nama, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => (request()->boolean('unduh') ? 'attachment' : 'inline').'; filename="'.$nama.'"',
        ]);
    }

    /** Kunci buku, catat di Sidang & Keputusan tingkat klasis, dan ajukan ke MPS (PP 2 Pasal 3 ayat 11). */
    public function tetapkan(BukuSidang $buku)
    {
        $this->pastikanUbah($buku);
        $buku->load('bagian', 'klasis');

        $belum = $buku->bagian->reject->siap;
        if ($belum->isNotEmpty()) {
            return back()->with('error', 'Masih ada bagian tanpa berkas: '.$belum->pluck('judul')->implode(', ').'. Unggah atau hapus bagian tersebut.');
        }
        if (! $buku->file_buku || ! Storage::disk(self::DISK)->exists($buku->file_buku)) {
            return back()->with('error', 'Tekan "Susun Buku" terlebih dahulu sampai buku tersimpan di server.');
        }
        if (! $buku->disusun_pada) {
            return back()->with('error', 'Susunan atau berkas berubah sesudah buku disusun. Tekan "Susun Buku" sekali lagi.');
        }

        DB::transaction(function () use ($buku) {
            $publik = 'risalah_sidang/'.Str::slug('buku '.$buku->judul).'-'.$buku->id.'.pdf';
            Storage::disk(\App\Support\BerkasPrivat::DISK)->put($publik, Storage::disk(self::DISK)->get($buku->file_buku));

            $ringkasan = $buku->bagian->where('kelompok', 'isi')->where('sub', false)->pluck('judul')->implode("\n");
            $risalah = $buku->risalah ?? new RisalahSidang();
            if ($risalah->file_risalah && $risalah->file_risalah !== $publik) {
                \App\Support\BerkasPrivat::hapus($risalah->file_risalah);
            }
            $risalah->fill([
                'judul_sidang' => 'Buku Hasil '.$buku->judul,
                'tanggal_sidang' => ($buku->tanggal_selesai ?? $buku->tanggal_mulai ?? now())->toDateString(),
                'tingkat_sidang' => 'Klasis',
                'ringkasan_keputusan' => Str::limit($ringkasan, 60000, ''),
                'file_risalah' => $publik,
                'klasis_id' => $buku->klasis_id,
                'jemaat_id' => null,
            ]);
            if (RisalahSidang::lengkap()) {
                $risalah->fill([
                    'jenis_sidang' => $buku->jenis === 'Sidang Klasis' ? 'Persidangan' : 'Rapat Kerja',
                    'tempat_sidang' => $buku->tempat ? Str::limit($buku->tempat, 150, '') : null,
                    'status_pengesahan' => 'Diajukan',
                    'diajukan_pada' => now(),
                    'diputuskan_oleh' => null,
                    'diputuskan_pada' => null,
                    'catatan_pengesahan' => null,
                ]);
            }
            $risalah->save();

            $buku->update(['status' => 'final', 'risalah_sidang_id' => $risalah->id]);
        });

        return back()->with('success', 'Buku ditetapkan, dicatat di Sidang & Keputusan, dan diajukan ke MPS untuk disahkan. Jemaat dalam klasis kini dapat membacanya.');
    }

    public function bukaKembali(BukuSidang $buku)
    {
        $this->pastikanLihat($buku);
        Wilayah::pastikan($buku->final && $this->bolehKelola($buku));
        $buku->update(['status' => 'draft']);

        return back()->with('warning', 'Buku dibuka kembali untuk perbaikan. Catatan sidang lama tetap ada sampai buku ditetapkan ulang dan diajukan lagi ke MPS.');
    }

    // ---------------------------------------------------------------- bantuan

    private function aturanBuku(): array
    {
        return [
            'jenis' => ['required', Rule::in(array_keys(BukuSidang::JENIS))],
            'ke' => 'nullable|string|max:20',
            'tahun' => 'required|integer|min:2000|max:2100',
            'tahun_program' => 'required|integer|min:2000|max:2100',
            'tema' => 'nullable|string|max:255',
            'subtema' => 'nullable|string|max:255',
            'tempat' => 'nullable|string|max:255',
            'tanggal_mulai' => 'nullable|date',
            'tanggal_selesai' => 'nullable|date|after_or_equal:tanggal_mulai',
            'ditetapkan_di' => 'nullable|string|max:255',
            'nama_ketua' => 'nullable|string|max:255',
            'nipg_ketua' => 'nullable|string|max:30',
            'nama_sekretaris' => 'nullable|string|max:255',
            'nipg_sekretaris' => 'nullable|string|max:30',
        ];
    }

    private function aturanBagian(): array
    {
        return [
            'judul' => 'required|string|max:255',
            'kelompok' => ['required', Rule::in(array_keys(BukuSidangBagian::KELOMPOK))],
        ];
    }

    /** Nilai awal formulir buku baru, diambil dari buku terakhir klasis pengguna. */
    private function usulanBukuBaru(): array
    {
        $klasisId = Wilayah::level() === 'klasis' ? Wilayah::klasisId() : null;
        $lalu = BukuSidang::when($klasisId, fn ($q) => $q->where('klasis_id', $klasisId))->latest('tahun')->latest('id')->first();
        $klasis = $klasisId ? Klasis::find($klasisId) : null;
        $tahun = (int) now()->year;
        $ketua = $klasisId ? \App\Support\Kop::pejabat('klasis', 'Ketua', $klasisId) : null;
        $sekretaris = $klasisId ? \App\Support\Kop::pejabat('klasis', 'Sekretaris', $klasisId) : null;

        return [
            'klasis_id' => $klasisId,
            'jenis' => $lalu->jenis ?? 'Rakersis',
            'ke' => $lalu && $lalu->ke ? $this->romawiBerikut($lalu->ke) : '',
            'tahun' => $tahun,
            'tahun_program' => $tahun + 1,
            'tempat' => $klasis->pusat_klasis ?? $klasis->kabupaten_kota ?? $lalu->tempat ?? '',
            'ditetapkan_di' => $klasis->pusat_klasis ?? $lalu->ditetapkan_di ?? '',
            // Pimpinan rapat: Ketua & Sekretaris MPK dari Struktur Organisasi, atau dari buku sebelumnya.
            'nama_ketua' => $ketua->nama ?? $lalu->nama_ketua ?? '',
            'nipg_ketua' => $ketua->nipg ?? $lalu->nipg_ketua ?? '',
            'nama_sekretaris' => $sekretaris->nama ?? $lalu->nama_sekretaris ?? '',
            'nipg_sekretaris' => $sekretaris->nipg ?? $lalu->nipg_sekretaris ?? '',
        ];
    }

    private function romawiBerikut(string $romawi): string
    {
        $nilai = ['M' => 1000, 'CM' => 900, 'D' => 500, 'CD' => 400, 'C' => 100, 'XC' => 90, 'L' => 50, 'XL' => 40, 'X' => 10, 'IX' => 9, 'V' => 5, 'IV' => 4, 'I' => 1];
        $s = strtoupper(trim($romawi));
        if (ctype_digit($s)) {
            return (string) ((int) $s + 1);
        }
        if (! preg_match('/^[MDCLXVI]+$/', $s)) {
            return '';
        }
        $n = 0;
        for ($i = 0; $i < strlen($s); $i++) {
            $a = $nilai[$s[$i]];
            $b = $nilai[$s[$i + 1] ?? ''] ?? 0;
            $n += $a < $b ? -$a : $a;
        }
        $n++;
        $hasil = '';
        foreach ($nilai as $r => $v) {
            while ($n >= $v) {
                $hasil .= $r;
                $n -= $v;
            }
        }

        return $hasil;
    }

    /** Siapa melihat apa: sinode semua, klasis bukunya sendiri, jemaat hanya buku final klasisnya. */
    private function scopeLihat($query): void
    {
        match (Wilayah::level()) {
            'sinode' => null,
            'klasis' => $query->where('klasis_id', Wilayah::klasisId()),
            'jemaat' => $query->where('klasis_id', Wilayah::klasisId())->where('status', 'final'),
            default => $query->whereRaw('1 = 0'),
        };
    }

    private function pastikanLihat(BukuSidang $buku): void
    {
        $boleh = match (Wilayah::level()) {
            'sinode' => true,
            'klasis' => (int) $buku->klasis_id === Wilayah::klasisId(),
            'jemaat' => (int) $buku->klasis_id === Wilayah::klasisId() && $buku->final,
            default => false,
        };
        Wilayah::pastikan($boleh);
    }

    /** Berkas per bagian dan draf hanya untuk sinode & klasis pemilik. */
    private function bolehLihatDraf(BukuSidang $buku): bool
    {
        return in_array(Wilayah::level(), ['sinode', 'klasis'], true) && Wilayah::bolehKlasis($buku->klasis_id);
    }

    private function bolehKelola(BukuSidang $buku): bool
    {
        return Akses::bolehUbah('buku_sidang') && Wilayah::bolehKlasis($buku->klasis_id);
    }

    private function bolehUbah(BukuSidang $buku): bool
    {
        return ! $buku->final && $this->bolehKelola($buku);
    }

    private function pastikanUbah(BukuSidang $buku): void
    {
        $this->pastikanLihat($buku);
        Wilayah::pastikan($this->bolehKelola($buku));
        abort_if($buku->final, 403, 'Buku sudah ditetapkan. Buka kembali buku untuk mengubahnya.');
    }

    private function folder(BukuSidang $buku): string
    {
        return 'buku_sidang/'.$buku->id;
    }

    /** Susunan/berkas berubah: buku jadi lama tidak lagi sesuai, harus disusun ulang sebelum ditetapkan. */
    private function bukuBerubah(BukuSidang $buku): void
    {
        $buku->update(['disusun_pada' => null]);
    }

    private function rapikanUrutan(BukuSidang $buku): void
    {
        foreach ($buku->bagian()->get() as $i => $b) {
            $b->update(['urutan' => ($i + 1) * 10]);
        }
    }

    /** Tebakan jumlah halaman dari isi PDF (cadangan bila peramban tidak mengirim). */
    private function hitungHalaman(string $path): ?int
    {
        $isi = @file_get_contents($path);
        if ($isi === false) {
            return null;
        }
        if (preg_match_all('#/Type\s*/Pages\b[^>]*?/Count\s+(\d+)#s', $isi, $m)) {
            return max(array_map('intval', $m[1])) ?: null;
        }
        $n = preg_match_all('#/Type\s*/Page(?![s\w])#', $isi);

        return $n ?: null;
    }
}
