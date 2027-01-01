@extends('layouts.app')

@section('title', 'Panduan '.$buku['peran'])

@section('content')
@php $info = $buku['info']; $slug = \App\Support\Panduan::slug($buku['peran']); @endphp
<div class="page-head">
    <div>
        <a href="{{ route('admin.panduan.index') }}" class="text-xs font-semibold text-slate-500 hover:text-brand-700">&larr; Semua panduan</a>
        <h2 class="page-title">Panduan {{ $buku['peran'] }}</h2>
        <p class="page-sub">Jenjang {{ $info['jenjang'] }} · {{ $buku['jumlah'] }} menu. {{ $info['ringkas'] }}</p>
    </div>
    <a href="{{ route('admin.panduan.unduh', $slug) }}" class="btn-primary">Unduh PDF</a>
</div>

<div class="grid gap-6 lg:grid-cols-3">
    <div class="space-y-6 lg:col-span-2">
        <div class="card p-5">
            <h3 class="card-title mb-2">Tugas pokok di aplikasi</h3>
            <ul class="list-disc pl-5 space-y-1 text-sm text-slate-700">@foreach($info['tugas'] as $t)<li>{{ $t }}</li>@endforeach</ul>
            @if(! empty($info['catatan']))<div class="alert-info mt-4 text-sm">{{ $info['catatan'] }}</div>@endif
        </div>

        @foreach($buku['bagian'] as $b)
            <div class="card p-5">
                <h3 class="text-xs font-bold text-brand-700 mb-3">{{ $b['judul'] }}</h3>
                <div class="space-y-4">
                    @foreach($b['item'] as $m)
                        <div>
                            <p class="font-semibold text-slate-900">{{ $m['label'] }}
                                <span class="badge {{ $m['mode'] === 'Kelola' ? 'badge-sukses' : 'badge-netral' }} ml-1">{{ $m['mode'] === 'Kelola' ? 'Kelola' : 'Baca saja' }}</span></p>
                            @if($m['letak'] !== $m['label'])<p class="text-xs text-slate-500">Letak menu: {{ $m['letak'] }}</p>@endif
                            @if($m['tujuan'])<p class="text-sm text-slate-600 mt-0.5">{{ $m['tujuan'] }}</p>@endif
                            @if($m['langkah'])
                                <ol class="list-decimal pl-5 mt-1 space-y-0.5 text-sm text-slate-700">@foreach($m['langkah'] as $l)<li>{{ $l }}</li>@endforeach</ol>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>

    <div class="card p-5 self-start">
        <h3 class="card-title mb-3">Petunjuk umum</h3>
        <div class="space-y-4">
            @foreach($buku['umum'] as [$judul, $langkah])
                <div>
                    <p class="text-sm font-semibold text-slate-800">{{ $judul }}</p>
                    <ol class="list-decimal pl-5 mt-1 space-y-0.5 text-sm text-slate-700">@foreach($langkah as $l)<li>{{ $l }}</li>@endforeach</ol>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection
