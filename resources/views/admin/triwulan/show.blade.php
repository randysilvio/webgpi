@extends('layouts.app')

@section('title', 'Laporan '.$l->nama_periode)

@section('content')
<div class="page-head">
    <div>
        <h2 class="page-title">{{ $l->nama_periode }} <span class="{{ $l->kelas }} align-middle">{{ $l->status }}</span></h2>
        <p class="page-sub">{{ $l->lingkup === 'jemaat' ? 'Majelis Jemaat '.($l->jemaat->nama_jemaat ?? '').' kepada MPK' : 'MPK '.($l->klasis->nama_klasis ?? '').' kepada MPS' }} · batas {{ $batas->translatedFormat('d F Y') }}</p>
    </div>
    <div class="flex gap-2">
        <a href="{{ route('admin.triwulan.cetak', $l) }}" target="_blank" class="btn-light"><i data-lucide="printer"></i> Cetak</a>
        <a href="{{ route('admin.triwulan.index') }}" class="btn-light"><i data-lucide="arrow-left"></i></a>
    </div>
</div>

@if($l->status === 'Dikembalikan' && $l->catatan_pemeriksa)
    <div class="alert alert-warning mb-4"><b>Dikembalikan untuk diperbaiki:</b> {{ $l->catatan_pemeriksa }}</div>
@endif

@if($bolehPeriksa)
    <form method="POST" action="{{ route('admin.triwulan.periksa', $l) }}" class="card mb-5 border-amber-300" x-data="{ balik: false }">
        @csrf
        <div class="card-body flex flex-wrap gap-2 items-center">
            <span class="font-semibold text-slate-900 mr-2">Periksa laporan ini:</span>
            <button name="keputusan" value="terima" class="btn-primary"><i data-lucide="check"></i> Terima</button>
            <button type="button" class="btn-light" @click="balik = ! balik">Kembalikan</button>
            <div x-show="balik" x-cloak class="flex gap-2 w-full"><input name="catatan" class="input flex-1" placeholder="Yang perlu diperbaiki"><button name="keputusan" value="kembalikan" class="btn-light">Kirim</button></div>
        </div>
    </form>
@endif

<div class="grid grid-cols-1 xl:grid-cols-3 gap-5">
    <div class="xl:col-span-2">
        @if($bolehIsi)
            <form method="POST" action="{{ route('admin.triwulan.update', $l) }}" class="card">
                @csrf @method('PUT')
                <div class="card-body space-y-4">
                    <div>
                        <label class="label">I. Kegiatan pelayanan <span class="text-red-600">*</span></label>
                        <textarea name="kegiatan" rows="8" class="input w-full" placeholder="Persekutuan, kesaksian, pelayanan kasih, pembinaan wadah, pembangunan, rapat Majelis…">{{ old('kegiatan', $l->kegiatan) }}</textarea>
                        @error('kegiatan')<p class="field-error">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="label">II. Masalah dan penanganannya</label>
                        <textarea name="masalah" rows="4" class="input w-full">{{ old('masalah', $l->masalah) }}</textarea>
                    </div>
                    <div>
                        <label class="label">III. Rencana triwulan berikutnya</label>
                        <textarea name="rencana" rows="4" class="input w-full">{{ old('rencana', $l->rencana) }}</textarea>
                    </div>
                </div>
                <div class="px-6 py-4 border-t border-slate-200 flex justify-end gap-2">
                    <button name="aksi" value="simpan" class="btn-light"><i data-lucide="save"></i> Simpan draf</button>
                    <button name="aksi" value="kirim" class="btn-primary" onclick="return confirm('Kirim laporan? Setelah dikirim tidak dapat diubah kecuali dikembalikan.')"><i data-lucide="send"></i> Kirim ke {{ $l->lingkup === 'jemaat' ? 'MPK' : 'MPS' }}</button>
                </div>
            </form>
        @else
            <div class="card"><div class="card-body space-y-4 text-sm">
                <div><h4 class="font-semibold text-slate-900 mb-1">I. Kegiatan pelayanan</h4><p class="whitespace-pre-line">{{ $l->kegiatan ?: '–' }}</p></div>
                <div><h4 class="font-semibold text-slate-900 mb-1">II. Masalah dan penanganannya</h4><p class="whitespace-pre-line">{{ $l->masalah ?: '–' }}</p></div>
                <div><h4 class="font-semibold text-slate-900 mb-1">III. Rencana triwulan berikutnya</h4><p class="whitespace-pre-line">{{ $l->rencana ?: '–' }}</p></div>
            </div></div>
        @endif
    </div>
    <div class="card">
        <div class="card-body">
            <h3 class="font-semibold text-slate-900 mb-1">Statistik (otomatis)</h3>
            <p class="hint mb-3">Diperbarui setiap kali laporan disimpan. Angka mutasi dihitung untuk triwulan ini saja.</p>
            <table class="w-full text-sm">
                @foreach((array) $l->statistik as $k => $v)
                    <tr class="border-t border-slate-100"><td class="py-1 text-slate-600">{{ \App\Models\LaporanTriwulan::LABEL_STATISTIK[$k] ?? $k }}</td><td class="py-1 text-right font-medium">{{ number_format((int) $v) }}</td></tr>
                @endforeach
            </table>
        </div>
    </div>
</div>
@endsection
