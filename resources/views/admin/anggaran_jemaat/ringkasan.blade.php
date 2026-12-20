@extends('layouts.app')

@section('title', 'APB Jemaat')

@section('content')
@php
    $berikut = $tahun + 1;
    $lencana = function ($apb) {
        return $apb ? '<span class="'.e($apb->kelas).'">'.e($apb->label).'</span>' : '<span class="text-xs text-slate-400">Belum disusun</span>';
    };
    $hitungStatus = function ($th) use ($status, $jemaat) {
        $hasil = ['Disahkan' => 0, 'Diajukan' => 0, 'Dikembalikan' => 0, 'Rancangan' => 0, 'Belum' => 0];
        foreach ($jemaat as $j) {
            $a = $status->get($j->id, collect())->get($th);
            $hasil[$a ? $a->status : 'Belum']++;
        }

        return $hasil;
    };
    $rekapIni = $hitungStatus($tahun);
    $rekapDepan = $hitungStatus($berikut);
@endphp

<div class="page-head">
    <div>
        <h2 class="page-title">APB Jemaat {{ $tahun }}</h2>
        <p class="page-sub">APBJ disusun Majelis Jemaat, ditetapkan Rapat Kerja Jemaat, lalu disahkan Majelis Pekerja Klasis (PP No. 5 Pasal 2 ayat 5). Pilih jemaat untuk melihat perhitungan anggarannya.</p>
    </div>
    <form method="GET" class="flex gap-2">
        <select name="tahun" onchange="this.form.submit()" class="input w-28">
            @for($i = now()->year + 1; $i >= now()->year - 5; $i--)<option value="{{ $i }}" @selected($tahun == $i)>{{ $i }}</option>@endfor
        </select>
    </form>
</div>

@unless($tersedia)
    <div class="alert alert-warning mb-5"><i data-lucide="info"></i><div>Fitur APB Jemaat memerlukan pembaruan database. Jalankan <code>php artisan migrate --force</code>.</div></div>
@endunless

<div class="grid gap-4 md:grid-cols-2 mb-5">
    @foreach([$tahun => $rekapIni, $berikut => $rekapDepan] as $th => $rk)
        <div class="card card-body">
            <p class="text-sm font-semibold text-slate-900">APBJ {{ $th }} · {{ $jemaat->count() }} jemaat</p>
            <div class="flex flex-wrap gap-2 mt-3 text-xs">
                <span class="badge-sukses">{{ $rk['Disahkan'] }} disahkan</span>
                <span class="badge-peringatan">{{ $rk['Diajukan'] }} menunggu MPK</span>
                <span class="badge-bahaya">{{ $rk['Dikembalikan'] }} dikembalikan</span>
                <span class="badge-netral">{{ $rk['Rancangan'] }} rancangan</span>
                <span class="badge-netral">{{ $rk['Belum'] }} belum disusun</span>
            </div>
        </div>
    @endforeach
</div>

@if($menunggu->isNotEmpty())
    <div class="card mb-5 overflow-hidden">
        <div class="px-5 py-3 border-b border-slate-200 bg-amber-50/60 text-sm font-semibold text-slate-800 flex items-center gap-2"><i data-lucide="inbox"></i> APBJ menunggu pengesahan MPK</div>
        <ul class="divide-y divide-slate-100">
            @foreach($menunggu as $j)
                @foreach($status->get($j->id, collect())->where('status', 'Diajukan') as $a)
                    <li class="px-5 py-3 flex flex-col md:flex-row md:items-center gap-2">
                        <div class="flex-1 text-sm">
                            <span class="font-medium text-slate-900">{{ $j->nama_jemaat }} · APBJ {{ $a->tahun }}</span>
                            <span class="text-xs text-slate-500 block">Keputusan Raker {{ $a->raker_nomor }}{{ $a->raker_tanggal ? ', '.$a->raker_tanggal->translatedFormat('d M Y') : '' }} · diajukan {{ $a->diajukan_pada?->translatedFormat('d M Y') }}</span>
                        </div>
                        <a href="{{ route('admin.anggaran-jemaat.index', ['jemaat_id' => $j->id, 'tahun' => $a->tahun - ($a->tahun > now()->year ? 1 : 0)]) }}" class="btn-light btn-sm"><i data-lucide="eye"></i> Periksa &amp; putuskan</a>
                    </li>
                @endforeach
            @endforeach
        </ul>
    </div>
@endif

<div class="card overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-slate-50 text-left text-xs text-slate-500">
                <tr>
                    <th class="px-4 py-3">Jemaat</th>
                    <th class="px-4 py-3">Klasis</th>
                    <th class="px-4 py-3">APBJ {{ $tahun }}</th>
                    <th class="px-4 py-3">APBJ {{ $berikut }}</th>
                    <th class="px-4 py-3 w-24"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($jemaat as $j)
                    @php
                        $st = $status->get($j->id, collect());
                    @endphp
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-2.5 text-slate-900">{{ $j->nama_jemaat }}</td>
                        <td class="px-4 py-2.5 text-slate-500">{{ $j->klasis->nama_klasis ?? '-' }}</td>
                        <td class="px-4 py-2.5">{!! $lencana($st->get($tahun)) !!}</td>
                        <td class="px-4 py-2.5">{!! $lencana($st->get($berikut)) !!}</td>
                        <td class="px-4 py-2.5 text-right"><a href="{{ route('admin.anggaran-jemaat.index', ['jemaat_id' => $j->id, 'tahun' => $tahun]) }}" class="btn-ghost btn-sm">Lihat</a></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-10 text-center text-slate-400">Tidak ada jemaat dalam wilayah Anda.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
