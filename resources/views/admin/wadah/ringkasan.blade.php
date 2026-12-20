@extends('layouts.app')
@section('title', 'Ringkasan Wadah Kategorial')
@section('content')
@php
    $n = fn ($x) => number_format((float) $x, 0, ',', '.');
    $bolehUbah = \App\Support\Akses::bolehUbah('wadah');
@endphp
<div class="space-y-6">
    <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
        <div>
            <h1 class="text-xl font-semibold text-slate-900">Wadah Kategorial</h1>
            <p class="text-sm text-slate-500 mt-1">{{ $namaWilayah }} · tahun {{ $tahun }}. Anggota dihitung otomatis dari data anggota jemaat; jemaat tamu dan keluarga pendeta tidak masuk hitungan.</p>
        </div>
        <form method="GET" class="flex flex-wrap items-end gap-2">
            @if($klasisList->isNotEmpty())
                <div class="w-48">
                    <label class="label">Klasis</label>
                    <select name="klasis_id" class="input" onchange="this.form.jemaat_id && (this.form.jemaat_id.value = ''); this.form.submit()">
                        <option value="">Semua klasis</option>
                        @foreach($klasisList as $k)<option value="{{ $k->id }}" @selected(request('klasis_id') == $k->id)>{{ $k->nama_klasis }}</option>@endforeach
                    </select>
                </div>
            @endif
            @if($jemaatList->isNotEmpty())
                <div class="w-48">
                    <label class="label">Jemaat</label>
                    <select name="jemaat_id" class="input" onchange="this.form.submit()">
                        <option value="">Semua jemaat</option>
                        @foreach($jemaatList as $j)<option value="{{ $j->id }}" @selected(request('jemaat_id') == $j->id)>{{ $j->nama_jemaat }}</option>@endforeach
                    </select>
                </div>
            @endif
            <div class="w-24">
                <label class="label">Tahun</label>
                <input type="number" name="tahun" value="{{ $tahun }}" min="2000" max="2100" class="input" onchange="this.form.submit()">
            </div>
        </form>
    </div>

    <div class="grid md:grid-cols-2 xl:grid-cols-3 gap-4">
        @foreach($baris as $b)
            @php
                $w = $b->wadah;
                $q = array_filter(['jenis_wadah_id' => $w->id, 'klasis_id' => request('klasis_id'), 'jemaat_id' => request('jemaat_id')]);
                $tanpaKetua = $b->tanpa_ketua->count();
            @endphp
            <div class="card card-body flex flex-col gap-4" style="border-top: 3px solid {{ \App\Support\Wadah::warna($w) }}">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="font-semibold text-slate-900">{{ $w->nama_wadah }}</p>
                        <p class="text-xs text-slate-500">{{ $w->nama_lengkap }} · {{ $w->syarat }}</p>
                    </div>
                    <a href="{{ route('admin.wadah.anggota.index', $q) }}" class="text-right">
                        <span class="block text-2xl font-semibold text-slate-900 tabular-nums">{{ $n($b->anggota['total']) }}</span>
                        <span class="text-xs text-slate-500">anggota dihitung</span>
                    </a>
                </div>

                @if($b->anggota['dilayani_lain'] > 0)
                    <p class="text-xs text-slate-500 -mt-2">+{{ $n($b->anggota['dilayani_lain']) }} dilayani (tamu / keluarga pendeta)</p>
                @endif

                <dl class="grid grid-cols-2 gap-x-4 gap-y-2 text-sm">
                    <dt class="text-slate-500">Pengurus aktif</dt>
                    <dd class="text-right tabular-nums"><a href="{{ route('admin.wadah.pengurus.index', ['jenis_wadah_id' => $w->id]) }}" class="hover:text-brand-700">{{ $b->pengurus }}</a></dd>
                    <dt class="text-slate-500">Program {{ $tahun }}</dt>
                    <dd class="text-right tabular-nums">
                        <a href="{{ route('admin.wadah.program.index', ['jenis_wadah_id' => $w->id, 'tahun' => $tahun]) }}" class="hover:text-brand-700">
                            {{ (int) ($b->program->selesai ?? 0) }}/{{ (int) ($b->program->jumlah ?? 0) }} selesai
                        </a>
                    </dd>
                    <dt class="text-slate-500">Kegiatan {{ $tahun }}</dt>
                    <dd class="text-right tabular-nums">
                        <a href="{{ route('admin.wadah.kegiatan.index', ['jenis_wadah_id' => $w->id, 'tahun' => $tahun]) }}" class="hover:text-brand-700">
                            {{ (int) ($b->kegiatan->jumlah ?? 0) }} · {{ $n($b->kegiatan->peserta ?? 0) }} peserta
                        </a>
                    </dd>
                    <dt class="text-slate-500">Penerimaan</dt>
                    <dd class="text-right tabular-nums">Rp {{ $n($b->anggaran->real_masuk ?? 0) }} <span class="text-slate-400">/ {{ $n($b->anggaran->target_masuk ?? 0) }}</span></dd>
                    <dt class="text-slate-500">Pengeluaran</dt>
                    <dd class="text-right tabular-nums">Rp {{ $n($b->anggaran->real_keluar ?? 0) }} <span class="text-slate-400">/ {{ $n($b->anggaran->target_keluar ?? 0) }}</span></dd>
                </dl>

                @if($b->kedaluwarsa || ($b->jumlah_jemaat && $tanpaKetua))
                    <div class="mt-auto space-y-1.5 border-t border-slate-100 pt-3 text-xs">
                        @if($b->kedaluwarsa)
                            <p class="text-amber-700 flex items-start gap-1.5"><i data-lucide="clock" class="shrink-0"></i> {{ $b->kedaluwarsa }} pengurus masih aktif padahal periode SK sudah berakhir.</p>
                        @endif
                        @if($b->jumlah_jemaat && $tanpaKetua)
                            <p class="text-amber-700 flex items-start gap-1.5" title="{{ $b->tanpa_ketua->take(30)->implode(', ') }}">
                                <i data-lucide="user-x" class="shrink-0"></i>
                                @if($b->jumlah_jemaat === 1)
                                    Belum ada Ketua aktif tingkat jemaat.
                                @else
                                    {{ $tanpaKetua }} dari {{ $b->jumlah_jemaat }} jemaat belum mencatat Ketua aktif.
                                @endif
                            </p>
                        @endif
                    </div>
                @endif

                <div class="flex flex-wrap gap-2 {{ ($b->kedaluwarsa || ($b->jumlah_jemaat && $tanpaKetua)) ? '' : 'mt-auto' }}">
                    <a href="{{ route('admin.wadah.anggota.index', $q) }}" class="btn-light btn-sm">Anggota</a>
                    <a href="{{ route('admin.wadah.laporan.index', $q + ['tahun' => $tahun]) }}" class="btn-light btn-sm">Laporan keuangan</a>
                    @if($bolehUbah)
                        <a href="{{ route('admin.wadah.kegiatan.create') }}" class="btn-ghost btn-sm"><i data-lucide="plus"></i> Kegiatan</a>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
</div>
@endsection
