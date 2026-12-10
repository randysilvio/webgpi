@extends('layouts.app')

@section('title', 'Surat Keluar')

@section('content')
@php
    $sifatWarna = ['Biasa' => 'bg-slate-100 text-slate-700', 'Penting' => 'bg-blue-100 text-blue-800', 'Segera' => 'bg-amber-100 text-amber-800', 'Rahasia' => 'bg-red-100 text-red-800'];
@endphp
<div x-data="{ formBaru: {{ (request('baru') || $errors->any()) ? 'true' : 'false' }} }">

    <div class="page-head">
        <div>
            <h2 class="page-title">Arsip Surat Keluar</h2>
            <p class="page-sub">Simpan salinan setiap surat yang dikirim kantor Anda.</p>
        </div>
        <button type="button" class="btn-primary" @click="formBaru = !formBaru">
            <span x-show="formBaru" x-cloak><i data-lucide="x"></i></span><span x-show="!formBaru"><i data-lucide="plus"></i></span>
            <span x-text="formBaru ? 'Tutup formulir' : 'Catat surat keluar'"></span>
        </button>
    </div>

    <div class="card card-body mb-5" x-show="formBaru" x-cloak x-transition>
        <form action="{{ route('admin.e-office.surat-keluar.store') }}" method="POST" enctype="multipart/form-data" class="grid grid-cols-1 md:grid-cols-6 gap-4">
            @csrf
            <div class="md:col-span-2">
                <label class="label">Nomor surat <span class="text-red-600">*</span></label>
                <input type="text" name="no_surat" value="{{ old('no_surat') }}" required placeholder="cth. 045/SND-GPI/III/2026" class="input font-mono">
            </div>
            <div class="md:col-span-2">
                <label class="label">Tanggal surat <span class="text-red-600">*</span></label>
                <input type="date" name="tanggal_surat" value="{{ old('tanggal_surat', date('Y-m-d')) }}" required class="input">
            </div>
            <div class="md:col-span-2">
                <label class="label">Sifat surat</label>
                <select name="sifat_surat" class="input">
                    @foreach(array_keys($sifatWarna) as $sifat)
                        <option value="{{ $sifat }}" @selected(old('sifat_surat', 'Biasa') === $sifat)>{{ $sifat }}</option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-3">
                <label class="label">Ditujukan kepada <span class="text-red-600">*</span></label>
                <input type="text" name="tujuan_surat" value="{{ old('tujuan_surat') }}" required placeholder="cth. Majelis Jemaat Efata" class="input">
            </div>
            <div class="md:col-span-3">
                <label class="label">Perihal <span class="text-red-600">*</span></label>
                <input type="text" name="perihal" value="{{ old('perihal') }}" required class="input">
            </div>
            <div class="md:col-span-4">
                <label class="label">Ringkasan (opsional)</label>
                <textarea name="ringkasan" rows="2" class="input">{{ old('ringkasan') }}</textarea>
            </div>
            <div class="md:col-span-2">
                <label class="label">Salinan surat (PDF/foto, maks 5 MB)</label>
                <input type="file" name="file_surat" accept=".pdf,.jpg,.jpeg,.png" class="block w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:text-sm file:font-semibold hover:file:bg-slate-200">
            </div>
            <div class="md:col-span-6 flex justify-end gap-2 pt-2 border-t border-slate-100">
                <button type="button" class="btn-light" @click="formBaru = false">Batal</button>
                <button type="submit" class="btn-primary"><i data-lucide="save"></i> Simpan</button>
            </div>
        </form>
    </div>

    <div class="card overflow-hidden">
        <div class="flex justify-end p-4 border-b border-slate-200">
            <form method="GET" class="flex gap-2 w-full md:w-auto">
                <input type="search" name="search" value="{{ request('search') }}" placeholder="Cari nomor, tujuan, perihal" class="input md:w-72">
                <button class="btn-light"><i data-lucide="search"></i></button>
            </form>
        </div>
        <div class="overflow-x-auto">
            <table class="table-base">
                <thead>
                    <tr><th>Nomor & tanggal</th><th>Tujuan</th><th>Perihal</th><th class="text-right">Aksi</th></tr>
                </thead>
                <tbody>
                    @forelse($surats as $s)
                    <tr>
                        <td class="whitespace-nowrap">
                            <div class="font-mono font-semibold text-slate-900">{{ $s->no_surat }}</div>
                            <div class="text-xs text-slate-500">{{ \Carbon\Carbon::parse($s->tanggal_surat)->translatedFormat('d M Y') }}</div>
                        </td>
                        <td>
                            <div class="font-medium">{{ $s->tujuan_surat }}</div>
                            <span class="badge {{ $sifatWarna[$s->sifat_surat ?? 'Biasa'] ?? $sifatWarna['Biasa'] }} mt-1">{{ $s->sifat_surat ?? 'Biasa' }}</span>
                        </td>
                        <td class="max-w-md">
                            <div>{{ $s->perihal }}</div>
                            @if($s->ringkasan)<div class="text-xs text-slate-500 mt-0.5 line-clamp-2">{{ $s->ringkasan }}</div>@endif
                        </td>
                        <td class="text-right whitespace-nowrap">
                            @if($s->file_path)
                                <a href="{{ Storage::url($s->file_path) }}" target="_blank" class="btn-light btn-sm" title="Buka berkas"><i data-lucide="paperclip"></i></a>
                            @endif
                            <form action="{{ route('admin.e-office.surat-keluar.destroy', $s->id) }}" method="POST" class="inline" onsubmit="return confirm('Hapus arsip surat {{ $s->no_surat }}?');">
                                @csrf @method('DELETE')
                                <button class="btn-danger btn-sm" title="Hapus"><i data-lucide="trash-2"></i></button>
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="4" class="py-12 text-center text-slate-500"><i data-lucide="send" class="text-3xl text-slate-300 mb-2 block"></i>Belum ada surat keluar.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($surats->hasPages())
            <div class="p-4 border-t border-slate-200">{{ $surats->links() }}</div>
        @endif
    </div>
</div>
@endsection
