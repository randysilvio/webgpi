@extends('layouts.app')

@section('title', 'Tinjauan Dokumen Jurnal')

@section('content')
    <div class="max-w-4xl mx-auto space-y-6">
        
        {{-- Header Tindakan --}}
        <div class="flex items-center justify-between mb-6">
            <a href="{{ route('admin.jurnal.index') }}" class="text-slate-500 hover:text-brand-800 font-bold text-xs transition flex items-center">
                <i data-lucide="arrow-left"></i> Kembali ke Indeks
            </a>
            <button onclick="window.print()" class="bg-brand-800 hover:bg-brand-900 text-white px-4 py-2 rounded-lg text-xs font-bold tracking-wide shadow-sm transition flex items-center">
                <i data-lucide="printer"></i> Cetak Dokumen
            </button>
        </div>

        {{-- Kertas Dokumen --}}
        <div class="bg-white border border-slate-200/80 rounded-2xl shadow-halus p-8 md:p-12 print:shadow-none print:border-none print:p-0">
            
            {{-- Kop Dokumen Intern --}}
            <div class="border-b border-slate-200 pb-6 mb-6 text-center">
                <h1 class="text-xl font-semibold text-slate-900">Jurnal Pelayanan Pastoral</h1>
                <h2 class="text-sm font-bold text-slate-700 mt-1">Gereja Protestan Indonesia di Papua (GPI Papua)</h2>
                <p class="text-xs text-slate-500 mt-2 font-mono">ID Register: JRNL-{{ str_pad($jurnal->id, 5, '0', STR_PAD_LEFT) }} | Klasifikasi: {{ $jurnal->rahasia ? 'RAHASIA (PK 1 Pasal 3 ayat 3b)' : 'Terbatas' }}</p>
            </div>

            {{-- Metadata --}}
            <div class="grid grid-cols-2 md:grid-cols-4 gap-6 mb-8 border-b border-slate-200 pb-6">
                <div>
                    <span class="block text-xs font-bold text-slate-500 mb-1">Tanggal Kegiatan</span>
                    <span class="text-sm font-bold text-slate-900">{{ $jurnal->tanggal_kegiatan->isoFormat('D MMMM YYYY') }}</span>
                </div>
                <div>
                    <span class="block text-xs font-bold text-slate-500 mb-1">Kategori Pelayanan</span>
                    <span class="text-sm font-bold text-slate-900">{{ $jurnal->kategori }}</span>
                </div>
                <div>
                    <span class="block text-xs font-bold text-slate-500 mb-1">Lokasi Jemaat</span>
                    <span class="text-sm font-bold text-brand-800">{{ $jurnal->jemaat->nama_jemaat ?? '-' }}</span>
                </div>
                <div>
                    <span class="block text-xs font-bold text-slate-500 mb-1">Penulis (Author)</span>
                    <span class="text-sm font-bold text-slate-900">{{ $jurnal->pendeta->nama_lengkap ?? '-' }}</span>
                </div>
                @if($jurnal->anggota)
                    <div class="col-span-2">
                        <span class="block text-xs font-bold text-slate-500 mb-1">Anggota yang digembalakan</span>
                        <span class="text-sm font-bold text-slate-900">{{ $jurnal->anggota->nama_lengkap }}</span>
                    </div>
                @endif
            </div>

            {{-- Isi Jurnal --}}
            <div class="space-y-8">
                <div>
                    <h3 class="text-xs font-semibold text-slate-800 mb-3 bg-slate-100 p-2 border-brand-800">I. Analisis Konteks & Situasi</h3>
                    <div class="text-sm text-slate-800 leading-loose whitespace-pre-line text-justify">
                        {{ $jurnal->konteks_situasi }}
                    </div>
                </div>

                <div>
                    <h3 class="text-xs font-semibold text-slate-800 mb-3 bg-slate-100 p-2 border-yellow-600">II. Rekomendasi & Tindak Lanjut</h3>
                    @if($jurnal->tindak_lanjut)
                        <div class="text-sm text-slate-800 leading-loose whitespace-pre-line text-justify italic">
                            {{ $jurnal->tindak_lanjut }}
                        </div>
                    @else
                        <p class="text-sm text-slate-400 italic">Tidak ada catatan tindak lanjut yang diberikan untuk sesi ini.</p>
                    @endif
                </div>
            </div>

            {{-- Footer Tanda Tangan --}}
            <div class="mt-16 pt-8 border-t border-slate-200 flex justify-end">
                <div class="text-center w-64">
                    <p class="text-xs text-slate-600 mb-16">Disahkan secara digital oleh,</p>
                    <p class="text-sm font-bold text-slate-900 underline">{{ $jurnal->pendeta->nama_lengkap ?? '-' }}</p>
                    <p class="text-xs text-slate-500 mt-1">Pelayan Firman & Sakramen</p>
                </div>
            </div>

        </div>
    </div>
@endsection