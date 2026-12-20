@extends('layouts.app')

@section('title', 'Kode Akun')

@section('content')
@php
    $kodeAda = $mataAnggarans->pluck('kode')->flip();
    $templatKurang = collect(config('perbendaharaan.templat', []))->reject(fn ($t) => isset($kodeAda[$t[0]]))->count();
    $tersaring = request()->filled('search') || request()->filled('jenis');
@endphp
<div class="page-head">
    <div>
        <h2 class="page-title">Kode Akun (Mata Anggaran)</h2>
        <p class="page-sub">Kode seragam untuk seluruh GPI Papua (PP No. 5 Pasal 1 ayat 7): Bagian → Pos → Ayat (pendapatan) / Pasal (belanja).</p>
    </div>
    <div class="flex flex-wrap gap-2">
        @if($templatKurang > 0)
            <form action="{{ route('admin.perbendaharaan.mata-anggaran.templat') }}" method="POST"
                  onsubmit="return confirm('Pasang {{ $templatKurang }} kode akun baku (susunan APB Klasis)? Kode yang sudah ada dan sudah dipakai tidak diubah.')">
                @csrf
                <button class="btn-light"><i data-lucide="list-plus"></i> Pasang kode baku ({{ $templatKurang }})</button>
            </form>
        @endif
        <a href="{{ route('admin.perbendaharaan.mata-anggaran.create') }}" class="btn-primary"><i data-lucide="plus"></i> Tambah kode</a>
    </div>
</div>

<form method="GET" class="card card-body mb-4 flex flex-col md:flex-row gap-3">
    <input type="search" name="search" value="{{ request('search') }}" class="input flex-1" placeholder="Cari kode atau nama akun">
    <select name="jenis" onchange="this.form.submit()" class="input md:w-56">
        <option value="">Pendapatan & belanja</option>
        <option value="Pendapatan" @selected(request('jenis') == 'Pendapatan')>Pendapatan saja</option>
        <option value="Belanja" @selected(request('jenis') == 'Belanja')>Belanja saja</option>
    </select>
    <button class="btn-light"><i data-lucide="search"></i> Cari</button>
</form>

<div class="card overflow-hidden">
    <div class="table-wrap">
        <table class="table-base">
            <thead>
                <tr>
                    <th class="w-40">Kode</th>
                    <th>Nama</th>
                    <th class="w-28">Tingkat</th>
                    <th class="w-48">Sifat</th>
                    <th class="w-20 text-center">Status</th>
                    <th class="w-24"></th>
                </tr>
            </thead>
            <tbody>
                @forelse($mataAnggarans as $ma)
                    @php
                        $isJudul = isset($judul[$ma->kode]);
                        $dalam = count(explode('.', $ma->kode)) - 2;
                        $tingkat = $isJudul ? (count(explode('.', $ma->kode)) <= 2 ? 'Bagian' : 'Pos') : $ma->sebutan;
                    @endphp
                    <tr class="{{ $isJudul ? 'bg-slate-50/70' : '' }} {{ $ma->is_active ? '' : 'opacity-60' }}">
                        <td class="font-mono text-xs whitespace-nowrap">{{ $ma->kode }}</td>
                        <td>
                            <div style="padding-left: {{ $tersaring ? 0 : max(0, $dalam) * 1.1 }}rem" class="{{ $isJudul ? 'font-semibold uppercase text-xs tracking-wide text-slate-700' : 'text-slate-900' }}">
                                {{ $ma->nama_mata_anggaran }}
                            </div>
                            @if($ma->deskripsi)<div class="text-xs text-slate-500 truncate max-w-md" style="padding-left: {{ $tersaring ? 0 : max(0, $dalam) * 1.1 }}rem">{{ $ma->deskripsi }}</div>@endif
                        </td>
                        <td>
                            <span class="{{ $isJudul ? 'badge-netral' : ($ma->jenis === 'Pendapatan' ? 'badge-sukses' : 'badge-bahaya') }}">{{ $tingkat }}</span>
                        </td>
                        <td class="text-xs text-slate-600">{{ $ma->sifat ? (\App\Models\MataAnggaran::SIFAT[$ma->sifat] ?? $ma->sifat) : ($isJudul ? '' : 'Biasa') }}</td>
                        <td class="text-center">
                            @if($ma->is_active)<span class="badge-sukses">Aktif</span>@else<span class="badge-netral">Nonaktif</span>@endif
                        </td>
                        <td class="text-right whitespace-nowrap">
                            <a href="{{ route('admin.perbendaharaan.mata-anggaran.edit', $ma->id) }}" class="btn-ghost btn-sm" title="Ubah"><i data-lucide="pencil"></i></a>
                            @hasanyrole('Super Admin|Admin Bidang 2')
                                <form action="{{ route('admin.perbendaharaan.mata-anggaran.destroy', $ma->id) }}" method="POST" class="inline"
                                      onsubmit="return confirm('Hapus kode akun ini? Bila sudah dipakai di anggaran/transaksi, kode hanya dinonaktifkan.');">
                                    @csrf @method('DELETE')
                                    <button class="btn-ghost btn-sm text-rose-600" title="Hapus / nonaktifkan"><i data-lucide="trash-2"></i></button>
                                </form>
                            @endhasanyrole
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="py-12 text-center text-slate-500">
                            Belum ada kode akun.
                            @if($templatKurang > 0)<div class="mt-1 text-xs">Gunakan tombol <strong>Pasang kode baku</strong> untuk memasang susunan APB Klasis ({{ $jumlahTemplat }} kode) sekaligus.</div>@endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<p class="mt-4 text-xs text-slate-500 leading-relaxed">
    Kode yang memiliki turunan (mis. <span class="font-mono">1.1</span> dan <span class="font-mono">1.1.1</span>) otomatis menjadi judul Bagian/Pos dan tidak muncul di formulir transaksi.
    Sifat <em>titipan</em> dipakai untuk urusan kas & perhitungan (diterima lalu wajib disetor); sifat <em>sisa lebih tahun lalu</em> dihitung otomatis dari Buku Kas.
</p>
@endsection
