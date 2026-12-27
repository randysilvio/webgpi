@extends('layouts.app')
@section('title', 'Anggota Wadah')
@section('content')
@php
    $n = fn ($x) => number_format((int) $x, 0, ',', '.');
@endphp
<div class="space-y-6">
    <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
        <div>
            <h1 class="page-title">Anggota {{ $wadah?->nama_wadah ?? 'Wadah' }}</h1>
            <p class="text-sm text-slate-500 mt-1">
                {{ $wadah?->nama_lengkap }}@if($wadah) · {{ $wadah->syarat }}@endif ·
                otomatis dari data anggota jemaat aktif. Untuk menambah anggota, lengkapi data jemaatnya.
            </p>
        </div>
        @if($wadah)
            <a href="{{ route('admin.wadah.anggota.csv', request()->query() + ['jenis_wadah_id' => $wadah->id]) }}" class="btn-light">Unduh CSV</a>
        @endif
    </div>

    @if($statistik)
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="stat"><p class="stat-label">Anggota dihitung</p><p class="stat-value">{{ $n($statistik['total']) }}</p></div>
            <div class="stat"><p class="stat-label">Laki-laki / perempuan</p><p class="stat-value">{{ $n($statistik['laki']) }} <span class="text-slate-300">/</span> {{ $n($statistik['perempuan']) }}</p></div>
            <div class="stat"><p class="stat-label">Sudah sidi</p><p class="stat-value">{{ $n($statistik['sidi']) }}</p></div>
            <div class="stat"><p class="stat-label">Dilayani, tidak dihitung</p><p class="stat-value text-amber-700">{{ $n($statistik['dilayani_lain']) }}</p><p class="text-xs text-slate-500 mt-1">jemaat tamu & keluarga pendeta</p></div>
        </div>
    @endif

    <div class="card card-body">
        <form method="GET" class="grid sm:grid-cols-2 lg:grid-cols-6 gap-3">
            <select name="jenis_wadah_id" class="input" onchange="this.form.submit()">
                @foreach($daftarWadah as $w)<option value="{{ $w->id }}" @selected($wadah?->id === $w->id)>{{ $w->nama_wadah }}</option>@endforeach
            </select>
            @if($klasisList->isNotEmpty())
                <select name="klasis_id" class="input" onchange="this.form.jemaat_id && (this.form.jemaat_id.value = ''); this.form.submit()">
                    <option value="">Semua klasis</option>
                    @foreach($klasisList as $k)<option value="{{ $k->id }}" @selected(request('klasis_id') == $k->id)>{{ $k->nama_klasis }}</option>@endforeach
                </select>
            @endif
            @if($jemaatList->isNotEmpty())
                <select name="jemaat_id" class="input" onchange="this.form.submit()">
                    <option value="">Semua jemaat</option>
                    @foreach($jemaatList as $j)<option value="{{ $j->id }}" @selected(request('jemaat_id') == $j->id)>{{ $j->nama_jemaat }}</option>@endforeach
                </select>
            @endif
            <select name="kategori" class="input" onchange="this.form.submit()">
                <option value="">Semua yang dilayani</option>
                <option value="dihitung" @selected(request('kategori') === 'dihitung')>Hanya yang dihitung</option>
                <option value="lain" @selected(request('kategori') === 'lain')>Tamu & keluarga pendeta</option>
            </select>
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari nama" class="input lg:col-span-2">
        </form>
    </div>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="bg-slate-50/80 border-b border-slate-200 text-xs font-semibold text-slate-500">
                        <th class="px-5 py-2.5">Nama</th>
                        <th class="px-5 py-2.5">Jemaat</th>
                        <th class="px-5 py-2.5">Jenis kelamin</th>
                        <th class="px-5 py-2.5 text-right">Usia</th>
                        <th class="px-5 py-2.5">Sidi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse($anggota ?? [] as $a)
                        <tr>
                            <td class="px-5 py-2.5">
                                @if(\App\Support\Akses::boleh('anggota'))<a href="{{ route('admin.anggota-jemaat.show', $a->id) }}" class="font-medium text-slate-900 hover:text-brand-700">{{ $a->nama_lengkap }}</a>@else<span class="font-medium text-slate-900">{{ $a->nama_lengkap }}</span>@endif
                                @if($a->kategori_keanggotaan !== 'Anggota')
                                    <span class="badge-peringatan ml-1" title="Dilayani, tidak masuk hitungan">{{ $a->kategori_keanggotaan }}</span>
                                @endif
                            </td>
                            <td class="px-5 py-2.5 text-slate-600">{{ $a->jemaat->nama_jemaat ?? '-' }}</td>
                            <td class="px-5 py-2.5 text-slate-600">{{ $a->jenis_kelamin }}</td>
                            <td class="px-5 py-2.5 text-right tabular-nums">{{ $a->tanggal_lahir ? \Carbon\Carbon::parse($a->tanggal_lahir)->age : '-' }}</td>
                            <td class="px-5 py-2.5">{!! $a->tanggal_sidi ? '<span class="badge-sukses">Sudah</span>' : '<span class="badge-netral">Belum</span>' !!}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-10 text-center text-slate-500">Tidak ada anggota yang memenuhi syarat wadah ini. Periksa tanggal lahir dan jenis kelamin pada data anggota jemaat.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($anggota && $anggota->hasPages())
            <div class="px-5 py-4 border-t border-slate-200 bg-slate-50">{{ $anggota->links() }}</div>
        @endif
    </div>
</div>
@endsection
