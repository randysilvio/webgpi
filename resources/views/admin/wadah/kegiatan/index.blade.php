@extends('layouts.app')
@section('title', 'Kegiatan Wadah')
@section('content')
<x-admin-index title="Laporan Kegiatan Wadah" subtitle="Catatan pelaksanaan kegiatan PAR, PP, PERWATA, PERPRI, dan PERLANSIA. Rencana kegiatan dicatat di Program Kerja." :create-route="\App\Support\Akses::bolehUbah('wadah') ? route('admin.wadah.kegiatan.create') : null" create-label="Catat kegiatan" :pagination="$kegiatan">
    <x-slot name="stats">
        <div class="stat"><p class="stat-label">Kegiatan {{ $tahun }}</p><p class="stat-value">{{ number_format($ringkas->jumlah ?? 0, 0, ',', '.') }}</p></div>
        <div class="stat"><p class="stat-label">Total peserta</p><p class="stat-value">{{ number_format($ringkas->peserta ?? 0, 0, ',', '.') }}</p></div>
    </x-slot>
    <x-slot name="filters">
        <form method="GET" class="grid sm:grid-cols-4 gap-3">
            <select name="jenis_wadah_id" class="input" onchange="this.form.submit()">
                <option value="">Semua wadah</option>
                @foreach($jenisWadahs as $w)<option value="{{ $w->id }}" @selected(request('jenis_wadah_id') == $w->id)>{{ $w->nama_wadah }}</option>@endforeach
            </select>
            <input type="number" name="tahun" value="{{ $tahun }}" min="2000" max="2100" class="input" onchange="this.form.submit()">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari nama kegiatan" class="input sm:col-span-2">
        </form>
    </x-slot>
    <x-slot name="tableHead">
        <th class="px-5 py-3">Tanggal</th>
        <th class="px-5 py-3">Kegiatan</th>
        <th class="px-5 py-3">Wadah · Unit</th>
        <th class="px-5 py-3 text-right">Peserta</th>
        <th class="px-5 py-3 text-right"></th>
    </x-slot>
    @forelse($kegiatan as $k)
        <tr>
            <td class="px-5 py-3 whitespace-nowrap tabular-nums text-slate-700">
                {{ $k->tanggal_mulai->format('d/m/Y') }}@if($k->tanggal_selesai && ! $k->tanggal_selesai->eq($k->tanggal_mulai)) – {{ $k->tanggal_selesai->format('d/m/Y') }}@endif
            </td>
            <td class="px-5 py-3">
                <p class="font-medium text-slate-900">{{ $k->nama_kegiatan }}</p>
                <p class="text-xs text-slate-500">
                    {{ $k->tempat ?: 'Tempat tidak dicatat' }}
                    @if($k->programKerja) · Program: {{ $k->programKerja->nama_program }}@endif
                    @if($k->dokumen_path) · <a href="{{ Storage::url($k->dokumen_path) }}" target="_blank" rel="noopener" class="text-brand-700 hover:underline">Dokumen</a>@endif
                </p>
            </td>
            <td class="px-5 py-3"><span class="badge-brand">{{ $k->jenisWadah->nama_wadah ?? '-' }}</span> <span class="text-slate-600">{{ $k->unit }}</span></td>
            <td class="px-5 py-3 text-right tabular-nums">{{ $k->jumlah_peserta !== null ? number_format($k->jumlah_peserta, 0, ',', '.') : '-' }}</td>
            <td class="px-5 py-3 text-right whitespace-nowrap">
                @if(\App\Support\Wadah::bolehUbahRekaman($k))
                <a href="{{ route('admin.wadah.kegiatan.edit', $k) }}" class="btn-ghost btn-sm" title="Ubah"><i data-lucide="pencil"></i></a>
                <form method="POST" action="{{ route('admin.wadah.kegiatan.destroy', $k) }}" class="inline" onsubmit="return confirm('Hapus laporan kegiatan ini?')">
                    @csrf @method('DELETE')
                    <button type="submit" class="btn-ghost btn-sm text-rose-700" title="Hapus"><i data-lucide="trash-2"></i></button>
                </form>
                @endif
            </td>
        </tr>
    @empty
        <tr><td colspan="5" class="px-5 py-10 text-center text-slate-500">Belum ada laporan kegiatan pada {{ $tahun }}.</td></tr>
    @endforelse
</x-admin-index>
@endsection
