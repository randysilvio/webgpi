<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buku Kas Jemaat - {{ $jemaatAktif->nama_jemaat }}</title>
    <style>
        @media print {
            @page { size: 21.59cm 33cm; margin: 3cm 3cm 3cm 4cm; }
            body.p-8 { padding: 0 !important; max-width: none !important; }
            .avoid { page-break-inside: avoid; }
            body { font-family: "Times New Roman", Times, serif !important; color: black !important; background: white !important; }
            .print-btn { display: none !important; }
        }
        body { font-family: "Times New Roman", Times, serif; color: black; background: #f3f4f6; }
        table { width: 100%; border-collapse: collapse; margin-top: 1rem; }
        th, td { border: 1px solid black; padding: 4px 6px; font-size: 10.5px; }
        th { font-weight: bold; text-align: center; background-color: #f8f9fa; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .uppercase { text-transform: uppercase; }
        .font-bold { font-weight: bold; }
        .font-black { font-weight: 900; }
    </style>
    <link href="{{ \App\Support\Aset::url('css/cetak.css') }}" rel="stylesheet">
</head>
<body class="p-8 max-w-7xl mx-auto bg-white min-h-screen shadow-xl my-8 print:my-0 print:shadow-none">

    <button onclick="window.print()" class="print-btn fixed bottom-8 right-8 bg-blue-800 hover:bg-blue-900 text-white px-6 py-3 rounded-full shadow-2xl font-bold uppercase tracking-widest text-xs z-50 transition">
        <i class="fas fa-print mr-2"></i> Cetak Dokumen
    </button>

    {{-- KOP SURAT RESMI --}}
    <div class="mb-8"><x-kop-surat :kop="\App\Support\Kop::untuk($jemaatAktif)" /></div>

    {{-- JUDUL LAPORAN --}}
    <div class="text-center mb-6">
        <h3 class="text-lg font-black uppercase underline underline-offset-4 tracking-widest">Laporan Buku Kas Umum</h3>
        <p class="text-sm font-bold uppercase mt-1">Kategori Kas: {{ $kategori }}</p>
        <p class="text-xs font-bold uppercase mt-1">Bulan: {{ \Carbon\Carbon::create(null, (int) $bulan, 1)->translatedFormat('F') }} {{ $tahun }}</p>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 5%;">No. Urut</th>
                <th style="width: 12%;">Tanggal</th>
                <th style="width: 33%;">Uraian Transaksi</th>
                <th style="width: 10%;">Kode Ayat</th>
                <th style="width: 13%;">Terima (Rp)</th>
                <th style="width: 13%;">Keluar (Rp)</th>
                <th style="width: 14%;">Saldo (Rp)</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td colspan="6" class="text-right font-bold uppercase text-[10px] tracking-widest">Saldo Pindahan Per Akhir {{ \Carbon\Carbon::create(null, ($bulan == 1 ? 12 : $bulan - 1), 1)->translatedFormat('F') }} {{ $bulan == 1 ? $tahun - 1 : $tahun }}</td>
                <td class="text-right font-black">{{ number_format($saldoAwal, 0, ',', '.') }}</td>
            </tr>

            @forelse($transaksiBulanIni as $index => $trx)
            <tr>
                <td class="text-center">{{ $index + 1 }}.</td>
                <td class="text-center">{{ $trx->tanggal->format('d/m/Y') }}</td>
                <td class="uppercase">{{ $trx->uraian }}</td>
                <td class="text-center">{{ $trx->kode_ayat ?? '-' }}</td>
                <td class="text-right">{{ $trx->jenis_transaksi == 'Pemasukan' ? number_format($trx->nominal, 0, ',', '.') : '-' }}</td>
                <td class="text-right">{{ $trx->jenis_transaksi == 'Pengeluaran' ? number_format($trx->nominal, 0, ',', '.') : '-' }}</td>
                <td class="text-right font-bold">{{ number_format($trx->saldo_berjalan, 0, ',', '.') }}</td>
            </tr>
            @empty
            <tr><td colspan="7" class="text-center italic py-4 text-gray-500">Nihil / Tidak ada transaksi tercatat pada bulan ini.</td></tr>
            @endforelse
        </tbody>
        <tfoot>
            @php
                $totalMasuk = $transaksiBulanIni->where('jenis_transaksi', 'Pemasukan')->sum('nominal');
                $totalKeluar = $transaksiBulanIni->where('jenis_transaksi', 'Pengeluaran')->sum('nominal');
            @endphp
            <tr>
                <td colspan="4" class="text-right font-black uppercase text-[10px] tracking-widest">Jumlah Mutasi Bulan Ini</td>
                <td class="text-right font-black">{{ number_format($totalMasuk, 0, ',', '.') }}</td>
                <td class="text-right font-black">{{ number_format($totalKeluar, 0, ',', '.') }}</td>
                <td class="bg-gray-100"></td>
            </tr>
            <tr>
                <td colspan="6" class="text-right font-black uppercase tracking-widest border-t-2 border-black">Posisi Saldo Kas Akhir Per {{ date('t', strtotime("$tahun-$bulan-01")) }} {{ \Carbon\Carbon::create(null, (int) $bulan, 1)->translatedFormat('F') }} {{ $tahun }}</td>
                <td class="text-right font-black border-t-2 border-black">{{ number_format($saldoAkhir, 0, ',', '.') }}</td>
            </tr>
        </tfoot>
    </table>

    {{-- REKAPITULASI PER KODE AYAT (materi perhitungan, PP No. 5 Pasal 4 ayat 5) --}}
    @php
        $rekap = $transaksiBulanIni->groupBy(fn ($t) => trim((string) $t->kode_ayat) ?: '-')->map(fn ($g, $k) => [
            'kode' => $k,
            'uraian' => $g->first()->uraian,
            'masuk' => $g->where('jenis_transaksi', 'Pemasukan')->sum('nominal'),
            'keluar' => $g->where('jenis_transaksi', 'Pengeluaran')->sum('nominal'),
        ])->sortKeys(SORT_NATURAL);
    @endphp
    @if($rekap->count() > 1)
        <div class="avoid mt-6">
            <p class="font-bold text-xs uppercase">Rekapitulasi per kode ayat</p>
            <table>
                <thead><tr><th style="width: 14%;">Kode Ayat</th><th>Contoh Uraian</th><th style="width: 18%;">Terima (Rp)</th><th style="width: 18%;">Keluar (Rp)</th></tr></thead>
                <tbody>
                    @foreach($rekap as $r)
                        <tr><td class="text-center">{{ $r['kode'] }}</td><td>{{ $r['uraian'] }}</td><td class="text-right">{{ $r['masuk'] ? number_format($r['masuk'], 0, ',', '.') : '-' }}</td><td class="text-right">{{ $r['keluar'] ? number_format($r['keluar'], 0, ',', '.') : '-' }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    {{-- AREA TANDA TANGAN --}}
    <div class="mt-16 text-black break-inside-avoid avoid">
        <div class="grid grid-cols-2 gap-x-20 text-xs font-serif">
            <div class="text-center space-y-24">
                <div>
                    <p class="mb-1 font-bold">Mengetahui,</p>
                    <p class="font-black uppercase tracking-tight">Ketua Majelis Jemaat</p>
                </div>
                <div>
                    <p class="border-t border-black inline-block px-12 pt-1 font-black uppercase tracking-widest">{{ \App\Support\Kop::ttd($jemaatAktif)["ketua"]->nama ?? "(.........................................)" }}</p>
                </div>
            </div>
            <div class="text-center space-y-24">
                <div>
                    <p class="mb-1 italic">&nbsp;</p>
                    <p class="font-black uppercase tracking-tight">Bendahara Jemaat / Pemegang Kas</p>
                </div>
                <div>
                    <p class="border-t border-black inline-block px-12 pt-1 font-black uppercase tracking-widest">{{ \App\Support\Kop::pejabat('jemaat', 'Bendahara', null, $jemaatAktif->id)->nama ?? '(.........................................)' }}</p>
                </div>
            </div>
        </div>
        {{-- PP No. 5 Pasal 5 ayat 2: laporan bendahara jemaat rangkap lima. --}}
        <div class="mt-10 text-[11px] font-serif">
            <p class="font-bold">Tembusan:</p>
            <ol class="list-decimal ml-5">
                <li>Majelis Pekerja Klasis {{ preg_replace('/^Klasis\s+/i', '', $jemaatAktif->klasis->nama_klasis ?? '') }} (2 rangkap)</li>
                <li>Badan Pengawas Perbendaharaan lingkup Jemaat</li>
                <li>Badan Pengawas Perbendaharaan lingkup Klasis</li>
                <li>Arsip</li>
            </ol>
        </div>
    </div>
    
</body>
</html>