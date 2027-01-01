@extends('layouts.app')

@section('title', 'Buku Panduan')

@section('content')
<div class="page-head">
    <div>
        <h2 class="page-title">Buku Panduan Pengguna</h2>
        <p class="page-sub">Panduan sesuai jenjang akun Anda. Daftar menu dan wewenang disusun otomatis dari hak akses aplikasi, jadi selalu sesuai dengan yang tampil setelah masuk. Unduh sebagai PDF (F4) untuk dicetak atau dibagikan saat pelatihan.</p>
    </div>
    <a href="{{ route('admin.panduan.unduh-semua') }}" class="btn-light">Unduh semua</a>
</div>

@if($milik->isNotEmpty())
    <div class="card p-5 mb-6 border-brand-200 bg-brand-50/40">
        <p class="text-sm text-slate-600 mb-3">Panduan untuk akun Anda</p>
        <div class="flex flex-wrap gap-3">
            @foreach($milik as $peran)
                <div class="flex items-center gap-2 rounded-xl bg-white ring-1 ring-brand-200 px-4 py-2">
                    <span class="font-semibold text-slate-900">{{ $peran }}</span>
                    <a href="{{ route('admin.panduan.lihat', \App\Support\Panduan::slug($peran)) }}" class="btn-ghost btn-sm">Baca</a>
                    <a href="{{ route('admin.panduan.unduh', \App\Support\Panduan::slug($peran)) }}" class="btn-primary btn-sm">PDF</a>
                </div>
            @endforeach
        </div>
    </div>
@endif

@if($impor)
    <div class="card p-5 mb-6">
        <h3 class="card-title mb-3">Cara dan urutan impor data</h3>
        <ol class="list-decimal pl-5 space-y-1 text-sm text-slate-700">@foreach($impor as $l)<li>{{ $l }}</li>@endforeach</ol>
    </div>
@endif

<div class="grid gap-6 lg:grid-cols-3">
    @foreach($perJenjang as $jenjang => $daftar)
        <div class="card p-5">
            <h3 class="card-title mb-1">Jenjang {{ $jenjang }}</h3>
            <p class="text-xs text-slate-500 mb-4">{{ count($daftar) }} peran</p>
            <div class="divide-y divide-slate-100">
                @foreach($daftar as $peran)
                    @php $info = \App\Support\Panduan::PERAN[$peran]; $slug = \App\Support\Panduan::slug($peran); @endphp
                    <div class="py-3">
                        <div class="flex items-center gap-2">
                            <p class="font-semibold text-slate-800 flex-1">{{ $peran }}</p>
                            <a href="{{ route('admin.panduan.lihat', $slug) }}" class="btn-ghost btn-sm" title="Baca di layar">Lihat</a>
                            <a href="{{ route('admin.panduan.unduh', $slug) }}" class="btn-light btn-sm" title="Unduh PDF">PDF</a>
                        </div>
                        <p class="text-xs text-slate-500 mt-1">{{ $info['ringkas'] }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    @endforeach
</div>
@endsection
