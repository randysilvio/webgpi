@extends('layouts.app')

@section('title', 'Tinjauan Detail Klasis')

@section('content')
<div class="max-w-6xl mx-auto space-y-6" x-data="{ activeTab: 'profil' }">

    {{-- KOP HEADER --}}
    <div class="bg-white border border-slate-200/80 rounded-2xl shadow-halus p-6 flex flex-col md:flex-row items-center md:items-start gap-6 border-l-8">
        <div class="h-28 w-28 rounded-lg bg-slate-100 border border-slate-300 flex items-center justify-center overflow-hidden shrink-0 shadow-inner">
            @if($klasis->foto_kantor_path)
                <img src="{{ Storage::url($klasis->foto_kantor_path) }}" class="h-full w-full object-cover">
            @else
                
            @endif
        </div>
        
        <div class="flex-1 text-center md:text-left">
            <h1 class="text-2xl font-semibold text-slate-900 leading-tight mb-1">{{ $klasis->nama_klasis }}</h1>
            <div class="flex flex-wrap items-center justify-center md:justify-start gap-2 text-xs font-bold text-slate-600 mb-3">
                <span class="bg-slate-100 text-slate-800 px-2 py-0.5 rounded-lg border border-slate-300 font-mono">KODE: {{ $klasis->kode_klasis }}</span>
                <span>Pusat: {{ $klasis->pusat_klasis ?? '-' }}</span>
            </div>
            
            <div class="flex flex-wrap justify-center md:justify-start gap-3">
                <span class="px-3 py-1 bg-brand-50 border border-brand-200 text-brand-800 rounded-lg text-xs font-semibold">
                    {{ $klasis->jemaat->count() }} Jemaat
                </span>
                <span class="px-3 py-1 bg-green-50 border border-green-200 text-green-700 rounded-lg text-xs font-semibold">
                    Ketua MPK: {{ $klasis->ketuaMp->nama_lengkap ?? 'Belum Ditunjuk' }}
                </span>
            </div>
        </div>
        
        <div class="flex flex-col gap-2 shrink-0 w-full md:w-auto mt-4 md:mt-0">
            <a href="{{ route('admin.klasis.index') }}" class="text-center px-4 py-2 bg-white border border-slate-200/80 text-slate-700 text-xs font-bold rounded-2xl hover:bg-slate-100 transition shadow-halus">
                <i data-lucide="arrow-left"></i> Indeks Wilayah
            </a>
            @hasanyrole('Super Admin|Admin Bidang 3')
            <a href="{{ route('admin.klasis.edit', $klasis->id) }}" class="text-center px-4 py-2 bg-brand-800 text-white text-xs font-bold rounded-lg hover:bg-brand-900 transition shadow-sm">
                <i data-lucide="pencil"></i> Modifikasi
            </a>
            @endhasanyrole
        </div>
    </div>

    {{-- MENU TAB FORMAL --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-halus overflow-hidden mb-10">
        <div class="flex border-b border-slate-200 bg-slate-50 overflow-x-auto">
            <button @click="activeTab = 'profil'" :class="{'border-b border-slate-200 text-brand-800 bg-white': activeTab === 'profil', 'text-slate-600 hover:text-slate-900': activeTab !== 'profil'}" class="px-6 py-4 text-xs font-bold focus:outline-none transition whitespace-nowrap">
                1. Administrasi & Kontak
            </button>
            <button @click="activeTab = 'jemaat'" :class="{'border-b border-slate-200 text-brand-800 bg-white': activeTab === 'jemaat', 'text-slate-600 hover:text-slate-900': activeTab !== 'jemaat'}" class="px-6 py-4 text-xs font-bold focus:outline-none transition whitespace-nowrap">
                2. Daftar Jemaat ({{ $klasis->jemaat->count() }})
            </button>
        </div>

        <div class="p-8 min-h-[350px]">
            
            {{-- TAB 1: BIODATA SIPIL --}}
            <div x-show="activeTab === 'profil'" x-cloak>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-x-12 gap-y-8">
                    <div>
                        <h4 class="text-xs font-semibold text-slate-400 border-b border-slate-100 pb-2 mb-4">Legalitas & Sejarah</h4>
                        <table class="w-full text-sm text-slate-700">
                            <tr class="border-b border-slate-50"><td class="py-2.5 font-bold w-1/3 text-xs">SK Pembentukan</td><td class="py-2.5 font-bold text-slate-900">{{ $klasis->nomor_sk_pembentukan ?? '-' }}</td></tr>
                            <tr class="border-b border-slate-50"><td class="py-2.5 font-bold w-1/3 text-xs">Tgl Berdiri</td><td class="py-2.5 font-bold text-slate-900">{{ $klasis->tanggal_pembentukan ? $klasis->tanggal_pembentukan->format('d M Y') : '-' }}</td></tr>
                            <tr class="border-b border-slate-50"><td class="py-2.5 font-bold w-1/3 text-xs">Klasis Induk</td><td class="py-2.5 font-bold text-slate-900">{{ $klasis->klasis_induk ?? '-' }}</td></tr>
                            <tr><td class="py-2.5 font-bold w-1/3 text-xs align-top">Sejarah Singkat</td><td class="py-2.5 text-xs text-slate-600 italic leading-relaxed">{{ $klasis->sejarah_singkat ?? 'Belum ada catatan sejarah.' }}</td></tr>
                        </table>
                    </div>
                    <div>
                        <h4 class="text-xs font-semibold text-slate-400 border-b border-slate-100 pb-2 mb-4">Kontak & Lokasi Geografis</h4>
                        <table class="w-full text-sm text-slate-700 mb-4">
                            <tr class="border-b border-slate-50"><td class="py-2.5 font-bold w-1/3 text-xs">Telepon Kantor</td><td class="py-2.5 font-mono text-xs font-bold text-slate-900">{{ $klasis->telepon_kantor ?? '-' }}</td></tr>
                            <tr class="border-b border-slate-50"><td class="py-2.5 font-bold w-1/3 text-xs">Surel (Email)</td><td class="py-2.5 text-xs font-bold text-slate-900">{{ $klasis->email_klasis ?? '-' }}</td></tr>
                            <tr class="border-b border-slate-50"><td class="py-2.5 font-bold w-1/3 text-xs align-top">Alamat Kantor</td><td class="py-2.5 bg-slate-50 p-3 rounded-lg border border-slate-200 text-xs leading-relaxed">{{ $klasis->alamat_kantor ?? '-' }}</td></tr>
                        </table>
                        
                        {{-- Peta wilayah pelayanan klasis (titik kantor dan/atau arsiran). --}}
                        @php $sudahDitandai = ($klasis->latitude && $klasis->longitude) || (\App\Support\PetaWilayah::adaKolomArsiran() && $klasis->arsiran_peta) || $klasis->kabupaten_kota; @endphp
                        @if($sudahDitandai && in_array(\App\Support\Wilayah::level(), ['sinode', 'klasis'], true))
                            <div class="h-64 rounded-lg border border-slate-200 overflow-hidden relative">
                                <iframe src="{{ route('admin.dashboard.peta_widget', ['klasis' => $klasis->id]) }}" class="absolute inset-0 w-full h-full border-0" loading="lazy" title="Peta wilayah {{ $klasis->nama_klasis }}"></iframe>
                            </div>
                        @else
                            <div class="h-32 bg-slate-50 rounded-lg border border-slate-200 flex flex-col items-center justify-center gap-2 text-center px-4">
                                <span class="text-xs font-bold text-slate-400">Wilayah klasis belum ditandai di peta.</span>
                                @hasanyrole('Super Admin|Admin Bidang 3')
                                    <a href="{{ route('admin.klasis.edit', $klasis->id) }}" class="btn-light btn-sm">Tandai sekarang</a>
                                @endhasanyrole
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- TAB 2: DAFTAR JEMAAT --}}
            <div x-show="activeTab === 'jemaat'" x-cloak>
                <div class="overflow-x-auto border border-slate-300 rounded-lg shadow-sm">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-slate-100 border-b border-slate-200 text-xs text-slate-700 font-bold">
                                <th class="px-5 py-3 text-center w-12">#</th>
                                <th class="px-5 py-3">Nama Jemaat / Organisasi</th>
                                <th class="px-5 py-3 text-center">Status</th>
                                <th class="px-5 py-3">Alamat / Lokasi</th>
                                <th class="px-5 py-3 text-center">Tindakan</th>
                            </tr>
                        </thead>
                        <tbody class="text-sm divide-y divide-slate-200">
                            @forelse($klasis->jemaat as $jemaat)
                            <tr class="hover:bg-slate-50 transition">
                                <td class="px-5 py-4 text-center font-mono text-xs text-slate-500">{{ $loop->iteration }}</td>
                                <td class="px-5 py-4 font-bold text-xs text-slate-900">
                                    {{ $jemaat->nama_jemaat }}
                                </td>
                                <td class="px-5 py-4 text-center">
                                    @php
                                        $statusClass = $jemaat->status_jemaat == 'Mandiri' 
                                            ? 'bg-green-100 text-green-800 border-green-300' 
                                            : 'bg-yellow-100 text-yellow-800 border-yellow-300';
                                    @endphp
                                    <span class="text-xs font-bold {{ $statusClass }} border px-2 py-0.5 rounded-lg">{{ $jemaat->status_jemaat ?? '-' }}</span>
                                </td>
                                <td class="px-5 py-4 text-xs text-slate-600">
                                    {{ Str::limit($jemaat->alamat ?? '-', 40) }}
                                </td>
                                <td class="px-5 py-4 text-center">
                                    <a href="{{ route('admin.jemaat.show', $jemaat->id) }}" class="text-slate-400 hover:text-brand-800 transition" title="Lihat Direktori Jemaat">
                                        <i data-lucide="folder-open" class="text-xs"></i>
                                    </a>
                                </td>
                            </tr>
                            @empty
                            <tr><td colspan="5" class="px-5 py-8 text-center text-xs text-slate-400 font-bold italic">Belum ada jemaat yang bernaung di wilayah ini.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>
</div>
@endsection