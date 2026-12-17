@extends('layouts.app')

@section('title', 'Modifikasi Kode Akun')

@section('content')
    <div class="mb-6 flex items-center justify-between border-b border-slate-200 pb-4">
        <div>
            <h2 class="text-xl font-semibold text-slate-900">Modifikasi Kode Akun: {{ $mataAnggaran->kode }}</h2>
            <p class="text-xs text-slate-600 mt-1">Sistem Pembaruan Mata Anggaran (COA).</p>
        </div>
        <a href="{{ route('admin.perbendaharaan.mata-anggaran.index') }}" class="text-slate-500 hover:text-brand-800 font-bold text-xs transition flex items-center">
            <i data-lucide="arrow-left"></i> Kembali ke Indeks
        </a>
    </div>

    <form action="{{ route('admin.perbendaharaan.mata-anggaran.update', $mataAnggaran->id) }}" method="POST">
        @csrf
        @method('PUT')
        <div class="space-y-6 max-w-4xl mx-auto">
            
            {{-- PANEL INFORMASI AKUN --}}
            <div class="bg-white border border-slate-200/80 p-6 rounded-2xl shadow-halus">
                <h4 class="font-bold text-slate-800 text-sm tracking-wide border-b border-slate-200 pb-2 mb-4">Informasi Klasifikasi Akun</h4>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                    <div>
                        <label class="label">Kode Akun Registrasi <span class="text-red-600">*</span></label>
                        <input type="text" name="kode" value="{{ old('kode', $mataAnggaran->kode) }}" required 
                            class="input w-full font-mono font-bold text-brand-800 bg-brand-50">
                        @error('kode') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="label">Nama Mata Anggaran <span class="text-red-600">*</span></label>
                        <input type="text" name="nama_mata_anggaran" value="{{ old('nama_mata_anggaran', $mataAnggaran->nama_mata_anggaran) }}" required 
                            class="input w-full bg-slate-50">
                        @error('nama_mata_anggaran') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                    <div>
                        <label class="label">Jenis Klasifikasi Akun <span class="text-red-600">*</span></label>
                        <select name="jenis" required class="input w-full">
                            <option value="Pendapatan" {{ old('jenis', $mataAnggaran->jenis) == 'Pendapatan' ? 'selected' : '' }}>Penerimaan (Pendapatan)</option>
                            <option value="Belanja" {{ old('jenis', $mataAnggaran->jenis) == 'Belanja' ? 'selected' : '' }}>Pengeluaran (Belanja)</option>
                        </select>
                        @error('jenis') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="label">Kelompok Akun (Opsional)</label>
                        <input type="text" name="kelompok" value="{{ old('kelompok', $mataAnggaran->kelompok) }}" 
                            class="input w-full bg-slate-50">
                    </div>
                </div>

                <div class="mb-6">
                    <label class="label">Sifat akun</label>
                    <select name="sifat" class="input w-full">
                        <option value="">Biasa</option>
                        @foreach(\App\Models\MataAnggaran::SIFAT as $k => $label)
                            <option value="{{ $k }}" @selected(old('sifat', $mataAnggaran->sifat) === $k)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <p class="text-xs text-slate-500 mt-1">Titipan: diterima untuk disetor ke Sinode/lembaga (urusan kas & perhitungan). Sisa lebih tahun lalu: realisasinya dihitung otomatis dari saldo Buku Kas.</p>
                    @error('sifat') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
                <div class="border-t border-slate-200 pt-4 mb-4">
                    <label class="label">Deskripsi & Catatan Penggunaan Tambahan</label>
                    <textarea name="deskripsi" rows="3" class="input w-full bg-slate-50">{{ old('deskripsi', $mataAnggaran->deskripsi) }}</textarea>
                </div>

                {{-- Status Aktif --}}
                <div class="flex items-center space-x-3 border-t border-slate-200 pt-4">
                    <input type="checkbox" name="is_active" value="1" id="is_active" {{ $mataAnggaran->is_active ? 'checked' : '' }} class="h-4 w-4 rounded-lg border-slate-300 text-brand-800 focus:ring-brand-800 shadow-sm cursor-pointer">
                    <label for="is_active" class="text-xs font-bold text-slate-700 cursor-pointer select-none">
                        Status Akun Aktif <span class="text-xs font-medium text-slate-500 normal-case ml-1">(Akan muncul pada form pemilihan Buku Kas dan RAPB)</span>
                    </label>
                </div>
            </div>

            <div class="flex justify-end pt-2">
                <button type="submit" class="bg-brand-800 hover:bg-brand-900 text-white px-8 py-3 rounded-lg text-xs font-bold shadow-sm transition flex items-center">
                    <i data-lucide="save"></i> Perbarui Kode Akun
                </button>
            </div>
        </div>
    </form>
@endsection