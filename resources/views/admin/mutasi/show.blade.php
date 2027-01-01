@extends('layouts.app')

@section('title', 'Detail Mutasi')
@section('header-title', 'Detail SK Mutasi')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">

    {{-- BUTTON BACK --}}
    <div class="flex items-center justify-between border-b border-slate-200 pb-4">
        <div>
            <h2 class="page-title">Detail Dokumen Mutasi</h2>
            <p class="text-xs text-slate-600 mt-1">Evaluasi rincian Surat Keputusan pemindahan personel.</p>
        </div>
        <a href="{{ route('admin.mutasi.index') }}" class="text-slate-500 hover:text-brand-800 font-bold text-xs transition flex items-center">
            Indeks Jurnal
        </a>
    </div>

    @if($mutasi->menunggu)
        <div class="alert alert-info"><div>SK ini menunggu berlaku. Penempatan pegawai baru berubah pada {{ $mutasi->tanggal_efektif->translatedFormat('d F Y') }}{{ $mutasi->akhiri_jabatan ? ', jabatannya di bagan saat itu diakhiri' : '' }}{{ $mutasi->jadikan_kmj ? ', dan ia ditetapkan sebagai Ketua Majelis Jemaat di jemaat tujuan' : '' }}.</div></div>
    @elseif(! empty($mutasi->dampak['catatan']))
        <div class="alert {{ ! empty($mutasi->dampak['periksa']) || ! empty($mutasi->dampak['tidak_berlaku']) ? 'alert-warning' : 'alert-info' }}"><div>{{ $mutasi->dampak['catatan'] }}</div></div>
    @endif

    {{-- MAIN CARD --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-halus overflow-hidden relative">
        
        {{-- Header Card --}}
        <div class="bg-brand-800 px-8 py-6 text-white flex justify-between items-start">
            <div>
                <p class="text-xs text-slate-400 font-bold mb-1">Nomor Registrasi Surat Keputusan</p>
                <h1 class="text-2xl font-semibold font-mono">{{ $mutasi->nomor_sk }}</h1>
            </div>
            <div class="text-right">
                <p class="text-xs text-slate-400 font-bold mb-1">TMT (Tanggal Efektif)</p>
                <p class="text-sm font-bold">{{ $mutasi->tanggal_efektif ? \Carbon\Carbon::parse($mutasi->tanggal_efektif)->translatedFormat('d M Y') : 'Belum Ditentukan' }}</p>
            </div>
        </div>

        <div class="p-8">
            {{-- Profile Section --}}
            <div class="flex items-center mb-8 pb-8 border-b border-slate-200">
                <div class="h-16 w-16 rounded-lg border border-slate-300 bg-slate-100 flex items-center justify-center text-slate-400 text-xl font-bold shadow-inner">
                    @if(isset($mutasi->pegawai) && $mutasi->pegawai->foto_diri)
                        <img src="{{ \Illuminate\Support\Facades\Storage::url($mutasi->pegawai->foto_diri) }}" class="h-full w-full object-cover">
                    @else
                        {{ substr($mutasi->pegawai->nama_lengkap ?? 'X', 0, 1) }}
                    @endif
                </div>
                <div class="ml-4 flex-1">
                    <h3 class="card-title">{{ $mutasi->pegawai->nama_lengkap ?? 'Personel Telah Dihapus' }}</h3>
                    <p class="text-[13px] font-medium text-slate-700 mt-1">NIP/NIPG: {{ $mutasi->pegawai->nipg ?? $mutasi->pegawai->nip ?? '-' }}</p>
                </div>
                <div class="text-right">
                    <span class="bg-slate-100 text-slate-600 border border-slate-300 px-3 py-1 rounded-lg text-xs font-semibold">
                        Mutasi: {{ $mutasi->labelJenis() }}
                    </span>
                    @if($mutasi->alasan_khusus)<p class="text-xs text-slate-500 mt-2">Alasan: {{ $mutasi->alasan_khusus }}</p>@endif
                    @if($mutasi->usulan_mutasi_id)<p class="text-xs text-slate-500 mt-1">Berdasarkan usulan MPK</p>@endif
                </div>
            </div>

            {{-- Movement Section --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-8 mb-8 relative">
                {{-- Connector Line (Desktop) --}}

                {{-- From --}}
                <div class="relative z-10 bg-slate-50 p-6 rounded-lg border border-slate-200">
                    <span class="text-xs font-semibold text-slate-500 mb-3 block">Kedudukan Instansi Lama</span>
                    <p class="text-sm font-bold text-slate-900 leading-relaxed">{{ $mutasi->asalJemaat->nama_jemaat ?? 'Tanpa Jemaat' }}</p>
                    <p class="text-[13px] font-medium text-slate-700 mt-1">{{ $mutasi->asalKlasis->nama_klasis ?? 'Kantor Sinode' }}</p>
                </div>

                {{-- To --}}
                <div class="relative z-10 bg-brand-50 p-6 rounded-lg border border-brand-200">
                    <span class="text-xs font-semibold text-brand-800 mb-3 block">Penempatan Instansi Baru</span>
                    @if($mutasi->keluarLayanan())
                    <p class="text-sm font-semibold text-brand-900 leading-relaxed">{{ $mutasi->penempatanTujuan() }}</p>
                    @else
                    <p class="text-sm font-semibold text-brand-900 leading-relaxed">{{ $mutasi->tujuanJemaat->nama_jemaat ?? 'Tanpa Jemaat' }}</p>
                    <p class="text-xs font-bold text-brand-800 mt-1">{{ $mutasi->tujuanKlasis->nama_klasis ?? 'Ditarik Ke Pusat' }}</p>
                    @endif
                </div>
            </div>

            {{-- Details --}}
            <div class="grid grid-cols-2 gap-6 text-sm border-t border-slate-200 pt-6">
                <div>
                    <span class="block text-[13px] font-medium text-slate-700">Tanggal Pengesahan SK</span>
                    <span class="block font-bold text-slate-900 mt-1">{{ $mutasi->tanggal_sk ? \Carbon\Carbon::parse($mutasi->tanggal_sk)->translatedFormat('d F Y') : '-' }}</span>
                </div>
                <div>
                    <span class="block text-[13px] font-medium text-slate-700">ID Rekaman Sistem</span>
                    <span class="block font-mono font-bold text-slate-900 mt-1">SYS-MUT-{{ str_pad($mutasi->id, 5, '0', STR_PAD_LEFT) }}</span>
                </div>
                <div class="col-span-2">
                    <span class="block text-[13px] font-medium text-slate-700 mb-2">Keterangan / Catatan Tambahan</span>
                    <div class="bg-slate-50 p-4 rounded-lg border border-slate-200 text-xs text-slate-700 leading-relaxed">
                        "{{ $mutasi->keterangan ?? 'Tanpa catatan tambahan dari pihak otoritas.' }}"
                    </div>
                </div>
            </div>
        </div>

        {{-- Footer Actions --}}
        <div class="bg-slate-50 px-8 py-5 border-t border-slate-200 flex justify-between items-center">
            <span class="text-[13px] font-medium text-slate-700">Terekam: {{ $mutasi->created_at->format('d/m/Y H:i') }}</span>
            
            <div class="flex gap-2">
                @if(\App\Support\Akses::boleh('pegawai_kelola'))
                <form action="{{ route('admin.mutasi.destroy', $mutasi->id) }}" method="POST" onsubmit="return confirm('{{ $mutasi->menunggu ? 'Batalkan SK yang belum berlaku ini?' : 'Batalkan SK ini? Penempatan, status, jabatan di bagan, dan keluarga pendeta dikembalikan seperti sebelumnya.' }}');" class="inline">
                    @csrf @method('DELETE')
                    <button type="submit" class="px-4 py-2 bg-white border border-slate-200/80 text-red-700 text-xs font-bold rounded-2xl shadow-halus hover:bg-red-50 transition">
                        Batalkan SK
                    </button>
                </form>
                {{-- <a href="{{ route('admin.mutasi.edit', $mutasi->id) }}" class="btn-primary">
                    Modifikasi Data
                </a> --}}
                @endif
            </div>
        </div>

    </div>
</div>
@endsection