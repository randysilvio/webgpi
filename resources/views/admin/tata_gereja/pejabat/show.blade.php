@extends('layouts.app')

@section('title', 'Riwayat Pelayanan Pejabat')

@section('content')
<div class="max-w-5xl mx-auto space-y-6">

    {{-- KONTROL ATAS --}}
    <div class="flex items-center justify-between border-b-2 border-slate-800 pb-4 mb-6">
        <div>
            <h2 class="text-xl font-black text-slate-900 uppercase tracking-widest">Buku Riwayat Pelayanan</h2>
            <p class="text-xs text-slate-500 mt-1">Jejak rekam masa bakti Penatua & Diaken.</p>
        </div>
        <a href="{{ route('admin.tata-gereja.pejabat.index') }}" class="bg-white border border-slate-300 text-slate-700 px-4 py-2 rounded text-[10px] font-bold uppercase tracking-widest hover:bg-slate-100 transition shadow-sm flex items-center">
            <i class="fas fa-arrow-left mr-2"></i> Kembali ke Direktori
        </a>
    </div>

    {{-- PROFIL PEJABAT --}}
    <div class="bg-white p-6 rounded shadow-sm border border-slate-200 border-l-4 border-l-brand-600 flex flex-col md:flex-row items-center md:items-start gap-6">
        <div class="h-20 w-20 rounded bg-slate-100 border border-slate-300 flex items-center justify-center font-black text-3xl text-slate-400 shadow-inner shrink-0">
            {{ substr($pejabat->anggotaJemaat->nama_lengkap ?? 'X', 0, 1) }}
        </div>
        <div class="text-center md:text-left">
            <h3 class="text-2xl font-black text-slate-900 uppercase tracking-tight">{{ $pejabat->anggotaJemaat->nama_lengkap ?? 'Data Terhapus' }}</h3>
            <p class="text-xs font-bold text-slate-500 uppercase tracking-widest mt-1">
                <i class="fas fa-church mr-1 text-slate-400"></i> {{ $pejabat->anggotaJemaat->jemaat->nama_jemaat ?? 'Jemaat Tidak Diketahui' }}
            </p>
            <div class="mt-3">
                <a href="{{ route('admin.anggota-jemaat.show', $pejabat->anggota_jemaat_id) }}" target="_blank" class="inline-block bg-slate-100 border border-slate-300 text-slate-700 text-[9px] px-3 py-1 rounded hover:bg-slate-200 font-bold uppercase tracking-widest transition">
                    <i class="fas fa-external-link-alt mr-1"></i> Buka Biodata Induk Anggota
                </a>
            </div>
        </div>
    </div>

    {{-- TABEL RIWAYAT JABATAN --}}
    <div class="bg-white border border-slate-200 rounded shadow-sm overflow-hidden mt-6">
        <div class="px-6 py-4 bg-slate-50 border-b border-slate-200">
            <h4 class="text-xs font-black uppercase text-slate-800 tracking-widest"><i class="fas fa-history mr-2 text-slate-400"></i> Histori Masa Bakti Pelayanan</h4>
        </div>
        <div class="p-6">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b-2 border-slate-800 text-[10px] text-slate-500 uppercase tracking-wider font-bold">
                        <th class="py-3 px-2 w-10 text-center">No</th>
                        <th class="py-3 px-2 w-32">Periode</th>
                        <th class="py-3 px-2 w-48">Jabatan</th>
                        <th class="py-3 px-2 text-center w-32">Status Keaktifan</th>
                        <th class="py-3 px-2">Dasar Pelantikan (SK)</th>
                    </tr>
                </thead>
                <tbody class="text-sm divide-y divide-slate-100">
                    @foreach($riwayatPelayanan as $idx => $riwayat)
                        <tr class="hover:bg-slate-50 transition {{ $riwayat->id == $pejabat->id ? 'bg-brand-50' : '' }}">
                            <td class="py-3 px-2 text-center text-slate-400 text-xs font-mono">{{ $idx + 1 }}</td>
                            <td class="py-3 px-2 font-bold text-slate-800 font-mono">{{ $riwayat->periode_mulai }} - {{ $riwayat->periode_selesai }}</td>
                            <td class="py-3 px-2">
                                @php $badgeColor = $riwayat->jabatan == 'Penatua' ? 'bg-purple-100 text-purple-800 border-purple-200' : 'bg-orange-100 text-orange-800 border-orange-200'; @endphp
                                <span class="{{ $badgeColor }} border px-2 py-0.5 rounded text-[10px] font-black uppercase tracking-widest">{{ $riwayat->jabatan }}</span>
                                @if($riwayat->id == $pejabat->id)
                                    <span class="ml-1 text-[8px] bg-brand-600 text-white px-1.5 py-0.5 rounded uppercase font-bold tracking-widest">Akses Saat Ini</span>
                                @endif
                            </td>
                            <td class="py-3 px-2 text-center">
                                @php
                                    $statusColor = match($riwayat->status_aktif) {
                                        'Aktif' => 'text-green-600',
                                        'Demisioner' => 'text-slate-500',
                                        'Emeritus' => 'text-yellow-600',
                                        default => 'text-red-600'
                                    };
                                @endphp
                                <span class="text-xs font-black uppercase tracking-wider {{ $statusColor }}"><i class="fas fa-circle text-[8px] mr-1"></i>{{ $riwayat->status_aktif }}</span>
                            </td>
                            <td class="py-3 px-2 text-xs text-slate-600 font-mono uppercase">{{ $riwayat->no_sk_pelantikan ?: 'Tidak Ada Catatan SK' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection