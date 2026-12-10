@extends('layouts.app')

@section('title', 'Riwayat Mutasi')
@section('header-title', 'Kepegawaian & Mutasi')

@section('content')
<div class="space-y-6">

    {{-- HEADER & TOOLS --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-halus flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <h2 class="text-lg font-semibold text-slate-900">Jurnal Mutasi Personel</h2>
            <p class="text-xs text-slate-600 mt-1">Rekam jejak dan histori perpindahan tugas pelayan gereja.</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('admin.kepegawaian.pegawai.index') }}" class="bg-brand-800 hover:bg-brand-900 text-white px-4 py-2 rounded-lg text-xs font-bold shadow-sm transition flex items-center justify-center">
                <i data-lucide="search"></i> Pilih Pegawai Untuk Mutasi
            </a>
        </div>
    </div>

    {{-- FILTER SEARCH --}}
    <div class="bg-slate-50 p-4 rounded-lg border border-slate-200 shadow-sm">
        <form action="{{ route('admin.mutasi.index') }}" method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-4">
            
            <div class="md:col-span-2 relative">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <i data-lucide="search" class="text-slate-400"></i>
                </div>
                <input type="text" name="search" value="{{ request('search') }}" 
                    class="input pl-10 w-full" 
                    placeholder="Cari Nomor SK atau Nama Personel...">
            </div>
            
            <div>
                <select name="jenis_mutasi" class="input w-full font-bold">
                    <option value="">- Kategori Mutasi -</option>
                    @foreach($jenisMutasiOptions ?? [] as $opsi)
                        <option value="{{ $opsi }}" {{ request('jenis_mutasi') == $opsi ? 'selected' : '' }}>{{ strtoupper($opsi) }}</option>
                    @endforeach
                </select>
            </div>
            
            <div>
                <button type="submit" class="w-full bg-white border border-slate-200/80 hover:bg-slate-100 text-slate-700 px-6 py-2.5 rounded-2xl text-xs font-bold transition shadow-halus">
                    Saring Riwayat
                </button>
            </div>
            
        </form>
    </div>

    {{-- TABEL DATA --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-halus overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-100 border-b border-slate-200 text-xs text-slate-700 font-bold">
                        <th class="px-6 py-3 w-12 text-center">#</th>
                        <th class="px-6 py-3">Nomor Surat Keputusan (SK)</th>
                        <th class="px-6 py-3">Identitas Personel</th>
                        <th class="px-6 py-3">Pergerakan Penugasan</th>
                        <th class="px-6 py-3 text-center">TMT / Efektif</th>
                        <th class="px-6 py-3 text-center w-24">Tindakan</th>
                    </tr>
                </thead>
                <tbody class="text-sm divide-y divide-slate-200">
                    @forelse($mutasiHistory as $index => $mutasi)
                        <tr class="hover:bg-slate-50 transition">
                            <td class="px-6 py-4 text-center text-slate-500 font-mono text-xs">
                                {{ $loop->iteration + $mutasiHistory->firstItem() - 1 }}
                            </td>
                            <td class="px-6 py-4 align-top">
                                <div class="text-xs font-bold text-slate-900">{{ $mutasi->nomor_sk }}</div>
                                <div class="text-xs font-bold text-slate-500 mt-1">Ditetapkan: {{ \Carbon\Carbon::parse($mutasi->tanggal_sk)->format('d F Y') }}</div>
                            </td>
                            <td class="px-6 py-4 align-top">
                                <div class="flex items-center gap-3">
                                    <div class="h-8 w-8 rounded-lg border border-slate-300 bg-slate-100 flex items-center justify-center text-slate-400 text-xs font-bold shrink-0">
                                        {{ substr($mutasi->pegawai->nama_lengkap ?? 'X', 0, 1) }}
                                    </div>
                                    <span class="text-xs font-bold text-slate-800">{{ $mutasi->pegawai->nama_lengkap ?? 'Data Personel Terhapus' }}</span>
                                </div>
                            </td>
                            <td class="px-6 py-4 align-top">
                                <div class="flex flex-col text-xs space-y-1.5">
                                    <span class="text-slate-500 font-bold text-xs flex items-center">
                                        
                                        Asal: {{ $mutasi->asalJemaat->nama_jemaat ?? $mutasi->asalKlasis->nama_klasis ?? 'Pusat Sinode' }}
                                    </span>
                                    <span class="text-slate-900 font-bold text-xs flex items-center">
                                        <i data-lucide="arrow-right" class="text-brand-800"></i> 
                                        Tujuan: {{ $mutasi->keluarLayanan() ? $mutasi->penempatanTujuan() : ($mutasi->tujuanJemaat->nama_jemaat ?? $mutasi->tujuanKlasis->nama_klasis ?? 'Pusat Sinode') }}
                                    </span>
                                </div>
                            </td>
                            <td class="px-6 py-4 text-center align-top">
                                <span class="inline-flex items-center px-2 py-1 rounded-lg text-xs font-semibold bg-slate-100 text-slate-700 border border-slate-300">
                                    {{ $mutasi->tanggal_efektif ? \Carbon\Carbon::parse($mutasi->tanggal_efektif)->format('d/m/Y') : '-' }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-center align-top">
                                <a href="{{ route('admin.mutasi.show', $mutasi->id) }}" class="text-slate-400 hover:text-brand-800 transition" title="Lihat Detail SK">
                                    <i data-lucide="file-text" class="text-sm"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-slate-500 text-sm">
                                <i data-lucide="history" class="text-3xl mb-3 block text-slate-300"></i>
                                Belum ada riwayat mutasi yang tercatat dalam sistem.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        
        @if(method_exists($mutasiHistory, 'hasPages') && $mutasiHistory->hasPages())
        <div class="px-6 py-4 border-t border-slate-200 bg-slate-50">
            {{ $mutasiHistory->withQueryString()->links() }}
        </div>
        @endif
    </div>
</div>
@endsection