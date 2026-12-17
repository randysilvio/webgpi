@extends('layouts.app')

@section('title', 'APB Jemaat')

@section('content')
@php
    $rp = fn ($n) => number_format((float) $n, 0, ',', '.');
    $namaBulan = \Carbon\Carbon::create(null, $sampai, 1)->translatedFormat('F');
    $tP = $hitung['total']['Pendapatan'];
    $tB = $hitung['total']['Belanja'];
    $apbAcuan = $hitung['apb'];
    $tahunDepan = $tahun + 1;
    $jemaatParam = request('jemaat_id') ? ['jemaat_id' => $jemaat->id] : [];
@endphp

<div class="page-head">
    <div>
        <h2 class="page-title">APB Jemaat {{ $tahun }} · {{ $jemaat->nama_jemaat }}</h2>
        <p class="page-sub">Disusun Majelis Jemaat, ditetapkan Rapat Kerja Jemaat, disahkan MPK. Realisasi diambil dari Buku Kas Jemaat menurut kode ayat/pasal (Tata Gereja Pasal 21; PP No. 5 Pasal 2–4).</p>
    </div>
    <form method="GET" class="flex flex-wrap gap-2 items-center">
        @if($jemaatList->isNotEmpty())
            <select name="jemaat_id" onchange="this.form.submit()" class="input w-56">
                <option value="">Semua jemaat</option>
                @foreach($jemaatList as $j)<option value="{{ $j->id }}" @selected($jemaat->id == $j->id)>{{ $j->nama_jemaat }}</option>@endforeach
            </select>
        @endif
        <select name="tahun" onchange="this.form.submit()" class="input w-28">
            @for($i = now()->year + 1; $i >= now()->year - 5; $i--)<option value="{{ $i }}" @selected($tahun == $i)>{{ $i }}</option>@endfor
        </select>
        <select name="sampai" onchange="this.form.submit()" class="input w-40" title="Realisasi sampai dengan bulan">
            @foreach(range(1, 12) as $m)<option value="{{ $m }}" @selected($sampai == $m)>s.d. {{ \Carbon\Carbon::create(null, $m, 1)->translatedFormat('F') }}</option>@endforeach
        </select>
    </form>
</div>

@unless($tersedia)
    <div class="alert alert-warning mb-5"><i data-lucide="info"></i><div>Fitur APB Jemaat memerlukan pembaruan database. Jalankan <code>php artisan migrate --force</code>.</div></div>
@endunless

<div class="grid gap-4 lg:grid-cols-2 mb-5">
    {{-- APBJ tahun berjalan --}}
    @include('admin.anggaran_jemaat._status', ['apbKartu' => $apb, 'judul' => 'APBJ '.$tahun, 'keterangan' => 'Dasar pelaksanaan anggaran tahun '.$tahun.'.'])
    {{-- Rancangan tahun berikut: dibahas & ditetapkan Raker Jemaat --}}
    @include('admin.anggaran_jemaat._status', ['apbKartu' => $berikut, 'judul' => 'APBJ '.$tahunDepan.' (tahun berikut)', 'keterangan' => 'Disusun Majelis Jemaat untuk dibahas dan ditetapkan Rapat Kerja Jemaat bersama perhitungan anggaran '.$tahun.' (PP No. 5 Pasal 4 ayat 6).'])
</div>

<div class="flex flex-wrap gap-2 mb-5">
    <a href="{{ route('admin.anggaran-jemaat.cetak', ['tahun' => $tahun, 'sampai' => $sampai] + $jemaatParam) }}" target="_blank" class="btn-light"><i data-lucide="printer"></i> Cetak perhitungan anggaran {{ $tahun }}</a>
    <a href="{{ route('admin.anggaran-jemaat.cetak', ['tahun' => $tahun, 'sampai' => $sampai, 'mode' => 'raker'] + $jemaatParam) }}" target="_blank" class="btn-light"><i data-lucide="presentation"></i> Cetak bahan Raker (perhitungan {{ $tahun }} + RAPBJ {{ $tahunDepan }})</a>
    <a href="{{ route('admin.keuangan-jemaat.index', ['tahun' => $tahun] + $jemaatParam) }}" class="btn-ghost"><i data-lucide="wallet-cards"></i> Buku Kas Jemaat</a>
</div>

@if($hitung['catatan'])
    <div class="alert alert-warning mb-4"><i data-lucide="info"></i><div>{{ $hitung['catatan'] }}</div></div>
@endif
@foreach($hitung['peringatan'] as $p)
    <div class="alert alert-danger mb-2"><i data-lucide="circle-alert"></i><div>{{ $p }}</div></div>
@endforeach

<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 my-5">
    <div class="stat"><p class="stat-label">Sisa kas awal {{ $tahun }}</p><p class="stat-value text-xl">Rp {{ $rp($hitung['saldo_awal']) }}</p></div>
    <div class="stat"><p class="stat-label">Pendapatan s.d. {{ $namaBulan }}</p><p class="stat-value text-xl text-emerald-700">Rp {{ $rp($tP['realisasi']) }}</p><p class="text-xs text-slate-500 mt-1">dari target Rp {{ $rp($tP['anggaran']) }}</p></div>
    <div class="stat"><p class="stat-label">Belanja s.d. {{ $namaBulan }}</p><p class="stat-value text-xl text-rose-700">Rp {{ $rp($tB['realisasi']) }}</p><p class="text-xs text-slate-500 mt-1">dari pagu Rp {{ $rp($tB['anggaran']) }}</p></div>
    <div class="stat"><p class="stat-label">Sisa kas</p><p class="stat-value text-xl {{ $hitung['saldo_akhir'] < 0 ? 'text-rose-700' : '' }}">Rp {{ $rp($hitung['saldo_akhir']) }}</p></div>
</div>

@if(! $apbAcuan)
    <div class="card card-body text-sm text-slate-500">
        Belum ada APBJ untuk tahun {{ $tahun }}.
        @if($bendahara && $tersedia)
            <a href="{{ route('admin.anggaran-jemaat.susun', ['tahun' => $tahun]) }}" class="text-brand-700 font-medium underline">Susun rancangan APBJ {{ $tahun }}</a>.
        @endif
    </div>
@else
    @foreach(['Pendapatan' => 'Ayat', 'Belanja' => 'Pasal'] as $jenis => $sebutan)
        <div class="card overflow-hidden mb-5">
            <div class="px-5 py-3 border-b border-slate-200 text-sm font-semibold text-slate-800">
                {{ $jenis === 'Pendapatan' ? 'I. Pendapatan' : 'II. Belanja' }}
                <span class="font-normal text-slate-500">· {{ $jenis === 'Pendapatan' ? 'target adalah batas minimal' : 'anggaran adalah batas maksimal' }} (PP No. 5 Pasal 3 ayat 3)</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 text-left text-xs text-slate-500">
                        <tr>
                            <th class="px-4 py-2 w-20">{{ $sebutan }}</th>
                            <th class="px-4 py-2">Uraian</th>
                            <th class="px-4 py-2 w-36 text-right">Anggaran</th>
                            <th class="px-4 py-2 w-36 text-right">Realisasi</th>
                            <th class="px-4 py-2 w-36 text-right">{{ $jenis === 'Pendapatan' ? 'Lebih / (kurang)' : 'Sisa / (lebih)' }}</th>
                            <th class="px-4 py-2 w-20 text-right">%</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 tabular-nums">
                        @forelse($hitung['baris'][$jenis] as $b)
                            @php
                                $nilaiSelisih = $jenis === 'Belanja' ? -$b->selisih : $b->selisih;
                                $buruk = $jenis === 'Belanja' ? ($b->melampaui || $b->tanpa_anggaran) : false;
                            @endphp
                            <tr class="{{ $buruk ? 'bg-rose-50' : '' }}">
                                <td class="px-4 py-2 text-slate-600">{{ $b->kode }}</td>
                                <td class="px-4 py-2 text-slate-900">{{ $b->uraian }}@if($b->keterangan)<span class="block text-xs text-slate-500">{{ $b->keterangan }}</span>@endif</td>
                                <td class="px-4 py-2 text-right">{{ $rp($b->anggaran) }}</td>
                                <td class="px-4 py-2 text-right">{{ $rp($b->realisasi) }}</td>
                                <td class="px-4 py-2 text-right {{ $nilaiSelisih < 0 ? 'text-rose-700' : 'text-slate-700' }}">{{ $nilaiSelisih < 0 ? '('.$rp(-$nilaiSelisih).')' : $rp($nilaiSelisih) }}</td>
                                <td class="px-4 py-2 text-right text-slate-500">{{ $b->persen !== null ? number_format($b->persen, 0, ',', '.') : '-' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-6 text-center text-slate-400">Tidak ada pos {{ strtolower($jenis) }}.</td></tr>
                        @endforelse
                        @foreach($hitung['luar'][$jenis] as $l)
                            <tr class="bg-amber-50/70">
                                <td class="px-4 py-2 text-slate-600">{{ $l->kode !== '' ? $l->kode : '—' }}</td>
                                <td class="px-4 py-2 text-slate-700">{{ $l->kode !== '' ? 'Kode tidak terdapat dalam APBJ' : 'Transaksi tanpa kode ayat/pasal' }} <span class="text-xs text-slate-500">({{ $l->banyak }} transaksi)</span></td>
                                <td class="px-4 py-2 text-right text-slate-400">-</td>
                                <td class="px-4 py-2 text-right">{{ $rp($l->realisasi) }}</td>
                                <td class="px-4 py-2"></td><td class="px-4 py-2"></td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-slate-50 font-semibold tabular-nums">
                        <tr>
                            <td colspan="2" class="px-4 py-2 text-right">Jumlah {{ strtolower($jenis) }}</td>
                            <td class="px-4 py-2 text-right">{{ $rp($hitung['total'][$jenis]['anggaran']) }}</td>
                            <td class="px-4 py-2 text-right">{{ $rp($hitung['total'][$jenis]['realisasi']) }}</td>
                            <td colspan="2"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    @endforeach
@endif
@endsection
