@extends('layouts.app')

@section('title', 'Penggembalaan & Disiplin Gereja')

@section('content')
@php
    $tab = ['berjalan' => 'Sedang berjalan', 'menunggu' => 'Menunggu keputusan saya', 'selesai' => 'Selesai / batal', 'semua' => 'Semua'];
@endphp
<div class="page-head">
    <div>
        <h2 class="page-title">Penggembalaan & Disiplin Gereja</h2>
        <p class="page-sub">Peraturan Khusus No. 1: Majelis Jemaat menetapkan disiplin sementara setelah mendengar yang bersangkutan, MPK menerima/menolak, MPS mengukuhkan/membatalkan. Tenggang waktu 3 bulan – 3 tahun; penggembalaan tetap berjalan selama masa disiplin.</p>
    </div>
    @if($bolehCatat)
        <a href="{{ route('admin.disiplin.create') }}" class="btn-primary"><i data-lucide="plus"></i> Catat keputusan</a>
    @endif
</div>

<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-5">
    <div class="stat"><p class="stat-label">Menunggu MPK</p><p class="stat-value text-xl">{{ $ringkas['menunggu_mpk'] ?? 0 }}</p></div>
    <div class="stat"><p class="stat-label">Menunggu MPS</p><p class="stat-value text-xl">{{ $ringkas['menunggu_mps'] ?? 0 }}</p></div>
    <div class="stat"><p class="stat-label">Dikukuhkan</p><p class="stat-value text-xl">{{ $ringkas['dikukuhkan'] ?? 0 }}</p></div>
    <div class="stat"><p class="stat-label">Dipulihkan</p><p class="stat-value text-xl">{{ $ringkas['dipulihkan'] ?? 0 }}</p></div>
</div>

<div class="card overflow-hidden">
    <div class="p-4 border-b border-slate-200 flex flex-wrap gap-2 items-center justify-between">
        <div class="flex flex-wrap gap-1">
            @foreach($tab as $k => $teks)
                <a href="{{ route('admin.disiplin.index', ['tampil' => $k]) }}" class="{{ $tampil === $k ? 'btn-primary' : 'btn-light' }} btn-sm">
                    {{ $teks }}@if($k === 'menunggu' && $menunggu) <span class="badge-bahaya ml-1">{{ $menunggu }}</span>@endif
                </a>
            @endforeach
        </div>
        <form method="GET" class="flex gap-2">
            <input type="hidden" name="tampil" value="{{ $tampil }}">
            <input type="search" name="cari" value="{{ request('cari') }}" placeholder="Cari nama…" class="input">
        </form>
    </div>
    <div class="table-wrap">
        <table class="table-base">
            <thead>
                <tr>
                    <th>Nama</th>
                    <th>Wilayah</th>
                    <th>Bentuk</th>
                    <th>Masa</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse($data as $d)
                    <tr>
                        <td>
                            <div class="font-medium text-slate-900">{{ $d->nama }}</div>
                            <div class="text-xs text-slate-500">{{ $d->subjek === 'pegawai' ? 'Pegawai gereja' : 'Anggota jemaat' }} · {{ \App\Models\DisiplinGereja::PELANGGARAN[$d->pelanggaran] ?? $d->pelanggaran }}</div>
                        </td>
                        <td class="text-sm text-slate-600">{{ $d->jemaat->nama_jemaat ?? '' }}<div class="text-xs text-slate-400">{{ $d->klasis->nama_klasis ?? '' }}</div></td>
                        <td class="text-sm">{{ strtoupper(implode(', ', (array) $d->bentuk)) }}</td>
                        <td class="text-sm text-slate-600 whitespace-nowrap">
                            {{ $d->mulai->translatedFormat('d M Y') }} – {{ $d->selesai->translatedFormat('d M Y') }}
                            @if($d->berjalan && $d->sisa_hari !== null)
                                <div class="text-xs {{ $d->sisa_hari < 0 ? 'text-red-700 font-semibold' : ($d->sisa_hari <= 30 ? 'text-amber-700' : 'text-slate-400') }}">
                                    {{ $d->sisa_hari < 0 ? 'Lewat '.abs($d->sisa_hari).' hari — perlu evaluasi' : 'Sisa '.$d->sisa_hari.' hari' }}
                                </div>
                            @endif
                        </td>
                        <td><span class="{{ $d->kelas }}">{{ $d->label }}</span>@if($d->diperpanjang)<div class="text-xs text-slate-400">Diperpanjang {{ $d->diperpanjang }}×</div>@endif</td>
                        <td class="text-right"><a href="{{ route('admin.disiplin.show', $d) }}" class="btn-ghost btn-sm" title="Buka"><i data-lucide="folder-open"></i></a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-slate-400 py-10">Tidak ada catatan pada tampilan ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-4">{{ $data->links() }}</div>
</div>
@endsection
