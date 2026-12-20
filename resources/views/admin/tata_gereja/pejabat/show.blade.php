@extends('layouts.app')

@section('title', 'Riwayat Pelayanan Pejabat')

@section('content')
<div class="max-w-5xl mx-auto space-y-6">

    {{-- KONTROL ATAS --}}
    <div class="flex items-center justify-between border-b border-slate-200 pb-4 mb-6">
        <div>
            <h2 class="text-xl font-semibold text-slate-900">Buku Riwayat Pelayanan</h2>
            <p class="text-xs text-slate-500 mt-1">Jejak rekam masa bakti Penatua & Diaken.</p>
        </div>
        <a href="{{ route('admin.tata-gereja.pejabat.index') }}" class="bg-white border border-slate-200/80 text-slate-700 px-4 py-2 rounded-2xl text-xs font-bold hover:bg-slate-100 transition shadow-halus flex items-center">
            <i data-lucide="arrow-left"></i> Kembali ke Direktori
        </a>
    </div>

    {{-- PROFIL PEJABAT --}}
    <div class="bg-white p-6 rounded-2xl shadow-halus border border-slate-200/80 flex flex-col md:flex-row items-center md:items-start gap-6">
        <div class="h-20 w-20 rounded-lg bg-slate-100 border border-slate-300 flex items-center justify-center font-semibold text-3xl text-slate-400 shadow-inner shrink-0">
            {{ substr($pejabat->anggotaJemaat->nama_lengkap ?? 'X', 0, 1) }}
        </div>
        <div class="text-center md:text-left">
            <h3 class="text-2xl font-semibold text-slate-900 tracking-tight">{{ $pejabat->anggotaJemaat->nama_lengkap ?? 'Data Terhapus' }}</h3>
            <p class="text-xs font-bold text-slate-500 mt-1">
                {{ $pejabat->anggotaJemaat->jemaat->nama_jemaat ?? 'Jemaat Tidak Diketahui' }}
            </p>
            <div class="mt-3">
                <a href="{{ route('admin.anggota-jemaat.show', $pejabat->anggota_jemaat_id) }}" target="_blank" class="inline-block bg-slate-100 border border-slate-300 text-slate-700 text-xs px-3 py-1 rounded-lg hover:bg-slate-200 font-bold transition">
                    <i data-lucide="external-link"></i> Buka Biodata Induk Anggota
                </a>
            </div>
        </div>
    </div>

    {{-- TABEL RIWAYAT JABATAN --}}
    <div class="bg-white border border-slate-200/80 rounded-2xl shadow-halus overflow-hidden mt-6">
        <div class="px-6 py-4 bg-slate-50 border-b border-slate-200">
            <h4 class="text-xs font-semibold text-slate-800"><i data-lucide="history" class="text-slate-400"></i> Histori Masa Bakti Pelayanan</h4>
        </div>
        <div class="p-6">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-200 text-xs text-slate-500 font-bold">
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
                                <span class="{{ $badgeColor }} border px-2 py-0.5 rounded-lg text-xs font-semibold">{{ $riwayat->jabatan }}</span>
                                @if($riwayat->id == $pejabat->id)
                                    <span class="ml-1 text-[8px] bg-brand-600 text-white px-1.5 py-0.5 rounded-lg font-bold">Akses Saat Ini</span>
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
                                <span class="text-xs font-semibold {{ $statusColor }}">{{ $riwayat->status_aktif }}</span>
                            </td>
                            <td class="py-3 px-2 text-xs text-slate-600 font-mono">{{ $riwayat->no_sk_pelantikan ?: 'Tidak Ada Catatan SK' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection