@extends('layouts.app')

@section('title', 'Direktori Registrasi Jemaat')

@section('content')
<div class="space-y-6">

    {{-- HEADER & TOOLS --}}
    <div class="flex flex-col md:flex-row justify-between items-start md:items-end gap-4">
        <div>
            <h2 class="page-title">Buku Register Jemaat</h2>
            <p class="page-sub">Pangkalan data pendaftaran dan status gereja / unit jemaat wilayah.</p>
        </div>
        <div class="flex flex-col sm:flex-row gap-2">
            @can('import jemaat')
            <a href="{{ route('admin.jemaat.import-form') }}" class="btn-light">
                Import Data
            </a>
            @endcan
            @can('export jemaat')
            <a href="{{ route('admin.jemaat.export', request()->query()) }}" class="btn-light">
                Export Data
            </a>
            @endcan
            
            {{-- PENGAMANAN: Tombol Tambah Institusi Jemaat disembunyikan dari Admin Jemaat --}}
            @if(\App\Support\Akses::boleh('jemaat_tambah'))
            <a href="{{ route('admin.jemaat.create') }}" class="btn-primary">
                Pendaftaran Baru
            </a>
            @endif
        </div>
    </div>

    {{-- STATISTIK RINGKAS --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="stat">
            <p class="stat-label">Total Jemaat / Gereja</p>
            <p class="stat-value">{{ number_format($stats->total ?? 0) }}</p>
        </div>
        <div class="stat">
            <p class="stat-label">Status: Mandiri</p>
            <p class="stat-value">{{ number_format($stats->total_mandiri ?? 0) }}</p>
        </div>
        <div class="stat">
            <p class="stat-label">Bakal Jemaat / Pos Pelayanan</p>
            <p class="stat-value">{{ number_format(($stats->total_bakal ?? 0) + ($stats->total_pos ?? 0)) }}</p>
        </div>
        <div class="stat">
            <p class="stat-label">Akumulasi Populasi Umat</p>
            <p class="stat-value">{{ number_format($stats->total_jiwa ?? 0) }}</p>
        </div>
    </div>

    {{-- FILTER SEARCH --}}
    <div class="bg-slate-50 border border-slate-200 rounded-lg p-4 shadow-sm flex flex-col md:flex-row gap-4">
        <form action="{{ route('admin.jemaat.index') }}" method="GET" class="w-full flex flex-col md:flex-row gap-4">
            
            @if(Auth::user()->hasAnyRole(['Super Admin', 'Admin Bidang 3']) && isset($klasisFilterOptions))
            <div class="w-full md:w-64 flex-shrink-0">
                <select name="klasis_id" class="input" onchange="this.form.submit()">
                    <option value="">Wilayah Klasis (Semua)</option>
                    @foreach($klasisFilterOptions as $id => $nama)
                        <option value="{{ $id }}" {{ request('klasis_id') == $id ? 'selected' : '' }}>{{ $nama }}</option>
                    @endforeach
                </select>
            </div>
            @endif

            <div class="relative flex-grow">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <i data-lucide="search" class="text-slate-400"></i>
                </div>
                <input type="text" name="search" value="{{ request('search') }}" 
                    class="input pl-10 w-full" 
                    placeholder="Pencarian Nama Jemaat atau Kode Registrasi...">
            </div>

            <div class="flex-shrink-0">
                <button type="submit" class="btn-primary w-full">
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
                        <th class="px-5 py-2.5 w-20 text-left">Ref ID</th>
                        <th class="px-5 py-2.5">Nama Jemaat & Kode</th>
                        <th class="px-5 py-2.5">Wilayah Klasis</th>
                        <th class="px-5 py-2.5 text-left">Klasifikasi Status</th>
                        <th class="px-5 py-2.5 text-left">Populasi Umat</th>
                        <th class="px-5 py-2.5 text-left w-24">Tindakan</th>
                    </tr>
                </thead>
                <tbody class="text-sm divide-y divide-slate-200">
                    @forelse ($jemaatData as $jemaat)
                        <tr class="hover:bg-slate-50 transition group">
                            <td class="px-5 py-2.5 text-left">
                                <span class="text-xs font-mono font-bold text-slate-400">#{{ $jemaat->id }}</span>
                            </td>
                            <td class="px-5 py-2.5">
                                <a href="{{ route('admin.jemaat.show', $jemaat->id) }}" class="font-medium text-slate-900 hover:text-brand-800 text-sm">
                                    {{ $jemaat->nama_jemaat }}
                                </a>
                                <div class="text-xs text-slate-600 mt-0.5">
                                    Kode {{ $jemaat->kode_jemaat ?? 'belum ada' }}
                                </div>
                            </td>
                            <td class="px-5 py-2.5">
                                <span class="text-sm font-medium text-slate-700">{{ $jemaat->klasis->nama_klasis ?? '-' }}</span>
                            </td>
                            <td class="px-5 py-2.5 text-left">
                                @php
                                    $statusColor = match($jemaat->status_jemaat) {
                                        'Mandiri' => 'bg-green-100 text-green-800 border-green-300',
                                        'Bakal Jemaat' => 'bg-yellow-100 text-yellow-800 border-yellow-300',
                                        default => 'bg-gray-100 text-gray-600 border-gray-300'
                                    };
                                @endphp
                                <span class="badge {{ $statusColor }}">
                                    {{ $jemaat->status_jemaat }}
                                </span>
                            </td>
                            <td class="px-5 py-2.5 text-left">
                                <div class="font-medium text-slate-900">{{ number_format($jemaat->jiwa_resmi ?? 0, 0, ',', '.') }} jiwa</div>
                                <div class="text-xs text-slate-600">{{ number_format($jemaat->kk_resmi ?? 0, 0, ',', '.') }} keluarga</div>
                            </td>
                            <td class="px-5 py-2.5 text-left">
                                <div class="flex gap-4">
                                    {{-- Semua orang bisa lihat profil (Read-Only) --}}
                                    <a href="{{ route('admin.jemaat.show', $jemaat->id) }}" class="aksi" title="Buka Detail Profil">
                                        Buka
                                    </a>

                                    {{-- Modifikasi HANYA untuk Klasis dan Sinode --}}
                                    @if(\App\Support\Akses::boleh('jemaat_ubah'))
                                    <a href="{{ route('admin.jemaat.edit', $jemaat->id) }}" class="aksi" title="Modifikasi Data Institusi">
                                        Ubah
                                    </a>
                                    @endif

                                    {{-- Hapus HANYA untuk Sinode --}}
                                    @if(\App\Support\Akses::boleh('jemaat_hapus'))
                                    <form action="{{ route('admin.jemaat.destroy', $jemaat->id) }}" method="POST" onsubmit="return confirm('PERINGATAN: Hapus Data Jemaat?\n\nJemaat hanya dapat dihapus bila sudah tidak memiliki anggota. Lanjutkan?');" class="inline">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="aksi-hapus" title="Hapus Jemaat">
                                            Hapus
                                        </button>
                                    </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-12 text-center text-slate-500 text-xs">
                                
                                Pangkalan Data Jemaat masih kosong.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        
        @if($jemaatData->hasPages())
            <div class="px-5 py-4 border-t border-slate-200 bg-slate-50">
                {{ $jemaatData->withQueryString()->links() }}
            </div>
        @endif
    </div>
</div>
@endsection