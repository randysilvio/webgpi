<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Jemaat;
use App\Models\JenisWadahKategorial;
use App\Models\Klasis;
use App\Models\WadahKategorialAnggaran;
use App\Models\WadahKategorialKegiatan;
use App\Models\WadahKategorialPengurus;
use App\Models\WadahKategorialProgramKerja;
use App\Support\Wadah;
use App\Support\Wilayah;
use Illuminate\Http\Request;

/**
 * Ringkasan wadah kategorial dalam wilayah pengguna untuk satu tahun:
 * anggota, pengurus, program, anggaran, kegiatan, dan hal yang perlu ditindaklanjuti.
 */
class WadahRingkasanController extends Controller
{
    public function index(Request $request)
    {
        [$klasisId, $jemaatId] = Wadah::wilayahDariRequest($request);
        $tahun = (int) ($request->tahun ?: now()->year);
        $daftarWadah = JenisWadahKategorial::tampil()->get();

        $kelompok = fn ($model, ?string $kolomTahun = null) => Wadah::saring($model::query(), $klasisId, $jemaatId)
            ->when($kolomTahun, fn ($q) => $kolomTahun === 'tanggal_mulai' ? $q->whereYear($kolomTahun, $tahun) : $q->where($kolomTahun, $tahun));

        $pengurus = $kelompok(WadahKategorialPengurus::class)->where('is_active', true)
            ->get(['id', 'jenis_wadah_id', 'tingkat', 'klasis_id', 'jemaat_id', 'jabatan', 'periode_selesai']);
        $program = $kelompok(WadahKategorialProgramKerja::class, 'tahun_program')
            ->selectRaw('jenis_wadah_id, COUNT(*) AS jumlah, SUM(status_pelaksanaan = 2) AS selesai, SUM(status_pelaksanaan = 1) AS berjalan')
            ->groupBy('jenis_wadah_id')->get()->keyBy('jenis_wadah_id');
        $anggaran = $kelompok(WadahKategorialAnggaran::class, 'tahun_anggaran')
            ->selectRaw("jenis_wadah_id,
                SUM(CASE WHEN jenis_anggaran = 'penerimaan' THEN jumlah_target ELSE 0 END) AS target_masuk,
                SUM(CASE WHEN jenis_anggaran = 'penerimaan' THEN jumlah_realisasi ELSE 0 END) AS real_masuk,
                SUM(CASE WHEN jenis_anggaran = 'pengeluaran' THEN jumlah_target ELSE 0 END) AS target_keluar,
                SUM(CASE WHEN jenis_anggaran = 'pengeluaran' THEN jumlah_realisasi ELSE 0 END) AS real_keluar")
            ->groupBy('jenis_wadah_id')->get()->keyBy('jenis_wadah_id');
        $kegiatan = $kelompok(WadahKategorialKegiatan::class, 'tanggal_mulai')
            ->selectRaw('jenis_wadah_id, COUNT(*) AS jumlah, COALESCE(SUM(jumlah_peserta),0) AS peserta')
            ->groupBy('jenis_wadah_id')->get()->keyBy('jenis_wadah_id');

        // Jemaat dalam cakupan yang belum punya Ketua aktif untuk tiap wadah.
        $jemaatCakupan = Wilayah::scopeKolom(Jemaat::query(), 'id', 'klasis_id')
            ->when($jemaatId, fn ($q) => $q->whereKey($jemaatId))
            ->when(! $jemaatId && $klasisId, fn ($q) => $q->where('klasis_id', $klasisId))
            ->pluck('nama_jemaat', 'id');
        $adaKetua = $pengurus->where('tingkat', 'jemaat')
            ->filter(fn ($p) => WadahKategorialPengurus::jabatanKetua($p->jabatan))
            ->map(fn ($p) => $p->jenis_wadah_id.':'.$p->jemaat_id)->unique()->flip();

        $baris = $daftarWadah->map(function ($w) use ($klasisId, $jemaatId, $pengurus, $program, $anggaran, $kegiatan, $jemaatCakupan, $adaKetua) {
            $tanpaKetua = $jemaatCakupan->filter(fn ($nama, $id) => ! isset($adaKetua[$w->id.':'.$id]));

            return (object) [
                'wadah' => $w,
                'anggota' => Wadah::statistik($w, $klasisId, $jemaatId),
                'pengurus' => $pengurus->where('jenis_wadah_id', $w->id)->count(),
                'kedaluwarsa' => $pengurus->where('jenis_wadah_id', $w->id)->filter(fn ($p) => $p->periode_selesai && $p->periode_selesai->lt(today()))->count(),
                'program' => $program[$w->id] ?? null,
                'anggaran' => $anggaran[$w->id] ?? null,
                'kegiatan' => $kegiatan[$w->id] ?? null,
                'tanpa_ketua' => $tanpaKetua,
                'jumlah_jemaat' => $jemaatCakupan->count(),
            ];
        });

        $klasisList = Wilayah::isSinode() ? Klasis::orderBy('nama_klasis')->get(['id', 'nama_klasis']) : collect();
        $jemaatList = match (true) {
            Wilayah::isSinode() && (bool) $request->klasis_id => Jemaat::where('klasis_id', $request->klasis_id)->orderBy('nama_jemaat')->get(['id', 'nama_jemaat']),
            Wilayah::level() === 'klasis' => Jemaat::where('klasis_id', Wilayah::klasisId())->orderBy('nama_jemaat')->get(['id', 'nama_jemaat']),
            default => collect(),
        };
        $namaWilayah = Wadah::namaWilayah($klasisId, $jemaatId);

        return view('admin.wadah.ringkasan', compact('baris', 'tahun', 'klasisList', 'jemaatList', 'namaWilayah'));
    }
}
