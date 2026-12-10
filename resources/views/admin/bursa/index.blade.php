@extends('layouts.app')

@section('title', 'Indeks Distribusi Dokumen')

@section('content')
    <x-admin-index 
        title="Manajemen Dokumen Teologi & Liturgi" 
        subtitle="Pangkalan data distribusi materi khotbah dan tata ibadah resmi Sinode GPI Papua."
        create-route="{{ route('admin.bursa.create') }}"
        create-label="Unggah Dokumen Baru"
        :pagination="$materis"
    >
        <x-slot name="tableHead">
            <th class="px-6 py-3 font-bold text-slate-700 text-xs border-b border-slate-200 bg-slate-100">Uraian Dokumen</th>
            <th class="px-6 py-3 font-bold text-slate-700 text-xs border-b border-slate-200 bg-slate-100 text-center">Klasifikasi</th>
            <th class="px-6 py-3 font-bold text-slate-700 text-xs border-b border-slate-200 bg-slate-100 text-right">Biaya</th>
            <th class="px-6 py-3 font-bold text-slate-700 text-xs border-b border-slate-200 bg-slate-100 text-center w-24">Tindakan</th>
        </x-slot>

        @forelse ($materis as $materi)
            <tr class="hover:bg-slate-50 transition border-b border-slate-200">
                <td class="px-6 py-4">
                    <div class="font-bold text-slate-900 text-sm">{{ $materi->judul_dokumen }}</div>
                    <div class="text-xs text-slate-500 mt-1 tracking-wide">
                        Diregistrasi: {{ $materi->created_at->format('d/m/Y') }}
                        @unless($materi->is_active)<span class="ml-2 px-1.5 py-0.5 rounded bg-slate-200 text-slate-600 font-bold">Disembunyikan</span>@endunless
                    </div>
                </td>
                <td class="px-6 py-4 text-center">
                    <span class="inline-block px-3 py-1 text-xs font-bold bg-slate-200 text-slate-700 border border-slate-300">{{ $materi->kategori }}</span>
                </td>
                <td class="px-6 py-4 text-right font-mono text-sm font-bold text-slate-800">
                    {{ $materi->harga_dokumen == 0 ? 'GRATIS' : 'Rp ' . number_format($materi->harga_dokumen, 0, ',', '.') }}
                </td>
                <td class="px-6 py-4 text-center whitespace-nowrap">
                    <a href="{{ route('admin.bursa.download', $materi) }}" class="text-slate-400 hover:text-brand-800 transition mr-2" title="Unduh Berkas"><i data-lucide="download"></i></a>
                    <a href="{{ route('admin.bursa.edit', $materi) }}" class="text-slate-400 hover:text-yellow-600 transition mr-2" title="Ubah Dokumen"><i data-lucide="pencil"></i></a>
                    <form action="{{ route('admin.bursa.destroy', $materi) }}" method="POST" onsubmit="return confirm('Musnahkan dokumen ini dari pangkalan data?')" class="inline">
                        @csrf @method('DELETE')
                        <button type="submit" class="text-slate-400 hover:text-red-700 transition" title="Musnahkan Rekord"><i data-lucide="trash-2"></i></button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="4" class="px-6 py-8 text-center text-slate-500 text-sm">Arsip dokumen kosong.</td></tr>
        @endforelse
    </x-admin-index>
@endsection