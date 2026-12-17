@extends('layouts.app')

@section('title', 'Visitasi · '.$v->sasaran)

@section('content')
<div class="page-head">
    <div>
        <h2 class="page-title">Visitasi {{ $v->pelaksana === 'klasis' ? 'MPK' : 'MPS' }} ke {{ $v->sasaran }} <span class="{{ $v->status[1] }} align-middle">{{ $v->status[0] }}</span></h2>
        <p class="page-sub">{{ $v->tanggal->translatedFormat('l, d F Y') }}{{ $v->tim ? ' · Tim: '.$v->tim : '' }}</p>
    </div>
    <div class="flex gap-2">
        <a href="{{ route('admin.visitasi.cetak', $v) }}" target="_blank" class="btn-light"><i data-lucide="printer"></i> Cetak laporan</a>
        <a href="{{ route('admin.visitasi.index') }}" class="btn-light"><i data-lucide="arrow-left"></i></a>
    </div>
</div>

<div class="grid grid-cols-1 xl:grid-cols-3 gap-5">
    <div class="xl:col-span-2">
        @if($bolehUbah)
            <form method="POST" action="{{ route('admin.visitasi.update', $v) }}" class="card">
                @csrf @method('PUT')
                <div class="card-body space-y-4">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                        <div><label class="label">Tanggal</label><input type="date" name="tanggal" value="{{ $v->tanggal->toDateString() }}" class="input w-full"></div>
                        <div class="md:col-span-2"><label class="label">Tim</label><input name="tim" value="{{ $v->tim }}" class="input w-full"></div>
                    </div>
                    <div><label class="label">Hasil & temuan</label><textarea name="temuan" rows="8" class="input w-full" placeholder="Keadaan pelayanan, administrasi, keuangan, pegawai, masalah/perselisihan yang diteliti…">{{ old('temuan', $v->temuan) }}</textarea>@error('temuan')<p class="field-error">{{ $message }}</p>@enderror</div>
                    <div><label class="label">Rekomendasi</label><textarea name="rekomendasi" rows="5" class="input w-full">{{ old('rekomendasi', $v->rekomendasi) }}</textarea></div>
                </div>
                <div class="px-6 py-4 border-t border-slate-200 flex flex-wrap justify-between gap-2">
                    @if(! $v->dilaporkan_pada)
                        <button form="hapus-visitasi" class="text-xs text-red-700 hover:underline" onclick="return confirm('Hapus visitasi ini?')">Hapus</button>
                    @else <span></span> @endif
                    <div class="flex gap-2">
                        <button name="aksi" value="simpan" class="btn-light"><i data-lucide="save"></i> Simpan</button>
                        @if($v->pelaksana === 'klasis' && ! $v->dilaporkan_pada)
                            <button name="aksi" value="laporkan" class="btn-primary"><i data-lucide="send"></i> Simpan & laporkan ke MPS</button>
                        @endif
                    </div>
                </div>
            </form>
            <form id="hapus-visitasi" method="POST" action="{{ route('admin.visitasi.destroy', $v) }}" class="hidden">@csrf @method('DELETE')</form>
        @else
            <div class="card"><div class="card-body space-y-4 text-sm">
                <div><h4 class="font-semibold text-slate-900 mb-1">Hasil & temuan</h4><p class="whitespace-pre-line">{{ $v->temuan ?: '–' }}</p></div>
                <div><h4 class="font-semibold text-slate-900 mb-1">Rekomendasi</h4><p class="whitespace-pre-line">{{ $v->rekomendasi ?: '–' }}</p></div>
            </div></div>
        @endif
    </div>
    <div class="card">
        <div class="card-body">
            <h3 class="font-semibold text-slate-900 mb-2">Tindak lanjut {{ $v->jemaat ? 'jemaat' : 'klasis' }}</h3>
            @if($bolehTindakLanjut)
                <form method="POST" action="{{ route('admin.visitasi.update', $v) }}" class="space-y-2">
                    @csrf @method('PUT') <input type="hidden" name="aksi" value="tindak_lanjut">
                    <textarea name="tindak_lanjut" rows="8" class="input w-full" placeholder="Langkah yang sudah diambil atas rekomendasi">{{ $v->tindak_lanjut }}</textarea>
                    <button class="btn-primary btn-sm w-full">Simpan tindak lanjut</button>
                </form>
            @else
                <p class="text-sm whitespace-pre-line">{{ $v->tindak_lanjut ?: 'Belum ada.' }}</p>
            @endif
        </div>
    </div>
</div>
@endsection
