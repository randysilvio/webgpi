@extends('layouts.app')

@section('title', 'Pembaruan Data Aset')

@section('content')
<div class="mb-6 flex flex-col md:flex-row items-start md:items-center justify-between border-b border-slate-200 pb-4">
    <div>
        <h2 class="text-xl font-semibold text-slate-900">Pembaruan Buku Register</h2>
        <p class="text-xs text-slate-600 mt-1">Penyuntingan data inventaris kode: <span class="font-mono font-bold">{{ $aset->kode_aset }}</span></p>
    </div>
    <a href="{{ route('admin.perbendaharaan.aset.index') }}" class="text-slate-500 hover:text-brand-800 font-bold text-xs transition flex items-center mt-3 md:mt-0">
        <i data-lucide="arrow-left"></i> Kembali ke Indeks
    </a>
</div>

<form action="{{ route('admin.perbendaharaan.aset.update', $aset->id) }}" method="POST" enctype="multipart/form-data">
    @csrf
    @method('PUT')
    <div class="space-y-6 max-w-5xl mx-auto">
        
        {{-- KELOMPOK 1: INFORMASI IDENTITAS ASET --}}
        <div class="bg-white border border-slate-200/80 p-5 rounded-2xl shadow-halus">
            <h4 class="font-bold text-slate-800 text-sm tracking-wide border-b border-slate-200 pb-2 mb-4">I. Identitas & Klasifikasi Barang</h4>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="label">Nama / Uraian Aset <span class="text-red-600">*</span></label>
                    <input type="text" name="nama_aset" value="{{ old('nama_aset', $aset->nama_aset) }}" required 
                        class="input w-full bg-slate-50">
                </div>
                <div>
                    <label class="label">Nomor Registrasi / Kode Aset</label>
                    <input type="text" name="kode_aset" value="{{ $aset->kode_aset }}" readonly
                        class="input w-full bg-slate-100 font-mono cursor-not-allowed">
                    <p class="text-xs text-slate-500 mt-1 font-bold">Kode yang diterbitkan sistem bersifat permanen.</p>
                </div>
                
                <div>
                    <label class="label">Kelompok Kategori <span class="text-red-600">*</span></label>
                    <select name="kategori" required class="input w-full">
                        @foreach(['Tanah', 'Gedung', 'Kendaraan', 'Peralatan Elektronik', 'Meubelair', 'Alat Musik', 'Lainnya'] as $cat)
                            <option value="{{ $cat }}" {{ old('kategori', $aset->kategori) == $cat ? 'selected' : '' }}>{{ strtoupper($cat) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label">Kondisi Fisik Saat Ini <span class="text-red-600">*</span></label>
                    <select name="kondisi" required class="input w-full">
                        <option value="Baik" {{ old('kondisi', $aset->kondisi) == 'Baik' ? 'selected' : '' }}>Kondisi Baik</option>
                        <option value="Rusak Ringan" {{ old('kondisi', $aset->kondisi) == 'Rusak Ringan' ? 'selected' : '' }}>Rusak Ringan</option>
                        <option value="Rusak Berat" {{ old('kondisi', $aset->kondisi) == 'Rusak Berat' ? 'selected' : '' }}>Rusak Berat (Afkir)</option>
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
                    <input type="date" name="tanggal_perolehan" value="{{ old('tanggal_perolehan', optional($aset->tanggal_perolehan)->format('Y-m-d')) }}" 
                        class="input w-full bg-slate-50">
                </div>
                <div>
                    <label class="label">Nilai Perolehan Historis (IDR)</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-500 font-bold text-xs">Rp</span>
                        <input type="number" name="nilai_perolehan" value="{{ old('nilai_perolehan', (int)$aset->nilai_perolehan) }}" 
                            class="input w-full pl-9 pr-3 font-mono text-right font-bold">
                    </div>
                </div>

                <div>
                    <label class="label">No. Bukti / Sertifikat / BPKB</label>
                    <input type="text" name="nomor_dokumen" value="{{ old('nomor_dokumen', $aset->nomor_dokumen) }}" 
                        class="input w-full font-mono">
                </div>
                <div>
                    <label class="label">Status Hak Milik</label>
                    <select name="status_kepemilikan" class="input w-full">
                        <option value="Milik Sendiri" {{ old('status_kepemilikan', $aset->status_kepemilikan) == 'Milik Sendiri' ? 'selected' : '' }}>Aset Hak Milik</option>
                        <option value="Sewa" {{ old('status_kepemilikan', $aset->status_kepemilikan) == 'Sewa' ? 'selected' : '' }}>Sewa / Kontrak</option>
                        <option value="Pinjam Pakai" {{ old('status_kepemilikan', $aset->status_kepemilikan) == 'Pinjam Pakai' ? 'selected' : '' }}>Pinjam Pakai (Titipan)</option>
                    </select>
                </div>
            </div>
        </div>

        {{-- KELOMPOK 3: FISIK & LAMPIRAN --}}
        <div class="bg-slate-100 border border-slate-300 p-5 rounded-lg shadow-sm">
            <h4 class="font-bold text-slate-800 text-sm tracking-wide border-b border-slate-300 pb-2 mb-4">III. Penempatan & Bukti Fisik</h4>
            
            <div class="mb-6">
                <label class="label">Lokasi Keberadaan Barang</label>
                <input type="text" name="lokasi_fisik" value="{{ old('lokasi_fisik', $aset->lokasi_fisik) }}" 
                    class="input w-full">
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 bg-white p-4 border border-slate-200 rounded-lg">
                <div>
                    <label class="label border-b border-slate-100 pb-1">Pembaruan Dokumen Legal (PDF)</label>
                    <input type="file" name="file_dokumen" accept=".pdf" 
                        class="w-full text-xs text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded file:border-0 file:text-xs file:font-bold file:uppercase file:bg-slate-800 file:text-white hover:file:bg-slate-900 cursor-pointer">
                    @if($aset->file_dokumen_path)
                        <p class="text-xs text-green-700 font-bold mt-2"><i data-lucide="circle-check"></i> Arsip Elektronik Tersedia</p>
                    @endif
                </div>
                <div>
                    <label class="label border-b border-slate-100 pb-1">Pembaruan Dokumentasi Foto</label>
                    <input type="file" name="foto_aset" accept="image/*" onchange="previewImage(event, 'preview-edit')" 
                        class="w-full text-xs text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded file:border-0 file:text-xs file:font-bold file:uppercase file:bg-slate-800 file:text-white hover:file:bg-slate-900 cursor-pointer">
                    <div class="mt-3">
                        <img id="preview-edit" src="{{ $aset->foto_aset_path ? Storage::url($aset->foto_aset_path) : '#' }}" 
                            class="h-24 rounded-lg border border-slate-300 shadow-sm object-cover bg-slate-50 p-1 {{ $aset->foto_aset_path ? '' : 'hidden' }}">
                    </div>
                </div>
            </div>
        </div>

        <div class="flex justify-end pt-4 pb-10">
            <button type="submit" class="bg-brand-800 hover:bg-brand-900 text-white px-8 py-3 rounded-lg text-xs font-bold shadow-sm transition flex items-center">
                <i data-lucide="save"></i> Simpan Perubahan Register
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