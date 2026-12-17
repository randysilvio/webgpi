@extends('layouts.app')

@section('title', 'Catat Keputusan Disiplin')

@section('content')
@php
    $bentukDefault = old('bentuk', $subjek === 'anggota' ? ['a', 'c'] : ['d']);
@endphp
<div class="page-head">
    <div>
        <h2 class="page-title">Catat keputusan disiplin {{ $subjek === 'anggota' ? 'Majelis Jemaat' : 'MPK' }}</h2>
        <p class="page-sub">{{ $subjek === 'anggota'
            ? 'Keputusan bersifat sementara dan langsung diteruskan ke MPK (PK 1 Pasal 6 ayat 1–2).'
            : 'Keputusan MPK bersifat sementara sambil menunggu MPS; selama itu pegawai dilarang berfungsi pada jabatannya (Pasal 6 ayat 2c–d).' }}</p>
    </div>
    <a href="{{ route('admin.disiplin.index') }}" class="btn-light"><i data-lucide="arrow-left"></i> Kembali</a>
</div>

@if($bolehAnggota && $bolehPegawai)
    <div class="flex gap-2 mb-4">
        <a href="{{ route('admin.disiplin.create', ['subjek' => 'anggota']) }}" class="{{ $subjek === 'anggota' ? 'btn-primary' : 'btn-light' }} btn-sm">Anggota jemaat</a>
        <a href="{{ route('admin.disiplin.create', ['subjek' => 'pegawai']) }}" class="{{ $subjek === 'pegawai' ? 'btn-primary' : 'btn-light' }} btn-sm">Pegawai gereja</a>
    </div>
@endif

<form method="POST" action="{{ route('admin.disiplin.store') }}" class="card">
    @csrf
    <input type="hidden" name="subjek" value="{{ $subjek }}">
    <div class="card-body space-y-5">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <div>
                <label class="label">{{ $subjek === 'anggota' ? 'Anggota jemaat' : 'Pegawai' }} <span class="text-red-600">*</span></label>
                <select name="subjek_id" class="input w-full" required>
                    <option value="">— pilih —</option>
                    @foreach($pilihan as $p)
                        <option value="{{ $p['id'] }}" @selected((int) old('subjek_id', $dipilih) === $p['id'])>{{ $p['label'] }}</option>
                    @endforeach
                </select>
                @error('subjek_id')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="label">Jenis pelanggaran <span class="text-red-600">*</span></label>
                <select name="pelanggaran" class="input w-full" required>
                    @foreach(\App\Models\DisiplinGereja::PELANGGARAN as $k => $teks)
                        <option value="{{ $k }}" @selected(old('pelanggaran', $subjek === 'anggota' ? 'moral' : 'indisipliner') === $k)>{{ $teks }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div>
            <label class="label">Bentuk tindakan disiplin (PK 1 Pasal 4 ayat 1) <span class="text-red-600">*</span></label>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-2">
                @foreach(\App\Models\DisiplinGereja::BENTUK as $k => $teks)
                    @continue($subjek === 'anggota' && $k === 'f')
                    <label class="flex items-start gap-2 text-sm text-slate-700 border border-slate-200 rounded-lg p-2">
                        <input type="checkbox" name="bentuk[]" value="{{ $k }}" class="mt-1" @checked(in_array($k, (array) $bentukDefault, true))>
                        <span><b>{{ strtoupper($k) }}.</b> {{ $teks }}</span>
                    </label>
                @endforeach
            </div>
            <p class="hint">Huruf C, D, E, F otomatis membatasi hak memilih dan dipilih (dipakai Daftar Pemilih pemilihan Penatua & Diaken).</p>
            @error('bentuk')<p class="field-error">{{ $message }}</p>@enderror
        </div>

        <div class="grid grid-cols-1 md:grid-cols-4 gap-5">
            <div>
                <label class="label">Yang bersangkutan didengar <span class="text-red-600">*</span></label>
                <input type="date" name="didengar_pada" value="{{ old('didengar_pada', now()->toDateString()) }}" class="input w-full" required>
                @error('didengar_pada')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="label">Tanggal keputusan <span class="text-red-600">*</span></label>
                <input type="date" name="tanggal_keputusan" value="{{ old('tanggal_keputusan', now()->toDateString()) }}" class="input w-full" required>
                @error('tanggal_keputusan')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="label">Mulai berlaku <span class="text-red-600">*</span></label>
                <input type="date" name="mulai" value="{{ old('mulai', now()->toDateString()) }}" class="input w-full" required>
            </div>
            <div>
                <label class="label">Tenggang waktu <span class="text-red-600">*</span></label>
                <select name="lama_bulan" class="input w-full">
                    @foreach([3, 6, 12, 18, 24, 36] as $b)
                        <option value="{{ $b }}" @selected((int) old('lama_bulan', 6) === $b)>{{ $b < 12 ? $b.' bulan' : ($b / 12).' tahun' }}</option>
                    @endforeach
                </select>
                @error('lama_bulan')<p class="field-error">{{ $message }}</p>@enderror
            </div>
        </div>

        <div>
            <label class="label">Nomor keputusan</label>
            <input type="text" name="nomor_keputusan" value="{{ old('nomor_keputusan') }}" class="input w-full md:w-1/2" placeholder="Boleh dikosongkan">
        </div>

        <div>
            <label class="label">Pertimbangan singkat <span class="text-red-600">*</span></label>
            <textarea name="pertimbangan" rows="4" class="input w-full" required placeholder="Ringkas dan sopan. Rincian percakapan pastoral cukup dicatat di Jurnal Pastoral (rahasia).">{{ old('pertimbangan') }}</textarea>
            @error('pertimbangan')<p class="field-error">{{ $message }}</p>@enderror
        </div>
    </div>
    <div class="px-6 py-4 border-t border-slate-200 flex justify-end">
        <button class="btn-primary"><i data-lucide="save"></i> Simpan & teruskan ke {{ $subjek === 'anggota' ? 'MPK' : 'MPS' }}</button>
    </div>
</form>
@endsection
