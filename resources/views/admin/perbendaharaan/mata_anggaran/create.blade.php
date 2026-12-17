@extends('layouts.app')

@section('title', 'Registrasi Kode Akun Baru')

@section('content')
    <div class="mb-6 flex items-center justify-between border-b border-slate-200 pb-4">
        <div>
            <h2 class="text-xl font-semibold text-slate-900">Buat Kode Akun Baru</h2>
            <p class="text-xs text-slate-600 mt-1">Sistem Pendaftaran Mata Anggaran (COA) untuk klasifikasi transaksi.</p>
        </div>
        <a href="{{ route('admin.perbendaharaan.mata-anggaran.index') }}" class="text-slate-500 hover:text-brand-800 font-bold text-xs transition flex items-center">
            <i data-lucide="arrow-left"></i> Kembali ke Indeks
        </a>
    </div>

    <form action="{{ route('admin.perbendaharaan.mata-anggaran.store') }}" method="POST">
        @csrf
        <div class="space-y-6 max-w-4xl mx-auto">
            
            {{-- PANEL INFORMASI AKUN --}}
            <div class="bg-white border border-slate-200/80 p-6 rounded-2xl shadow-halus">
                <h4 class="font-bold text-slate-800 text-sm tracking-wide border-b border-slate-200 pb-2 mb-4">Informasi Klasifikasi Akun</h4>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                    <div>
                        <label class="label">Kode Akun Registrasi <span class="text-red-600">*</span></label>
                        <input type="text" name="kode" value="{{ old('kode') }}" required placeholder="Contoh: 1.1.3.033" 
                            class="input w-full font-mono font-bold text-brand-800 bg-brand-50">
                        @error('kode') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="label">Nama Mata Anggaran <span class="text-red-600">*</span></label>
                        <input type="text" name="nama_mata_anggaran" value="{{ old('nama_mata_anggaran') }}" required placeholder="Contoh: Persembahan Syukur" 
                            class="input w-full bg-slate-50">
                        @error('nama_mata_anggaran') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                    <div>
                        <label class="label">Jenis Klasifikasi Akun <span class="text-red-600">*</span></label>
                        <select name="jenis" required class="input w-full">
                            <option value="">-- Tentukan Jenis --</option>
                            <option value="Pendapatan" {{ old('jenis') == 'Pendapatan' ? 'selected' : '' }}>Penerimaan (Pendapatan)</option>
                            <option value="Belanja" {{ old('jenis') == 'Belanja' ? 'selected' : '' }}>Pengeluaran (Belanja)</option>
                        </select>
                        @error('jenis') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="label">Kelompok Akun (Opsional)</label>
                        <input type="text" name="kelompok" value="{{ old('kelompok') }}" placeholder="Cth: Rutin / Pelayanan / Pembangunan" 
                            class="input w-full bg-slate-50">
                    </div>
                </div>

                <div class="mb-6">
                    <label class="label">Sifat akun</label>
                    <select name="sifat" class="input w-full">
                        <option value="">Biasa</option>
                        @foreach(\App\Models\MataAnggaran::SIFAT as $k => $label)
                            <option value="{{ $k }}" @selected(old('sifat', null) === $k)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <p class="text-xs text-slate-500 mt-1">Titipan: diterima untuk disetor ke Sinode/lembaga (urusan kas & perhitungan). Sisa lebih tahun lalu: realisasinya dihitung otomatis dari saldo Buku Kas.</p>
                    @error('sifat') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
                <div class="border-t border-slate-200 pt-4">
                    <label class="label">Deskripsi & Catatan Penggunaan Tambahan</label>
                    <textarea name="deskripsi" rows="3" class="input w-full bg-slate-50">{{ old('deskripsi') }}</textarea>
                    <p class="text-xs text-slate-500 mt-1 font-bold">Berikan uraian fungsi dan batasan penggunaan pada pos anggaran ini.</p>
                </div>
            </div>

            <div class="flex justify-end pt-2">
                <button type="submit" class="bg-brand-800 hover:bg-brand-900 text-white px-8 py-3 rounded-lg text-xs font-bold shadow-sm transition flex items-center">
                    <i data-lucide="save"></i> Daftarkan Kode Akun
                </button>
            </div>
        </div>
    </form>
@endsection