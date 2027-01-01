@extends('layouts.app')

@section('title', 'Buku Induk Kepegawaian')

@section('content')
<div class="space-y-6">

    {{-- HEADER & TOOLS --}}
    <div class="flex flex-col md:flex-row justify-between items-start md:items-end gap-4">
        <div>
            <h2 class="page-title">Buku Induk Kepegawaian</h2>
            <p class="page-sub">Sistem administrasi pangkalan data Pendeta, Pengajar, dan Staf.</p>
        </div>
        @if(\App\Support\Akses::boleh('pegawai_kelola'))
        <div class="flex flex-col sm:flex-row gap-2">
            <a href="{{ route('admin.kepegawaian.pegawai.create') }}" class="btn-primary">
                Registrasi Baru
            </a>
            <a href="{{ route('admin.kepegawaian.pegawai.import-form') }}" class="btn-light">
                Impor Excel
            </a>
            <a href="{{ route('admin.kepegawaian.pegawai.export') }}" class="btn-light">
                Ekspor Data
            </a>
        </div>
        @endif
    </div>

    {{-- STATISTIK RINGKAS --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="stat">
            <p class="stat-label">Total Personel</p>
            <p class="stat-value">{{ number_format($stats->total ?? 0) }}</p>
        </div>
        <div class="stat">
            <p class="stat-label">Pendeta Organik</p>
            <p class="stat-value">{{ number_format($stats->total_pendeta ?? 0) }}</p>
        </div>
        <div class="stat">
            <p class="stat-label">Pengajar / Guru</p>
            <p class="stat-value">{{ number_format($stats->total_pengajar ?? 0) }}</p>
        </div>
        <div class="stat">
            <p class="stat-label">Pegawai Kantor / Staf</p>
            <p class="stat-value">{{ number_format($stats->total_pegawai ?? 0) }}</p>
        </div>
    </div>

    {{-- FILTER SEARCH --}}
    <div class="bg-slate-50 border border-slate-200 rounded-lg p-4 shadow-sm flex flex-col md:flex-row gap-4">
        <form action="{{ route('admin.kepegawaian.pegawai.index') }}" method="GET" class="w-full flex flex-col md:flex-row gap-4">
            
            <div class="w-full md:w-48 flex-shrink-0">
                <select name="kategori" onchange="this.form.submit()" class="input">
                    <option value="">Semua Kategori</option>
                    <option value="Pendeta" {{ request('kategori') == 'Pendeta' ? 'selected' : '' }}>PENDETA</option>
                    <option value="Pengajar" {{ request('kategori') == 'Pengajar' ? 'selected' : '' }}>PENGAJAR</option>
                    <option value="Pegawai Kantor" {{ request('kategori') == 'Pegawai Kantor' ? 'selected' : '' }}>STAF KANTOR</option>
                </select>
            </div>

            <div class="w-full md:w-48 flex-shrink-0">
                <select name="status" onchange="this.form.submit()" class="input">
                    <option value="">Semua Status</option>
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
                <button type="submit" class="btn-light w-full">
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
                    <tr class="bg-slate-50 border-b border-slate-300 text-[13px] text-slate-700 font-semibold">
                        <th class="px-6 py-2.5 w-64">Identitas & Nomor Induk</th>
                        <th class="px-6 py-2.5">Kategori Personel</th>
                        <th class="px-6 py-2.5">Lokasi Penugasan</th>
                        <th class="px-6 py-2.5 text-left">Status Dinas</th>
                        <th class="px-6 py-2.5 text-left w-32">Tindakan</th>
                    </tr>
                </thead>
                <tbody class="text-sm divide-y divide-slate-200">
                    @forelse($pegawais as $p)
                        <tr class="hover:bg-slate-50 transition group">
                            <td class="px-6 py-2.5">
                                <div class="flex items-center gap-3">
                                    <div class="h-10 w-10 rounded-lg border border-slate-300 bg-slate-100 text-slate-400 flex items-center justify-center font-bold text-sm shadow-inner overflow-hidden shrink-0">
                                        @if($p->foto_diri && \Illuminate\Support\Facades\Storage::disk('public')->exists($p->foto_diri))
                                            <img src="{{ \Illuminate\Support\Facades\Storage::url($p->foto_diri) }}" class="h-full w-full object-cover">
                                        @else
                                            {{ substr($p->nama_lengkap, 0, 1) }}
                                        @endif
                                    </div>
                                    <div>
                                        <a href="{{ route('admin.kepegawaian.pegawai.show', $p->id) }}" class="font-medium text-slate-900 text-sm hover:text-brand-800 transition">{{ $p->nama_lengkap }}</a>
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
                            <td class="px-6 py-2.5">
                                <span class="block text-sm font-medium text-slate-800">{{ $p->jenis_pegawai }}</span>
                                <span class="text-xs text-brand-800 font-bold bg-brand-50 px-1.5 py-0.5 rounded-lg border border-brand-200 inline-block mt-1">
                                    {{ $p->jabatan_terakhir ?? 'Staf' }}
                                </span>
                            </td>
                            <td class="px-6 py-2.5">
                                @if($p->jemaat)
                                    <span class="block text-sm font-medium text-slate-700">{{ $p->jemaat->nama_jemaat }}</span>
                                    <span class="text-xs text-slate-500 font-bold">{{ $p->klasis->nama_klasis ?? '-' }}</span>
                                @elseif($p->belumDitempatkan())
                                    <span class="block text-sm font-medium text-slate-700">Penempatan belum dicatat</span>
                                    <span class="text-xs text-slate-500">Beribadah di {{ $p->jemaatIbadah->nama_jemaat ?? '-' }}</span>
                                @elseif($p->klasis)
                                    <span class="block text-sm font-medium text-slate-700">{{ $p->klasis->nama_klasis }}</span>
                                    <span class="text-xs text-slate-500 font-bold">Kantor Klasis</span>
                                @else
                                    <span class="block text-sm font-medium text-slate-700">Kantor Sinode</span>
                                @endif
                            </td>
                            <td class="px-6 py-2.5 text-left">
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
                            <td class="px-6 py-2.5 text-left">
                                <div class="flex gap-4">
                                    <a href="{{ route('admin.kepegawaian.pegawai.show', $p->id) }}" class="aksi" title="Buka Arsip">Buka</a>
                                    
                                    @if(\App\Support\Akses::boleh('pegawai_kelola'))
                                    <a href="{{ route('admin.kepegawaian.pegawai.edit', $p->id) }}" class="aksi" title="Modifikasi">Ubah</a>
                                    
                                    {{-- TOMBOL HAPUS DITAMBAHKAN DI SINI --}}
                                    <form action="{{ route('admin.kepegawaian.pegawai.destroy', $p->id) }}" method="POST" class="inline" onsubmit="return confirm('Hapus pegawai ini? Data personel dipindahkan ke arsip (riwayat SK, pendidikan, dan mutasi tetap tersimpan), akun login-nya dihapus permanen, dan NIPG-nya tidak dapat dipakai untuk pegawai baru. Lanjutkan?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="aksi-hapus" title="Hapus Arsip Personel">
                                            Hapus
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