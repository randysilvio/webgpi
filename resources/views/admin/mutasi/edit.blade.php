@extends('layouts.app')

@section('title', 'Edit Mutasi')
@section('header-title', 'Koreksi Data Mutasi')

@section('content')
<div class="max-w-4xl mx-auto">
    
    <div class="bg-yellow-50 border-yellow-400 p-4 mb-6">
        <div class="flex">
            <div class="ml-3">
                <p class="text-sm text-yellow-700">
                    <strong>Perhatian:</strong> Mengubah data historis mutasi dapat mempengaruhi riwayat jabatan pegawai. Pastikan perubahan sesuai dengan SK fisik.
                </p>
            </div>
        </div>
    </div>

    <form action="{{ route('admin.mutasi.update', $mutasi->id) }}" method="POST">
        @csrf
        @method('PUT')

        <div class="bg-white rounded-2xl shadow-halus border border-slate-200/80 overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 bg-slate-50">
                <h3 class="card-title">Form Koreksi Mutasi</h3>
            </div>
            
            <div class="p-6 space-y-6">
                
                {{-- Data SK --}}
                <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                    <div>
                        <label class="label">Nomor SK</label>
                        <input type="text" name="nomor_sk" value="{{ old('nomor_sk', $mutasi->nomor_sk) }}" required class="input w-full font-medium">
                    </div>
                    <div>
                        <label class="label">Tanggal SK</label>
                        <input type="date" name="tanggal_sk" value="{{ old('tanggal_sk', $mutasi->tanggal_sk?->format('Y-m-d')) }}" required class="input w-full">
                    </div>
                    <div>
                        <label class="label">Tanggal Efektif</label>
                        <input type="date" name="tanggal_efektif" value="{{ old('tanggal_efektif', $mutasi->tanggal_efektif?->format('Y-m-d')) }}" class="input w-full">
                        @error('tanggal_efektif')<p class="field-error">{{ $message }}</p>@enderror
                    </div>
                </div>

                <hr class="border-slate-100">

                {{-- Penempatan tidak dapat diubah di sini: batalkan mutasi terakhir lalu catat ulang bila keliru. --}}
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <label class="label">Penempatan Asal</label>
                        <p class="input w-full">{{ $mutasi->penempatanAsal() }}</p>
                    </div>
                    <div>
                        <label class="label">Penempatan Tujuan</label>
                        <p class="input w-full">{{ $mutasi->penempatanTujuan() }}</p>
                    </div>
                    <p class="md:col-span-2 text-xs text-slate-500">Penempatan tidak dapat diubah di sini. Bila keliru, batalkan mutasi terakhir lalu catat ulang.</p>
                    <div class="md:col-span-2">
                        <label class="label">Keterangan</label>
                        <textarea name="keterangan" rows="3" class="input w-full">{{ old('keterangan', $mutasi->keterangan) }}</textarea>
                    </div>
                </div>

            </div>
            
            <div class="px-6 py-4 bg-slate-50 border-t border-slate-100 flex justify-end gap-3">
                <a href="{{ route('admin.mutasi.index') }}" class="btn-light">Batal</a>
                <button type="submit" class="btn-primary">Simpan Perubahan</button>
            </div>
        </div>
    </form>
</div>
@endsection