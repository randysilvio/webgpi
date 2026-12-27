@extends('layouts.app')

@section('title', 'Buku Inventaris Aktiva Tetap')

@section('content')
<div class="space-y-6">

    {{-- HEADER & TOOLS --}}
    <div class="flex flex-col md:flex-row justify-between items-start md:items-end gap-4">
        <div>
            <h2 class="page-title">Register Inventaris & Aset</h2>
            <p class="page-sub">Pangkalan data pencatatan, pemeliharaan, dan valuasi kekayaan organisasi.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            {{-- TOMBOL CETAK KESELURUHAN LAPORAN --}}
            <a href="{{ route('admin.perbendaharaan.aset.cetak-semua', request()->query()) }}" target="_blank" class="btn-light">
                Cetak Laporan
            </a>
            
            <a href="{{ route('admin.perbendaharaan.aset.create') }}" class="btn-primary">
                Catat Inventaris Baru
            </a>
        </div>
    </div>

    {{-- STATISTIK RINGKAS --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="stat">
            <p class="stat-label">Akumulasi Nilai Aset</p>
            <p class="stat-value">Rp {{ number_format($totalNilaiAset ?? 0, 0, ',', '.') }}</p>
        </div>
        <div class="stat">
            <p class="stat-label">Total Barang/Aset</p>
            <p class="stat-value">{{ number_format($totalAset ?? 0) }}</p>
        </div>
        <div class="stat">
            <p class="stat-label">Kondisi Baik</p>
            <p class="stat-value">{{ number_format($asetBaik ?? 0) }}</p>
        </div>
        <div class="stat">
            <p class="stat-label">Kondisi Rusak</p>
            <p class="stat-value">{{ number_format($asetRusak ?? 0) }}</p>
        </div>
    </div>

    {{-- FILTER SEARCH --}}
    <div class="bg-slate-50 border border-slate-200 rounded-lg p-4 shadow-sm flex flex-col md:flex-row gap-4">
        <form action="{{ route('admin.perbendaharaan.aset.index') }}" method="GET" class="w-full flex flex-col md:flex-row gap-4">
            
            <div class="w-full md:w-48 flex-shrink-0">
                <select name="kategori" onchange="this.form.submit()" class="input">
                    <option value="">Semua Kategori</option>
                    @foreach(['Tanah', 'Gedung', 'Kendaraan', 'Peralatan Elektronik', 'Meubelair', 'Alat Musik', 'Lainnya'] as $cat)
                        <option value="{{ $cat }}" {{ request('kategori') == $cat ? 'selected' : '' }}>{{ strtoupper($cat) }}</option>
                    @endforeach
                </select>
            </div>

            <div class="w-full md:w-48 flex-shrink-0">
                <select name="kondisi" onchange="this.form.submit()" class="input">
                    <option value="">Semua Kondisi</option>
                    <option value="Baik" {{ request('kondisi') == 'Baik' ? 'selected' : '' }}>Kondisi Baik</option>
                    <option value="Rusak Ringan" {{ request('kondisi') == 'Rusak Ringan' ? 'selected' : '' }}>Rusak Ringan</option>
                    <option value="Rusak Berat" {{ request('kondisi') == 'Rusak Berat' ? 'selected' : '' }}>Rusak Berat</option>
                </select>
            </div>

            <div class="relative flex-grow">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <i data-lucide="search" class="text-slate-400"></i>
                </div>
                <input type="text" name="search" value="{{ request('search') }}" 
                    class="input pl-10 w-full" 
                    placeholder="Pencarian Nama Barang atau Kode Identitas...">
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
                        <th class="px-6 py-2.5 w-48">Kode & Identitas Barang</th>
                        <th class="px-6 py-2.5">Otoritas Kepemilikan & Kategori</th>
                        <th class="px-6 py-2.5 text-left w-32">Kondisi Fisik</th>
                        <th class="px-6 py-2.5 text-right w-40">Nilai Historis (Rp)</th>
                        <th class="px-6 py-2.5 text-left w-36">Tindakan</th>
                    </tr>
                </thead>
                <tbody class="text-sm divide-y divide-slate-200">
                    @forelse($asets as $aset)
                        <tr class="hover:bg-slate-50 transition group">
                            <td class="px-6 py-2.5">
                                <div class="font-medium text-slate-900 text-sm">{{ $aset->nama_aset }}</div>
                                <div class="text-xs text-slate-500 font-mono font-bold bg-slate-100 border border-slate-200 px-2 py-0.5 rounded-lg inline-block mt-1">
                                    {{ $aset->kode_aset }}
                                </div>
                            </td>
                            <td class="px-6 py-2.5">
                                <span class="block text-sm font-medium text-slate-700">
                                    {{ $aset->jemaat->nama_jemaat ?? ($aset->klasis->nama_klasis ?? 'Pusat Sinode') }}
                                </span>
                                <span class="inline-block mt-1 px-2 py-0.5 text-xs rounded-lg bg-brand-50 text-brand-800 border border-brand-200 font-bold">
                                    {{ $aset->kategori }}
                                </span>
                            </td>
                            <td class="px-6 py-2.5 text-left">
                                @php
                                    $kondisiColor = match($aset->kondisi) {
                                        'Baik' => 'bg-green-100 text-green-800 border-green-300',
                                        'Rusak Ringan' => 'bg-yellow-100 text-yellow-800 border-yellow-300',
                                        default => 'bg-red-100 text-red-800 border-red-300',
                                    };
                                @endphp
                                <span class="px-2 py-1 rounded-lg text-xs font-bold border {{ $kondisiColor }}">
                                    {{ $aset->kondisi }}
                                </span>
                            </td>
                            <td class="px-6 py-2.5 text-right font-mono font-semibold text-slate-800 text-sm">
                                {{ number_format($aset->nilai_perolehan, 0, ',', '.') }}
                            </td>
                            <td class="px-6 py-2.5 text-left">
                                <div class="flex gap-4">
                                    {{-- LIHAT DETAIL --}}
                                    <a href="{{ route('admin.perbendaharaan.aset.show', $aset->id) }}" class="aksi" title="Tinjau Detail Buku Aset">
                                        Buka
                                    </a>

                                    {{-- CETAK SATUAN / BUKTI ASET TERSEBUT --}}
                                    <a href="{{ route('admin.perbendaharaan.aset.cetak', $aset->id) }}" target="_blank" class="aksi" title="Cetak Kartu / Bukti Aset Ini">
                                        Cetak
                                    </a>

                                    @if(\App\Support\Wilayah::milikKantor($aset->klasis_id, $aset->jemaat_id))
                                    {{-- MODIFIKASI DATA --}}
                                    <a href="{{ route('admin.perbendaharaan.aset.edit', $aset->id) }}" class="aksi" title="Modifikasi Arsip">
                                        Ubah
                                    </a>

                                    {{-- HAPUS DATA --}}
                                    <form action="{{ route('admin.perbendaharaan.aset.destroy', $aset->id) }}" method="POST" onsubmit="return confirm('Peringatan: Pemusnahan data aset ini bersifat permanen dari buku besar. Lanjutkan?')" class="inline">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="aksi-hapus" title="Hapus Aset">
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
                                
                                Buku Inventaris Aktiva Tetap masih kosong.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        
        @if($asets->hasPages())
            <div class="px-6 py-4 border-t border-slate-200 bg-slate-50">
                {{ $asets->withQueryString()->links() }}
            </div>
        @endif
    </div>
</div>
@endsection