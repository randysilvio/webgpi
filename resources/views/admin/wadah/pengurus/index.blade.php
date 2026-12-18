@extends('layouts.app')

@section('title', 'Daftar Susunan Pengurus Wadah Kategorial')

@section('content')
<div class="space-y-6">

    {{-- HEADER & TOOLS --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-halus flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <h2 class="text-lg font-semibold text-slate-900">Buku Personalia Kategorial</h2>
            <p class="text-xs text-slate-600 mt-1">Badan Pengurus wadah di jemaat (masa 3 tahun) serta Komisi Pelayanan (KOMPEL) di klasis dan sinode (masa 5 tahun); pengurus inti paling banyak 5 orang (PP No. 6 Pasal 4).</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('admin.wadah.pengurus.create') }}" class="bg-brand-800 hover:bg-brand-900 text-white px-4 py-2 rounded-lg text-xs font-bold shadow-sm transition flex items-center justify-center">
                <i data-lucide="user-plus"></i> Register Pengurus
            </a>
        </div>
    </div>

    {{-- STATISTIK RINGKAS --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="bg-white p-4 border border-slate-200/80 shadow-halus text-center">
            <p class="text-xs font-bold text-slate-500">Total Personel Wadah</p>
            <p class="text-xl font-semibold text-slate-900 mt-1">{{ number_format($stats->total ?? 0) }}</p>
        </div>
        <div class="bg-white p-4 border border-slate-200/80 shadow-halus text-center border-b-4">
            <p class="text-xs font-bold text-slate-500">Kader Aktif</p>
            <p class="text-xl font-semibold text-brand-900 mt-1">{{ number_format($stats->total_aktif ?? 0) }}</p>
        </div>
        <div class="bg-white p-4 border border-slate-200/80 shadow-halus text-center border-b-4">
            <p class="text-xs font-bold text-slate-500">Demisioner / Pasif</p>
            <p class="text-xl font-semibold text-slate-700 mt-1">{{ number_format($stats->total_non_aktif ?? 0) }}</p>
        </div>
        <div class="bg-brand-800 p-4 border border-slate-900 shadow-sm text-center">
            <p class="text-xs font-bold text-slate-400">Tingkat Jemaat</p>
            <p class="text-xl font-semibold text-white mt-1">{{ number_format($stats->level_jemaat ?? 0) }}</p>
        </div>
    </div>

    {{-- FILTER SEARCH --}}
    <div class="bg-slate-50 border border-slate-200 rounded-lg p-4 shadow-sm flex flex-col md:flex-row gap-4">
        <form action="{{ route('admin.wadah.pengurus.index') }}" method="GET" class="w-full grid grid-cols-1 md:grid-cols-5 gap-4">
            
            <select name="jenis_wadah_id" onchange="this.form.submit()" class="input w-full font-bold">
                <option value="">- Klasifikasi Wadah -</option>
                @foreach($jenisWadahs as $wadah)
                    <option value="{{ $wadah->id }}" {{ request('jenis_wadah_id') == $wadah->id ? 'selected' : '' }}>
                        {{ $wadah->nama_wadah }}
                    </option>
                @endforeach
            </select>

            <select name="tingkat" onchange="this.form.submit()" class="input w-full font-bold">
                <option value="">- Hierarki Tingkatan -</option>
                <option value="sinode" {{ request('tingkat') == 'sinode' ? 'selected' : '' }}>TINGKAT PUSAT SINODE</option>
                <option value="klasis" {{ request('tingkat') == 'klasis' ? 'selected' : '' }}>TINGKAT KLASIS</option>
                <option value="jemaat" {{ request('tingkat') == 'jemaat' ? 'selected' : '' }}>TINGKAT JEMAAT</option>
            </select>

            @if($klasisList->count() > 0)
                <select name="klasis_id" onchange="this.form.submit()" class="input w-full font-bold">
                    <option value="">- Filter Regional Klasis -</option>
                    @foreach($klasisList as $klasis)
                        <option value="{{ $klasis->id }}" {{ request('klasis_id') == $klasis->id ? 'selected' : '' }}>
                            {{ $klasis->nama_klasis }}
                        </option>
                    @endforeach
                </select>
            @endif

            <div class="relative {{ $klasisList->count() > 0 ? 'md:col-span-2' : 'md:col-span-3' }}">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <i data-lucide="search" class="text-slate-400"></i>
                </div>
                <input type="text" name="search" value="{{ request('search') }}" 
                    class="input pl-10 w-full" 
                    placeholder="Pencarian Nama Pengurus atau Nomor Register SK...">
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
                        <th class="px-5 py-3 w-1/4">Identitas Personel</th>
                        <th class="px-5 py-3">Jabatan & Klasifikasi Wadah</th>
                        <th class="px-5 py-3">Teritorial Penugasan</th>
                        <th class="px-5 py-3 text-center">Durasi Kepengurusan</th>
                        <th class="px-5 py-3 text-center w-24">Status</th>
                        <th class="px-5 py-3 text-center w-24">Tindakan</th>
                    </tr>
                </thead>
                <tbody class="text-sm divide-y divide-slate-200">
                    @forelse($pengurus as $p)
                        <tr class="hover:bg-slate-50 transition group">
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-3">
                                    <div class="h-10 w-10 rounded-lg border border-slate-300 bg-slate-100 text-slate-400 flex items-center justify-center font-bold text-sm shadow-inner">
                                        {{ substr($p->anggotaJemaat->nama_lengkap ?? 'M', 0, 1) }}
                                    </div>
                                    <div>
                                        <div class="text-xs font-bold text-slate-900">
                                            {{ $p->anggotaJemaat->nama_lengkap ?? 'MANUAL (TanPA REG)' }}
                                        </div>
                                        @if($p->nomor_sk)
                                            <div class="text-xs text-slate-500 font-mono mt-1 font-bold">REF SK: {{ $p->nomor_sk }}</div>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-4">
                                <div class="text-xs font-semibold text-slate-800">{{ $p->jabatan }}</div>
                                <span class="inline-block mt-1.5 px-2 py-0.5 rounded-lg text-xs font-bold bg-slate-100 border border-slate-200 text-slate-600">
                                    {{ $p->jenisWadah->nama_wadah }}
                                </span>
                            </td>
                            <td class="px-5 py-4">
                                <div class="font-semibold text-xs text-brand-800 mb-1">{{ $p->tingkat }}</div>
                                @if($p->tingkat == 'klasis')
                                    <div class="text-xs text-slate-700 font-bold">{{ $p->klasis->nama_klasis ?? '-' }}</div>
                                @elseif($p->tingkat == 'jemaat')
                                    <div class="text-xs text-slate-700 font-bold">{{ $p->jemaat->nama_jemaat ?? '-' }}</div>
                                    <div class="text-xs text-slate-400">({{ $p->klasis->nama_klasis ?? '-' }})</div>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-center">
                                <div class="text-xs font-mono font-bold text-slate-600 bg-slate-50 px-2 py-1 rounded-lg inline-block border border-slate-200">
                                    {{ $p->periode_mulai->format('Y') }} — {{ $p->periode_selesai->format('Y') }}
                                </div>
                            </td>
                            <td class="px-5 py-4 text-center">
                                @if($p->kedaluwarsa)
                                    <span class="px-2 py-1 rounded-lg text-xs font-semibold bg-amber-100 border border-amber-300 text-amber-800" title="Masih ditandai aktif, tetapi periode SK berakhir {{ $p->periode_selesai->format('d/m/Y') }}">Periode berakhir</span>
                                @elseif($p->is_active)
                                    <span class="px-2 py-1 rounded-lg text-xs font-semibold bg-green-100 border border-green-300 text-green-800">Aktif</span>
                                @else
                                    <span class="px-2 py-1 rounded-lg text-xs font-semibold bg-slate-100 border border-slate-300 text-slate-500">Pasif</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-center">
                                <div class="flex justify-center gap-3">
                                    @if(\App\Support\Wadah::bolehUbahRekaman($p))
                                    <a href="{{ route('admin.wadah.pengurus.edit', $p->id) }}" class="text-slate-400 hover:text-yellow-600 transition" title="Modifikasi Arsip">
                                        <i data-lucide="pencil" class="text-sm"></i>
                                    </a>
                                    <form action="{{ route('admin.wadah.pengurus.destroy', $p->id) }}" method="POST" class="inline" onsubmit="return confirm('Peringatan: Pemusnahan data ini akan menghapus jejak struktural pengurus. Lanjutkan?');">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="text-slate-400 hover:text-red-700 transition" title="Hapus Data Personel">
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
                                
                                Buku Personalia tidak menemukan kriteria yang dicari.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        
        @if($pengurus->hasPages())
            <div class="px-5 py-4 border-t border-slate-200 bg-slate-50">
                {{ $pengurus->withQueryString()->links() }}
            </div>
        @endif
    </div>
</div>
@endsection