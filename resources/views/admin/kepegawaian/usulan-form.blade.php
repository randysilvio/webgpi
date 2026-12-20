@extends('layouts.app')

@section('title', 'Usulan Mutasi')

@section('content')
<div class="max-w-3xl mx-auto space-y-6">
    <div class="page-head">
        <h1 class="page-title">Usulan Mutasi Pegawai</h1>
        <p class="page-sub">Diajukan kepada Majelis Pekerja Sinode untuk ditetapkan dengan SK (Peraturan Pokok No. 2 &amp; 3; No. 4 Pasal 10).</p>
    </div>

    @if($terbuka)
        <div class="alert alert-warning">Sudah ada usulan ke <b>{{ $terbuka->tujuanTeks() }}</b> yang menunggu keputusan. Batalkan dulu di daftar usulan bila ingin mengganti.</div>
    @endif

    {{-- Ringkasan pegawai --}}
    <div class="card card-body grid sm:grid-cols-4 gap-4 text-sm">
        <div class="sm:col-span-2">
            <div class="text-xs text-slate-500">Pegawai</div>
            <div class="font-semibold text-slate-900">{{ $pegawai->nama_lengkap }}</div>
            <div class="text-xs text-slate-500">{{ $pegawai->jenis_pegawai }} · {{ $pegawai->status_kepegawaian }}{{ $pegawai->golongan_terakhir ? ' · Gol. '.$pegawai->golongan_terakhir : '' }}</div>
        </div>
        <div>
            <div class="text-xs text-slate-500">Penempatan sekarang</div>
            <div class="font-medium">{{ $pegawai->jemaat?->nama_jemaat ?? ($pegawai->klasis ? 'Kantor Klasis' : 'Kantor Sinode') }}</div>
            <div class="text-xs text-slate-500">sejak {{ $a->sejak?->format('d/m/Y') ?? '-' }} · {{ \App\Support\Sirkulasi::masa($a->bulan) }}</div>
        </div>
        <div>
            <div class="text-xs text-slate-500">Status sirkulasi</div>
            <span class="badge {{ \App\Support\Sirkulasi::badge($a->warna) }}">{{ $a->label }}</span>
            @if($a->usia)<div class="text-xs text-slate-500 mt-1">Usia {{ $a->usia }} th</div>@endif
        </div>
    </div>

    <form method="POST" action="{{ route('admin.kepegawaian.usulan.store', $pegawai->id) }}" class="card card-body space-y-5"
          x-data="{ jenis: @js(old('jenis', $a->reguler ? 'Reguler' : 'Khusus')), klasis: @js((string) old('tujuan_klasis_id', '')), jemaat: @js((string) old('tujuan_jemaat_id', '')),
                    semuaJemaat: @js($jemaatList), kosong: @js($kosong),
                    get pilihan() { return this.semuaJemaat.filter(j => !this.klasis || String(j.klasis_id) === this.klasis); } }">
        @csrf
        <div>
            <label class="label">Jenis mutasi</label>
            <div class="grid sm:grid-cols-2 gap-3">
                <label class="rounded-xl border p-3 cursor-pointer" :class="jenis === 'Reguler' ? 'border-brand-500 bg-brand-50' : 'border-slate-200'">
                    <input type="radio" name="jenis" value="Reguler" x-model="jenis" class="mr-1" @disabled(! $a->reguler)>
                    <b>Mutasi reguler</b>
                    <p class="text-xs text-slate-500 mt-1">Setelah 2–4 tahun kerja di penempatan (Pasal 10 ayat 3).
                        @unless($a->reguler)<span class="text-rose-700">Belum memenuhi: {{ $a->label }}.</span>@endunless</p>
                </label>
                <label class="rounded-xl border p-3 cursor-pointer" :class="jenis === 'Khusus' ? 'border-brand-500 bg-brand-50' : 'border-slate-200'">
                    <input type="radio" name="jenis" value="Khusus" x-model="jenis" class="mr-1">
                    <b>Mutasi khusus</b>
                    <p class="text-xs text-slate-500 mt-1">Sewaktu-waktu, dengan alasan (Pasal 10 ayat 4).</p>
                </label>
            </div>
            @error('jenis')<p class="field-error">{{ $message }}</p>@enderror
        </div>

        <div x-show="jenis === 'Khusus'" x-cloak>
            <label class="label">Alasan mutasi khusus</label>
            <select name="alasan_khusus" class="input">
                <option value="">— pilih alasan —</option>
                @foreach(config('kepegawaian.alasan_mutasi_khusus') as $al)<option @selected(old('alasan_khusus') === $al)>{{ $al }}</option>@endforeach
            </select>
            @error('alasan_khusus')<p class="field-error">{{ $message }}</p>@enderror
        </div>

        <div class="grid sm:grid-cols-2 gap-4">
            <div>
                <label class="label">Klasis tujuan</label>
                <select name="tujuan_klasis_id" class="input" x-model="klasis" @change="jemaat = ''">
                    <option value="">Kantor Sinode (pusat)</option>
                    @foreach($klasisList as $k)<option value="{{ $k->id }}">{{ $k->nama_klasis }}</option>@endforeach
                </select>
            </div>
            <div>
                <label class="label">Jemaat tujuan</label>
                <select name="tujuan_jemaat_id" class="input" x-model="jemaat">
                    <option value="">— kantor klasis / tanpa jemaat —</option>
                    <template x-for="j in pilihan" :key="j.id">
                        <option :value="String(j.id)" x-text="j.nama_jemaat + (kosong.includes(j.id) ? '  · belum ada pendeta' : '')" :selected="String(j.id) === jemaat"></option>
                    </template>
                </select>
                @error('tujuan_jemaat_id')<p class="field-error">{{ $message }}</p>@enderror
            </div>
        </div>

        <div class="grid sm:grid-cols-2 gap-4">
            <div>
                <label class="label">Rencana TMT (opsional)</label>
                <input type="date" name="rencana_tmt" value="{{ old('rencana_tmt') }}" class="input">
            </div>
        </div>

        <div>
            <label class="label">Pertimbangan</label>
            <textarea name="pertimbangan" rows="4" class="input" placeholder="Kebutuhan pelayanan, kinerja, keadaan keluarga, pembinaan karier…" required>{{ old('pertimbangan') }}</textarea>
            @error('pertimbangan')<p class="field-error">{{ $message }}</p>@enderror
        </div>

        <div class="flex justify-between items-center gap-3 pt-2 border-t border-slate-100">
            <a href="{{ route('admin.kepegawaian.sirkulasi') }}" class="text-sm text-slate-500">Batal</a>
            <button class="btn-primary" @disabled($terbuka)><i data-lucide="send"></i> Kirim usulan ke MPS</button>
        </div>
    </form>
</div>
@endsection
