@extends('layouts.app')

@section('title', 'Direktori Klasis')

@section('content')
<div class="space-y-6">

    <div class="flex flex-col md:flex-row justify-between items-start md:items-end gap-4">
        <div>
            <h2 class="page-title">Direktori Wilayah Klasis</h2>
            <p class="page-sub">Daftar wilayah pelayanan tingkat Klasis se-Tanah Papua.</p>
        </div>
        <div class="flex flex-col sm:flex-row gap-2">
            @hasanyrole('Super Admin|Admin Bidang 3')
            <a href="{{ route('admin.klasis.import-form') }}" class="btn-light">
                Import
            </a>
            <a href="{{ route('admin.klasis.export') }}" class="btn-light">
                Export
            </a>
            <a href="{{ route('admin.klasis.create') }}" class="btn-primary">
                Tambah Klasis
            </a>
            @endhasanyrole
        </div>
    </div>

    {{-- STATISTIK RINGKAS --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="stat">
            <p class="text-[13px] font-medium text-slate-700">Total Klasis</p>
            <p class="text-xl font-semibold text-slate-900 mt-1">{{ number_format($stats->total_klasis ?? 0) }}</p>
        </div>
        <div class="stat">
            <p class="text-[13px] font-medium text-slate-700">Total Jemaat</p>
            <p class="text-xl font-semibold text-slate-900 mt-1">{{ number_format($stats->total_jemaat ?? 0) }}</p>
        </div>
        <div class="stat">
            <p class="text-[13px] font-medium text-slate-700">Jemaat Mandiri</p>
            <p class="text-xl font-semibold text-green-700 mt-1">{{ number_format($stats->total_jemaat_mandiri ?? 0) }}</p>
        </div>
        <div class="stat">
            <p class="text-[13px] font-medium text-slate-700">Pos Pelayanan</p>
            <p class="text-xl font-semibold text-yellow-700 mt-1">{{ number_format($stats->total_jemaat_pos ?? 0) }}</p>
        </div>
    </div>

    {{-- TABEL DATA --}}
    <div class="bg-white border border-slate-200/80 rounded-2xl shadow-halus overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-300 text-[13px] text-slate-700 font-semibold">
                        <th class="px-6 py-2.5">Kode</th>
                        <th class="px-6 py-2.5">Nama Klasis & Ketua</th>
                        <th class="px-6 py-2.5">Pusat & Kontak</th>
                        <th class="px-6 py-2.5 text-left">Jemaat</th>
                        <th class="px-6 py-2.5 text-left">Tindakan</th>
                    </tr>
                </thead>
                <tbody class="text-sm divide-y divide-slate-200">
                    @forelse($klasisData as $klasis)
                        <tr class="hover:bg-slate-50 transition">
                            <td class="px-6 py-2.5">
                                <span class="bg-slate-200 text-slate-800 px-2 py-1 rounded-lg text-xs font-mono font-bold border border-slate-300">
                                    {{ $klasis->kode_klasis }}
                                </span>
                            </td>
                            <td class="px-6 py-2.5">
                                <a href="{{ route('admin.klasis.show', $klasis->id) }}" class="font-medium text-slate-900 hover:text-brand-800 text-sm">{{ $klasis->nama_klasis }}</a>
                                <div class="text-xs text-slate-500 font-bold mt-1">
                                    {{ \App\Support\Kop::pejabat('klasis', 'Ketua', $klasis->id)->nama ?? 'Ketua belum diatur' }}
                                </div>
                            </td>
                            <td class="px-6 py-2.5 text-xs text-slate-600">
                                <div class="font-bold">{{ $klasis->pusat_klasis ?? '-' }}</div>
                                <div class="mt-1">{{ $klasis->telepon_kantor ?? '-' }}</div>
                            </td>
                            <td class="px-6 py-2.5 text-left">
                                <span class="bg-brand-50 text-brand-800 border border-brand-200 px-3 py-1 rounded-[3px] text-xs font-bold">{{ $klasis->jemaat_count }}</span>
                            </td>
                            <td class="px-6 py-2.5 text-left">
                                <div class="flex gap-4">
                                    <a href="{{ route('admin.klasis.show', $klasis->id) }}" class="aksi">Buka</a>
                                    @hasanyrole('Super Admin|Admin Bidang 3')
                                        <a href="{{ route('admin.klasis.edit', $klasis->id) }}" class="aksi">Ubah</a>
                                        <form action="{{ route('admin.klasis.destroy', $klasis->id) }}" method="POST" class="inline" onsubmit="return confirm('Yakin hapus?');">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="aksi-hapus">Hapus</button>
                                        </form>
                                    @endhasanyrole
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-6 py-12 text-center text-slate-500 text-xs">Data Klasis tidak ditemukan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection