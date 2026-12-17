@extends('layouts.app')

@section('title', 'Laporan Triwulan Pelayanan')

@section('content')
@php
    $romawi = ['I', 'II', 'III', 'IV'];
@endphp
<div class="page-head">
    <div>
        <h2 class="page-title">Laporan Triwulan Pelayanan</h2>
        <p class="page-sub">Majelis Jemaat melapor ke MPK setiap triwulan termasuk statistik jemaat; MPK melapor ke MPS (PP No. 1 Pasal 8 ayat 4). Statistik terisi otomatis dari data anggota, sakramen, atestasi, dan pejabat.</p>
    </div>
</div>

@if($bolehBuat)
    <div class="card mb-5 {{ $wajib && $wajib->status !== 'Draft' && $wajib->status !== 'Dikembalikan' ? '' : 'border-amber-300' }}">
        <div class="card-body flex flex-wrap items-center justify-between gap-3">
            <div>
                <h3 class="font-semibold text-slate-900">Triwulan {{ $romawi[$twW - 1] }} {{ $tW }}</h3>
                <p class="text-sm text-slate-600">
                    @if(! $wajib) Belum dibuat. @else Status: <span class="{{ $wajib->kelas }}">{{ $wajib->status }}</span>. @endif
                    Diserahkan paling lambat {{ $batas->translatedFormat('d F Y') }}.
                </p>
            </div>
            @if($wajib)
                <a href="{{ route('admin.triwulan.show', $wajib) }}" class="btn-primary"><i data-lucide="file-pen"></i> {{ in_array($wajib->status, ['Draft', 'Dikembalikan']) ? 'Lanjutkan' : 'Buka' }}</a>
            @else
                <form method="POST" action="{{ route('admin.triwulan.buat') }}">
                    @csrf <input type="hidden" name="tahun" value="{{ $tW }}"><input type="hidden" name="triwulan" value="{{ $twW }}">
                    <button class="btn-primary"><i data-lucide="file-plus"></i> Buat laporan (statistik otomatis)</button>
                </form>
            @endif
        </div>
    </div>
@endif

@if($masuk->isNotEmpty())
    <div class="card overflow-hidden mb-5">
        <div class="p-4 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
            <h3 class="font-semibold text-slate-900">Laporan {{ $level === 'klasis' ? 'jemaat' : 'klasis' }} masuk</h3>
            <form method="GET" class="flex gap-2">
                <select name="triwulan" class="input" onchange="this.form.submit()">@foreach([1, 2, 3, 4] as $i)<option value="{{ $i }}" @selected($tw === $i)>Triwulan {{ $romawi[$i - 1] }}</option>@endforeach</select>
                <input type="number" name="tahun" value="{{ $tahun }}" class="input w-24" onchange="this.form.submit()">
            </form>
        </div>
        <div class="table-wrap">
            <table class="table-base">
                <thead><tr><th>{{ $level === 'klasis' ? 'Jemaat' : 'Klasis' }}</th><th>Status</th><th>Dikirim</th><th></th></tr></thead>
                <tbody>
                    @foreach($masuk as $m)
                        <tr>
                            <td class="font-medium">{{ $m->nama }}</td>
                            <td>@if($m->laporan && $m->laporan->status !== 'Draft')<span class="{{ $m->laporan->kelas }}">{{ $m->laporan->status === 'Dikirim' ? 'Perlu diperiksa' : $m->laporan->status }}</span>@else<span class="badge-netral">Belum dikirim</span>@endif</td>
                            <td class="text-sm text-slate-600">{{ optional(optional($m->laporan)->dikirim_pada)->translatedFormat('d M Y') ?? '–' }}</td>
                            <td class="text-right">@if($m->laporan && $m->laporan->status !== 'Draft')<a href="{{ route('admin.triwulan.show', $m->laporan) }}" class="btn-ghost btn-sm"><i data-lucide="chevron-right"></i></a>@endif</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif

@if($saya->isNotEmpty())
    <div class="card overflow-hidden">
        <div class="p-4 border-b border-slate-200"><h3 class="font-semibold text-slate-900">Arsip laporan</h3></div>
        <div class="table-wrap">
            <table class="table-base">
                <thead><tr><th>Periode</th><th>Status</th><th></th></tr></thead>
                <tbody>
                    @foreach($saya as $l)
                        <tr>
                            <td>{{ $l->nama_periode }}</td>
                            <td><span class="{{ $l->kelas }}">{{ $l->status }}</span></td>
                            <td class="text-right whitespace-nowrap">
                                <a href="{{ route('admin.triwulan.cetak', $l) }}" target="_blank" class="btn-ghost btn-sm" title="Cetak"><i data-lucide="printer"></i></a>
                                <a href="{{ route('admin.triwulan.show', $l) }}" class="btn-ghost btn-sm"><i data-lucide="chevron-right"></i></a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif
@endsection
