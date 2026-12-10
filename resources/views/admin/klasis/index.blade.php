@extends('layouts.app')

@section('title', 'Direktori Klasis')

@section('content')
<div class="space-y-6">

    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-halus flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <h2 class="text-lg font-semibold text-slate-900">Direktori Wilayah Klasis</h2>
            <p class="text-xs text-slate-600 mt-1">Daftar wilayah pelayanan tingkat Klasis se-Tanah Papua.</p>
        </div>
        <div class="flex flex-col sm:flex-row gap-2">
            @hasanyrole('Super Admin|Admin Bidang 3')
            <a href="{{ route('admin.klasis.import-form') }}" class="bg-white border border-slate-300 text-slate-700 px-4 py-2 rounded-lg text-xs font-bold hover:bg-slate-100 transition flex items-center">
                <i data-lucide="file-spreadsheet" class="text-green-700"></i> Import
            </a>
            <a href="{{ route('admin.klasis.export') }}" class="bg-white border border-slate-300 text-slate-700 px-4 py-2 rounded-lg text-xs font-bold hover:bg-slate-100 transition flex items-center">
                <i data-lucide="download" class="text-brand-800"></i> Export
            </a>
            <a href="{{ route('admin.klasis.create') }}" class="bg-brand-800 hover:bg-brand-900 text-white px-4 py-2 rounded-lg text-xs font-bold shadow-sm transition flex items-center">
                <i data-lucide="plus"></i> Tambah Klasis
            </a>
            @endhasanyrole
        </div>
    </div>

    {{-- STATISTIK RINGKAS --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="bg-white p-4 border border-slate-200/80 shadow-halus text-center">
            <p class="text-xs font-bold text-slate-500">Total Klasis</p>
            <p class="text-xl font-semibold text-slate-900 mt-1">{{ number_format($stats->total_klasis ?? 0) }}</p>
        </div>
        <div class="bg-white p-4 border border-slate-200/80 shadow-halus text-center">
            <p class="text-xs font-bold text-slate-500">Total Jemaat</p>
            <p class="text-xl font-semibold text-slate-900 mt-1">{{ number_format($stats->total_jemaat ?? 0) }}</p>
        </div>
        <div class="bg-white p-4 border border-slate-200/80 shadow-halus text-center">
            <p class="text-xs font-bold text-slate-500">Jemaat Mandiri</p>
            <p class="text-xl font-semibold text-green-700 mt-1">{{ number_format($stats->total_jemaat_mandiri ?? 0) }}</p>
        </div>
        <div class="bg-white p-4 border border-slate-200/80 shadow-halus text-center">
            <p class="text-xs font-bold text-slate-500">Pos Pelayanan</p>
            <p class="text-xl font-semibold text-yellow-700 mt-1">{{ number_format($stats->total_jemaat_pos ?? 0) }}</p>
        </div>
    </div>

    {{-- TABEL DATA --}}
    <div class="bg-white border border-slate-200/80 rounded-2xl shadow-halus overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-100 border-b border-slate-200 text-xs text-slate-700 font-bold">
                        <th class="px-6 py-3">Kode</th>
                        <th class="px-6 py-3">Nama Klasis & Ketua</th>
                        <th class="px-6 py-3">Pusat & Kontak</th>
                        <th class="px-6 py-3 text-center">Jemaat</th>
                        <th class="px-6 py-3 text-center">Tindakan</th>
                    </tr>
                </thead>
                <tbody class="text-sm divide-y divide-slate-200">
                    @forelse($klasisData as $klasis)
                        <tr class="hover:bg-slate-50 transition">
                            <td class="px-6 py-4">
                                <span class="bg-slate-200 text-slate-800 px-2 py-1 rounded-lg text-xs font-mono font-bold border border-slate-300">
                                    {{ $klasis->kode_klasis }}
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                <a href="{{ route('admin.klasis.show', $klasis->id) }}" class="font-bold text-slate-900 hover:text-brand-800 text-xs">{{ $klasis->nama_klasis }}</a>
                                <div class="text-xs text-slate-500 font-bold mt-1">
                                    {{ $klasis->ketuaMp->nama_lengkap ?? 'Ketua Belum Diatur' }}
                                </div>
                            </td>
                            <td class="px-6 py-4 text-xs text-slate-600">
                                <div class="font-bold">{{ $klasis->pusat_klasis ?? '-' }}</div>
                                <div class="mt-1">{{ $klasis->telepon_kantor ?? '-' }}</div>
                            </td>
                            <td class="px-6 py-4 text-center">
                                <span class="bg-brand-50 text-brand-800 border border-brand-200 px-3 py-1 rounded-full text-xs font-bold">{{ $klasis->jemaat_count }}</span>
                            </td>
                            <td class="px-6 py-4 text-center">
                                <div class="flex justify-center gap-3">
                                    <a href="{{ route('admin.klasis.show', $klasis->id) }}" class="text-slate-400 hover:text-brand-800 transition"><i data-lucide="folder-open" class="text-xs"></i></a>
                                    @hasanyrole('Super Admin|Admin Bidang 3')
                                        <a href="{{ route('admin.klasis.edit', $klasis->id) }}" class="text-slate-400 hover:text-yellow-600 transition"><i data-lucide="pencil" class="text-xs"></i></a>
                                        <form action="{{ route('admin.klasis.destroy', $klasis->id) }}" method="POST" class="inline" onsubmit="return confirm('Yakin hapus?');">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="text-slate-400 hover:text-red-700 transition"><i data-lucide="trash-2" class="text-xs"></i></button>
                                        </form>
                                    @endhasanyrole
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-6 py-12 text-center text-slate-500 text-xs italic">Data Klasis tidak ditemukan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection