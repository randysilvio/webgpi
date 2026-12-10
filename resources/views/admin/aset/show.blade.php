@extends('layouts.app')

@section('title', 'Dokumen Tinjauan Aset')

@section('content')
<div class="max-w-5xl mx-auto space-y-6">
    
    {{-- Header --}}
    <div class="flex items-center justify-between border-b border-slate-200 pb-4 mb-6">
        <div>
            <h2 class="text-xl font-semibold text-slate-900">Dokumen Register Aset</h2>
            <p class="text-xs text-slate-600 mt-1">Tinjauan detail dokumen inventaris dan legalitas properti.</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('admin.perbendaharaan.aset.index') }}" class="bg-white border border-slate-200/80 text-slate-700 px-4 py-2 rounded-2xl text-xs font-bold hover:bg-slate-100 transition flex items-center shadow-halus">
                <i data-lucide="arrow-left"></i> Indeks Aset
            </a>
            @if($bisaUbah ?? false)
            <a href="{{ route('admin.perbendaharaan.aset.edit', $aset->id) }}" class="bg-brand-800 text-white px-4 py-2 rounded-lg text-xs font-bold hover:bg-brand-900 transition flex items-center shadow-sm">
                <i data-lucide="pencil"></i> Modifikasi Dokumen
            </a>
            @endif
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-halus overflow-hidden border-l-8">
        <div class="md:flex">
            {{-- Kolom Gambar / Media --}}
            <div class="md:w-1/3 bg-slate-50 flex items-center justify-center p-6 border-r border-slate-200 shadow-inner">
                @if($aset->foto_aset_path)
                    <div class="border-2 border-white shadow-md rounded-lg overflow-hidden">
                        <img src="{{ Storage::url($aset->foto_aset_path) }}" class="max-h-64 object-cover w-full">
                    </div>
                @else
                    <div class="text-center text-slate-400">
                        <i data-lucide="camera" class="text-6xl mb-3"></i>
                        <p class="text-xs font-bold">Dokumentasi Visual Kosong</p>
                    </div>
                @endif
            </div>

            {{-- Kolom Detail Dokumen --}}
            <div class="md:w-2/3 p-8">
                <div class="mb-6 border-b border-slate-200 pb-4">
                    <h1 class="text-2xl font-semibold text-slate-900 mb-2">{{ $aset->nama_aset }}</h1>
                    <div class="flex flex-wrap gap-2">
                        <span class="bg-slate-100 text-slate-800 text-xs font-mono font-bold px-2 py-1 rounded-lg border border-slate-300">
                            {{ $aset->kode_aset }}
                        </span>
                        <span class="bg-brand-50 text-brand-800 text-xs font-bold px-2 py-1 rounded-lg border border-brand-200">
                            {{ $aset->kategori }}
                        </span>
                        @php $color = $aset->kondisi == 'Baik' ? 'green' : 'red'; @endphp
                        <span class="bg-{{ $color }}-50 text-{{ $color }}-800 text-xs font-bold px-2 py-1 rounded-lg border border-{{ $color }}-200">
                            Status: {{ $aset->kondisi }}
                        </span>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-y-6 gap-x-8 text-sm">
                    <div>
                        <span class="block text-xs font-bold text-slate-500 mb-1">Tanggal Akuisisi</span>
                        <span class="font-bold text-slate-800">{{ $aset->tanggal_perolehan ? $aset->tanggal_perolehan->isoFormat('D MMMM Y') : 'Tidak Terdata' }}</span>
                    </div>
                    <div>
                        <span class="block text-xs font-bold text-slate-500 mb-1">Nilai Kapital Perolehan</span>
                        <span class="font-mono font-semibold text-slate-900 text-lg">Rp {{ number_format($aset->nilai_perolehan, 0, ',', '.') }}</span>
                    </div>
                    <div>
                        <span class="block text-xs font-bold text-slate-500 mb-1">Status Hak Kepemilikan</span>
                        <span class="font-bold text-slate-800">{{ $aset->status_kepemilikan ?? '-' }}</span>
                    </div>
                    <div>
                        <span class="block text-xs font-bold text-slate-500 mb-1">Identifikasi BPKB / Sertifikat</span>
                        <span class="font-mono text-xs font-bold text-slate-700 bg-slate-50 px-1 rounded-lg">{{ $aset->nomor_dokumen ?? 'KOSONG' }}</span>
                    </div>
                    <div class="md:col-span-2 border-t border-slate-100 pt-4">
                        <span class="block text-xs font-bold text-slate-500 mb-1">Lokasi Fisik Keberadaan</span>
                        <span class="font-medium text-slate-800 text-xs">{{ $aset->lokasi_fisik ?? 'TIDAK DIPETAKAN' }}</span>
                    </div>
                    <div class="md:col-span-2 bg-slate-50 p-4 rounded-lg border border-slate-200">
                        <span class="block text-xs font-bold text-slate-500 mb-2 border-b border-slate-200 pb-1">Salinan Elektronik Legalitas (PDF)</span>
                        @if($aset->file_dokumen_path)
                            <a href="{{ Storage::url($aset->file_dokumen_path) }}" target="_blank" class="inline-flex items-center text-xs text-brand-800 hover:text-brand-700 font-semibold transition">
                                <i data-lucide="file-text" class="text-red-600 text-lg"></i> Unduh / Buka Dokumen Tersimpan
                            </a>
                        @else
                            <span class="text-slate-400 italic text-xs font-bold">Tidak Ada Lampiran Salinan Elektronik.</span>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection