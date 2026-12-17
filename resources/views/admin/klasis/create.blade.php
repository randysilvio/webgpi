@extends('layouts.app')

@section('title', 'Registrasi Klasis Baru')

@section('content')
<div class="mb-6 flex items-center justify-between border-b border-slate-200 pb-4">
    <div>
        <h2 class="text-xl font-semibold text-slate-900">Registrasi Klasis Baru</h2>
        <p class="text-xs text-slate-600 mt-1">Formulir pendaftaran wilayah administratif tingkat Klasis.</p>
    </div>
    <a href="{{ route('admin.klasis.index') }}" class="text-slate-500 hover:text-brand-800 font-bold text-xs transition flex items-center">
        <i data-lucide="arrow-left"></i> Kembali ke Indeks
    </a>
</div>

<form action="{{ route('admin.klasis.store') }}" method="POST" enctype="multipart/form-data">
    @csrf
    <div class="space-y-6 max-w-5xl mx-auto">
        
        {{-- PANEL I: IDENTITAS UTAMA --}}
        <div class="bg-white border border-slate-200/80 p-5 rounded-2xl shadow-halus">
            <h4 class="font-bold text-slate-800 text-sm tracking-wide border-b border-slate-200 pb-2 mb-4">I. Identitas Klasis</h4>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <x-form-input label="Nama Klasis" name="nama_klasis" required placeholder="Contoh: Klasis Fakfak" />
                <x-form-input label="Kode Klasis" name="kode_klasis" required placeholder="Contoh: K-01" />
                <x-form-input label="Pusat Wilayah" name="pusat_klasis" placeholder="Kota/Wilayah Pusat" />
                <x-form-input label="Nomor SK Pembentukan" name="nomor_sk_pembentukan" placeholder="No. SK Resmi" />
                <x-form-input type="date" label="Tanggal Pembentukan" name="tanggal_pembentukan" />
                <x-form-input label="Klasis Induk (Jika Pemekaran)" name="klasis_induk" />
            </div>
        </div>

        {{-- PANEL II: KONTAK & ALAMAT --}}
        <div class="bg-white border border-slate-200/80 p-5 rounded-2xl shadow-halus">
            <h4 class="font-bold text-slate-800 text-sm tracking-wide border-b border-slate-200 pb-2 mb-4">II. Kontak & Alamat</h4>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                <x-form-input label="Telepon Kantor" name="telepon_kantor" />
                <x-form-input type="email" label="Email Resmi" name="email_klasis" />
                <div class="md:col-span-2">
                    <label class="label">Alamat Kantor Klasis</label>
                    <textarea name="alamat_kantor" rows="2" class="input w-full bg-slate-50"></textarea>
                </div>
            </div>
        </div>

        {{-- PANEL III: PETA DIGITAL --}}
        <div class="bg-white border border-slate-200/80 p-5 rounded-2xl shadow-halus">
            <h4 class="font-bold text-slate-800 text-sm tracking-wide border-b border-slate-200 pb-2 mb-4">III. Wilayah Pelayanan di Peta</h4>
            @include('admin.klasis._peta')
            <div class="mt-4">
                <label class="label">Foto Kantor Klasis</label>
                <input type="file" name="foto_kantor_path" class="block w-full text-xs text-slate-600 file:mr-4 file:py-2 file:px-4 file:rounded file:border-0 file:text-xs file:font-bold file:uppercase file:bg-slate-800 file:text-white cursor-pointer">
            </div>
        </div>

        <div class="flex justify-end pt-2 pb-10">
            <button type="submit" class="bg-brand-800 hover:bg-brand-900 text-white px-8 py-3 rounded-lg text-xs font-bold shadow-sm transition flex items-center">
                <i data-lucide="save"></i> Daftarkan Klasis
            </button>
        </div>
    </div>
</form>
@endsection