@extends('layouts.app')

@section('title', 'Pendaftaran Jemaat Baru')

@section('content')
<div class="mb-6 flex items-center justify-between border-b border-slate-200 pb-4">
    <div>
        <h2 class="text-xl font-semibold text-slate-900">Formulir Registrasi Jemaat</h2>
        <p class="text-xs text-slate-600 mt-1">Sistem Pendaftaran Unit Gereja (Jemaat) ke dalam struktur Sinode.</p>
    </div>
    <a href="{{ route('admin.jemaat.index') }}" class="text-slate-500 hover:text-brand-800 font-bold text-xs transition flex items-center">
        <i data-lucide="arrow-left"></i> Kembali ke Indeks
    </a>
</div>

<form action="{{ route('admin.jemaat.store') }}" method="POST" enctype="multipart/form-data">
    @csrf
    <div class="space-y-6 max-w-5xl mx-auto">
        
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            
            {{-- PANEL KIRI: INFO UTAMA --}}
            <div class="bg-white border border-slate-200/80 p-5 rounded-2xl shadow-halus h-full">
                <h4 class="font-bold text-slate-800 text-sm tracking-wide border-b border-slate-200 pb-2 mb-4">I. Identitas & Legalitas Jemaat</h4>
                
                <div class="space-y-4">
                    <div>
                        <label class="label">Nama Jemaat Resmi <span class="text-red-600">*</span></label>
                        <input type="text" name="nama_jemaat" value="{{ old('nama_jemaat') }}" required placeholder="Cth: Jemaat Ebenhaezer" 
                            class="input w-full bg-slate-50">
                        @error('nama_jemaat') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="label">Kode Identitas Jemaat (Opsional)</label>
                        <input type="text" name="kode_jemaat" value="{{ old('kode_jemaat') }}" placeholder="Cth: JMT-01" 
                            class="input w-full bg-slate-50 font-mono">
                    </div>

                    <div>
                        <label class="label">Otoritas Wilayah Klasis <span class="text-red-600">*</span></label>
                        <select name="klasis_id" required class="w-full border border-slate-300 rounded-lg text-sm focus:ring-brand-800 focus:border-brand-800 shadow-sm {{ Auth::user()->hasRole('Admin Klasis') && count($klasisOptions) == 1 ? 'bg-slate-100 cursor-not-allowed pointer-events-none' : 'bg-white' }}">
                            <option value="">-- Pilih Wilayah Klasis --</option>
                            @foreach($klasisOptions as $id => $nama)
                                <option value="{{ $id }}" {{ (old('klasis_id') == $id) || (Auth::user()->hasRole('Admin Klasis') && count($klasisOptions) == 1) ? 'selected' : '' }}>{{ $nama }}</option>
                            @endforeach
                        </select>
                        @if(Auth::user()->hasRole('Admin Klasis') && count($klasisOptions) == 1)
                            <input type="hidden" name="klasis_id" value="{{ $klasisOptions->keys()->first() }}">
                        @endif
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="label">Status Kelembagaan <span class="text-red-600">*</span></label>
                            <select name="status_jemaat" required class="input w-full">
                                <option value="Mandiri">Gereja Mandiri</option>
                                <option value="Bakal Jemaat">Bakal Jemaat</option>
                                <option value="Pos Pelayanan">Pos Pelayanan</option>
                            </select>
                        </div>
                        <div>
                            <label class="label">Jenis Pelayanan <span class="text-red-600">*</span></label>
                            <select name="jenis_jemaat" required class="input w-full">
                                <option value="Umum">Umum / Terbuka</option>
                                <option value="Kategorial">Kategorial Khusus</option>
                            </select>
                        </div>
                    </div>

                    <div class="border-t border-slate-200 pt-3">
                        <label class="label">Alamat Domisili Gereja</label>
                        <textarea name="alamat_gereja" rows="3" class="input w-full bg-slate-50">{{ old('alamat_gereja') }}</textarea>
                    </div>
                </div>
            </div>

            {{-- PANEL KANAN: KONTAK & MEDIA --}}
            <div class="bg-white border border-slate-200/80 p-5 rounded-2xl shadow-halus h-full flex flex-col">
                <h4 class="font-bold text-slate-800 text-sm tracking-wide border-b border-slate-200 pb-2 mb-4">II. Kontak & Media Dokumentasi</h4>
                
                <div class="space-y-4 flex-grow">
                    <div>
                        <label class="label">Tanggal Pendirian / Peletakan Batu</label>
                        <input type="date" name="tanggal_berdiri" value="{{ old('tanggal_berdiri') }}" 
                            class="input w-full bg-slate-50">
                    </div>
                    <div>
                        <label class="label">Telepon Sekretariat Gereja</label>
                        <input type="text" name="telepon_kantor" value="{{ old('telepon_kantor') }}" placeholder="Cth: 09XX-XXXXX" 
                            class="input w-full bg-slate-50">
                    </div>
                    <div>
                        <label class="label">Surat Elektronik (Email)</label>
                        <input type="email" name="email_jemaat" value="{{ old('email_jemaat') }}" placeholder="jemaat@gpipapua.org" 
                            class="input w-full bg-slate-50">
                    </div>
                </div>

                <div class="bg-brand-50 border border-brand-200 p-4 rounded-lg mt-4">
                    <label class="label text-brand-800">Foto Fisik Gedung Gereja</label>
                    <input type="file" name="foto_gereja_path" accept="image/*" class="w-full text-xs text-slate-600 file:mr-4 file:py-2 file:px-4 file:rounded file:border-0 file:text-xs file:font-bold file:uppercase file:bg-slate-800 file:text-white hover:file:bg-slate-900 cursor-pointer bg-white border border-brand-300 p-1 rounded-2xl shadow-halus">
                    <p class="mt-2 text-xs text-slate-500 font-bold"><i data-lucide="info"></i> Format: JPG, PNG. Maksimal 2MB.</p>
                </div>
            </div>

        </div>

        <div class="flex justify-end pt-2 pb-10">
            <button type="submit" class="bg-brand-800 hover:bg-brand-900 text-white px-8 py-3 rounded-lg text-xs font-bold shadow-sm transition flex items-center">
                <i data-lucide="save"></i> Daftarkan Data Jemaat
            </button>
        </div>
    </div>
</form>
@endsection