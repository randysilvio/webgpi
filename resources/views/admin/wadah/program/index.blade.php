@extends('layouts.app')

@section('title', 'Dokumen Program Kerja Kategorial')

@section('content')
<div class="space-y-6">

    {{-- HEADER & TOOLS --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-halus flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <h2 class="text-lg font-semibold text-slate-900">Matriks Program Kategorial</h2>
            <p class="text-xs text-slate-600 mt-1">Sistem Perencanaan, Realisasi, dan Pemantauan Hierarki Program Kerja Wadah.</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('admin.wadah.program.create') }}" class="bg-brand-800 hover:bg-brand-900 text-white px-4 py-2 rounded-lg text-xs font-bold shadow-sm transition flex items-center justify-center">
                <i data-lucide="plus"></i> Rancang Program Baru
            </a>
        </div>
    </div>

    {{-- STATISTIK RINGKAS --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="bg-white p-4 border border-slate-200/80 shadow-halus text-center">
            <p class="text-xs font-bold text-slate-500">Total Agenda Program</p>
            <p class="text-xl font-semibold text-slate-900 mt-1">{{ number_format($stats->total_program ?? 0) }}</p>
        </div>
        <div class="bg-brand-800 p-4 border border-slate-900 shadow-sm text-center">
            <p class="text-xs font-bold text-slate-400">Estimasi Total RAB</p>
            <p class="text-xl font-mono font-semibold text-white mt-1">Rp {{ number_format($stats->total_rab ?? 0, 0, ',', '.') }}</p>
        </div>
        <div class="bg-white p-4 border border-slate-200/80 shadow-halus text-center border-b-4">
            <p class="text-xs font-bold text-slate-500">Fase Eksekusi (Berjalan)</p>
            <p class="text-xl font-semibold text-brand-900 mt-1">{{ number_format($stats->total_berjalan ?? 0) }}</p>
        </div>
        <div class="bg-white p-4 border border-slate-200/80 shadow-halus text-center border-b-4">
            <p class="text-xs font-bold text-slate-500">Agenda Selesai</p>
            <p class="text-xl font-semibold text-green-800 mt-1">{{ number_format($stats->total_selesai ?? 0) }}</p>
        </div>
    </div>

    {{-- FILTER SEARCH --}}
    <div class="bg-slate-50 border border-slate-200 rounded-lg p-4 shadow-sm flex flex-col md:flex-row gap-4">
        <form action="{{ route('admin.wadah.program.index') }}" method="GET" class="w-full grid grid-cols-1 md:grid-cols-5 gap-4">
            
            <select name="tahun" onchange="this.form.submit()" class="input w-full font-bold">
                <option value="">- Tahun Buku -</option>
                @foreach($years as $y)
                    <option value="{{ $y }}" {{ request('tahun') == $y ? 'selected' : '' }}>T.A. {{ $y }}</option>
                @endforeach
            </select>

            <select name="jenis_wadah_id" onchange="this.form.submit()" class="input w-full font-bold">
                <option value="">- Klasifikasi Wadah -</option>
                @foreach($jenisWadahs as $wadah)
                    <option value="{{ $wadah->id }}" {{ request('jenis_wadah_id') == $wadah->id ? 'selected' : '' }}>
                        {{ $wadah->nama_wadah }}
                    </option>
                @endforeach
            </select>

            <select name="tingkat" onchange="this.form.submit()" class="input w-full font-bold">
                <option value="">- Hierarki Tingkat -</option>
                <option value="sinode" {{ request('tingkat') == 'sinode' ? 'selected' : '' }}>PUSAT SINODE</option>
                <option value="klasis" {{ request('tingkat') == 'klasis' ? 'selected' : '' }}>REGIONAL KLASIS</option>
                <option value="jemaat" {{ request('tingkat') == 'jemaat' ? 'selected' : '' }}>LOKAL JEMAAT</option>
            </select>

            <div class="relative md:col-span-2">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <i data-lucide="search" class="text-slate-400"></i>
                </div>
                <input type="text" name="search" value="{{ request('search') }}" 
                    class="input pl-10 w-full" 
                    placeholder="Pencarian Nama Program atau Kegiatan...">
            </div>

            <button type="submit" class="hidden">Saring</button>
        </form>
    </div>

    {{-- TABEL DATA --}}
    <div class="bg-white border border-slate-200/80 rounded-2xl shadow-halus overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-100 border-b border-slate-200 text-xs text-slate-700 font-bold">
                        <th class="px-5 py-3 w-1/4">Identifikasi Program</th>
                        <th class="px-5 py-3">Organisasi Pelaksana</th>
                        <th class="px-5 py-3">Yurisdiksi (Wilayah)</th>
                        <th class="px-5 py-3 text-center">Status</th>
                        <th class="px-5 py-3 text-right">RAB Estimasi (Rp)</th>
                        <th class="px-5 py-3 text-center w-24">Tindakan</th>
                    </tr>
                </thead>
                <tbody class="text-sm divide-y divide-slate-200">
                    @forelse($programs as $p)
                        <tr class="hover:bg-slate-50 transition group">
                            <td class="px-5 py-4 align-top">
                                <div class="font-bold text-slate-900 text-xs mb-1.5 leading-snug">{{ $p->nama_program }}</div>
                                @if($p->parentProgram)
                                    <div class="text-xs text-slate-500 font-bold bg-slate-100 px-2 py-1 rounded-lg inline-flex items-center border border-slate-200">
                                        INDUK: {{ Str::limit(strtoupper($p->parentProgram->nama_program), 30) }}
                                    </div>
                                @else
                                    <div class="text-[8px] text-slate-400 font-bold italic">Program Utama (Mandiri)</div>
                                @endif
                            </td>
                            <td class="px-5 py-4 align-top">
                                <span class="block font-mono font-semibold text-slate-800 mb-1 text-xs">T.A. {{ $p->tahun_program }}</span>
                                <span class="text-xs text-brand-800 font-bold bg-brand-50 px-1.5 py-0.5 rounded-lg border border-brand-200 inline-block">
                                    {{ $p->jenisWadah->nama_wadah }}
                                </span>
                            </td>
                            <td class="px-5 py-4 align-top">
                                <div class="font-semibold text-xs text-slate-600 mb-1">{{ $p->tingkat }}</div>
                                @if($p->tingkat == 'klasis')
                                    <div class="text-xs text-slate-900 font-bold">{{ $p->klasis->nama_klasis ?? '-' }}</div>
                                @elseif($p->tingkat == 'jemaat')
                                    <div class="text-xs text-slate-900 font-bold">{{ $p->jemaat->nama_jemaat ?? '-' }}</div>
                                    <div class="text-[8px] text-slate-400">({{ $p->klasis->nama_klasis ?? '-' }})</div>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-center align-top">
                                @php
                                    $statusConfig = match($p->status_pelaksanaan) {
                                        1 => ['bg-blue-100', 'text-blue-800', 'border-blue-300'],
                                        2 => ['bg-green-100', 'text-green-800', 'border-green-300'],
                                        3 => ['bg-yellow-100', 'text-yellow-800', 'border-yellow-300'],
                                        4 => ['bg-red-100', 'text-red-800', 'border-red-300'],
                                        default => ['bg-gray-100', 'text-gray-600', 'border-gray-300'],
                                    };
                                @endphp
                                <span class="px-2 py-0.5 rounded-lg text-xs font-semibold border {{ $statusConfig[0] }} {{ $statusConfig[1] }} {{ $statusConfig[2] }}">
                                    {{ $p->status_label }}
                                </span>
                            </td>
                            <td class="px-5 py-4 text-right align-top">
                                <span class="font-mono text-xs font-semibold text-slate-800">{{ number_format($p->target_anggaran, 0, ',', '.') }}</span>
                            </td>
                            <td class="px-5 py-4 text-center align-top">
                                <div class="flex justify-center gap-3">
                                    @if(\App\Support\Wadah::bolehUbahRekaman($p))
                                    <a href="{{ route('admin.wadah.program.edit', $p->id) }}" class="text-slate-400 hover:text-yellow-600 transition" title="Modifikasi Dokumen">
                                        <i data-lucide="pencil" class="text-sm"></i>
                                    </a>
                                    <form action="{{ route('admin.wadah.program.destroy', $p->id) }}" method="POST" class="inline" onsubmit="return confirm('Peringatan: Pemusnahan data ini akan menghapus arsip rencana program. Lanjutkan?');">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="text-slate-400 hover:text-red-700 transition" title="Batalkan/Hapus Program">
                                            <i data-lucide="trash-2" class="text-sm"></i>
                                        </button>
                                    </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-12 text-center text-slate-500 text-sm">
                                
                                Pangkalan data program kerja wadah belum tersedia atau filter tidak sesuai.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        
        @if($programs->hasPages())
            <div class="px-5 py-4 border-t border-slate-200 bg-slate-50">
                {{ $programs->withQueryString()->links() }}
            </div>
        @endif
    </div>
</div>
@endsection