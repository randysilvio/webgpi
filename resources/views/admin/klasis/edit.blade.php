@extends('layouts.app')

@section('title', 'Modifikasi Klasis')

@section('content')
<div class="mb-6 flex items-center justify-between border-b border-slate-200 pb-4">
    <div>
        <h2 class="text-xl font-semibold text-slate-900">Modifikasi Klasis: {{ $klasis->nama_klasis }}</h2>
        <p class="text-xs text-slate-600 mt-1">Sistem pembaruan data wilayah administratif.</p>
    </div>
    <a href="{{ route('admin.klasis.index') }}" class="text-slate-500 hover:text-brand-800 font-bold text-xs transition flex items-center">
        <i data-lucide="arrow-left"></i> Kembali
    </a>
</div>

<form action="{{ route('admin.klasis.update', $klasis->id) }}" method="POST" enctype="multipart/form-data">
    @csrf
    @method('PUT')
    <div class="space-y-6 max-w-5xl mx-auto">
        
        <div class="bg-white border border-slate-200/80 p-5 rounded-2xl shadow-halus">
            <h4 class="font-bold text-slate-800 text-sm tracking-wide border-b border-slate-200 pb-2 mb-4">I. Informasi Klasifikasi</h4>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <x-form-input label="Nama Klasis" name="nama_klasis" value="{{ $klasis->nama_klasis }}" required />
                <x-form-input label="Kode Klasis" name="kode_klasis" value="{{ $klasis->kode_klasis }}" required />
                <x-form-input label="Pusat Klasis" name="pusat_klasis" value="{{ $klasis->pusat_klasis }}" />
                <x-form-input label="Nomor SK" name="nomor_sk_pembentukan" value="{{ $klasis->nomor_sk_pembentukan }}" />
                <x-form-input type="date" label="Tanggal Pembentukan" name="tanggal_pembentukan" value="{{ $klasis->tanggal_pembentukan?->format('Y-m-d') }}" />
                <x-form-input label="Klasis Induk" name="klasis_induk" value="{{ $klasis->klasis_induk }}" />
            </div>
        </div>

        <div class="bg-white border border-slate-200/80 p-5 rounded-2xl shadow-halus">
            <h4 class="font-bold text-slate-800 text-sm tracking-wide border-b border-slate-200 pb-2 mb-4">II. Kontak & Lokasi</h4>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                <x-form-input label="Telepon Kantor" name="telepon_kantor" value="{{ $klasis->telepon_kantor }}" />
                <x-form-input type="email" label="Email Resmi" name="email_klasis" value="{{ $klasis->email_klasis }}" />
                <div class="md:col-span-2">
                    <label class="label">Alamat Kantor</label>
                    <textarea name="alamat_kantor" rows="2" class="input w-full bg-slate-50">{{ $klasis->alamat_kantor }}</textarea>
                </div>
            </div>
        </div>

        <div class="bg-white border border-slate-200/80 p-5 rounded-2xl shadow-halus">
            <h4 class="font-bold text-slate-800 text-sm tracking-wide border-b border-slate-200 pb-2 mb-4">III. Konfigurasi Peta</h4>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <x-form-input label="Latitude" name="latitude" value="{{ $klasis->latitude }}" />
                <x-form-input label="Longitude" name="longitude" value="{{ $klasis->longitude }}" />
                <div>
                    <label class="label">Warna Peta</label>
                    <input type="color" name="warna_peta" value="{{ $klasis->warna_peta ?? '#3B82F6' }}" class="w-full h-9 p-1 border border-slate-300 rounded-lg shadow-sm">
                </div>
            </div>
            <div class="mt-4">
                <label class="label">Foto Kantor Baru (Opsional)</label>
                @if($klasis->foto_kantor_path)
                    <div class="mb-2"><img src="{{ Storage::url($klasis->foto_kantor_path) }}" class="h-16 w-auto border border-slate-300"></div>
                @endif
                <input type="file" name="foto_kantor_path" class="block w-full text-xs text-slate-600 file:mr-4 file:py-2 file:px-4 file:rounded file:border-0 file:text-xs file:font-bold file:uppercase file:bg-slate-800 file:text-white cursor-pointer">
            </div>
        </div>

        <div class="flex justify-end pt-2 pb-10">
            <button type="submit" class="bg-brand-800 hover:bg-brand-900 text-white px-8 py-3 rounded-lg text-xs font-bold shadow-sm transition flex items-center">
                <i data-lucide="save"></i> Perbarui Data
            </button>
        </div>
    </div>
</form>
@endsection