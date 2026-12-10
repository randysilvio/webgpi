{{-- Isian dokumen katalog. Dipakai form unggah & ubah. --}}
@php $m = $bursa ?? null; @endphp
<div class="space-y-6">
    <div class="bg-slate-50 border border-slate-200 p-4 rounded-lg shadow-sm">
        <h4 class="font-bold text-slate-800 text-sm tracking-wide border-b border-slate-200 pb-2 mb-2">Informasi Administratif</h4>
        <p class="text-xs text-slate-600">Dokumen masuk ke Pangkalan Data Sinode dan dilindungi sistem otorisasi. Dokumen berbayar wajib diverifikasi sebelum dapat diunduh oleh pendeta.</p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div>
            <label class="label">Judul Dokumen <span class="text-red-600">*</span></label>
            <input type="text" name="judul_dokumen" value="{{ old('judul_dokumen', $m?->judul_dokumen) }}" required class="input w-full" placeholder="Misal: Liturgi Jumat Agung 2026">
            @error('judul_dokumen') <p class="field-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="label">Klasifikasi Kategori <span class="text-red-600">*</span></label>
            <select name="kategori" required class="input w-full">
                <option value="">-- Pilih Klasifikasi --</option>
                @foreach(\App\Models\MateriKhotbah::KATEGORI as $nilai => $label)
                    <option value="{{ $nilai }}" @selected(old('kategori', $m?->kategori) == $nilai)>{{ $label }}</option>
                @endforeach
            </select>
            @error('kategori') <p class="field-error">{{ $message }}</p> @enderror
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div>
            <label class="label">Biaya Penggantian (Rp) <span class="text-red-600">*</span></label>
            <input type="number" name="harga_dokumen" value="{{ old('harga_dokumen', $m ? (int) $m->harga_dokumen : 0) }}" required min="0" class="input w-full" placeholder="Isi 0 jika dibagikan gratis">
            <p class="text-xs text-slate-500 mt-1">Biaya dibebankan pada kas jemaat pemohon.</p>
            @error('harga_dokumen') <p class="field-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="label">Berkas Dokumen Utama (PDF/Word) @unless($m)<span class="text-red-600">*</span>@endunless</label>
            <input type="file" name="file_dokumen" accept=".pdf,.doc,.docx" @unless($m) required @endunless class="block w-full text-xs text-slate-600 border border-slate-300 p-1.5 rounded-lg bg-slate-50">
            <p class="text-xs text-slate-500 mt-1">{{ $m ? 'Kosongkan bila berkas tidak diganti.' : 'Berkas disimpan tertutup, tidak dapat diakses publik.' }} Maks. 10MB.</p>
            @error('file_dokumen') <p class="field-error">{{ $message }}</p> @enderror
        </div>
    </div>

    <div>
        <label class="label">Uraian / Deskripsi Singkat <span class="text-red-600">*</span></label>
        <textarea name="deskripsi_singkat" rows="4" required class="input w-full">{{ old('deskripsi_singkat', $m?->deskripsi_singkat) }}</textarea>
        @error('deskripsi_singkat') <p class="field-error">{{ $message }}</p> @enderror
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 border-t border-slate-200 pt-6">
        <div>
            <label class="label">Gambar Sampul (Opsional)</label>
            <input type="file" name="cover_image" accept="image/*" class="block w-full text-xs text-slate-600 border border-slate-300 p-1.5 rounded-lg bg-slate-50">
            @if($m?->cover_path)
                <img src="{{ Storage::url($m->cover_path) }}" class="mt-2 h-20 rounded border border-slate-200" alt="Sampul saat ini">
            @endif
            @error('cover_image') <p class="field-error">{{ $message }}</p> @enderror
        </div>
        @if($m)
        <div>
            <label class="label">Status di Katalog <span class="text-red-600">*</span></label>
            <select name="is_active" class="input w-full">
                <option value="1" @selected(old('is_active', (int) $m->is_active) == 1)>Tampil (dapat diajukan/diunduh pendeta)</option>
                <option value="0" @selected(old('is_active', (int) $m->is_active) == 0)>Disembunyikan</option>
            </select>
            @error('is_active') <p class="field-error">{{ $message }}</p> @enderror
        </div>
        @endif
    </div>
</div>
