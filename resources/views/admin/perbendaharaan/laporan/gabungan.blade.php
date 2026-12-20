@extends('layouts.app')

@section('title', 'Laporan Konsolidasi Keuangan')

@section('content')
<div class="space-y-6">
    
    {{-- Header & Filter --}}
    <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-halus flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <h4 class="text-lg font-semibold text-slate-900">Konsolidasi Keuangan Terpadu</h4>
            <p class="text-xs text-slate-600 mt-1">Gabungan Kas Umum (Induk) & Program Wadah Kategorial.</p>
        </div>
        
        <div class="flex items-center gap-3">
            <form method="GET" class="flex items-center gap-2">
            @if($pilihanBuku = \App\Support\BukuKas::pilihan())
                <select name="klasis_id" onchange="this.form.submit()" class="input w-48">
                    @foreach($pilihanBuku as $id => $nama)
                        <option value="{{ $id }}" @selected((string) request('klasis_id') === (string) $id)>{{ $nama }}</option>
                    @endforeach
                </select>
            @endif
            <select name="tahun" class="input w-28" onchange="this.form.submit()">
                    @for($y = date('Y') + 1; $y >= date('Y')-5; $y--)
                        <option value="{{ $y }}" {{ $tahun == $y ? 'selected' : '' }}>{{ $y }}</option>
                    @endfor
                </select>
            </form>
            <a href="{{ route('admin.perbendaharaan.laporan.gabungan', ['tahun' => $tahun, 'export' => 'pdf', 'klasis_id' => request('klasis_id')]) }}" target="_blank" class="bg-brand-800 text-white px-4 py-2 rounded-lg text-xs font-bold hover:bg-brand-900 transition shadow-sm flex items-center">
                <i data-lucide="printer"></i> Ekspor PDF
            </a>
        </div>
    </div>

    {{-- KARTU RINGKASAN --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-halus">
            <h4 class="text-xs font-semibold text-slate-500">Total Akumulasi Penerimaan</h4>
            <p class="text-2xl font-mono font-semibold text-slate-900 mt-2">Rp {{ number_format($totals['induk_masuk'] + $totals['wadah_masuk'], 0, ',', '.') }}</p>
            <div class="mt-4 flex gap-2 text-xs font-bold text-slate-600">
                <span class="bg-slate-100 px-2 py-1 rounded-lg border border-slate-200">Induk: {{ number_format($totals['induk_masuk']) }}</span>
                <span class="bg-slate-100 px-2 py-1 rounded-lg border border-slate-200">Wadah: {{ number_format($totals['wadah_masuk']) }}</span>
            </div>
        </div>

        <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-halus">
            <h4 class="text-xs font-semibold text-slate-500">Total Akumulasi Belanja</h4>
            <p class="text-2xl font-mono font-semibold text-slate-900 mt-2">Rp {{ number_format($totals['induk_keluar'] + $totals['wadah_keluar'], 0, ',', '.') }}</p>
            <div class="mt-4 flex gap-2 text-xs font-bold text-slate-600">
                <span class="bg-slate-100 px-2 py-1 rounded-lg border border-slate-200">Induk: {{ number_format($totals['induk_keluar']) }}</span>
                <span class="bg-slate-100 px-2 py-1 rounded-lg border border-slate-200">Wadah: {{ number_format($totals['wadah_keluar']) }}</span>
            </div>
        </div>

        <div class="bg-brand-800 p-6 rounded-lg shadow-sm border border-slate-900 text-white relative overflow-hidden">
            <div class="relative z-10">
                <h4 class="text-xs font-bold text-slate-400">Saldo Kas Bersih</h4>
                <p class="text-3xl font-mono font-semibold mt-2">Rp {{ number_format($totals['saldo_bersih'], 0, ',', '.') }}</p>
                <p class="text-xs text-slate-400 mt-4 font-bold border-t border-slate-700 pt-2">
                    {{ $namaBuku }} · Posisi Akhir Tahun {{ $tahun }}
                </p>
            </div>
            <i data-lucide="wallet" class="absolute -right-2 -bottom-4 text-7xl text-slate-700 opacity-30"></i>
        </div>
    </div>

    {{-- TABEL RINCIAN --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        
        {{-- PENERIMAAN --}}
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-halus overflow-hidden">
            <div class="bg-slate-100 px-5 py-3 border-b border-slate-300">
                <h3 class="font-semibold text-slate-800 text-xs">I. Rincian Pendapatan</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-xs">
                    <tr class="bg-slate-50"><td colspan="2" class="px-5 py-2 font-bold text-xs text-slate-500 border-b border-slate-200">A. Pemasukan Umum (Induk)</td></tr>
                    @foreach($data['induk_masuk'] as $item)
                    <tr class="hover:bg-slate-50 border-b border-slate-100">
                        <td class="px-5 py-3 text-slate-800 font-bold">{{ $item->mataAnggaran->nama_mata_anggaran }}</td>
                        <td class="px-5 py-3 text-right font-mono font-bold">{{ number_format($item->jumlah_realisasi, 0, ',', '.') }}</td>
                    </tr>
                    @endforeach
                    
                    <tr class="bg-slate-50"><td colspan="2" class="px-5 py-2 font-bold text-xs text-slate-500 border-y border-slate-200">B. Pemasukan Wadah Kategorial</td></tr>
                    @foreach($data['wadah_masuk'] as $item)
                    <tr class="hover:bg-slate-50 border-b border-slate-100">
                        <td class="px-5 py-3 text-slate-800">
                            <span class="font-bold text-[8px] bg-slate-200 text-slate-800 px-1.5 py-0.5 rounded-lg mr-1">{{ $item->jenisWadah->nama_wadah }}</span> 
                            <span class="font-bold">{{ $item->nama_pos_anggaran }}</span>
                        </td>
                        <td class="px-5 py-3 text-right font-mono font-bold">{{ number_format($item->jumlah_realisasi, 0, ',', '.') }}</td>
                    </tr>
                    @endforeach
                    
                    <tr class="bg-slate-100 border-t border-slate-200">
                        <td class="px-5 py-4 text-right font-semibold text-xs">Total Pendapatan</td>
                        <td class="px-5 py-4 text-right font-mono font-semibold text-sm">Rp {{ number_format($totals['induk_masuk'] + $totals['wadah_masuk'], 0, ',', '.') }}</td>
                    </tr>
                </table>
            </div>
        </div>

        {{-- BELANJA --}}
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-halus overflow-hidden">
            <div class="bg-slate-100 px-5 py-3 border-b border-slate-300">
                <h3 class="font-semibold text-slate-800 text-xs">II. Rincian Belanja</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-xs">
                    <tr class="bg-slate-50"><td colspan="2" class="px-5 py-2 font-bold text-xs text-slate-500 border-b border-slate-200">A. Belanja Rutin (Induk)</td></tr>
                    @foreach($data['induk_keluar'] as $item)
                    <tr class="hover:bg-slate-50 border-b border-slate-100">
                        <td class="px-5 py-3 text-slate-800 font-bold">{{ $item->mataAnggaran->nama_mata_anggaran }}</td>
                        <td class="px-5 py-3 text-right font-mono font-bold">{{ number_format($item->jumlah_realisasi, 0, ',', '.') }}</td>
                    </tr>
                    @endforeach
                    
                    <tr class="bg-slate-50"><td colspan="2" class="px-5 py-2 font-bold text-xs text-slate-500 border-y border-slate-200">B. Belanja Program Wadah</td></tr>
                    @foreach($data['wadah_keluar'] as $item)
                    <tr class="hover:bg-slate-50 border-b border-slate-100">
                        <td class="px-5 py-3 text-slate-800">
                            <span class="font-bold text-[8px] bg-slate-200 text-slate-800 px-1.5 py-0.5 rounded-lg mr-1">{{ $item->jenisWadah->nama_wadah }}</span> 
                            <span class="font-bold">{{ $item->nama_pos_anggaran }}</span>
                        </td>
                        <td class="px-5 py-3 text-right font-mono font-bold">{{ number_format($item->jumlah_realisasi, 0, ',', '.') }}</td>
                    </tr>
                    @endforeach
                    
                    <tr class="bg-slate-100 border-t border-slate-200">
                        <td class="px-5 py-4 text-right font-semibold text-xs">Total Belanja</td>
                        <td class="px-5 py-4 text-right font-mono font-semibold text-sm">Rp {{ number_format($totals['induk_keluar'] + $totals['wadah_keluar'], 0, ',', '.') }}</td>
                    </tr>
                </table>
            </div>
        </div>
    </div>

    {{-- ANALISA KESEHATAN --}}
    @php
        $totalMasuk = $totals['induk_masuk'] + $totals['wadah_masuk'];
        $totalKeluar = $totals['induk_keluar'] + $totals['wadah_keluar'];
        
        $rasioBelanja = $totalMasuk > 0 ? ($totalKeluar / $totalMasuk) * 100 : 0;
        $kontribusiWadah = $totalMasuk > 0 ? ($totals['wadah_masuk'] / $totalMasuk) * 100 : 0;
        $kontribusiInduk = $totalMasuk > 0 ? ($totals['induk_masuk'] / $totalMasuk) * 100 : 0;
    @endphp

    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-halus overflow-hidden mb-8">
        <div class="bg-slate-100 px-6 py-4 border-b border-slate-300">
            <h3 class="font-semibold text-slate-800 text-xs">Analisa Kesehatan Rasio Keuangan</h3>
        </div>
        <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-8">
            <div>
                <table class="w-full text-xs">
                    <thead class="text-slate-500 text-xs font-bold border-b border-slate-300">
                        <tr>
                            <th class="py-2 text-left">Indikator</th>
                            <th class="py-2 text-right">Nilai / Persentase</th>
                            <th class="py-2 text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr>
                            <td class="py-3 font-bold text-slate-800">Rasio Belanja vs Pendapatan</td>
                            <td class="py-3 text-right font-mono font-bold">{{ number_format($rasioBelanja, 1) }}%</td>
                            <td class="py-3 text-center">
                                @if($rasioBelanja > 100) <span class="bg-red-100 text-red-800 border border-red-200 text-xs font-bold px-2 py-0.5 rounded-lg">DEFISIT</span>
                                @elseif($rasioBelanja > 90) <span class="bg-yellow-100 text-yellow-800 border border-yellow-200 text-xs font-bold px-2 py-0.5 rounded-lg">WASPADA</span>
                                @else <span class="bg-green-100 text-green-800 border border-green-200 text-xs font-bold px-2 py-0.5 rounded-lg">SEHAT</span> @endif
                            </td>
                        </tr>
                        <tr>
                            <td class="py-3 font-bold text-slate-800">Kontribusi Wadah Kategorial</td>
                            <td class="py-3 text-right font-mono font-bold">{{ number_format($kontribusiWadah, 1) }}%</td>
                            <td class="py-3 text-center"><span class="bg-slate-100 text-slate-600 border border-slate-300 text-xs font-bold px-2 py-0.5 rounded-lg">INFOMASI</span></td>
                        </tr>
                        <tr>
                            <td class="py-3 font-bold text-slate-800">Posisi Neraca Akhir</td>
                            <td class="py-3 text-right font-mono font-semibold {{ $totals['saldo_bersih'] < 0 ? 'text-red-700' : 'text-slate-900' }}">Rp {{ number_format($totals['saldo_bersih'], 0, ',', '.') }}</td>
                            <td class="py-3 text-center">
                                @if($totals['saldo_bersih'] >= 0) <span class="bg-green-100 text-green-800 border border-green-200 text-xs font-bold px-2 py-0.5 rounded-lg">SURPLUS</span>
                                @else <span class="bg-red-100 text-red-800 border border-red-200 text-xs font-bold px-2 py-0.5 rounded-lg">DEFISIT</span> @endif
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="flex flex-col justify-center space-y-6">
                <div>
                    <div class="flex justify-between text-xs mb-1.5 font-bold text-slate-500">
                        <span>Komposisi Pendapatan</span><span>100%</span>
                    </div>
                    <div class="w-full h-4 bg-slate-200 border border-slate-300 overflow-hidden flex">
                        <div class="bg-brand-800 h-full" style="width: {{ $kontribusiInduk }}%"></div>
                        <div class="bg-slate-400 h-full" style="width: {{ $kontribusiWadah }}%"></div>
                    </div>
                    <div class="flex justify-between text-xs mt-2 font-bold text-slate-600">
                        <div><span class="inline-block w-2 h-2 bg-brand-800 mr-1"></span> Induk ({{ number_format($kontribusiInduk,0) }}%)</div>
                        <div><span class="inline-block w-2 h-2 bg-slate-400 mr-1"></span> Wadah ({{ number_format($kontribusiWadah,0) }}%)</div>
                    </div>
                </div>

                <div>
                    <div class="flex justify-between text-xs mb-1.5 font-bold text-slate-500">
                        <span>Efisiensi Serapan Dana</span><span>Limit: 100%</span>
                    </div>
                    <div class="w-full h-4 bg-slate-200 border border-slate-300 overflow-hidden relative">
                        <div class="{{ $rasioBelanja > 100 ? 'bg-red-700' : 'bg-brand-800' }} h-full transition-all" style="width: {{ min($rasioBelanja, 100) }}%"></div>
                    </div>
                    <div class="text-xs mt-2 font-bold text-slate-600 text-right">
                        {{ number_format($rasioBelanja, 1) }}% Dana Terpakai
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection