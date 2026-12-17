@extends('layouts.app')

@section('title', 'Pemantauan Laporan Keuangan')

@section('content')
@php
    $label = ['tepat' => ['Sudah dilaporkan', 'badge-sukses'], 'menunggu' => ['Belum (batas tgl '.config('perbendaharaan.batas_laporan', 10).')', 'badge-peringatan'], 'terlambat' => ['Terlambat', 'badge-bahaya'], 'kosong' => ['Belum ada transaksi', 'badge-netral']];
@endphp
<div class="page-head">
    <div>
        <h2 class="page-title">Pemantauan Laporan Keuangan Bulanan</h2>
        <p class="page-sub">Laporan bulan {{ $bulanWajib->translatedFormat('F Y') }} wajib diserahkan paling lambat {{ config('perbendaharaan.batas_laporan', 10) }} {{ now()->translatedFormat('F Y') }} (PP No. 5 Pasal 5). Dianggap dilaporkan bila bendahara sudah menutup buku bulan itu.</p>
    </div>
    @if($level === 'sinode' && $klasisId)
        <a href="{{ route('admin.perbendaharaan.laporan.pemantauan') }}" class="btn-light"><i data-lucide="arrow-left"></i> Semua klasis</a>
    @endif
</div>

<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-5">
    @foreach($label as $kode => [$teks, $kelas])
        <div class="stat"><p class="stat-label">{{ $teks }}</p><p class="stat-value text-xl">{{ $ringkas[$kode] ?? 0 }}</p></div>
    @endforeach
</div>

<div class="card overflow-hidden">
    <div class="table-wrap">
        <table class="table-base">
            <thead>
                <tr>
                    <th>Buku kas</th>
                    <th>Ditutup sampai</th>
                    <th>Status {{ $bulanWajib->translatedFormat('F') }}</th>
                    <th>Transaksi terakhir</th>
                    @if($level === 'sinode' && ! $klasisId)<th>APB {{ $tahun }}</th>@endif
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach($baris as $b)
                    <tr>
                        <td class="font-medium text-slate-900">{{ $b['nama'] }}</td>
                        <td class="text-sm text-slate-600">{{ $b['sampai']?->translatedFormat('d M Y') ?? 'Belum pernah' }}</td>
                        <td><span class="{{ $label[$b['status']][1] }}">{{ $label[$b['status']][0] }}</span></td>
                        <td class="text-sm text-slate-600">{{ $b['terakhir'] ? \Carbon\Carbon::parse($b['terakhir'])->translatedFormat('d M Y') : '–' }}</td>
                        @if($level === 'sinode' && ! $klasisId)
                            <td>@if(isset($b['apb']))<span class="{{ $b['apb']->kelas }}">{{ $b['apb']->label }}</span>@else<span class="badge-netral">Belum disusun</span>@endif</td>
                        @endif
                        <td class="text-right whitespace-nowrap">
                            <a href="{{ $b['tautan'] }}" class="btn-ghost btn-sm" title="Buka buku kas"><i data-lucide="book-open"></i></a>
                            @if(! empty($b['rinci']))<a href="{{ $b['rinci'] }}" class="btn-ghost btn-sm" title="Lihat jemaat di klasis ini"><i data-lucide="list"></i></a>@endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
