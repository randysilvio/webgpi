@extends('layouts.app')

@section('title', 'Rekap Jiwa & Sentralisasi')

@section('content')
@php $n = fn ($x) => number_format((int) $x, 0, ',', '.'); @endphp
<div class="space-y-6">
    <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
        <div>
            <h1 class="page-title">Rekap jiwa &amp; basis sentralisasi</h1>
            <p class="mt-1 text-sm text-slate-500 max-w-2xl">{{ $filterInfo }} · per {{ now()->translatedFormat('d F Y') }}. Yang dihitung hanya anggota aktif berkategori <em>Anggota jemaat</em>; jemaat tamu dan keluarga pendeta ditampilkan terpisah.</p>
        </div>
        <div class="flex flex-wrap items-end gap-2">
            @if($klasisList->isNotEmpty())
                <form method="GET" class="w-56">
                    <label class="label">Klasis</label>
                    <select name="klasis_id" class="input" onchange="this.form.submit()">
                        <option value="">Semua klasis</option>
                        @foreach($klasisList as $k)<option value="{{ $k->id }}" @selected(request('klasis_id') == $k->id)>{{ $k->nama_klasis }}</option>@endforeach
                    </select>
                </form>
            @endif
            <a href="{{ route('admin.laporan.jiwa.cetak', request()->only('klasis_id')) }}" target="_blank" class="btn-light">Cetak</a>
            <a href="{{ route('admin.laporan.jiwa.csv', request()->only('klasis_id')) }}" class="btn-light">CSV</a>
        </div>
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="stat"><p class="stat-label">Jiwa dihitung</p><p class="stat-value">{{ $n($total->jiwa) }}</p><p class="text-xs text-slate-500 mt-1">{{ $n($total->jemaat) }} jemaat</p></div>
        <div class="stat"><p class="stat-label">KK dihitung</p><p class="stat-value">{{ $n($total->kk) }}</p></div>
        <div class="stat"><p class="stat-label">Tercatat, tidak dihitung</p><p class="stat-value">{{ $n($total->tamu + $total->keluarga_pendeta) }}</p><p class="text-xs text-slate-500 mt-1">{{ $n($total->tamu) }} tamu · {{ $n($total->keluarga_pendeta) }} keluarga pendeta ({{ $n($total->pendeta) }} keluarga)</p></div>
        <div class="stat"><p class="stat-label">Perlu ditinjau</p><p class="stat-value {{ $total->tinjau ? 'text-amber-700' : '' }}">{{ $n($total->tinjau) }}</p><p class="text-xs text-slate-500 mt-1">jemaat dengan catatan</p></div>
    </div>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-left text-xs text-slate-500">
                    <tr>
                        <th class="px-5 py-2.5">Jemaat</th>
                        <th class="px-4 py-2.5 text-right">KK</th>
                        <th class="px-4 py-2.5 text-right">Jiwa dihitung</th>
                        <th class="px-4 py-2.5 text-right">Sidi</th>
                        <th class="px-4 py-2.5 text-right">Tamu</th>
                        <th class="px-4 py-2.5 text-right">Kel. pendeta</th>
                        <th class="px-4 py-2.5 text-right">Tidak dihitung</th>
                        <th class="px-5 py-2.5">Catatan</th>
                    </tr>
                </thead>
                <tbody class="tabular-nums">
                    @forelse($perKlasis as $namaKlasis => $grup)
                        <tr class="bg-slate-50/70 border-t border-slate-200">
                            <td class="px-5 py-2.5 font-semibold text-slate-900">Klasis {{ preg_replace('/^Klasis\s+/i', '', $namaKlasis) }}</td>
                            <td class="px-4 py-2.5 text-right font-semibold">{{ $n($grup['jumlah']->kk) }}</td>
                            <td class="px-4 py-2.5 text-right font-semibold">{{ $n($grup['jumlah']->jiwa) }}</td>
                            <td class="px-4 py-2.5 text-right">{{ $n($grup['jumlah']->sidi) }}</td>
                            <td class="px-4 py-2.5 text-right">{{ $n($grup['jumlah']->tamu) }}</td>
                            <td class="px-4 py-2.5 text-right">{{ $n($grup['jumlah']->keluarga_pendeta) }}</td>
                            <td class="px-4 py-2.5"></td>
                            <td class="px-5 py-2.5 text-xs text-slate-500">{{ $grup['jumlah']->tinjau ? $grup['jumlah']->tinjau.' jemaat perlu ditinjau' : '' }}</td>
                        </tr>
                        @foreach($grup['baris'] as $b)
                            <tr class="border-t border-slate-100 hover:bg-slate-50/60 {{ $b->tinjau ? 'bg-amber-50/40' : '' }}">
                                <td class="px-5 py-2.5 pl-8">
                                    @if(\App\Support\Akses::boleh('anggota'))<a href="{{ route('admin.anggota-jemaat.index', ['jemaat_id' => $b->jemaat_id]) }}" class="text-slate-900 hover:text-brand-700">{{ $b->jemaat }}</a>@else<span>{{ $b->jemaat }}</span>@endif
                                    <p class="text-xs text-slate-500">{{ $b->status }}</p>
                                </td>
                                <td class="px-4 py-2.5 text-right">{{ $n($b->kk) }}</td>
                                <td class="px-4 py-2.5 text-right font-medium text-slate-900">{{ $n($b->jiwa) }}@if($b->manual)<span class="text-amber-700" title="Isian manual">*</span>@endif</td>
                                <td class="px-4 py-2.5 text-right">{{ $b->sidi === null ? '-' : $n($b->sidi) }}</td>
                                <td class="px-4 py-2.5 text-right">
                                    @if($b->tamu)@if(\App\Support\Akses::boleh('anggota'))<a href="{{ route('admin.anggota-jemaat.index', ['jemaat_id' => $b->jemaat_id, 'kategori' => 'Jemaat Tamu', 'status_keanggotaan' => 'Aktif']) }}" class="hover:text-brand-700">{{ $n($b->tamu) }}</a>@else<span>{{ $n($b->tamu) }}</span>@endif@else 0 @endif
                                </td>
                                <td class="px-4 py-2.5 text-right">
                                    @if($b->keluarga_pendeta)@if(\App\Support\Akses::boleh('anggota'))<a href="{{ route('admin.anggota-jemaat.index', ['jemaat_id' => $b->jemaat_id, 'kategori' => 'Keluarga Pendeta', 'status_keanggotaan' => 'Aktif']) }}" class="hover:text-brand-700">{{ $n($b->keluarga_pendeta) }}</a>@else<span>{{ $n($b->keluarga_pendeta) }}</span>@endif <span class="text-xs text-slate-500">({{ $b->pendeta }} kel.)</span>@else 0 @endif
                                </td>
                                <td class="px-4 py-2.5 text-right {{ $b->porsi > \App\Http\Controllers\Admin\LaporanJiwaController::AMBANG_PENGECUALIAN ? 'text-amber-700 font-semibold' : 'text-slate-500' }}">{{ number_format($b->porsi * 100, 1, ',', '.') }}%</td>
                                <td class="px-5 py-2.5 text-xs text-slate-600">
                                    @foreach($b->catatan as $c)<p>{{ $c }}</p>@endforeach
                                </td>
                            </tr>
                        @endforeach
                    @empty
                        <tr><td colspan="8" class="px-5 py-12 text-center text-slate-400">Belum ada data jemaat.</td></tr>
                    @endforelse
                </tbody>
                @if($perKlasis->count() > 1)
                    <tfoot class="border-t-2 border-slate-300 font-semibold tabular-nums">
                        <tr>
                            <td class="px-5 py-2.5">Total</td>
                            <td class="px-4 py-2.5 text-right">{{ $n($total->kk) }}</td>
                            <td class="px-4 py-2.5 text-right">{{ $n($total->jiwa) }}</td>
                            <td class="px-4 py-2.5 text-right">{{ $n($total->sidi) }}</td>
                            <td class="px-4 py-2.5 text-right">{{ $n($total->tamu) }}</td>
                            <td class="px-4 py-2.5 text-right">{{ $n($total->keluarga_pendeta) }}</td>
                            <td colspan="2"></td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>
    <p class="text-xs text-slate-500">* Jemaat yang belum menginput data anggota memakai isian manual jumlah KK/jiwa pada data jemaat. Tanda tinjau: porsi tidak dihitung di atas {{ round(\App\Http\Controllers\Admin\LaporanJiwaController::AMBANG_PENGECUALIAN * 100) }}%, keluarga pendeta yang pendetanya tidak bertugas aktif di jemaat itu, atau banyak pengecualian baru dalam 90 hari.</p>

    {{-- MUTASI WARGA SETAHUN --}}
    <div class="card overflow-hidden" id="mutasi">
        <div class="card-head flex-wrap gap-3">
            <h3 class="card-title">Mutasi warga tahun {{ $tahunMutasi }}</h3>
            <form method="GET" action="#mutasi" class="flex items-center gap-2">
                @if(request('klasis_id'))<input type="hidden" name="klasis_id" value="{{ request('klasis_id') }}">@endif
                <select name="tahun" class="input !py-1.5" onchange="this.form.submit()">
                    @for($t = now()->year; $t >= now()->year - 10; $t--)<option value="{{ $t }}" @selected($tahunMutasi == $t)>{{ $t }}</option>@endfor
                </select>
            </form>
        </div>
        <div class="table-wrap">
            <table class="table-base">
                <thead><tr><th>Jemaat</th><th class="text-right">Lahir</th><th class="text-right">Baptis</th><th class="text-right">Sidi</th><th class="text-right">Nikah</th><th class="text-right">Meninggal</th><th class="text-right">Masuk</th><th class="text-right">Keluar</th></tr></thead>
                <tbody>
                    @php $kolomMutasi = ['lahir', 'baptis', 'sidi', 'nikah', 'meninggal', 'masuk', 'keluar']; $totMutasi = array_fill_keys($kolomMutasi, 0); @endphp
                    @foreach($baris as $b)
                        @php $m = $mutasi->get($b->jemaat_id); @endphp
                        <tr>
                            <td>{{ $b->jemaat }} <span class="text-xs text-slate-400">{{ $b->klasis }}</span></td>
                            @foreach($kolomMutasi as $k)
                                @php $totMutasi[$k] += $m->{$k} ?? 0; @endphp
                                <td class="text-right">{{ $n($m->{$k} ?? 0) }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
                <tfoot><tr class="font-semibold"><td>Total</td>@foreach($totMutasi as $v)<td class="text-right">{{ $n($v) }}</td>@endforeach</tr></tfoot>
            </table>
        </div>
    </div>
    <p class="text-xs text-slate-500">Sumber: catatan baptis, sidi, dan nikah di modul sakramen; tanggal lahir dan tanggal meninggal warga; serta surat atestasi (masuk = diterima jemaat ini, keluar = pindah ke jemaat lain atau ke gereja lain). Nikah dihitung di jemaat suami.</p>
</div>
@endsection
