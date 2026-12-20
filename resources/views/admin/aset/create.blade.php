@extends('layouts.app')

@section('title', 'Registrasi Inventaris Aset')

@section('content')
<div class="mb-6 flex flex-col md:flex-row items-start md:items-center justify-between border-b border-slate-200 pb-4">
    <div>
        <h2 class="text-xl font-semibold text-slate-900">Buku Register Aset</h2>
        <p class="text-xs text-slate-600 mt-1">Sistem pencatatan barang inventaris dan aset tetap organisasi.</p>
    </div>
    <a href="{{ route('admin.perbendaharaan.aset.index') }}" class="text-slate-500 hover:text-brand-800 font-bold text-xs transition flex items-center mt-3 md:mt-0">
        <i data-lucide="arrow-left"></i> Kembali ke Indeks
    </a>
</div>

<form action="{{ route('admin.perbendaharaan.aset.store') }}" method="POST" enctype="multipart/form-data">
    @csrf
    <div class="space-y-6 max-w-5xl mx-auto">
        
        {{-- KELOMPOK 1: INFORMASI IDENTITAS ASET --}}
        <div class="bg-white border border-slate-200/80 p-5 rounded-2xl shadow-halus">
            <h4 class="font-bold text-slate-800 text-sm tracking-wide border-b border-slate-200 pb-2 mb-4">I. Identitas & Klasifikasi Barang</h4>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="label">Nama / Uraian Aset <span class="text-red-600">*</span></label>
                    <input type="text" name="nama_aset" value="{{ old('nama_aset') }}" required 
                        placeholder="Contoh: Kendaraan Dinas Roda 4" 
                        class="input w-full bg-slate-50">
                    @error('nama_aset') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="label">Nomor Registrasi / Kode Aset</label>
                    <input type="text" name="kode_aset" value="{{ old('kode_aset') }}" 
                        placeholder="Biarkan kosong untuk penomoran otomatis sistem" 
                        class="input w-full font-mono">
                    @error('kode_aset') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
                
                <div>
                    <label class="label">Kelompok Kategori <span class="text-red-600">*</span></label>
                    <select name="kategori" required class="input w-full">
                        <option value="">-- Pilih Kelompok Barang --</option>
                        @foreach(['Tanah', 'Gedung', 'Kendaraan', 'Peralatan Elektronik', 'Meubelair', 'Alat Musik', 'Lainnya'] as $cat)
                            <option value="{{ $cat }}" {{ old('kategori') == $cat ? 'selected' : '' }}>{{ strtoupper($cat) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label">Kondisi Fisik Saat Ini <span class="text-red-600">*</span></label>
                    <select name="kondisi" required class="input w-full">
                        <option value="">-- Kondisi Hasil Inventarisasi --</option>
                        <option value="Baik" {{ old('kondisi') == 'Baik' ? 'selected' : '' }}>Kondisi Baik</option>
                        <option value="Rusak Ringan" {{ old('kondisi') == 'Rusak Ringan' ? 'selected' : '' }}>Rusak Ringan</option>
                        <option value="Rusak Berat" {{ old('kondisi') == 'Rusak Berat' ? 'selected' : '' }}>Rusak Berat (Afkir)</option>
                    </select>
                </div>
            </div>
        </div>

        {{-- KELOMPOK 2: NILAI & LEGALITAS --}}
        <div class="bg-white border border-slate-200/80 p-5 rounded-2xl shadow-halus">
            <h4 class="font-bold text-slate-800 text-sm tracking-wide border-b border-slate-200 pb-2 mb-4">II. Dokumen Legalitas & Nilai Kapital</h4>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="label">Tanggal Akuisisi / Pembelian</label>
                    <input type="date" name="tanggal_perolehan" value="{{ old('tanggal_perolehan') }}" 
                        class="input w-full bg-slate-50">
                </div>
                <div>
                    <label class="label">Nilai Perolehan Historis (IDR)</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-500 font-bold text-xs">Rp</span>
                        <input type="number" name="nilai_perolehan" value="{{ old('nilai_perolehan') }}" placeholder="0" 
                            class="input w-full pl-9 pr-3 font-mono text-right font-bold">
                    </div>
                </div>

                <div>
                    <label class="label">No. Bukti / Sertifikat / BPKB</label>
                    <input type="text" name="nomor_dokumen" value="{{ old('nomor_dokumen') }}" placeholder="Nomor BAST atau Akta..." 
                        class="input w-full font-mono">
                </div>
                <div>
                    <label class="label">Status Hak Milik</label>
                    <select name="status_kepemilikan" class="input w-full">
                        <option value="Milik Sendiri" {{ old('status_kepemilikan') == 'Milik Sendiri' ? 'selected' : '' }}>Aset Hak Milik</option>
                        <option value="Sewa" {{ old('status_kepemilikan') == 'Sewa' ? 'selected' : '' }}>Sewa / Kontrak</option>
                        <option value="Pinjam Pakai" {{ old('status_kepemilikan') == 'Pinjam Pakai' ? 'selected' : '' }}>Pinjam Pakai (Titipan)</option>
                    </select>
                </div>
            </div>
        </div>

        {{-- KELOMPOK 3: FISIK & LAMPIRAN --}}
        <div class="bg-slate-100 border border-slate-300 p-5 rounded-lg shadow-sm">
            <h4 class="font-bold text-slate-800 text-sm tracking-wide border-b border-slate-300 pb-2 mb-4">III. Penempatan & Bukti Fisik</h4>
            
            <div class="mb-6">
                <label class="label">Lokasi Keberadaan Barang</label>
                <input type="text" name="lokasi_fisik" value="{{ old('lokasi_fisik') }}" placeholder="Contoh: Gedung A, Ruang Administrasi" 
                    class="input w-full">
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 bg-white p-4 border border-slate-200 rounded-lg">
                <div>
                    <label class="label border-b border-slate-100 pb-1">Salinan Dokumen Kepemilikan (PDF)</label>
                    <input type="file" name="file_dokumen" accept=".pdf" 
                        class="w-full text-xs text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded file:border-0 file:text-xs file:font-bold file:uppercase file:bg-slate-800 file:text-white hover:file:bg-slate-900 cursor-pointer">
                </div>
                <div>
                    <label class="label border-b border-slate-100 pb-1">Dokumentasi Foto Fisik Barang</label>
                    <input type="file" name="foto_aset" accept="image/*" onchange="previewImage(event, 'foto-preview')" 
                        class="w-full text-xs text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded file:border-0 file:text-xs file:font-bold file:uppercase file:bg-slate-800 file:text-white hover:file:bg-slate-900 cursor-pointer">
                    <div class="mt-3">
                        <img id="foto-preview" src="#" alt="Preview" class="h-24 hidden rounded-lg border border-slate-300 shadow-sm object-cover bg-slate-50 p-1">
                    </div>
                </div>
            </div>
        </div>

        <div class="flex justify-end pt-4 pb-10">
            <button type="submit" class="bg-brand-800 hover:bg-brand-900 text-white px-8 py-3 rounded-lg text-xs font-bold shadow-sm transition flex items-center">
                <i data-lucide="save"></i> Daftarkan Inventaris
            </button>
        </div>

    </div>
</form>

@push('scripts')
<script>
    function previewImage(event, id) {
        const input = event.target;
        const preview = document.getElementById(id);
        if (input.files && input.files[0]) {
            const reader = new FileReader();
            reader.onload = function(e) {
                preview.src = e.target.result;
                preview.classList.remove('hidden');
            }
            reader.readAsDataURL(input.files[0]);
        }
    }
</script>
@endpush
@endsection