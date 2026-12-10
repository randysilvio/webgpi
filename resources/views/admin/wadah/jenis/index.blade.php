@extends('layouts.app')
@section('title', 'Jenis Wadah Kategorial')
@section('content')
<div class="space-y-6">
    <div>
        <h1 class="page-title">Jenis Wadah Kategorial</h1>
        <p class="page-sub">Rentang usia dan jenis kelamin di sini menentukan anggota tiap wadah (diambil otomatis dari data anggota jemaat). Wadah yang sudah dipakai tidak bisa dihapus, cukup dinonaktifkan.</p>
    </div>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="bg-slate-50/80 border-b border-slate-200 text-xs font-semibold text-slate-500">
                        <th class="px-5 py-3">Wadah</th>
                        <th class="px-5 py-3">Syarat anggota</th>
                        <th class="px-5 py-3 text-right">Anggota dihitung</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                @forelse($daftar as $w)
                    <tbody class="border-b border-slate-100 bg-white" x-data="{ buka: @js(old('_form') === 'ubah-'.$w->id) }">
                        <tr class="align-top">
                            <td class="px-5 py-3">
                                <p class="font-semibold text-slate-900">{{ $w->nama_wadah }}</p>
                                <p class="text-xs text-slate-500">{{ $w->nama_lengkap }}</p>
                            </td>
                            <td class="px-5 py-3 text-slate-700">{{ $w->syarat }}</td>
                            <td class="px-5 py-3 text-right tabular-nums">{{ number_format($w->jumlah_anggota, 0, ',', '.') }}</td>
                            <td class="px-5 py-3">
                                @if($w->aktif)
                                    <span class="badge-sukses">Aktif</span>
                                @else
                                    <span class="badge-netral">Nonaktif</span>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-right whitespace-nowrap">
                                <button type="button" class="btn-ghost" @click="buka = !buka"><i data-lucide="pencil"></i> Ubah</button>
                                @unless($w->terpakai)
                                    <form method="POST" action="{{ route('admin.wadah.jenis.destroy', $w) }}" class="inline" onsubmit="return confirm('Hapus jenis wadah {{ $w->nama_wadah }}?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn-ghost text-rose-700"><i data-lucide="trash-2"></i></button>
                                    </form>
                                @endunless
                            </td>
                        </tr>
                        <tr x-show="buka" x-cloak>
                            <td colspan="5" class="px-5 py-4 bg-slate-50">
                                <form method="POST" action="{{ route('admin.wadah.jenis.update', $w) }}">
                                    @csrf @method('PUT')
                                    @include('admin.wadah.jenis._form', ['w' => $w, 'kunci' => 'ubah-'.$w->id])
                                    <div class="mt-4 flex justify-end"><button type="submit" class="btn-primary">Simpan perubahan</button></div>
                                </form>
                            </td>
                        </tr>
                    </tbody>
                @empty
                    <tbody><tr><td colspan="5" class="px-5 py-8 text-center text-slate-500">Belum ada jenis wadah.</td></tr></tbody>
                @endforelse
            </table>
        </div>
    </div>

    <form method="POST" action="{{ route('admin.wadah.jenis.store') }}" class="card card-body">
        @csrf
        <p class="text-sm font-semibold text-slate-900 mb-4">Tambah jenis wadah</p>
        @include('admin.wadah.jenis._form', ['w' => null, 'kunci' => 'tambah'])
        <div class="mt-4 flex justify-end"><button type="submit" class="btn-primary"><i data-lucide="plus"></i> Tambah</button></div>
    </form>
</div>
@endsection
