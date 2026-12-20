@extends('layouts.app')

@section('title', 'Buku Induk Kepegawaian')

@section('content')
<div class="space-y-6">

    {{-- HEADER & TOOLS --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-halus flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <h2 class="text-lg font-semibold text-slate-900">Buku Induk Kepegawaian</h2>
            <p class="text-xs text-slate-600 mt-1">Sistem administrasi pangkalan data Pendeta, Pengajar, dan Staf.</p>
        </div>
        @if(\App\Support\Akses::boleh('pegawai_kelola'))
        <div class="flex flex-col sm:flex-row gap-2">
            <a href="{{ route('admin.kepegawaian.pegawai.create') }}" class="bg-brand-800 hover:bg-brand-900 text-white px-4 py-2 rounded-lg text-xs font-bold tracking-wide shadow-sm transition flex items-center justify-center">
                <i data-lucide="user-plus"></i> Registrasi Baru
            </a>
            <a href="{{ route('admin.kepegawaian.pegawai.export') }}" class="bg-green-700 hover:bg-green-800 text-white px-4 py-2 rounded-lg text-xs font-bold tracking-wide shadow-sm transition flex items-center justify-center">
                <i data-lucide="file-spreadsheet"></i> Ekspor Data
            </a>
        </div>
        @endif
    </div>

    {{-- STATISTIK RINGKAS --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="bg-white p-4 border border-slate-200/80 shadow-halus text-center">
            <p class="text-xs font-bold text-slate-500">Total Personel</p>
            <p class="text-xl font-semibold text-slate-900 mt-1">{{ number_format($stats->total ?? 0) }}</p>
        </div>
        <div class="bg-white p-4 border border-slate-200/80 shadow-halus text-center border-b-4">
            <p class="text-xs font-bold text-slate-500">Pendeta Organik</p>
            <p class="text-xl font-semibold text-brand-900 mt-1">{{ number_format($stats->total_pendeta ?? 0) }}</p>
        </div>
        <div class="bg-white p-4 border border-slate-200/80 shadow-halus text-center border-b-4">
            <p class="text-xs font-bold text-slate-500">Pengajar / Guru</p>
            <p class="text-xl font-semibold text-green-900 mt-1">{{ number_format($stats->total_pengajar ?? 0) }}</p>
        </div>
        <div class="bg-brand-800 p-4 border border-slate-900 shadow-sm text-center">
            <p class="text-xs font-bold text-slate-400">Pegawai Kantor / Staf</p>
            <p class="text-xl font-semibold text-white mt-1">{{ number_format($stats->total_pegawai ?? 0) }}</p>
        </div>
    </div>

    {{-- FILTER SEARCH --}}
    <div class="bg-slate-50 border border-slate-200 rounded-lg p-4 shadow-sm flex flex-col md:flex-row gap-4">
        <form action="{{ route('admin.kepegawaian.pegawai.index') }}" method="GET" class="w-full flex flex-col md:flex-row gap-4">
            
            <div class="w-full md:w-48 flex-shrink-0">
                <select name="kategori" onchange="this.form.submit()" class="input w-full font-bold">
                    <option value="">- Semua Kategori -</option>
                    <option value="Pendeta" {{ request('kategori') == 'Pendeta' ? 'selected' : '' }}>PENDETA</option>
                    <option value="Pengajar" {{ request('kategori') == 'Pengajar' ? 'selected' : '' }}>PENGAJAR</option>
                    <option value="Pegawai Kantor" {{ request('kategori') == 'Pegawai Kantor' ? 'selected' : '' }}>STAF KANTOR</option>
                </select>
            </div>

            <div class="w-full md:w-48 flex-shrink-0">
                <select name="status" onchange="this.form.submit()" class="input w-full font-bold">
                    <option value="">- Semua Status -</option>
                    <option value="Aktif" {{ request('status') == 'Aktif' ? 'selected' : '' }}>AKTIF BERDinas</option>
                    <option value="Pensiun" {{ request('status') == 'Pensiun' ? 'selected' : '' }}>PURNA TUGAS</option>
                    <option value="Meninggal" {{ request('status') == 'Meninggal' ? 'selected' : '' }}>MENINGGAL DUNIA</option>
                </select>
            </div>

            <div class="relative flex-grow">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <i data-lucide="search" class="text-slate-400"></i>
                </div>
                <input type="text" name="search" value="{{ request('search') }}" 
                    class="input pl-10 w-full" 
                    placeholder="Pencarian Nama Personel atau NIP/NIPG...">
            </div>

            <div class="flex-shrink-0">
                <button type="submit" class="w-full bg-white border border-slate-300 hover:bg-slate-100 text-slate-700 px-6 py-2.5 rounded-lg text-xs font-bold transition">
                    Saring Data
                </button>
            </div>
        </form>
    </div>

    {{-- TABEL DATA --}}
    <div class="bg-white border border-slate-200/80 rounded-2xl shadow-halus overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-100 border-b border-slate-200 text-xs text-slate-700 font-bold">
                        <th class="px-6 py-3 w-64">Identitas & Nomor Induk</th>
                        <th class="px-6 py-3">Kategori Personel</th>
                        <th class="px-6 py-3">Lokasi Penugasan</th>
                        <th class="px-6 py-3 text-center">Status Dinas</th>
                        <th class="px-6 py-3 text-center w-32">Tindakan</th>
                    </tr>
                </thead>
                <tbody class="text-sm divide-y divide-slate-200">
                    @forelse($pegawais as $p)
                        <tr class="hover:bg-slate-50 transition group">
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    <div class="h-10 w-10 rounded-lg border border-slate-300 bg-slate-100 text-slate-400 flex items-center justify-center font-bold text-sm shadow-inner overflow-hidden shrink-0">
                                        @if($p->foto_diri && \Illuminate\Support\Facades\Storage::disk('public')->exists($p->foto_diri))
                                            <img src="{{ \Illuminate\Support\Facades\Storage::url($p->foto_diri) }}" class="h-full w-full object-cover">
                                        @else
                                            {{ substr($p->nama_lengkap, 0, 1) }}
                                        @endif
                                    </div>
                                    <div>
                                        <a href="{{ route('admin.kepegawaian.pegawai.show', $p->id) }}" class="font-bold text-slate-900 text-xs hover:text-brand-800 transition">{{ $p->nama_lengkap }}</a>
                                        <div class="text-xs text-slate-500 font-mono mt-1 font-bold">
                                            @if($p->jenis_pegawai == 'Pendeta')
                                                NIPG: {{ $p->nipg ?? '-' }}
                                            @else
                                                NIP/NIK: {{ $p->nip ?? '-' }}
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <span class="block text-xs font-bold text-slate-800">{{ $p->jenis_pegawai }}</span>
                                <span class="text-xs text-brand-800 font-bold bg-brand-50 px-1.5 py-0.5 rounded-lg border border-brand-200 inline-block mt-1">
                                    {{ $p->jabatan_terakhir ?? 'Staf' }}
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                @if($p->jemaat)
                                    <span class="block text-xs font-bold text-slate-700">{{ $p->jemaat->nama_jemaat }}</span>
                                    <span class="text-xs text-slate-500 font-bold">{{ $p->klasis->nama_klasis ?? '-' }}</span>
                                @elseif($p->klasis)
                                    <span class="block text-xs font-bold text-slate-700">{{ $p->klasis->nama_klasis }}</span>
                                    <span class="text-xs text-slate-500 font-bold">Kantor Klasis</span>
                                @else
                                    <span class="block text-xs font-bold text-slate-700">Kantor Sinode</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-center">
                                @php
                                    $statusConfig = match($p->status_aktif) {
                                        'Aktif' => 'bg-green-100 text-green-800 border-green-300',
                                        'Pensiun', 'Emeritus' => 'bg-yellow-100 text-yellow-800 border-yellow-300',
                                        'Tugas Belajar', 'Cuti' => 'bg-sky-100 text-sky-800 border-sky-300',
                                        'Meninggal' => 'bg-gray-200 text-gray-600 border-gray-400',
                                        default => 'bg-red-100 text-red-800 border-red-300',
                                    };
                                @endphp
                                <span class="px-2 py-0.5 rounded-lg text-xs font-semibold border {{ $statusConfig }}">
                                    {{ $p->status_aktif }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-center">
                                <div class="flex justify-center gap-3">
                                    <a href="{{ route('admin.kepegawaian.pegawai.show', $p->id) }}" class="text-slate-400 hover:text-brand-800 transition" title="Buka Arsip"><i data-lucide="folder-open" class="text-sm"></i></a>
                                    
                                    @if(\App\Support\Akses::boleh('pegawai_kelola'))
                                    <a href="{{ route('admin.kepegawaian.pegawai.edit', $p->id) }}" class="text-slate-400 hover:text-yellow-600 transition" title="Modifikasi"><i data-lucide="pencil" class="text-sm"></i></a>
                                    
                                    {{-- TOMBOL HAPUS DITAMBAHKAN DI SINI --}}
                                    <form action="{{ route('admin.kepegawaian.pegawai.destroy', $p->id) }}" method="POST" class="inline" onsubmit="return confirm('Hapus pegawai ini? Data personel dipindahkan ke arsip (riwayat SK, pendidikan, dan mutasi tetap tersimpan), akun login-nya dihapus permanen, dan NIPG-nya tidak dapat dipakai untuk pegawai baru. Lanjutkan?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-slate-400 hover:text-red-700 transition" title="Hapus Arsip Personel">
                                            <i data-lucide="trash-2" class="text-sm"></i>
                                        </button>
                                    </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-12 text-center text-slate-500 text-sm">
                                
                                Data kepegawaian tidak ditemukan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        
        @if(method_exists($pegawais, 'hasPages') && $pegawais->hasPages())
            <div class="px-6 py-4 border-t border-slate-200 bg-slate-50">
                {{ $pegawais->withQueryString()->links() }}
            </div>
        @endif
    </div>
</div>
@endsection