@extends('layouts.app')

@section('title', 'Pembaruan Pos Anggaran')

@section('content')
<div class="mb-6 flex flex-col md:flex-row items-start md:items-center justify-between border-b border-slate-200 pb-4">
    <div>
        <h2 class="text-xl font-semibold text-slate-900">Penyuntingan Pos Anggaran</h2>
        <p class="text-xs text-slate-600 mt-1">Modifikasi arsip rancangan anggaran keuangan wadah.</p>
    </div>
    <a href="{{ route('admin.wadah.anggaran.index') }}" class="text-slate-500 hover:text-brand-800 font-bold text-xs transition flex items-center mt-3 md:mt-0">
        <i data-lucide="arrow-left"></i> Kembali ke Indeks
    </a>
</div>

<form action="{{ route('admin.wadah.anggaran.update', $anggaran->id) }}" method="POST">
    @csrf
    @method('PUT')
    <div class="space-y-6 max-w-5xl mx-auto">

        {{-- INFO READONLY (STRUKTURAL TETAP) --}}
        <div class="bg-slate-100 border border-slate-300 p-5 rounded-lg shadow-sm flex items-start gap-4">
            <i data-lucide="lock" class="text-slate-500 text-2xl mt-1"></i>
            <div>
                <h4 class="text-xs font-semibold text-slate-800 mb-1">Parameter Kedudukan (Bersifat Tetap)</h4>
                <p class="text-xs text-slate-600 leading-relaxed font-bold">
                    Tahun Anggaran: <span class="text-brand-800">{{ $anggaran->tahun_anggaran }}</span> <br>
                    Klasifikasi Wadah: <span class="text-brand-800">{{ $anggaran->jenisWadah->nama_wadah }}</span> <br>
                    Hierarki Pelaksanaan: <span class="text-slate-900">{{ strtoupper($anggaran->tingkat) }}</span>
                    @if($anggaran->klasis) <span class="mx-1">|</span> Wilayah: <span class="text-slate-900">{{ strtoupper($anggaran->klasis->nama_klasis) }}</span> @endif
                </p>
            </div>
        </div>

        {{-- STATUS & RINCIAN --}}
        <div class="bg-white border border-slate-200/80 p-5 rounded-2xl shadow-halus">
            <h4 class="font-bold text-slate-800 text-sm tracking-wide border-b border-slate-200 pb-2 mb-4">I. Modifikasi Rincian & Target Anggaran</h4>

            <div class="space-y-6">
                <div>
                    <label class="label">Nomenklatur Pos Anggaran <span class="text-red-600">*</span></label>
                    <input type="text" name="nama_pos_anggaran" value="{{ old('nama_pos_anggaran', $anggaran->nama_pos_anggaran) }}" required 
                        class="input w-full bg-slate-50 font-bold">
                    @error('nama_pos_anggaran') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="label">Klasifikasi Arus Kas <span class="text-red-600">*</span></label>
                        <select name="jenis_anggaran" required class="input w-full">
                            <option value="penerimaan" {{ old('jenis_anggaran', $anggaran->jenis_anggaran) == 'penerimaan' ? 'selected' : '' }}>Penerimaan (Pemasukan)</option>
                            <option value="pengeluaran" {{ old('jenis_anggaran', $anggaran->jenis_anggaran) == 'pengeluaran' ? 'selected' : '' }}>Pengeluaran (Belanja)</option>
                        </select>
                    </div>
                    <div>
                        <label class="label">Target Nominal Anggaran (Rp) <span class="text-red-600">*</span></label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-500 font-bold text-xs">Rp</span>
                            <input type="number" name="jumlah_target" value="{{ old('jumlah_target', (int)$anggaran->jumlah_target) }}" required 
                                class="input w-full pl-9 pr-3 font-mono text-right bg-slate-50 font-bold">
                        </div>
                    </div>
                </div>

                <div class="border-t border-slate-200 pt-4">
                    <label class="label">Deskripsi & Catatan Penggunaan Tambahan</label>
                    <textarea name="keterangan" rows="3" class="input w-full">{{ old('keterangan', $anggaran->keterangan) }}</textarea>
                </div>
            </div>
        </div>

        <div class="flex justify-end pt-4 pb-10">
            <button type="submit" class="bg-brand-800 hover:bg-brand-900 text-white px-8 py-3 rounded-lg text-xs font-bold shadow-sm transition flex items-center">
                <i data-lucide="save"></i> Perbarui Pos Anggaran
            </button>
        </div>

    </div>
</form>
@endsection