@extends('layouts.app')

@section('title', 'Direktori Registrasi Jemaat')

@section('content')
<div class="space-y-6">

    {{-- HEADER & TOOLS --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-halus flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <h2 class="text-lg font-semibold text-slate-900">Buku Register Jemaat</h2>
            <p class="text-xs text-slate-600 mt-1">Pangkalan data pendaftaran dan status gereja / unit jemaat wilayah.</p>
        </div>
        <div class="flex flex-col sm:flex-row gap-2">
            @can('import jemaat')
            <a href="{{ route('admin.jemaat.import-form') }}" class="bg-white border border-slate-300 text-slate-700 px-4 py-2 rounded-lg text-xs font-bold hover:bg-slate-100 transition flex items-center">
                <i data-lucide="file-spreadsheet" class="text-green-700"></i> Import Data
            </a>
            @endcan
            @can('export jemaat')
            <a href="{{ route('admin.jemaat.export', request()->query()) }}" class="bg-white border border-slate-300 text-slate-700 px-4 py-2 rounded-lg text-xs font-bold hover:bg-slate-100 transition flex items-center">
                <i data-lucide="download" class="text-brand-800"></i> Export Data
            </a>
            @endcan
            
            {{-- PENGAMANAN: Tombol Tambah Institusi Jemaat disembunyikan dari Admin Jemaat --}}
            @if(\App\Support\Akses::boleh('jemaat_tambah'))
            <a href="{{ route('admin.jemaat.create') }}" class="bg-brand-800 hover:bg-brand-900 text-white px-4 py-2 rounded-lg text-xs font-bold shadow-sm transition flex items-center">
                <i data-lucide="plus"></i> Pendaftaran Baru
            </a>
            @endif
        </div>
    </div>

    {{-- STATISTIK RINGKAS --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="bg-white p-4 border border-slate-200/80 shadow-halus text-center">
            <p class="text-xs font-bold text-slate-500">Total Jemaat / Gereja</p>
            <p class="text-xl font-semibold text-slate-900 mt-1">{{ number_format($stats->total ?? 0) }}</p>
        </div>
        <div class="bg-white p-4 border border-slate-200/80 shadow-halus text-center border-b-4">
            <p class="text-xs font-bold text-slate-500">Status: Mandiri</p>
            <p class="text-xl font-semibold text-green-800 mt-1">{{ number_format($stats->total_mandiri ?? 0) }}</p>
        </div>
        <div class="bg-white p-4 border border-slate-200/80 shadow-halus text-center border-b-4">
            <p class="text-xs font-bold text-slate-500">Bakal Jemaat / Pos Pelayanan</p>
            <p class="text-xl font-semibold text-yellow-800 mt-1">{{ number_format(($stats->total_bakal ?? 0) + ($stats->total_pos ?? 0)) }}</p>
        </div>
        <div class="bg-brand-800 p-4 border border-slate-900 shadow-sm text-center">
            <p class="text-xs font-bold text-slate-400">Akumulasi Populasi Umat</p>
            <p class="text-xl font-semibold text-white mt-1">{{ number_format($stats->total_jiwa ?? 0) }}</p>
        </div>
    </div>

    {{-- FILTER SEARCH --}}
    <div class="bg-slate-50 border border-slate-200 rounded-lg p-4 shadow-sm flex flex-col md:flex-row gap-4">
        <form action="{{ route('admin.jemaat.index') }}" method="GET" class="w-full flex flex-col md:flex-row gap-4">
            
            @if(Auth::user()->hasAnyRole(['Super Admin', 'Admin Bidang 3']) && isset($klasisFilterOptions))
            <div class="w-full md:w-64 flex-shrink-0">
                <select name="klasis_id" class="input w-full font-bold" onchange="this.form.submit()">
                    <option value="">-- Wilayah Klasis (Semua) --</option>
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
                <button type="submit" class="w-full bg-brand-800 hover:bg-brand-900 text-white px-6 py-2.5 rounded-lg text-xs font-bold transition">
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
                        <th class="px-5 py-3 w-20 text-center">Ref ID</th>
                        <th class="px-5 py-3">Nama Jemaat & Kode</th>
                        <th class="px-5 py-3">Wilayah Klasis</th>
                        <th class="px-5 py-3 text-center">Klasifikasi Status</th>
                        <th class="px-5 py-3 text-center">Populasi Umat</th>
                        <th class="px-5 py-3 text-center w-24">Tindakan</th>
                    </tr>
                </thead>
                <tbody class="text-sm divide-y divide-slate-200">
                    @forelse ($jemaatData as $jemaat)
                        <tr class="hover:bg-slate-50 transition group">
                            <td class="px-5 py-4 text-center">
                                <span class="text-xs font-mono font-bold text-slate-400">#{{ $jemaat->id }}</span>
                            </td>
                            <td class="px-5 py-4">
                                <a href="{{ route('admin.jemaat.show', $jemaat->id) }}" class="font-bold text-slate-900 hover:text-brand-800 text-xs">
                                    {{ $jemaat->nama_jemaat }}
                                </a>
                                <div class="text-xs text-slate-500 font-mono font-bold mt-1 bg-slate-100 border border-slate-200 px-1.5 py-0.5 rounded-lg inline-block">
                                    KODE: {{ $jemaat->kode_jemaat ?? 'KOSONG' }}
                                </div>
                            </td>
                            <td class="px-5 py-4">
                                <span class="text-xs font-bold text-slate-700">{{ $jemaat->klasis->nama_klasis ?? '-' }}</span>
                            </td>
                            <td class="px-5 py-4 text-center">
                                @php
                                    $statusColor = match($jemaat->status_jemaat) {
                                        'Mandiri' => 'bg-green-100 text-green-800 border-green-300',
                                        'Bakal Jemaat' => 'bg-yellow-100 text-yellow-800 border-yellow-300',
                                        default => 'bg-gray-100 text-gray-600 border-gray-300'
                                    };
                                @endphp
                                <span class="px-2 py-0.5 text-xs font-bold rounded-lg border {{ $statusColor }}">
                                    {{ $jemaat->status_jemaat }}
                                </span>
                            </td>
                            <td class="px-5 py-4 text-center">
                                <div class="flex justify-center gap-4 text-xs font-bold text-slate-600">
                                    <div class="text-center bg-slate-50 border border-slate-200 p-1.5 rounded-lg w-14">
                                        <span class="block font-semibold text-slate-900 text-xs">{{ number_format($jemaat->real_kk > 0 ? $jemaat->real_kk : ($jemaat->jumlah_kk ?? 0)) }}</span>
                                        <span class="text-[8px] text-slate-400 mt-0.5 block">Keluarga</span>
                                    </div>
                                    <div class="text-center bg-brand-50 border border-brand-200 p-1.5 rounded-lg w-14">
                                        <span class="block font-semibold text-brand-900 text-xs">{{ number_format($jemaat->real_jiwa > 0 ? $jemaat->real_jiwa : ($jemaat->jumlah_total_jiwa ?? 0)) }}</span>
                                        <span class="text-[8px] text-brand-400 mt-0.5 block">Jiwa</span>
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-4 text-center">
                                <div class="flex justify-center gap-3">
                                    {{-- Semua orang bisa lihat profil (Read-Only) --}}
                                    <a href="{{ route('admin.jemaat.show', $jemaat->id) }}" class="text-slate-400 hover:text-brand-800 transition" title="Buka Detail Profil">
                                        <i data-lucide="folder-open" class="text-xs"></i>
                                    </a>

                                    {{-- Modifikasi HANYA untuk Klasis dan Sinode --}}
                                    @if(\App\Support\Akses::boleh('jemaat_ubah'))
                                    <a href="{{ route('admin.jemaat.edit', $jemaat->id) }}" class="text-slate-400 hover:text-yellow-600 transition" title="Modifikasi Data Institusi">
                                        <i data-lucide="pencil" class="text-xs"></i>
                                    </a>
                                    @endif

                                    {{-- Hapus HANYA untuk Sinode --}}
                                    @if(\App\Support\Akses::boleh('jemaat_hapus'))
                                    <form action="{{ route('admin.jemaat.destroy', $jemaat->id) }}" method="POST" onsubmit="return confirm('PERINGATAN: Hapus Data Jemaat?\n\nJemaat hanya dapat dihapus bila sudah tidak memiliki anggota. Lanjutkan?');" class="inline">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="text-slate-400 hover:text-red-700 transition" title="Hapus Jemaat">
                                            <i data-lucide="trash-2" class="text-xs"></i>
                                        </button>
                                    </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-12 text-center text-slate-500 text-xs italic">
                                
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