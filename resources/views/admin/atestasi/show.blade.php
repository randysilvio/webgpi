@extends('layouts.app')

@section('title', $atestasi->jenis_surat.' '.$atestasi->nomor_surat)

@section('content')
@php $bolehUbah = \App\Support\Akses::bolehUbah('anggota') && auth()->user()->can('edit anggota jemaat'); @endphp
@php $menunggu = $atestasi->status === 'diajukan'; @endphp
<div class="max-w-4xl space-y-6" x-data="{ tolak: false }">
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
        <div>
            <a href="{{ route('admin.atestasi.index', ['arah' => $pihakTujuan && ! $pihakAsal ? 'masuk' : 'keluar']) }}" class="text-sm text-slate-500 hover:text-slate-800">Pindah &amp; Atestasi</a>
            <h1 class="page-title mt-2">{{ $atestasi->jenis_surat }} {{ $atestasi->nomor_surat }}</h1>
            <p class="mt-1 text-sm text-slate-500">Diterbitkan {{ $atestasi->tanggal_surat->translatedFormat('d F Y') }}{{ $atestasi->pembuat ? ' oleh '.$atestasi->pembuat->name : '' }}</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <span class="{{ $atestasi->status_kelas }}">{{ $atestasi->status_label }}</span>
            <a href="{{ route('admin.atestasi.cetak', $atestasi->id) }}" target="_blank" class="btn-light">Cetak surat</a>
            @php
                $pesanWa = 'Syalom. Surat atestasi '.$atestasi->nomor_surat.' dari Jemaat '.preg_replace('/^Jemaat\s+/i', '', $atestasi->jemaatAsal->nama_jemaat ?? '-')
                    .($atestasi->jemaatTujuan ? ' ke Jemaat '.preg_replace('/^Jemaat\s+/i', '', $atestasi->jemaatTujuan->nama_jemaat) : ' ke '.$atestasi->gereja_tujuan)
                    .' atas nama '.$atestasi->anggota->pluck('nama_lengkap')->join(', ', ' dan ').'.'
                    .($menunggu && $atestasi->jemaatTujuan ? ' Mohon diperiksa dan diterima melalui sistem: '.route('admin.atestasi.show', $atestasi->id) : '')
                    .' Tuhan memberkati.';
            @endphp
            <a href="https://wa.me/?text={{ rawurlencode($pesanWa) }}" target="_blank" rel="noopener" class="btn-light" title="Kirim kabar lewat WhatsApp">WhatsApp</a>
        </div>
    </div>

    @if($peringatanDisiplin)
        <div class="alert alert-warning"><i data-lucide="triangle-alert" class="w-5 h-5 mt-0.5"></i><span>{{ $peringatanDisiplin }}</span></div>
    @endif

    {{-- Tindakan --}}
    @if($menunggu && $bolehUbah && $pihakTujuan)
        <div class="card card-body border-amber-200 bg-amber-50/40">
            <p class="text-sm font-semibold text-slate-900">Menunggu keputusan {{ $atestasi->tujuan_label }}</p>
            <p class="mt-1 text-sm text-slate-600">Dengan menerima, {{ $atestasi->anggota->count() }} anggota berikut dipindahkan ke jemaat Anda dan tercatat aktif mulai hari ini.</p>
            <div class="mt-4 flex flex-wrap gap-2">
                <form method="POST" action="{{ route('admin.atestasi.terima', $atestasi->id) }}" onsubmit="return confirm('Terima atestasi dan pindahkan anggota ke jemaat Anda?')">
                    @csrf
                    <button type="submit" class="btn-primary">Terima</button>
                </form>
                <button type="button" class="btn-light" @click="tolak = !tolak">Tolak</button>
            </div>
            <form x-show="tolak" x-cloak method="POST" action="{{ route('admin.atestasi.tolak', $atestasi->id) }}" class="mt-4 space-y-3">
                @csrf
                <div>
                    <label class="label" for="catatan_proses">Alasan penolakan</label>
                    <textarea id="catatan_proses" name="catatan_proses" rows="2" required minlength="5" maxlength="1000" class="input">{{ old('catatan_proses') }}</textarea>
                </div>
                <button type="submit" class="btn-danger">Tolak atestasi</button>
            </form>
        </div>
    @elseif($menunggu && $bolehUbah && $pihakAsal)
        <div class="card card-body flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <p class="text-sm text-slate-600">Surat sudah dikirim. Anggota tetap tercatat di jemaat asal sampai {{ $atestasi->jemaatTujuan ? $atestasi->tujuan_label : 'jemaat tujuan' }} menerimanya.</p>
            <form method="POST" action="{{ route('admin.atestasi.batal', $atestasi->id) }}" onsubmit="return confirm('Batalkan atestasi ini?')">
                @csrf
                <button type="submit" class="btn-light">Batalkan surat</button>
            </form>
        </div>
    @endif

    @if($atestasi->status === 'ditolak' && $atestasi->catatan_proses)
        <div class="alert alert-danger">
            <div><p class="font-medium">Ditolak oleh {{ $atestasi->pemroses->name ?? 'jemaat tujuan' }}</p><p class="mt-1">{{ $atestasi->catatan_proses }}</p></div>
        </div>
    @endif

    <div class="grid md:grid-cols-2 gap-4">
        <div class="card card-body">
            <p class="text-xs text-slate-500">Dari</p>
            <p class="mt-1 font-medium text-slate-900">Jemaat {{ preg_replace('/^Jemaat\s+/i', '', $atestasi->jemaatAsal->nama_jemaat ?? '-') }}</p>
            <p class="text-sm text-slate-500">{{ $atestasi->jemaatAsal->klasis->nama_klasis ?? '' }}</p>
        </div>
        <div class="card card-body">
            <p class="text-xs text-slate-500">Ke</p>
            @if($atestasi->jenis === 'antar_jemaat')
                <p class="mt-1 font-medium text-slate-900">Jemaat {{ preg_replace('/^Jemaat\s+/i', '', $atestasi->jemaatTujuan->nama_jemaat ?? '-') }}</p>
                <p class="text-sm text-slate-500">{{ $atestasi->jemaatTujuan->klasis->nama_klasis ?? '' }}</p>
            @else
                <p class="mt-1 font-medium text-slate-900">{{ $atestasi->gereja_tujuan }}</p>
                <p class="text-sm text-slate-500">{{ $atestasi->alamat_tujuan ?: 'Di luar GPI Papua' }}</p>
            @endif
        </div>
    </div>

    <div class="card">
        <div class="card-head"><p class="card-title">Anggota dalam surat ini</p></div>
        <ul class="divide-y divide-slate-100">
            @foreach($atestasi->anggota as $a)
                <li class="px-6 py-3 flex items-center justify-between gap-4 text-sm">
                    <div>
                        @if(\App\Support\Wilayah::bolehJemaat($a->jemaat_id) && ! $a->trashed())
                            <a href="{{ route('admin.anggota-jemaat.show', $a->id) }}" class="font-medium text-slate-900 hover:text-brand-700">{{ $a->nama_lengkap }}</a>
                        @else
                            <span class="font-medium text-slate-900">{{ $a->nama_lengkap }}</span>
                        @endif
                        <p class="text-xs text-slate-500">{{ $a->status_dalam_keluarga ?: '' }}{{ $a->tanggal_lahir ? ' · lahir '.\Carbon\Carbon::parse($a->tanggal_lahir)->translatedFormat('d M Y') : '' }}</p>
                    </div>
                    <span class="text-xs text-slate-500">Kini: Jemaat {{ preg_replace('/^Jemaat\s+/i', '', $a->jemaat->nama_jemaat ?? '-') }} · {{ $a->status_keanggotaan }}</span>
                </li>
            @endforeach
        </ul>
    </div>

    @if($atestasi->alasan)
        <div class="card card-body">
            <p class="text-xs text-slate-500">Alasan pindah</p>
            <p class="mt-1 text-sm text-slate-800">{{ $atestasi->alasan }}</p>
        </div>
    @endif

    @if($atestasi->diproses_pada)
        <p class="text-xs text-slate-500">Diproses {{ $atestasi->diproses_pada->translatedFormat('d F Y H:i') }}{{ $atestasi->pemroses ? ' oleh '.$atestasi->pemroses->name : '' }}.</p>
    @endif
</div>
@endsection
