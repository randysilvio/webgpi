@extends('layouts.app')

@section('title', 'Anggaran & Realisasi Wadah Kategorial')

@section('content')
<div class="space-y-6">

    {{-- HEADER & TOOLS --}}
    <div class="flex flex-col md:flex-row justify-between items-start md:items-end gap-4">
        <div>
            <h2 class="page-title">Anggaran & Keuangan Wadah</h2>
            <p class="page-sub">Sistem Perencanaan Anggaran Belanja (RAB) dan pemantauan arus kas kategorial.</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('admin.wadah.anggaran.create') }}" class="btn-primary">
                Buat Pos Anggaran Baru
            </a>
        </div>
    </div>

    {{-- STATISTIK RINGKAS --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-halus flex items-center justify-between">
            <div>
                <p class="text-[13px] font-medium text-slate-700">Total Anggaran Dirancang</p>
                <p class="text-2xl font-semibold text-slate-900 mt-1">{{ number_format($anggarans->total() ?? 0) }} <span class="text-xs text-slate-500 font-bold">POS</span></p>
            </div>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-halus flex items-center justify-between">
            <div>
                <p class="text-[13px] font-medium text-slate-700">Akumulasi Target Pemasukan</p>
                <p class="text-xl font-mono font-semibold text-green-800 mt-1">Rp {{ number_format($anggarans->where('jenis_anggaran', 'penerimaan')->sum('jumlah_target'), 0, ',', '.') }}</p>
            </div>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-halus flex items-center justify-between">
            <div>
                <p class="text-[13px] font-medium text-slate-700">Akumulasi Target Belanja</p>
                <p class="text-xl font-mono font-semibold text-red-800 mt-1">Rp {{ number_format($anggarans->where('jenis_anggaran', 'pengeluaran')->sum('jumlah_target'), 0, ',', '.') }}</p>
            </div>
        </div>
    </div>

    {{-- FILTER SEARCH --}}
    <div class="bg-slate-50 border border-slate-200 rounded-lg p-4 shadow-sm flex flex-col md:flex-row gap-4">
        <form action="{{ route('admin.wadah.anggaran.index') }}" method="GET" class="w-full grid grid-cols-1 md:grid-cols-5 gap-4">
            
            <select name="tahun" onchange="this.form.submit()" class="input">
                <option value="">Tahun Buku</option>
                @foreach($years as $y)
                    <option value="{{ $y }}" {{ request('tahun') == $y ? 'selected' : '' }}>Tahun {{ $y }}</option>
                @endforeach
            </select>

            <select name="wadah" onchange="this.form.submit()" class="input">
                <option value="">Wadah Kategorial</option>
                @foreach($jenisWadahs as $w)
                    <option value="{{ $w->id }}" {{ request('wadah') == $w->id ? 'selected' : '' }}>
                        {{ strtoupper($w->nama_wadah) }}
                    </option>
                @endforeach
            </select>

            <select name="jenis" onchange="this.form.submit()" class="input">
                <option value="">Arus Kas</option>
                <option value="penerimaan" {{ request('jenis') == 'penerimaan' ? 'selected' : '' }}>Pemasukan (In)</option>
                <option value="pengeluaran" {{ request('jenis') == 'pengeluaran' ? 'selected' : '' }}>Belanja (Out)</option>
            </select>

            <div class="relative md:col-span-2">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <i data-lucide="search" class="text-slate-400"></i>
                </div>
                <input type="text" name="search" value="{{ request('search') }}" 
                    class="input pl-10 w-full" 
                    placeholder="Pencarian Nama Pos Anggaran...">
            </div>

            <button type="submit" class="hidden">Saring</button>
        </form>
    </div>

    {{-- TABEL DATA --}}
    <div class="bg-white border border-slate-200/80 rounded-2xl shadow-halus overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-300 text-[13px] text-slate-700 font-semibold">
                        <th class="px-5 py-2.5 w-1/3">Pos Anggaran & Tautan Program</th>
                        <th class="px-5 py-2.5">Organisasi Teritori</th>
                        <th class="px-5 py-2.5 text-left">Arus Kas</th>
                        <th class="px-5 py-2.5 text-right">Target & Realisasi (Rp)</th>
                        <th class="px-5 py-2.5 w-32">Serapan Capaian</th>
                        <th class="px-5 py-2.5 text-left w-24">Tindakan</th>
                    </tr>
                </thead>
                <tbody class="text-sm divide-y divide-slate-200">
                    @forelse($anggarans as $a)
                        @php
                            $persen = $a->jumlah_target > 0 ? ($a->jumlah_realisasi / $a->jumlah_target) * 100 : 0;
                            // Logika Pewarnaan (Corporate Muted Colors)
                            $barColor = $a->jenis_anggaran == 'penerimaan' ? 'bg-green-700' : 'bg-blue-700';
                            $bgColor = $a->jenis_anggaran == 'penerimaan' ? 'bg-green-50' : 'bg-red-50';
                            $textColor = $a->jenis_anggaran == 'penerimaan' ? 'text-green-800' : 'text-red-800';
                            
                            // Logika Bahaya (Jika Over Budget pada Pengeluaran)
                            if($a->jenis_anggaran == 'pengeluaran' && $persen > 100) {
                                $barColor = 'bg-red-700';
                            }
                        @endphp
                        <tr class="hover:bg-slate-50 transition group">
                            <td class="px-5 py-2.5 align-top">
                                <div class="font-medium text-slate-900 text-sm leading-snug mb-2">{{ $a->nama_pos_anggaran }}</div>
                                @if($a->program_kerja_id)
                                    <div class="text-xs text-brand-800 font-bold bg-brand-50 px-2 py-0.5 rounded-lg border border-brand-200 inline-block">
                                        PROG: {{ Str::limit($a->programKerja->nama_program, 40) }}
                                    </div>
                                @else
                                    <div class="text-xs text-slate-400 font-bold border border-slate-200 px-1.5 py-0.5 rounded-lg inline-block">Kas Rutin Non-Program</div>
                                @endif
                            </td>
                            <td class="px-5 py-2.5 align-top">
                                <span class="block font-mono font-semibold text-slate-800 mb-1 text-xs">T.A. {{ $a->tahun_anggaran }}</span>
                                <span class="text-xs text-slate-700 font-bold bg-slate-100 px-1.5 py-0.5 rounded-lg border border-slate-300 inline-block">
                                    {{ $a->jenisWadah->nama_wadah }} ({{ strtoupper($a->tingkat) }})
                                </span>
                            </td>
                            <td class="px-5 py-2.5 text-left align-top">
                                <span class="px-2 py-0.5 rounded-lg text-xs font-semibold border border-{{ $a->jenis_anggaran == 'penerimaan' ? 'green-300' : 'red-300' }} {{ $bgColor }} {{ $textColor }}">
                                    {{ $a->jenis_anggaran == 'penerimaan' ? 'Pemasukan' : 'Belanja' }}
                                </span>
                            </td>
                            <td class="px-5 py-2.5 text-right align-top">
                                <div class="font-mono text-xs font-bold text-slate-500 mb-1">Target: {{ number_format($a->jumlah_target, 0, ',', '.') }}</div>
                                <div class="font-mono font-semibold {{ $textColor }} text-sm">Real: Rp {{ number_format($a->jumlah_realisasi, 0, ',', '.') }}</div>
                            </td>
                            <td class="px-5 py-2.5 align-top">
                                <div class="flex items-center justify-between text-xs font-bold text-slate-600 mb-1">
                                    <span>Terserap</span>
                                    <span>{{ number_format($persen, 1) }}%</span>
                                </div>
                                <div class="w-full bg-slate-200 rounded-lg h-2 overflow-hidden border border-slate-300">
                                    <div class="{{ $barColor }} h-2" style="width: {{ min($persen, 100) }}%"></div>
                                </div>
                            </td>
                            <td class="px-5 py-2.5 text-left align-top">
                                <div class="flex gap-4">
                                    <a href="{{ route('admin.wadah.anggaran.show', $a->id) }}" class="aksi" title="Rincian & Transaksi">
                                        Lihat
                                    </a>
                                    @if(\App\Support\Wadah::bolehUbahRekaman($a))
                                    <a href="{{ route('admin.wadah.anggaran.edit', $a->id) }}" class="aksi" title="Modifikasi Dokumen">
                                        Ubah
                                    </a>
                                    <form action="{{ route('admin.wadah.anggaran.destroy', $a->id) }}" method="POST" class="inline" onsubmit="return confirm('Peringatan: Pemusnahan data ini akan menghapus arsip anggaran beserta transaksinya. Lanjutkan?');">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="aksi-hapus" title="Batalkan/Hapus Program">
                                            Hapus
                                        </button>
                                    </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-12 text-center text-slate-500 text-sm">
                                
                                Pangkalan data pos anggaran wadah kategorial belum tersedia.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        
        @if($anggarans->hasPages())
            <div class="px-5 py-4 border-t border-slate-200 bg-slate-50">
                {{ $anggarans->withQueryString()->links() }}
            </div>
        @endif
    </div>
</div>
@endsection