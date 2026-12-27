@extends('layouts.app')

@section('title', 'Realisasi Anggaran')

@push('styles')
    @include('layouts.partials.gaya-dokumen')
@endpush

@section('content')
@php
    $rp = fn ($n) => number_format((float) $n, 0, ',', '.');
    $pc = fn ($r, $t) => $t > 0 ? number_format($r / $t * 100, 0, ',', '.').'%' : '–';
    $bukuKlasis = ! empty($buku['klasis_id']);
    $ttd = \App\Support\Kop::ttd(null, $klasisBuku);
    $lingkup = $bukuKlasis ? 'klasis' : 'sinode';
    $bendahara = \App\Support\Kop::pejabat($lingkup, 'Bendahara', $buku['klasis_id'] ?: null);
    $ordonatur = $bukuKlasis ? null : \App\Support\Kop::pejabat('sinode', 'Wakil Ketua II');
    $tempat = $bukuKlasis ? ($klasisBuku->pusat_klasis ?? null) : 'Fakfak';
    $periode = ($sampai > 1 ? 'Januari – ' : '').\Carbon\Carbon::create($tahun, $sampai, 1)->translatedFormat('F').' '.$tahun;
    $adaLebih = $lra['baris']->contains('melampaui', true);
    $adaLuar = $lra['baris']->contains(fn ($b) => $b->di_luar && $b->jenis === 'Belanja' && $b->realisasi > 0);
    $param = array_filter(['klasis_id' => request('klasis_id'), 'tahun' => $tahun, 'sampai' => $sampai, 'rinci' => $rinci ? '1' : '0']);
@endphp
<div class="max-w-6xl mx-auto space-y-4">

    {{-- Panel kontrol --}}
    <div class="card card-body print:hidden flex flex-col lg:flex-row lg:items-end gap-3">
        <form method="GET" class="flex flex-wrap items-end gap-2 flex-1">
            @if($pilihanBuku = \App\Support\BukuKas::pilihan())
                <div><label class="label">Buku</label>
                    <select name="klasis_id" onchange="this.form.submit()" class="input w-52">
                        @foreach($pilihanBuku as $id => $nama)
                            <option value="{{ $id }}" @selected((string) request('klasis_id') === (string) $id)>{{ $nama }}</option>
                        @endforeach
                    </select></div>
            @endif
            <div><label class="label">Tahun</label>
                <select name="tahun" onchange="this.form.submit()" class="input w-28">
                    @for($i = now()->year + 1; $i >= now()->year - 5; $i--)
                        <option value="{{ $i }}" @selected($tahun == $i)>{{ $i }}</option>
                    @endfor
                </select></div>
            <div><label class="label">Sampai bulan</label>
                <select name="sampai" onchange="this.form.submit()" class="input w-36">
                    @foreach(range(1, 12) as $m)
                        <option value="{{ $m }}" @selected($sampai == $m)>{{ \Carbon\Carbon::create(null, $m, 1)->translatedFormat('F') }}</option>
                    @endforeach
                </select></div>
            <label class="flex items-center gap-2 text-sm text-slate-700 pb-2">
                <input type="hidden" name="rinci" value="0">
                <input type="checkbox" name="rinci" value="1" @checked($rinci) onchange="this.form.submit()" class="rounded border-slate-300"> Penjelasan rinci
            </label>
        </form>
        <div class="flex gap-2">
            <a href="{{ route('admin.perbendaharaan.laporan.realisasi', $param + ['export' => 'excel']) }}" class="btn-light">Excel</a>
            <button onclick="window.print()" class="btn-primary">Cetak</button>
        </div>
    </div>

    @if($lra['peringatan'])
        <div class="alert alert-warning print:hidden"><div>@foreach($lra['peringatan'] as $p)<p>{{ $p }}</p>@endforeach</div></div>
    @endif

    {{-- Dokumen --}}
    <div class="dokumen overflow-x-auto print:overflow-visible bg-white p-4 md:p-12 print:p-8 border border-slate-200 rounded-lg report-document text-black">
        <div class="mb-6"><x-kop-surat :kop="\App\Support\Kop::untuk(null, $klasisBuku)" /></div>

        <div class="text-center mb-6 font-serif">
            <h3 class="text-base font-bold uppercase">Realisasi Anggaran Pendapatan dan Belanja</h3>
            <p class="text-sm font-bold uppercase">{{ $ttd['badan'] }}</p>
            <p class="text-sm font-bold uppercase">{{ $periode }}</p>
            <p class="text-[11px] mt-1 italic">
                APB {{ $tahun }}: {{ $pengesahan->label }}@if($pengesahan->status === 'Disahkan' && $pengesahan->diputuskan_pada) ({{ $pengesahan->diputuskan_pada->translatedFormat('d F Y') }})@endif
            </p>
        </div>

        @foreach(['Pendapatan' => 'I. PENDAPATAN', 'Belanja' => 'II. BELANJA'] as $jenis => $judulJenis)
            <h4 class="text-xs font-bold mb-1 font-serif">{{ $judulJenis }}</h4>
            <table class="lra w-full mb-6">
                <thead>
                    <tr>
                        <th class="w-24">{{ $jenis === 'Pendapatan' ? 'AYAT' : 'PASAL' }}</th>
                        <th>URAIAN</th>
                        <th class="w-28">TARGET</th>
                        <th class="w-28">REALISASI</th>
                        <th class="w-12">%</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($lra['susunan'][$jenis] as $bagian)
                        @if($bagian['judul'])
                            <tr class="bagian">
                                <td>BAGIAN {{ $bagian['kode'] }}</td>
                                <td>{{ strtoupper($bagian['nama']) }}</td>
                                <td class="r">{{ $rp($bagian['target']) }}</td>
                                <td class="r">{{ $rp($bagian['realisasi']) }}</td>
                                <td class="c">{{ $pc($bagian['realisasi'], $bagian['target']) }}</td>
                            </tr>
                        @endif
                        @php
                            $kelompok = collect();
                            if ($bagian['baris']) { $kelompok->push(['pos' => null, 'baris' => $bagian['baris']]); }
                            foreach ($bagian['pos'] as $p) { $kelompok->push(['pos' => $p, 'baris' => $p['baris']]); }
                        @endphp
                        @foreach($kelompok as $k)
                            @if($k['pos'] && $k['pos']['judul'])
                                <tr class="pos">
                                    <td>POS {{ $k['pos']['kode'] }}</td>
                                    <td>{{ strtoupper($k['pos']['nama']) }}</td>
                                    <td class="r">{{ $rp($k['pos']['target']) }}</td>
                                    <td class="r">{{ $rp($k['pos']['realisasi']) }}</td>
                                    <td class="c">{{ $pc($k['pos']['realisasi'], $k['pos']['target']) }}</td>
                                </tr>
                            @endif
                            @foreach($k['baris'] as $b)
                                <tr class="{{ $b->melampaui ? 'lebih' : '' }}">
                                    <td class="font-mono">{{ $b->kode ?: '–' }}</td>
                                    <td>
                                        {{ $b->nama }}
                                        @if($b->di_luar)<span class="ket">(di luar anggaran)</span>@endif
                                        @if($b->otomatis)<span class="ket">(saldo Buku Kas per 31 Desember {{ $tahun - 1 }})</span>@endif
                                    </td>
                                    <td class="r">{{ $b->pm ? 'PM' : ($b->di_luar ? '–' : $rp($b->target)) }}</td>
                                    <td class="r">{{ $rp($b->realisasi) }}</td>
                                    <td class="c">{{ $b->persen !== null ? number_format($b->persen, 0, ',', '.').'%' : '–' }}{{ $b->melampaui ? '*' : '' }}</td>
                                </tr>
                                @if($rinci && ($b->catatan || $b->rincian))
                                    <tr class="penjelasan">
                                        <td></td>
                                        <td colspan="4">
                                            @if($b->catatan)<div>{{ $b->catatan }}</div>@endif
                                            @if($b->rincian)
                                                <div class="rincian">
                                                    @foreach($b->rincian as $i => $x)
                                                        <span>{{ $i + 1 }}. {{ $x['nama'] }} — Rp {{ $rp($x['jumlah']) }}@if($x['bulan'] > 1) ({{ $x['bulan'] }} bulan)@endif</span>
                                                    @endforeach
                                                </div>
                                            @endif
                                        </td>
                                    </tr>
                                @endif
                            @endforeach
                        @endforeach
                    @empty
                        <tr><td colspan="5" class="c italic">Belum ada anggaran maupun transaksi.</td></tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="2" class="r">JUMLAH {{ strtoupper($jenis) }}</td>
                        <td class="r">{{ $rp($lra['total'][$jenis]['target']) }}</td>
                        <td class="r">{{ $rp($lra['total'][$jenis]['realisasi']) }}</td>
                        <td class="c">{{ $pc($lra['total'][$jenis]['realisasi'], $lra['total'][$jenis]['target']) }}</td>
                    </tr>
                </tfoot>
            </table>
        @endforeach

        {{-- Rekapitulasi --}}
        <div class="avoid">
            <h4 class="text-xs font-bold mb-1 font-serif">III. REKAPITULASI</h4>
            <table class="lra w-full mb-2">
                <thead><tr><th class="w-24">BAGIAN</th><th>URAIAN</th><th class="w-28">TARGET</th><th class="w-28">REALISASI</th><th class="w-12">%</th></tr></thead>
                <tbody>
                    @foreach(['Pendapatan', 'Belanja'] as $jenis)
                        <tr class="pos"><td colspan="5">{{ strtoupper($jenis) }}</td></tr>
                        @foreach($lra['rekap'][$jenis] as $r)
                            <tr>
                                <td>{{ $r['kode'] ?: '–' }}</td>
                                <td>{{ $r['nama'] ? strtoupper($r['nama']) : 'LAIN-LAIN' }}</td>
                                <td class="r">{{ $rp($r['target']) }}</td>
                                <td class="r">{{ $rp($r['realisasi']) }}</td>
                                <td class="c">{{ $pc($r['realisasi'], $r['target']) }}</td>
                            </tr>
                        @endforeach
                        <tr class="bagian"><td colspan="2" class="r">TOTAL {{ strtoupper($jenis) }}</td>
                            <td class="r">{{ $rp($lra['total'][$jenis]['target']) }}</td><td class="r">{{ $rp($lra['total'][$jenis]['realisasi']) }}</td>
                            <td class="c">{{ $pc($lra['total'][$jenis]['realisasi'], $lra['total'][$jenis]['target']) }}</td></tr>
                    @endforeach
                </tbody>
            </table>
            <table class="lra w-full mb-6">
                <tbody>
                    <tr><td>Pendapatan</td><td class="r w-40">{{ $rp($lra['total']['Pendapatan']['realisasi']) }}</td></tr>
                    <tr><td>Belanja</td><td class="r">{{ $rp($lra['total']['Belanja']['realisasi']) }}</td></tr>
                    <tr class="bagian"><td>Saldo per {{ $lra['akhir']->translatedFormat('d F Y') }}</td><td class="r">{{ $rp($lra['total']['saldo']) }}</td></tr>
                </tbody>
            </table>
        </div>

        @if($lra['titipan']->isNotEmpty())
            <div class="avoid">
                <h4 class="text-xs font-bold mb-1 font-serif">IV. PERHITUNGAN DANA TITIPAN (URUSAN KAS DAN PERHITUNGAN)</h4>
                <table class="lra w-full mb-6">
                    <thead><tr><th>URAIAN</th><th class="w-28">DITERIMA</th><th class="w-28">DISETOR</th><th class="w-28">BELUM DISETOR</th></tr></thead>
                    <tbody>
                        @foreach($lra['titipan'] as $t)
                            <tr class="{{ $t['sisa'] > 0 ? 'lebih' : '' }}"><td>{{ $t['nama'] }}</td><td class="r">{{ $rp($t['terima']) }}</td><td class="r">{{ $rp($t['setor']) }}</td><td class="r">{{ $rp($t['sisa']) }}</td></tr>
                        @endforeach
                    </tbody>
                    <tfoot><tr><td class="r">JUMLAH</td><td class="r">{{ $rp($lra['titipan']->sum('terima')) }}</td><td class="r">{{ $rp($lra['titipan']->sum('setor')) }}</td><td class="r">{{ $rp($lra['titipan']->sum('sisa')) }}</td></tr></tfoot>
                </table>
            </div>
        @endif

        @if($adaLebih || $adaLuar)
            <p class="text-[10px] italic mb-4 font-serif">
                @if($adaLebih)* Realisasi melampaui anggaran. @endif
                Anggaran belanja merupakan batas maksimal; penyimpangan dituangkan dalam perubahan anggaran (PP No. 5 Pasal 3 ayat 3–4).
            </p>
        @endif

        {{-- Tanda tangan (PP No. 5 Pasal 1 ayat 5 & 8) --}}
        <div class="mt-8 font-serif text-xs avoid">
            <p class="text-right mb-2">{{ $tempat ?: '..................' }}, {{ now()->translatedFormat('d F Y') }}</p>
            <div class="grid {{ $ordonatur !== null || ! $bukuKlasis ? 'grid-cols-3' : 'grid-cols-2' }} gap-6 text-center">
                <div>
                    <p>Mengetahui,</p>
                    <p class="font-bold">{{ $ttd['sebutan_ketua'] }} {{ $ttd['badan'] }}</p>
                    <p class="italic">(Otorisator)</p>
                    <p class="mt-16 font-bold underline">{{ $ttd['ketua']->nama ?? '(.....................................)' }}</p>
                    @if($ttd['ketua']->nipg ?? null)<p>NIPG. {{ $ttd['ketua']->nipg }}</p>@endif
                </div>
                @unless($bukuKlasis)
                    <div>
                        <p>&nbsp;</p>
                        <p class="font-bold">Wakil Ketua II {{ $ttd['badan'] }}</p>
                        <p class="italic">(Ordonatur)</p>
                        <p class="mt-16 font-bold underline">{{ $ordonatur->nama ?? '(.....................................)' }}</p>
                        @if($ordonatur->nipg ?? null)<p>NIPG. {{ $ordonatur->nipg }}</p>@endif
                    </div>
                @endunless
                <div>
                    <p>&nbsp;</p>
                    <p class="font-bold">Bendahara {{ $bukuKlasis ? 'Klasis' : 'Sinode' }}</p>
                    <p>&nbsp;</p>
                    <p class="mt-16 font-bold underline">{{ $bendahara->nama ?? '(.....................................)' }}</p>
                    @if($bendahara->nipg ?? null)<p>NIPG. {{ $bendahara->nipg }}</p>@endif
                </div>
            </div>

            <div class="mt-8 text-[11px]">
                <p class="font-bold">Tembusan:</p>
                <ol class="list-decimal ml-5">
                    @if($bukuKlasis)
                        <li>Majelis Pekerja Sinode GPI di Papua</li>
                        <li>Badan Pengawas Perbendaharaan lingkup Sinode</li>
                        <li>Badan Pengawas Perbendaharaan lingkup Klasis {{ preg_replace('/^Klasis\s+/i', '', $klasisBuku->nama_klasis ?? '') }}</li>
                    @else
                        <li>Badan Pengawas Perbendaharaan lingkup Sinode</li>
                        <li>Majelis Pekerja Klasis se-GPI di Papua (sebagai informasi)</li>
                    @endif
                    <li>Arsip</li>
                </ol>
            </div>
        </div>

        <div class="mt-8 text-[8px] italic text-slate-500 hidden print:block border-t border-slate-300 pt-1 text-right">
            SIM GPI Papua · dicetak {{ now()->format('d/m/Y H:i') }}
        </div>
    </div>
</div>

<style>
    .lra { border-collapse: collapse; font-family: "Times New Roman", Times, serif; font-size: 11px; }
    .lra th, .lra td { border: 1px solid #000; padding: 3px 5px; vertical-align: top; }
    .lra th { background: #f1f5f9; text-align: center; font-weight: bold; }
    .lra .r { text-align: right; white-space: nowrap; }
    .lra .c { text-align: center; white-space: nowrap; }
    .lra tr.bagian td { font-weight: bold; background: #f8fafc; }
    .lra tr.pos td { font-weight: bold; }
    .lra tr.lebih td { color: #b91c1c; }
    .lra tr.penjelasan td { border-top: 0; font-size: 10px; font-style: italic; color: #334155; }
    .lra tr.penjelasan .rincian { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); column-gap: 12px; }
    .lra tfoot td { font-weight: bold; background: #f1f5f9; }
    .lra .ket { font-style: italic; color: #64748b; font-size: 10px; }
    @media print {
        @page { size: 21.59cm 33cm; margin: 3cm 3cm 3cm 4cm; }
        body { background: white !important; }
        aside, header, footer, .print\:hidden { display: none !important; }
        main { margin: 0 !important; padding: 0 !important; width: 100% !important; }
        .flex-1 { margin-left: 0 !important; }
        .report-document { box-shadow: none !important; border: none !important; width: 100% !important; padding: 0 !important; }
        .lra { font-size: 10px; }
        .lra thead { display: table-header-group; }
        .lra tr, .avoid { page-break-inside: avoid; }
    }
</style>
@endsection
