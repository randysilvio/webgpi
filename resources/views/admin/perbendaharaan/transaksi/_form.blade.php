{{-- Formulir transaksi BKU (tambah & ubah). Variabel: $mataAnggarans, $trx (null saat tambah). --}}
@php($trx = $trx ?? null)
@php($kunciForm = \App\Support\Periode::sampai(\App\Support\Periode::bukuInduk($trx ? $trx->klasis_id : \App\Support\BukuKas::milikPengguna()['klasis_id'])))
<div class="grid grid-cols-1 md:grid-cols-2 gap-5">
    <div>
        <label class="label" for="tanggal_transaksi">Tanggal <span class="text-rose-500">*</span></label>
        <input type="date" id="tanggal_transaksi" name="tanggal_transaksi" value="{{ old('tanggal_transaksi', $trx?->tanggal_transaksi?->format('Y-m-d') ?? now()->toDateString()) }}" max="{{ now()->toDateString() }}" @if($kunciForm) min="{{ $kunciForm->copy()->addDay()->toDateString() }}" @endif required class="input">
        @error('tanggal_transaksi') <p class="field-error">{{ $message }}</p> @enderror
        @if($kunciForm)<p class="mt-1 text-xs text-slate-500">Buku ditutup sampai {{ $kunciForm->translatedFormat('d F Y') }}.</p>@endif
    </div>
    <div>
        <label class="label" for="mata_anggaran_id">Mata anggaran <span class="text-rose-500">*</span></label>
        <select name="mata_anggaran_id" id="mata_anggaran_id" required class="input">
            <option value="">Pilih mata anggaran</option>
            @foreach(['Pendapatan' => 'Penerimaan', 'Belanja' => 'Pengeluaran'] as $jenis => $judul)
                <optgroup label="{{ $judul }}">
                    @foreach($mataAnggarans->where('jenis', $jenis) as $ma)
                        <option value="{{ $ma->id }}" @selected(old('mata_anggaran_id', $trx?->mata_anggaran_id) == $ma->id)>{{ $ma->kode }} · {{ $ma->nama_mata_anggaran }}</option>
                    @endforeach
                </optgroup>
            @endforeach
        </select>
        <p class="hint">Otomatis tercatat sebagai realisasi pada rencana anggaran tahun yang sama.</p>
        @error('mata_anggaran_id') <p class="field-error">{{ $message }}</p> @enderror
    </div>
    <div>
        <label class="label" for="nominal">Jumlah <span class="text-rose-500">*</span></label>
        <div class="relative">
            <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-sm text-slate-500 pointer-events-none">Rp</span>
            <input type="number" id="nominal" name="nominal" value="{{ old('nominal', $trx ? (int) $trx->nominal : null) }}" required min="1" step="1" class="input pl-10 font-mono" placeholder="0">
        </div>
        @error('nominal') <p class="field-error">{{ $message }}</p> @enderror
    </div>
    <div>
        <label class="label" for="nomor_bukti">Nomor bukti <span class="font-normal text-slate-400">(opsional)</span></label>
        <input type="text" id="nomor_bukti" name="nomor_bukti" value="{{ old('nomor_bukti', $trx?->nomor_bukti) }}" maxlength="100" class="input" placeholder="Mis. KW-{{ now()->year }}-001">
        @error('nomor_bukti') <p class="field-error">{{ $message }}</p> @enderror
    </div>
    <div class="md:col-span-2">
        <label class="label" for="keterangan">Uraian <span class="text-rose-500">*</span></label>
        <textarea id="keterangan" name="keterangan" rows="3" required maxlength="1000" class="input" placeholder="Rincian penerimaan atau pengeluaran">{{ old('keterangan', $trx?->keterangan) }}</textarea>
        @error('keterangan') <p class="field-error">{{ $message }}</p> @enderror
    </div>
    <div class="md:col-span-2">
        <label class="label" for="file_bukti">Lampiran bukti <span class="font-normal text-slate-400">(opsional)</span></label>
        <input type="file" id="file_bukti" name="file_bukti" accept="image/*,application/pdf" class="block w-full">
        <p class="hint">
            JPG, PNG, atau PDF, maks 5 MB.
            @if($trx?->file_bukti_path)
                Lampiran saat ini: <a href="{{ Storage::url($trx->file_bukti_path) }}" target="_blank" class="text-brand-700 hover:underline">lihat</a>. Unggah berkas baru untuk menggantinya.
            @endif
        </p>
        @error('file_bukti') <p class="field-error">{{ $message }}</p> @enderror
    </div>
</div>
