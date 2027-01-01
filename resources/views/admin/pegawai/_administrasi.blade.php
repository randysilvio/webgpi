{{-- Panel data administrasi kepegawaian. Dipakai form create & edit. --}}
@php
    $p = $pegawai ?? null;
    $tmt = $p?->tmt_pegawai ? \Carbon\Carbon::parse($p->tmt_pegawai)->format('Y-m-d') : '';
@endphp
<div class="bg-white border border-slate-200/80 p-5 rounded-2xl shadow-halus">
    <h4 class="card-title border-b border-slate-300 pb-2 mb-4">Administrasi Kepegawaian</h4>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div>
            <label class="label">Golongan Terakhir</label>
            <input type="text" name="golongan_terakhir" value="{{ old('golongan_terakhir', $p?->golongan_terakhir) }}" placeholder="Cth: III/a" class="input w-full">
            <p class="text-xs text-slate-500 mt-1">Ikut diperbarui otomatis dari Riwayat SK terbaru.</p>
            @error('golongan_terakhir') <p class="field-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="label">Jabatan menurut SK</label>
            <input type="text" name="jabatan_terakhir" value="{{ old('jabatan_terakhir', $p?->jabatan_terakhir) }}" class="input w-full">
            <p class="hint">Jabatan kepegawaian. Ketua Majelis Jemaat, MPK, dan MPS dipilih di Struktur Organisasi, tidak ditulis di sini.</p>
            @error('jabatan_terakhir') <p class="field-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="label">TMT Pegawai (Mulai Bertugas)</label>
            <input type="date" name="tmt_pegawai" value="{{ old('tmt_pegawai', $tmt) }}" class="input w-full">
            @error('tmt_pegawai') <p class="field-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="label">NPWP</label>
            <input type="text" name="npwp" value="{{ old('npwp', $p?->npwp) }}" class="input w-full font-mono">
            @error('npwp') <p class="field-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="label">No. BPJS Kesehatan</label>
            <input type="text" name="no_bpjs_kesehatan" value="{{ old('no_bpjs_kesehatan', $p?->no_bpjs_kesehatan) }}" class="input w-full font-mono">
            @error('no_bpjs_kesehatan') <p class="field-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="label">No. BPJS Ketenagakerjaan</label>
            <input type="text" name="no_bpjs_ketenagakerjaan" value="{{ old('no_bpjs_ketenagakerjaan', $p?->no_bpjs_ketenagakerjaan) }}" class="input w-full font-mono">
            @error('no_bpjs_ketenagakerjaan') <p class="field-error">{{ $message }}</p> @enderror
        </div>
        <div class="md:col-span-3">
            <label class="label">Catatan Khusus</label>
            <textarea name="catatan_khusus" rows="3" class="input w-full">{{ old('catatan_khusus', $p?->catatan_khusus) }}</textarea>
            @error('catatan_khusus') <p class="field-error">{{ $message }}</p> @enderror
        </div>
    </div>
</div>
