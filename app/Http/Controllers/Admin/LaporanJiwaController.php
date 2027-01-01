<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AnggotaJemaat;
use App\Models\Jemaat;
use App\Models\Klasis;
use App\Models\Setting;
use App\Support\Hitungan;
use App\Support\Wilayah;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Rekap jiwa per jemaat sebagai basis perhitungan kewajiban sentralisasi.
 * Hanya anggota Aktif berkategori "Anggota" yang dihitung; jemaat tamu dan keluarga pendeta
 * ditampilkan terpisah dan diberi tanda bila porsinya perlu ditinjau.
 */
class LaporanJiwaController extends Controller
{
    /** Porsi jiwa tidak dihitung (tamu + keluarga pendeta) yang dianggap perlu ditinjau. */
    public const AMBANG_PENGECUALIAN = 0.15;

    /** Jumlah pengecualian baru (90 hari) yang dianggap perlu ditinjau. */
    public const AMBANG_PENGECUALIAN_BARU = 5;

    public function index(Request $request)
    {
        $data = $this->data($request);
        $klasisList = Wilayah::isSinode() ? Klasis::orderBy('nama_klasis')->get(['id', 'nama_klasis']) : collect();

        return view('admin.laporan.jiwa.index', $data + compact('klasisList'));
    }

    public function cetak(Request $request)
    {
        $data = $this->data($request);
        $setting = Setting::first();

        [$jemaat, $klasis] = match (Wilayah::level()) {
            'jemaat' => [Jemaat::find(Wilayah::jemaatId()), null],
            'klasis' => [null, Klasis::find(Wilayah::klasisId())],
            default => [null, $request->filled('klasis_id') ? Klasis::find((int) $request->klasis_id) : null],
        };
        $kop = \App\Support\Kop::untuk($jemaat, $klasis);

        // Jemaat ditandatangani Ketua dan Sekretaris Majelis; klasis dan sinode oleh bidang yang menyusun dan yang memakai.
        $ttd = \App\Support\Kop::ttd($jemaat, $klasis);
        $penanda = $jemaat
            ? [['Mengetahui', 'Ketua '.$ttd['badan'], $ttd['ketua']], ['Disusun oleh', 'Sekretaris '.$ttd['badan'], $ttd['sekretaris']]]
            : array_map(fn ($p) => [...$p, \App\Support\Kop::pejabat($klasis ? 'klasis' : 'sinode', $p[1], $klasis?->id)],
                [['Mengetahui', 'Bidang Keuangan, Pembangunan dan Perbendaharaan'], ['Disusun oleh', 'Bidang Organisasi']]);

        return view('admin.laporan.jiwa.cetak', $data + compact('setting', 'kop', 'penanda'));
    }

    public function csv(Request $request)
    {
        $data = $this->data($request);
        $nama = 'rekap-jiwa-sentralisasi-'.now()->format('Ymd').'.csv';

        return response()->streamDownload(function () use ($data) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8
            fputcsv($out, \App\Support\Csv::baris(['Klasis', 'Jemaat', 'Status jemaat', 'KK dihitung', 'Jiwa dihitung', 'Sidi', 'Jemaat tamu', 'Jiwa keluarga pendeta', 'Keluarga pendeta', 'Porsi tidak dihitung (%)', 'Sumber angka', 'Catatan']), ';');
            foreach ($data['baris'] as $b) {
                fputcsv($out, \App\Support\Csv::baris([$b->klasis, $b->jemaat, $b->status, $b->kk, $b->jiwa, $b->sidi, $b->tamu, $b->keluarga_pendeta, $b->pendeta,
                    number_format($b->porsi * 100, 1, ',', ''), $b->manual ? 'Isian manual' : 'Data anggota', implode(' | ', $b->catatan)]), ';');
            }
            fclose($out);
        }, $nama, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function data(Request $request): array
    {
        $jemaatQuery = Jemaat::with('klasis:id,nama_klasis')->orderBy('klasis_id')->orderBy('nama_jemaat');
        Wilayah::scopeKolom($jemaatQuery, 'id', 'klasis_id');

        $klasisId = null;
        if (Wilayah::isSinode() && $request->filled('klasis_id')) {
            $klasisId = (int) $request->klasis_id;
            $jemaatQuery->where('klasis_id', $klasisId);
        }

        $jemaats = $jemaatQuery->get(['id', 'nama_jemaat', 'klasis_id', 'status_jemaat', 'jumlah_kk', 'jumlah_total_jiwa']);
        $ids = $jemaats->pluck('id')->all();
        $hitung = Hitungan::perJemaat($ids);

        // Keluarga pendeta yang pendetanya tidak (lagi) bertugas aktif di jemaat tersebut.
        $kpJanggal = AnggotaJemaat::query()
            ->join('pegawai', 'pegawai.id', '=', 'anggota_jemaat.pegawai_id')
            ->where('anggota_jemaat.kategori_keanggotaan', 'Keluarga Pendeta')
            ->where('anggota_jemaat.status_keanggotaan', 'Aktif')
            ->whereIn('anggota_jemaat.jemaat_id', $ids ?: [0])
            ->where(function ($q) {
                $q->whereColumn('pegawai.jemaat_id', '!=', 'anggota_jemaat.jemaat_id')
                  ->orWhereNull('pegawai.jemaat_id')
                  ->orWhere('pegawai.status_aktif', '!=', 'Aktif')
                  ->orWhereNotNull('pegawai.deleted_at');
            })
            ->groupBy('anggota_jemaat.jemaat_id')
            ->pluck(DB::raw('COUNT(*)'), 'anggota_jemaat.jemaat_id');

        // Keluarga pendeta tanpa pendeta terhubung (data lama / pendeta dihapus).
        $kpTanpaPendeta = AnggotaJemaat::where('kategori_keanggotaan', 'Keluarga Pendeta')->where('status_keanggotaan', 'Aktif')
            ->whereNull('pegawai_id')->whereIn('jemaat_id', $ids ?: [0])
            ->groupBy('jemaat_id')->pluck(DB::raw('COUNT(*)'), 'jemaat_id');

        $baruDikecualikan = AnggotaJemaat::where('kategori_keanggotaan', '!=', 'Anggota')->where('status_keanggotaan', 'Aktif')
            ->where('kategori_diubah_pada', '>=', now()->subDays(90))->whereIn('jemaat_id', $ids ?: [0])
            ->groupBy('jemaat_id')->pluck(DB::raw('COUNT(*)'), 'jemaat_id');

        $baris = $jemaats->map(function ($j) use ($hitung, $kpJanggal, $kpTanpaPendeta, $baruDikecualikan) {
            $h = $hitung->get($j->id) ?? Hitungan::kosong();
            $r = Hitungan::resmi($j, $h);
            [$manual, $jiwa, $kk] = [$r->manual, $r->jiwa, $r->kk];
            $tercatat = $jiwa + $h->tamu + $h->keluarga_pendeta;
            $porsi = $tercatat > 0 ? ($h->tamu + $h->keluarga_pendeta) / $tercatat : 0;

            $catatan = [];
            if ($manual) {
                $catatan[] = 'Angka dari isian manual data jemaat; data anggota belum diinput';
            }
            if ($porsi > self::AMBANG_PENGECUALIAN) {
                $catatan[] = 'Porsi tidak dihitung '.round($porsi * 100).'% (di atas '.round(self::AMBANG_PENGECUALIAN * 100).'%)';
            }
            if ($n = (int) ($kpJanggal[$j->id] ?? 0)) {
                $catatan[] = $n.' jiwa keluarga pendeta, pendetanya tidak bertugas aktif di jemaat ini';
            }
            if ($n = (int) ($kpTanpaPendeta[$j->id] ?? 0)) {
                $catatan[] = $n.' jiwa keluarga pendeta belum terhubung ke data pendeta';
            }
            if (($n = (int) ($baruDikecualikan[$j->id] ?? 0)) >= self::AMBANG_PENGECUALIAN_BARU) {
                $catatan[] = $n.' jiwa baru dikecualikan dalam 90 hari terakhir';
            }

            return (object) [
                'jemaat_id' => $j->id, 'jemaat' => $j->nama_jemaat, 'klasis' => $j->klasis->nama_klasis ?? '-', 'klasis_id' => $j->klasis_id,
                'status' => $j->status_jemaat, 'kk' => $kk, 'jiwa' => $jiwa, 'sidi' => $manual ? null : $h->sidi,
                'tamu' => $h->tamu, 'keluarga_pendeta' => $h->keluarga_pendeta, 'pendeta' => $h->pendeta,
                'porsi' => $porsi, 'manual' => $manual, 'catatan' => $catatan,
                // Tanda "tinjau" hanya untuk hal yang berpotensi mengurangi hitungan.
                'tinjau' => $porsi > self::AMBANG_PENGECUALIAN || ! empty($kpJanggal[$j->id]) || ! empty($kpTanpaPendeta[$j->id])
                    || (int) ($baruDikecualikan[$j->id] ?? 0) >= self::AMBANG_PENGECUALIAN_BARU,
            ];
        });

        $jumlah = fn ($rows) => (object) [
            'kk' => $rows->sum('kk'), 'jiwa' => $rows->sum('jiwa'), 'sidi' => $rows->sum('sidi'),
            'tamu' => $rows->sum('tamu'), 'keluarga_pendeta' => $rows->sum('keluarga_pendeta'), 'pendeta' => $rows->sum('pendeta'),
            'jemaat' => $rows->count(), 'tinjau' => $rows->where('tinjau', true)->count(),
        ];

        $perKlasis = $baris->groupBy('klasis')->map(fn ($rows) => ['baris' => $rows, 'jumlah' => $jumlah($rows)]);
        $total = $jumlah($baris);
        $filterInfo = $klasisId ? 'Klasis '.preg_replace('/^Klasis\s+/i', '', Klasis::whereKey($klasisId)->value('nama_klasis') ?? '-')
            : (Wilayah::level() === 'klasis' ? 'Klasis '.preg_replace('/^Klasis\s+/i', '', Klasis::whereKey(Wilayah::klasisId())->value('nama_klasis') ?? '-')
            : (Wilayah::level() === 'jemaat' ? 'Jemaat '.preg_replace('/^Jemaat\s+/i', '', $jemaats->first()->nama_jemaat ?? '-') : 'Seluruh wilayah'));

        $tahunMutasi = (int) $request->get('tahun', now()->year);
        $tahunMutasi = ($tahunMutasi >= 1900 && $tahunMutasi <= now()->year) ? $tahunMutasi : now()->year;
        $mutasi = Hitungan::mutasiWarga($ids, $tahunMutasi);

        return compact('baris', 'perKlasis', 'total', 'filterInfo', 'tahunMutasi', 'mutasi');
    }
}
