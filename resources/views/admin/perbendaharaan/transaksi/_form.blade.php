{{-- Formulir transaksi BKU (tambah & ubah). Variabel: $mataAnggarans, $namaJudul, $petunjuk, $tahunPetunjuk, $asal, $asalKolom, $silpaOtomatis, $buku, $trx (null saat tambah). --}}
@php
    $trx = $trx ?? null;
    $kunciForm = \App\Support\Periode::sampai(\App\Support\Periode::bukuInduk($buku['klasis_id'] ?? null));
    $jenisAkun = $mataAnggarans->mapWithKeys(fn ($m) => [$m->id => $m->jenis]);
    $grupAkun = $mataAnggarans->reject(fn ($m) => $silpaOtomatis && $m->id === $silpaOtomatis && $m->id !== $trx?->mata_anggaran_id)
        ->groupBy(fn ($m) => ($m->jenis === 'Pendapatan' ? 'Penerimaan' : 'Pengeluaran').' · '.\App\Models\MataAnggaran::labelKelompok($m->kode, $namaJudul));
@endphp
<div class="grid grid-cols-1 md:grid-cols-2 gap-5"
     x-data="{
        akun: @js((string) old('mata_anggaran_id', $trx?->mata_anggaran_id ?? '')),
        jenis: @js($jenisAkun),
        pos: @js($petunjuk),
        rp(n) { return 'Rp ' + Math.round(Number(n || 0)).toLocaleString('id-ID'); },
        get info() { return this.pos[this.akun] ?? null; },
     }">
    <div>
        <label class="label" for="tanggal_transaksi">Tanggal <span class="text-rose-500">*</span></label>
        <input type="date" id="tanggal_transaksi" name="tanggal_transaksi" value="{{ old('tanggal_transaksi', $trx?->tanggal_transaksi?->format('Y-m-d') ?? now()->toDateString()) }}" max="{{ now()->toDateString() }}" @if($kunciForm) min="{{ $kunciForm->copy()->addDay()->toDateString() }}" @endif required class="input">
        @error('tanggal_transaksi') <p class="field-error">{{ $message }}</p> @enderror
        @if($kunciForm)<p class="mt-1 text-xs text-slate-500">Buku ditutup sampai {{ $kunciForm->translatedFormat('d F Y') }}.</p>@endif
    </div>
    <div>
        <label class="label" for="mata_anggaran_id">Ayat / pasal <span class="text-rose-500">*</span></label>
        <select name="mata_anggaran_id" id="mata_anggaran_id" required class="input" x-model="akun">
            <option value="">Pilih kode akun</option>
            @foreach($grupAkun as $judul => $daftar)
                <optgroup label="{{ $judul }}">
                    @foreach($daftar as $ma)
                        <option value="{{ $ma->id }}" @selected((string) old('mata_anggaran_id', $trx?->mata_anggaran_id) === (string) $ma->id)>{{ $ma->kode }} · {{ $ma->nama_mata_anggaran }}</option>
                    @endforeach
                </optgroup>
            @endforeach
        </select>
        @error('mata_anggaran_id') <p class="field-error">{{ $message }}</p> @enderror
        <p class="hint" x-show="!akun">Otomatis tercatat sebagai realisasi APB tahun yang sama.</p>
        <template x-if="akun && info">
            <p class="hint">
                <span x-text="'APB {{ $tahunPetunjuk }}: ' + (info.pm ? 'PM' : (info.luar ? 'tidak dianggarkan' : rp(info.t))) + ' · realisasi ' + rp(info.r)"></span>
                <template x-if="jenis[akun] === 'Belanja' && !info.pm && !info.luar">
                    <span :class="info.t - info.r < 0 ? 'text-rose-600 font-semibold' : 'text-emerald-700'" x-text="' · sisa ' + rp(info.t - info.r)"></span>
                </template>
            </p>
        </template>
        <template x-if="akun && !info && jenis[akun] === 'Belanja'">
            <p class="hint text-amber-700">Pasal ini belum dianggarkan dalam APB {{ $tahunPetunjuk }} (belanja di luar anggaran).</p>
        </template>
        @if($silpaOtomatis)<p class="hint">Sisa lebih tahun lalu dihitung otomatis dari saldo Buku Kas, tidak perlu dicatat.</p>@endif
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
    @if($asal->isNotEmpty())
        <div class="md:col-span-2" x-show="jenis[akun] === 'Pendapatan'" x-cloak>
            <label class="label" for="{{ $asalKolom }}">Diterima dari <span class="font-normal text-slate-400">(opsional, untuk rincian per {{ $asalKolom === 'jemaat_asal_id' ? 'jemaat' : 'klasis' }} di laporan)</span></label>
            <select name="{{ $asalKolom }}" id="{{ $asalKolom }}" class="input" :disabled="jenis[akun] !== 'Pendapatan'">
                <option value="">—</option>
                @foreach($asal as $id => $nama)
                    <option value="{{ $id }}" @selected((string) old($asalKolom, $trx?->{$asalKolom}) === (string) $id)>{{ $nama }}</option>
                @endforeach
            </select>
            @error($asalKolom) <p class="field-error">{{ $message }}</p> @enderror
        </div>
    @endif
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
