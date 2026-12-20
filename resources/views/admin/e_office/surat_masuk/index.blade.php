@extends('layouts.app')

@section('title', 'Surat Masuk')

@section('content')
@php
    $sifatWarna = ['Biasa' => 'bg-slate-100 text-slate-700', 'Penting' => 'bg-blue-100 text-blue-800', 'Segera' => 'bg-amber-100 text-amber-800', 'Rahasia' => 'bg-red-100 text-red-800'];
@endphp
<div x-data="{ formBaru: {{ (request('baru') || $errors->any()) ? 'true' : 'false' }}, disposisi: null }">

    <div class="page-head">
        <div>
            <h2 class="page-title">Agenda Surat Masuk</h2>
            <p class="page-sub">Catat surat yang diterima, lalu teruskan (disposisi) ke pihak yang menangani.</p>
        </div>
        <button type="button" class="btn-primary" @click="formBaru = !formBaru">
            <span x-show="formBaru" x-cloak><i data-lucide="x"></i></span><span x-show="!formBaru"><i data-lucide="plus"></i></span>
            <span x-text="formBaru ? 'Tutup formulir' : 'Catat surat masuk'"></span>
        </button>
    </div>

    {{-- FORMULIR PENCATATAN --}}
    <div class="card card-body mb-5" x-show="formBaru" x-cloak x-transition>
        <form action="{{ route('admin.e-office.surat-masuk.store') }}" method="POST" enctype="multipart/form-data" class="grid grid-cols-1 md:grid-cols-6 gap-4">
            @csrf
            <div class="md:col-span-2">
                <label class="label">Nomor surat <span class="text-red-600">*</span></label>
                <input type="text" name="no_surat" value="{{ old('no_surat') }}" required placeholder="cth. 123/KL-FKF/II/2026" class="input font-mono">
            </div>
            <div class="md:col-span-2">
                <label class="label">Tanggal surat <span class="text-red-600">*</span></label>
                <input type="date" name="tanggal_surat" value="{{ old('tanggal_surat', date('Y-m-d')) }}" max="{{ date('Y-m-d') }}" required class="input">
            </div>
            <div class="md:col-span-2">
                <label class="label">Tanggal diterima <span class="text-red-600">*</span></label>
                <input type="date" name="tanggal_terima" value="{{ old('tanggal_terima', date('Y-m-d')) }}" max="{{ date('Y-m-d') }}" required class="input">
            </div>
            <div class="md:col-span-3">
                <label class="label">Pengirim <span class="text-red-600">*</span></label>
                <input type="text" name="asal_surat" value="{{ old('asal_surat') }}" required placeholder="cth. Klasis Fakfak" class="input">
            </div>
            <div class="md:col-span-3">
                <label class="label">Sifat surat</label>
                <select name="sifat_surat" class="input">
                    @foreach(array_keys($sifatWarna) as $sifat)
                        <option value="{{ $sifat }}" @selected(old('sifat_surat', 'Biasa') === $sifat)>{{ $sifat }}</option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-6">
                <label class="label">Perihal <span class="text-red-600">*</span></label>
                <input type="text" name="perihal" value="{{ old('perihal') }}" required placeholder="Isi singkat surat" class="input">
            </div>
            <div class="md:col-span-4">
                <label class="label">Ringkasan (opsional)</label>
                <textarea name="ringkasan" rows="2" class="input">{{ old('ringkasan') }}</textarea>
            </div>
            <div class="md:col-span-2">
                <label class="label">Pindaian surat (PDF/foto, maks 5 MB)</label>
                <input type="file" name="file_surat" accept=".pdf,.jpg,.jpeg,.png" class="block w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:text-sm file:font-semibold hover:file:bg-slate-200">
            </div>
            <div class="md:col-span-6 flex justify-end gap-2 pt-2 border-t border-slate-100">
                <button type="button" class="btn-light" @click="formBaru = false">Batal</button>
                <button type="submit" class="btn-primary"><i data-lucide="save"></i> Simpan & beri nomor agenda</button>
            </div>
        </form>
    </div>

    {{-- DAFTAR --}}
    <div class="card overflow-hidden">
        <div class="flex flex-col md:flex-row gap-3 md:items-center justify-between p-4 border-b border-slate-200">
            <div class="flex gap-1 text-sm">
                @foreach(['' => 'Semua', 'menunggu' => 'Belum didisposisi', 'selesai' => 'Sudah didisposisi'] as $nilai => $teks)
                    <a href="{{ route('admin.e-office.surat-masuk.index', array_filter(['status' => $nilai, 'search' => request('search')])) }}"
                       class="px-3 py-1.5 rounded-lg {{ request('status', '') === $nilai ? 'bg-brand-50 text-brand-800 font-semibold' : 'text-slate-600 hover:bg-slate-100' }}">{{ $teks }}</a>
                @endforeach
            </div>
            <form method="GET" class="flex gap-2">
                <input type="hidden" name="status" value="{{ request('status') }}">
                <input type="search" name="search" value="{{ request('search') }}" placeholder="Cari nomor, pengirim, perihal" class="input md:w-72">
                <button class="btn-light"><i data-lucide="search"></i></button>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="table-base">
                <thead>
                    <tr>
                        <th>Agenda</th>
                        <th>Surat</th>
                        <th>Perihal</th>
                        <th>Disposisi</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($surats as $s)
                    <tr>
                        <td class="whitespace-nowrap">
                            <div class="font-mono font-semibold text-slate-900">{{ $s->no_agenda }}</div>
                            <div class="text-xs text-slate-500">Diterima {{ \Carbon\Carbon::parse($s->tanggal_terima)->translatedFormat('d M Y') }}</div>
                        </td>
                        <td>
                            <div class="font-mono text-xs text-slate-700">{{ $s->no_surat }}</div>
                            <div class="text-sm font-medium">{{ $s->asal_surat }}</div>
                            <span class="badge {{ $sifatWarna[$s->sifat_surat ?? 'Biasa'] ?? $sifatWarna['Biasa'] }} mt-1">{{ $s->sifat_surat ?? 'Biasa' }}</span>
                        </td>
                        <td class="max-w-md">
                            <div class="text-slate-800">{{ $s->perihal }}</div>
                            @if($s->ringkasan)<div class="text-xs text-slate-500 mt-0.5 line-clamp-2">{{ $s->ringkasan }}</div>@endif
                        </td>
                        <td class="min-w-[12rem]">
                            @if($s->status_disposisi)
                                <span class="badge bg-emerald-100 text-emerald-800"><i data-lucide="check"></i> {{ $s->disposisi_kepada ?? 'Sudah' }}</span>
                                @if($s->disposisi_catatan)<div class="text-xs text-slate-600 mt-1">"{{ $s->disposisi_catatan }}"</div>@endif
                                @if($s->disposisi_at)<div class="text-xs text-slate-400 mt-0.5">{{ optional($s->pendisposisi)->name }} · {{ $s->disposisi_at->translatedFormat('d M Y H:i') }}</div>@endif
                            @else
                                <span class="badge bg-amber-100 text-amber-800">Menunggu</span>
                            @endif
                        </td>
                        <td class="text-right whitespace-nowrap">
                            @if($s->file_path)
                                <a href="{{ Storage::url($s->file_path) }}" target="_blank" class="btn-light btn-sm" title="Buka berkas"><i data-lucide="paperclip"></i></a>
                            @endif
                            <button type="button" class="btn-light btn-sm"
                                    @click="disposisi = { id: {{ $s->id }}, agenda: @js($s->no_agenda), perihal: @js($s->perihal), kepada: @js($s->disposisi_kepada), catatan: @js($s->disposisi_catatan) }">
                                <i data-lucide="share-2"></i> Disposisi
                            </button>
                            <form action="{{ route('admin.e-office.surat-masuk.destroy', $s->id) }}" method="POST" class="inline" onsubmit="return confirm('Hapus arsip surat {{ $s->no_agenda }}? Tindakan ini tidak dapat dibatalkan.');">
                                @csrf @method('DELETE')
                                <button class="btn-danger btn-sm" title="Hapus"><i data-lucide="trash-2"></i></button>
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="py-12 text-center text-slate-500">
                            
                            Belum ada surat masuk{{ request('search') ? ' yang cocok dengan pencarian' : '' }}.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($surats->hasPages())
            <div class="p-4 border-t border-slate-200">{{ $surats->links() }}</div>
        @endif
    </div>

    {{-- JENDELA DISPOSISI --}}
    <div x-show="disposisi" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-brand-800/50" @keydown.escape.window="disposisi = null">
        <div class="card w-full max-w-lg" @click.outside="disposisi = null">
            <form :action="disposisi ? '{{ url('admin/e-office/surat-masuk') }}/' + disposisi.id + '/disposisi' : '#'" method="POST" class="card-body space-y-4">
                @csrf
                <div>
                    <h3 class="text-lg font-semibold">Disposisi surat <span class="font-mono" x-text="disposisi?.agenda"></span></h3>
                    <p class="text-sm text-slate-500" x-text="disposisi?.perihal"></p>
                </div>
                <div>
                    <label class="label">Diteruskan kepada <span class="text-red-600">*</span></label>
                    <input list="daftar-tujuan" name="disposisi_kepada" required class="input" :value="disposisi?.kepada ?? ''" placeholder="Pilih atau ketik tujuan">
                    <datalist id="daftar-tujuan">
                        @foreach($tujuanDisposisi as $t)<option value="{{ $t }}">@endforeach
                    </datalist>
                </div>
                <div>
                    <label class="label">Instruksi / catatan</label>
                    <textarea name="disposisi_catatan" rows="3" class="input" placeholder="cth. Mohon ditindaklanjuti dan dilaporkan" x-text="disposisi?.catatan ?? ''"></textarea>
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" class="btn-light" @click="disposisi = null">Batal</button>
                    <button type="submit" class="btn-primary"><i data-lucide="share-2"></i> Teruskan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
