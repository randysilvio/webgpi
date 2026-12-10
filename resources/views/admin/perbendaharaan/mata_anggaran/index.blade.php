@extends('layouts.app')

@section('title', 'Daftar Mata Anggaran (COA)')

@section('content')
<div class="space-y-6">

    {{-- HEADER & TOOLS --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-halus flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <h2 class="text-lg font-semibold text-slate-900">Mata Anggaran (COA)</h2>
            <p class="text-xs text-slate-600 mt-1">Daftar Kode Akun Standar untuk klasifikasi Pendapatan dan Belanja.</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('admin.perbendaharaan.mata-anggaran.create') }}" class="bg-brand-800 hover:bg-brand-900 text-white px-4 py-2 rounded-lg text-xs font-bold tracking-wide shadow-sm transition flex items-center justify-center">
                <i data-lucide="plus"></i> Registrasi Akun Baru
            </a>
        </div>
    </div>

    {{-- FILTER SEARCH --}}
    <div class="bg-slate-50 border border-slate-200 rounded-lg p-4 shadow-sm flex flex-col md:flex-row gap-4">
        <form action="{{ route('admin.perbendaharaan.mata-anggaran.index') }}" method="GET" class="w-full flex flex-col md:flex-row gap-4">
            
            <div class="relative flex-grow">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <i data-lucide="search" class="text-slate-400"></i>
                </div>
                <input type="text" name="search" value="{{ request('search') }}" 
                    class="input pl-10 w-full" 
                    placeholder="Pencarian Nomor Kode atau Uraian Mata Anggaran...">
            </div>

            <div class="w-full md:w-64 flex-shrink-0">
                <select name="jenis" onchange="this.form.submit()" class="input w-full font-bold">
                    <option value="">-- Semua Klasifikasi --</option>
                    <option value="Pendapatan" {{ request('jenis') == 'Pendapatan' ? 'selected' : '' }}>Hanya Pendapatan</option>
                    <option value="Belanja" {{ request('jenis') == 'Belanja' ? 'selected' : '' }}>Hanya Belanja</option>
                </select>
            </div>

            <div class="flex-shrink-0">
                <button type="submit" class="w-full bg-white border border-slate-300 hover:bg-slate-100 text-slate-700 px-6 py-2.5 rounded-lg text-xs font-bold transition">
                    Cari Akun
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
                        <th class="px-6 py-3 w-32">Kode Registrasi</th>
                        <th class="px-6 py-3">Uraian Mata Anggaran</th>
                        <th class="px-6 py-3 text-center w-32">Klasifikasi</th>
                        <th class="px-6 py-3 w-40">Kategori Kelompok</th>
                        <th class="px-6 py-3 text-center w-24">Status</th>
                        <th class="px-6 py-3 text-center w-24">Tindakan</th>
                    </tr>
                </thead>
                <tbody class="text-sm divide-y divide-slate-200">
                    @forelse($mataAnggarans as $ma)
                        <tr class="hover:bg-slate-50 transition group">
                            <td class="px-6 py-4">
                                <span class="font-mono font-bold text-brand-800 bg-brand-50 border border-brand-200 px-2.5 py-1 rounded-lg text-xs">
                                    {{ $ma->kode }}
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                <div class="font-bold text-slate-900 text-xs">{{ $ma->nama_mata_anggaran }}</div>
                                @if($ma->deskripsi)
                                    <div class="text-xs text-slate-500 font-medium mt-1 truncate max-w-sm">{{ $ma->deskripsi }}</div>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-center">
                                <span class="px-2 py-1 rounded-lg text-xs font-bold {{ $ma->jenis == 'Pendapatan' ? 'bg-green-50 border border-green-200 text-green-800' : 'bg-red-50 border border-red-200 text-red-800' }}">
                                    {{ $ma->jenis }}
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                <span class="text-xs text-slate-600 font-bold">{{ $ma->kelompok ?? '-' }}</span>
                            </td>
                            <td class="px-6 py-4 text-center">
                                @if($ma->is_active)
                                    <span class="text-xs font-bold text-green-700 bg-green-100 border border-green-300 px-2 py-0.5 rounded-lg">Aktif</span>
                                @else
                                    <span class="text-xs font-bold text-slate-500 bg-slate-100 border border-slate-300 px-2 py-0.5 rounded-lg">Pasif</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-center">
                                <div class="flex justify-center gap-3">
                                    <a href="{{ route('admin.perbendaharaan.mata-anggaran.edit', $ma->id) }}" class="text-slate-400 hover:text-yellow-600 transition" title="Modifikasi Akun">
                                        <i data-lucide="pencil"></i>
                                    </a>
                                    
                                    @hasanyrole('Super Admin')
                                    <form action="{{ route('admin.perbendaharaan.mata-anggaran.destroy', $ma->id) }}" method="POST" class="inline" onsubmit="return confirm('Perhatian: Aksi ini akan menonaktifkan akun. Data historis pada Buku Kas tidak akan terhapus, namun akun tidak dapat digunakan untuk jurnal baru. Lanjutkan?');">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="text-slate-400 hover:text-red-700 transition" title="Non-aktifkan Akun">
                                            <i data-lucide="trash-2"></i>
                                        </button>
                                    </form>
                                    @endhasanyrole
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-slate-500 text-sm">
                                
                                Pangkalan data Mata Anggaran masih kosong.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        
        @if($mataAnggarans->hasPages())
            <div class="px-6 py-4 border-t border-slate-200 bg-slate-50">
                {{ $mataAnggarans->withQueryString()->links() }}
            </div>
        @endif
    </div>

    {{-- INFO PANDUAN --}}
    <div class="mt-4 bg-slate-50 border border-slate-300 rounded-lg p-4 flex items-start gap-3 shadow-sm">
        <i data-lucide="info" class="text-brand-800 mt-0.5"></i>
        <div class="text-xs text-slate-600 leading-relaxed font-bold">
            <strong>Pedoman Penggunaan:</strong> Direktori Mata Anggaran (Chart of Accounts) merupakan fondasi utama bagi pencatatan <strong>Buku Kas Umum</strong> maupun penyusunan <strong>Rencana Anggaran Pendapatan dan Belanja (RAPB)</strong>. Pastikan kodifikasi akun telah divalidasi dan memenuhi standar akuntansi Sinode sebelum digunakan dalam transaksi.
        </div>
    </div>
</div>
@endsection