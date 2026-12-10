@extends('layouts.app')

@section('title', 'Rencana Anggaran')

@section('content')
@php
    $rp = fn ($n) => 'Rp '.number_format((float) $n, 0, ',', '.');
    $realPendapatan = $anggarans->where('mataAnggaran.jenis', 'Pendapatan')->sum('jumlah_realisasi');
    $realBelanja = $anggarans->where('mataAnggaran.jenis', 'Belanja')->sum('jumlah_realisasi');
@endphp

<div class="page-head">
    <div>
        <h2 class="page-title">Rencana Anggaran {{ $tahun }} · {{ \App\Support\BukuKas::nama($buku) }}</h2>
        <p class="page-sub">Target pendapatan & belanja beserta realisasinya dari Buku Kas.</p>
    </div>
    <div class="flex flex-wrap gap-2 items-center">
        <form method="GET" class="flex gap-2">
            @if($pilihanBuku = \App\Support\BukuKas::pilihan())
                <select name="klasis_id" onchange="this.form.submit()" class="input w-48">
                    @foreach($pilihanBuku as $id => $nama)
                        <option value="{{ $id }}" @selected((string) request('klasis_id') === (string) $id)>{{ $nama }}</option>
                    @endforeach
                </select>
            @endif
            <select name="tahun" onchange="this.form.submit()" class="input w-28">
                @for($i = now()->year + 1; $i >= now()->year - 5; $i--)
                    <option value="{{ $i }}" @selected($tahun == $i)>{{ $i }}</option>
                @endfor
            </select>
        </form>
        @if($bisaMengubah)
            <a href="{{ route('admin.perbendaharaan.anggaran.create', ['tahun' => $tahun]) }}" class="btn-primary">
                <i data-lucide="pencil"></i> {{ $anggarans->isEmpty() ? 'Susun anggaran '.$tahun : 'Ubah anggaran '.$tahun }}
            </a>
        @endif
    </div>
</div>

<div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-5">
    <div class="card card-body">
        <div class="text-sm text-slate-500">Pendapatan</div>
        <div class="text-xl font-bold text-emerald-700">{{ $rp($realPendapatan) }}</div>
        <div class="text-xs text-slate-500">dari target {{ $rp($totalPendapatan) }}</div>
    </div>
    <div class="card card-body">
        <div class="text-sm text-slate-500">Belanja</div>
        <div class="text-xl font-bold text-red-700">{{ $rp($realBelanja) }}</div>
        <div class="text-xs text-slate-500">dari rencana {{ $rp($totalBelanja) }}</div>
    </div>
    <div class="card card-body">
        <div class="text-sm text-slate-500">Saldo (realisasi)</div>
        <div class="text-xl font-bold {{ $realPendapatan - $realBelanja < 0 ? 'text-red-700' : 'text-slate-900' }}">{{ $rp($realPendapatan - $realBelanja) }}</div>
        <div class="text-xs text-slate-500">proyeksi {{ $rp($totalPendapatan - $totalBelanja) }}</div>
    </div>
</div>

<div class="card overflow-hidden">
    <div class="overflow-x-auto">
        <table class="table-base">
            <thead>
                <tr>
                    <th>Mata anggaran</th>
                    <th class="text-right">Target</th>
                    <th class="text-right">Realisasi</th>
                    <th class="w-48">Capaian</th>
                    @if($bisaMengubah)<th></th>@endif
                </tr>
            </thead>
            <tbody>
                @forelse($anggarans as $ang)
                    @php $persen = min(100, round($ang->persentase)); $pendapatan = optional($ang->mataAnggaran)->jenis === 'Pendapatan'; @endphp
                    <tr>
                        <td>
                            <div class="font-medium text-slate-900">{{ $ang->mataAnggaran->nama_mata_anggaran ?? '(mata anggaran dihapus)' }}</div>
                            <div class="text-xs text-slate-500 font-mono">{{ $ang->mataAnggaran->kode ?? '-' }}
                                <span class="badge {{ $pendapatan ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700' }} ml-1">{{ $ang->mataAnggaran->jenis ?? '' }}</span>
                            </div>
                        </td>
                        <td class="text-right font-mono whitespace-nowrap">{{ number_format($ang->jumlah_target, 0, ',', '.') }}</td>
                        <td class="text-right font-mono whitespace-nowrap">{{ number_format($ang->jumlah_realisasi, 0, ',', '.') }}</td>
                        <td>
                            <div class="flex items-center gap-2">
                                <div class="flex-1 h-2 rounded-full bg-slate-100 overflow-hidden">
                                    <div class="h-full {{ $pendapatan ? 'bg-emerald-500' : ($ang->persentase > 100 ? 'bg-red-500' : 'bg-amber-500') }}" style="width: {{ $persen }}%"></div>
                                </div>
                                <span class="text-xs w-10 text-right {{ !$pendapatan && $ang->persentase > 100 ? 'text-red-600 font-semibold' : 'text-slate-600' }}">{{ round($ang->persentase) }}%</span>
                            </div>
                        </td>
                        @if($bisaMengubah)
                            <td class="text-right">
                                @if($ang->jumlah_realisasi == 0)
                                    <form action="{{ route('admin.perbendaharaan.anggaran.destroy', $ang->id) }}" method="POST" onsubmit="return confirm('Hapus pos anggaran ini?');">
                                        @csrf @method('DELETE')
                                        <button class="btn-danger btn-sm" title="Hapus pos"><i data-lucide="trash-2"></i></button>
                                    </form>
                                @endif
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="py-12 text-center text-slate-500">
                            
                            Belum ada rencana anggaran untuk tahun {{ $tahun }}.
                            @if($bisaMengubah)
                                <div class="mt-3"><a href="{{ route('admin.perbendaharaan.anggaran.create', ['tahun' => $tahun]) }}" class="btn-primary btn-sm">Susun sekarang</a></div>
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
