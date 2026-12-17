@extends('layouts.app')

@section('title', 'Arsip Jurnal Pelayanan')

@section('content')
    <div class="mb-6">
        <h2 class="text-xl font-bold text-slate-800 tracking-wide">Pangkalan Data Pastoral</h2>
        <p class="text-sm text-slate-600 mt-1">Sistem dokumentasi rekam jejak, analisis konteks, dan resolusi pelayanan Jemaat.</p>
    </div>

    {{-- KOTAK INFORMASI STRUKTURAL --}}
    @if(auth()->user()->hasRole('Pendeta'))
        <div class="bg-brand-50 border border-brand-200 p-4 rounded-lg mb-6 flex items-center justify-between">
            <div>
                <h4 class="font-bold text-brand-900 text-sm tracking-wide">Lokasi Tugas Saat Ini: {{ auth()->user()->pegawai->jemaat->nama_jemaat ?? 'Belum Ditugaskan' }}</h4>
                <p class="text-xs text-brand-800 mt-1">Seluruh jurnal yang Anda tulis akan menjadi milik arsip jemaat ini. Anda juga dapat membaca riwayat peninggalan pendeta sebelumnya di jemaat ini.</p>
            </div>
            <a href="{{ route('admin.jurnal.create') }}" class="bg-brand-800 hover:bg-brand-900 text-white px-6 py-2.5 rounded-lg text-xs font-bold tracking-wide shadow-sm transition whitespace-nowrap">
                Tulis Jurnal Baru
            </a>
        </div>
    @endif

    {{-- TABEL ARSIP FORMAL --}}
    <div class="bg-white border border-slate-200/80 rounded-2xl shadow-halus overflow-hidden">
        <div class="p-4 border-b border-slate-200 bg-slate-50 flex justify-between items-center">
            <h3 class="font-bold text-slate-700 text-xs">Indeks Dokumen Jurnal</h3>
            
            <form method="GET" action="{{ route('admin.jurnal.index') }}" class="flex gap-2">
                <select name="kategori" class="input" onchange="this.form.submit()">
                    <option value="">-- Semua Kategori Pelayanan --</option>
                    @foreach(\App\Models\JurnalPelayanan::KATEGORI as $nilai => $teks)
                        <option value="{{ $nilai }}" @selected(request('kategori') === $nilai)>{{ $teks }}</option>
                    @endforeach
                    <option value="penggembalaan" @selected(request('kategori') === 'penggembalaan')>Penggembalaan (semua)</option>
                </select>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-100 border-b border-slate-200 text-xs text-slate-700 font-bold">
                        <th class="px-6 py-3">Tgl Kegiatan</th>
                        <th class="px-6 py-3">Lokasi Jemaat & Penulis</th>
                        <th class="px-6 py-3">Kategori</th>
                        <th class="px-6 py-3 w-1/3">Konteks & Analisis Singkat</th>
                        <th class="px-6 py-3 text-center">Tindakan</th>
                    </tr>
                </thead>
                <tbody class="text-sm divide-y divide-slate-200">
                    @forelse($jurnals as $jurnal)
                        <tr class="hover:bg-slate-50 transition">
                            <td class="px-6 py-4 font-bold text-slate-800 whitespace-nowrap">
                                {{ $jurnal->tanggal_kegiatan->isoFormat('D MMM YYYY') }}
                            </td>
                            <td class="px-6 py-4">
                                <div class="font-bold text-slate-900 text-xs">{{ $jurnal->jemaat->nama_jemaat }}</div>
                                <div class="text-xs text-slate-500 mt-1 tracking-wide">{{ $jurnal->pendeta->nama_lengkap ?? 'N/A' }}</div>
                            </td>
                            <td class="px-6 py-4">
                                <span class="inline-block px-3 py-1 text-xs font-bold bg-slate-200 text-slate-700 border border-slate-300">{{ $jurnal->kategori }}</span>
                                @if($jurnal->rahasia)<span class="badge-bahaya ml-1">Rahasia</span>@endif
                            </td>
                            <td class="px-6 py-4 text-xs text-slate-600 leading-relaxed">
                                @if($jurnal->bolehDibaca())
                                    @if($jurnal->anggota)<div class="font-semibold text-slate-800 mb-0.5">{{ $jurnal->anggota->nama_lengkap }}</div>@endif
                                    {{ Str::limit($jurnal->konteks_situasi, 80) }}
                                @else
                                    <span class="italic text-slate-400">Isi catatan rahasia hanya untuk pendeta jemaat ini.</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-center">
                                @if($jurnal->bolehDibaca())
                                <a href="{{ route('admin.jurnal.show', $jurnal->id) }}" class="inline-block bg-white border border-slate-200/80 text-slate-600 hover:text-brand-800 hover:bg-slate-100 px-3 py-1.5 rounded-2xl text-xs font-bold transition shadow-halus">
                                    Buka Berkas
                                </a>
                                @else
                                    <span class="text-xs text-slate-400">–</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-12 text-center text-slate-500 text-sm">
                                
                                Rekam jejak pastoral belum tersedia untuk indeks ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-6 py-4 border-t border-slate-200 bg-slate-50">
            {{ $jurnals->links() }}
        </div>
    </div>
@endsection