@extends('layouts.app')

@section('title', 'Modifikasi Arsip Jemaat')

@section('content')
<div class="mb-6 flex items-center justify-between border-b border-slate-200 pb-4">
    <div>
        <h2 class="text-xl font-semibold text-slate-900">Modifikasi Buku Jemaat: {{ $jemaat->nama_jemaat }}</h2>
        <p class="text-xs text-slate-600 mt-1">Sistem Pembaruan Data Registrasi Wilayah Jemaat.</p>
    </div>
    <a href="{{ route('admin.jemaat.index') }}" class="text-slate-500 hover:text-brand-800 font-bold text-xs transition flex items-center">
        <i data-lucide="arrow-left"></i> Kembali ke Indeks
    </a>
</div>

<form action="{{ route('admin.jemaat.update', $jemaat->id) }}" method="POST" enctype="multipart/form-data" class="offline-ready">
    @csrf
    @method('PUT')
    <div class="space-y-6 max-w-5xl mx-auto">
        
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            
            {{-- PANEL KIRI: INFO UTAMA --}}
            <div class="bg-white border border-slate-200/80 p-5 rounded-2xl shadow-halus h-full">
                <h4 class="font-bold text-slate-800 text-sm tracking-wide border-b border-slate-200 pb-2 mb-4">I. Identitas & Legalitas Jemaat</h4>
                
                <div class="space-y-4">
                    <div>
                        <label class="label">Nama Jemaat Resmi <span class="text-red-600">*</span></label>
                        <input type="text" name="nama_jemaat" value="{{ old('nama_jemaat', $jemaat->nama_jemaat) }}" required 
                            class="input w-full bg-slate-50">
                        @error('nama_jemaat') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="label">Kode Identitas Jemaat</label>
                        <input type="text" name="kode_jemaat" value="{{ old('kode_jemaat', $jemaat->kode_jemaat) }}" 
                            class="input w-full bg-slate-50 font-mono">
                    </div>

                    <div>
                        <label class="label">Otoritas Wilayah Klasis <span class="text-red-600">*</span></label>
                        {{-- FIX: Sinode bisa mengganti dropdown ini, Klasis terkunci --}}
                        <select name="klasis_id" class="w-full border border-slate-300 rounded-lg text-sm shadow-sm font-bold {{ Auth::user()->hasAnyRole(['Super Admin', 'Admin Sinode', 'Admin Bidang 3']) ? 'bg-white text-slate-900 focus:ring-brand-800 focus:border-brand-800' : 'bg-slate-100 text-slate-600 pointer-events-none' }}" 
                            {{ !Auth::user()->hasAnyRole(['Super Admin', 'Admin Sinode', 'Admin Bidang 3']) ? 'readonly tabindex="-1"' : '' }}>
                            @foreach($klasisOptions as $id => $nama)
                                <option value="{{ $id }}" {{ $jemaat->klasis_id == $id ? 'selected' : '' }}>{{ $nama }}</option>
                            @endforeach
                        </select>
                        @if(!Auth::user()->hasAnyRole(['Super Admin', 'Admin Sinode', 'Admin Bidang 3']))
                            <input type="hidden" name="klasis_id" value="{{ $jemaat->klasis_id }}">
                            <p class="text-xs text-red-600 italic mt-1 font-bold">Pemindahan Jemaat ke Klasis lain hanya dapat dilakukan oleh Admin Sinode.</p>
                        @endif
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="label">Status Kelembagaan <span class="text-red-600">*</span></label>
                            <select name="status_jemaat" required class="input w-full">
                                <option value="Mandiri" {{ $jemaat->status_jemaat == 'Mandiri' ? 'selected' : '' }}>Gereja Mandiri</option>
                                <option value="Bakal Jemaat" {{ $jemaat->status_jemaat == 'Bakal Jemaat' ? 'selected' : '' }}>Bakal Jemaat</option>
                                <option value="Pos Pelayanan" {{ $jemaat->status_jemaat == 'Pos Pelayanan' ? 'selected' : '' }}>Pos Pelayanan</option>
                            </select>
                        </div>
                        <div>
                            <label class="label">Jenis Pelayanan <span class="text-red-600">*</span></label>
                            <select name="jenis_jemaat" required class="input w-full">
                                <option value="Umum" {{ $jemaat->jenis_jemaat == 'Umum' ? 'selected' : '' }}>Umum / Terbuka</option>
                                <option value="Kategorial" {{ $jemaat->jenis_jemaat == 'Kategorial' ? 'selected' : '' }}>Kategorial Khusus</option>
                            </select>
                        </div>
                    </div>

                    <div class="border-t border-slate-200 pt-3">
                        <label class="label">Alamat Domisili Gereja</label>
                        <textarea name="alamat_gereja" rows="3" class="input w-full bg-slate-50">{{ old('alamat_gereja', $jemaat->alamat_gereja) }}</textarea>
                    </div>
                </div>
            </div>

            {{-- PANEL KANAN: KONTAK & MEDIA --}}
            <div class="bg-white border border-slate-200/80 p-5 rounded-2xl shadow-halus h-full flex flex-col">
                <h4 class="font-bold text-slate-800 text-sm tracking-wide border-b border-slate-200 pb-2 mb-4">II. Kontak & Media Dokumentasi</h4>
                
                <div class="space-y-4 flex-grow">
                    <div>
                        <label class="label">Tanggal Pendirian / Est</label>
                        <input type="date" name="tanggal_berdiri" value="{{ old('tanggal_berdiri', $jemaat->tanggal_berdiri?->format('Y-m-d')) }}" 
                            class="input w-full bg-slate-50">
                    </div>
                    <div>
                        <label class="label">Telepon Sekretariat</label>
                        <input type="text" name="telepon_kantor" value="{{ old('telepon_kantor', $jemaat->telepon_kantor) }}" 
                            class="input w-full bg-slate-50">
                    </div>
                    <div>
                        <label class="label">Surat Elektronik (Email)</label>
                        <input type="email" name="email_jemaat" value="{{ old('email_jemaat', $jemaat->email_jemaat) }}" 
                            class="input w-full bg-slate-50">
                    </div>
                </div>

                <div class="bg-brand-50 border border-brand-200 p-4 rounded-lg mt-4 text-center">
                    <label class="label text-brand-800 border-b border-brand-200 pb-2">Foto Fisik Gedung</label>
                    
                    @if($jemaat->foto_gereja_path)
                        <div class="mb-3 inline-block border-2 border-white shadow-md rounded-lg overflow-hidden">
                            <img src="{{ Storage::url($jemaat->foto_gereja_path) }}" class="h-24 w-auto object-cover">
                        </div>
                    @endif
                    
                    <input type="file" name="foto_gereja_path" accept="image/*" class="w-full text-xs text-slate-600 file:mr-4 file:py-2 file:px-4 file:rounded file:border-0 file:text-xs file:font-bold file:uppercase file:bg-slate-800 file:text-white hover:file:bg-slate-900 cursor-pointer bg-white border border-brand-300 p-1 rounded-2xl shadow-halus">
                </div>
            </div>

        </div>

        <div class="flex justify-end pt-2 pb-10">
            <button type="submit" class="bg-brand-800 hover:bg-brand-900 text-white px-8 py-3 rounded-lg text-xs font-bold shadow-sm transition flex items-center">
                <i data-lucide="save"></i> Perbarui Data Jemaat
            </button>
        </div>
    </div>
</form>
@endsection