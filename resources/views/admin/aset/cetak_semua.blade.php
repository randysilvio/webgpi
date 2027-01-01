@extends('layouts.app')

@section('title', 'Dokumen Register Aset')

@push('styles')
    @include('layouts.partials.gaya-dokumen')
@endpush

@section('content')
<div class="max-w-6xl mx-auto space-y-6">
    
    {{-- Panel Kontrol --}}
    <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-halus print:hidden flex justify-between items-center">
        <h2 class="text-xs font-semibold text-slate-800 flex items-center">
            Register Inventaris Aktiva Tetap
        </h2>
        <button onclick="window.print()" class="btn-primary"> Cetak Daftar Aset
        </button>
    </div>

    {{-- Kertas Laporan Cetak (Landscape) --}}
    <div class="bg-white p-12 md:p-16 border border-slate-200 rounded-lg report-document dokumen print:shadow-none print:border-none print:p-0">
        
        {{-- KOP SURAT RESMI --}}
        <div class="mb-8"><x-kop-surat :kop="\App\Support\Kop::wilayahPengguna()" /></div>

        {{-- JUDUL LAPORAN --}}
        <div class="text-center mb-10 text-black">
            <h3 class="text-lg font-serif font-semibold underline underline-offset-4">Daftar Inventaris & Aset Tetap</h3>
            <p class="text-xs font-serif mt-1 font-bold">Posisi Per Tanggal: {{ now()->isoFormat('D MMMM Y') }}</p>
        </div>

        <table class="w-full text-xs font-serif border-collapse border border-black mb-12 text-black">
            <thead class="bg-slate-100">
                <tr>
                    <th class="border border-black py-2 px-2 text-center w-10">No.</th>
                    <th class="border border-black py-2 px-2 text-left">Nama Barang / Uraian Aset</th>
                    <th class="border border-black py-2 px-2 text-left w-32">Kode Inventaris</th>
                    <th class="border border-black py-2 px-2 text-center w-24">Kondisi Fisik</th>
                    <th class="border border-black py-2 px-2 text-right w-40">Nilai Perolehan (Rp)</th>
                </tr>
            </thead>
            <tbody>
                @forelse($asets as $index => $aset)
                <tr>
                    <td class="border border-black py-2 px-2 text-center">{{ $index + 1 }}</td>
                    <td class="border border-black py-2 px-2 font-bold">{{ $aset->nama_aset }}</td>
                    <td class="border border-black py-2 px-2 font-mono text-xs">{{ $aset->kode_aset }}</td>
                    <td class="border border-black py-2 px-2 text-center font-bold">{{ strtoupper($aset->kondisi) }}</td>
                    <td class="border border-black py-2 px-2 text-right">{{ number_format($aset->nilai_perolehan, 0, ',', '.') }}</td>
                </tr>
                @empty
                <tr><td colspan="5" class="py-8 text-center italic border border-black text-slate-500 text-xs">Data inventaris kosong.</td></tr>
                @endforelse
            </tbody>
            <tfoot class="bg-slate-100 font-semibold">
                <tr>
                    <td colspan="4" class="border border-black py-3 px-4 text-right text-xs">Total Akumulasi Nilai Aset Tetap</td>
                    <td class="border border-black py-3 px-2 text-right text-sm">Rp {{ number_format($asets->sum('nilai_perolehan'), 0, ',', '.') }}</td>
                </tr>
            </tfoot>
        </table>

        {{-- AREA TANDA TANGAN --}}
        @php $ttd = \App\Support\Kop::ttdPengguna(); @endphp
        <div class="mt-16 text-black">
            <div class="grid grid-cols-2 gap-x-20 text-xs font-serif">
                <div class="text-center space-y-24">
                    <div>
                        <p class="mb-1 font-bold">Mengetahui,</p>
                        <p class="font-semibold tracking-tight">{{ $ttd['sebutan_ketua'] }} {{ $ttd['badan'] }}</p>
                    </div>
                    <div>
                        <p class="border-t border-black inline-block px-12 pt-1 font-semibold">{{ $ttd['ketua']->nama ?? '(.........................................)' }}</p>
                    </div>
                </div>
                <div class="text-center space-y-24">
                    <div>
                        <p class="mb-1 italic">&nbsp;</p>
                        <p class="font-semibold tracking-tight">Pengurus Barang</p>
                    </div>
                    <div>
                        <p class="border-t border-black inline-block px-12 pt-1 font-semibold">(.........................................)</p>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="mt-10 text-[8px] italic text-slate-500 print:block hidden border-t border-slate-300 pt-2 text-right">
            Sistem Informasi Manajemen Terpadu (SIM-GPI) | {{ now()->format('d/m/Y H:i:s') }}
        </div>
    </div>
</div>

<style>
    @media print {
        @page { size: 33cm 21.59cm; margin: 1.5cm; }
        body { background: white !important; font-family: "Times New Roman", Times, serif !important; color: black !important; }
        .dokumen { font-family: inherit; }
        aside, header, footer, .print\:hidden { display: none !important; }
        main { margin: 0 !important; padding: 0 !important; width: 100% !important; }
        .flex-1 { margin-left: 0 !important; }
        .report-document { box-shadow: none !important; border: none !important; width: 100% !important; padding: 0 !important; }
    }
</style>
@endsection