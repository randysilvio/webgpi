@extends('layouts.app')
@section('title', 'Laporan Keuangan Wadah')
@section('content')
@php
    $rp = fn ($n) => number_format((float) $n, 0, ',', '.');
    $realMasuk = $penerimaan->sum('jumlah_realisasi');
    $realKeluar = $pengeluaran->sum('jumlah_realisasi');
    $saldoAkhir = $saldoAwal + $realMasuk - $realKeluar;
    $terkunci = $kodeBuku ? \App\Support\Periode::sampai($kodeBuku) : null;
@endphp
<div class="space-y-6">
    <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
        <div>
            <h1 class="text-xl font-semibold text-slate-900">Laporan Keuangan Wadah</h1>
            <p class="text-sm text-slate-500 mt-1">{{ $wadah?->label ?? '-' }} · {{ $unit }} · Tahun {{ $tahun }}
                @if($terkunci) · <span class="text-brand-700">buku ditutup sampai {{ $terkunci->translatedFormat('d F Y') }}</span>@endif
            </p>
        </div>
        <form method="GET" class="flex flex-wrap items-end gap-2">
            <div class="w-40">
                <label class="label">Wadah</label>
                <select name="jenis_wadah_id" class="input" onchange="this.form.submit()">
                    @foreach($daftarWadah as $w)<option value="{{ $w->id }}" @selected($wadah?->id === $w->id)>{{ $w->nama_wadah }}</option>@endforeach
                </select>
            </div>
            @if($klasisList->isNotEmpty())
                <div class="w-48">
                    <label class="label">Klasis</label>
                    <select name="klasis_id" class="input" onchange="this.form.jemaat_id && (this.form.jemaat_id.value = ''); this.form.submit()">
                        <option value="">Tingkat sinode</option>
                        @foreach($klasisList as $k)<option value="{{ $k->id }}" @selected($klasisId == $k->id)>{{ $k->nama_klasis }}</option>@endforeach
                    </select>
                </div>
            @endif
            @if($jemaatList->isNotEmpty())
                <div class="w-48">
                    <label class="label">Jemaat</label>
                    <select name="jemaat_id" class="input" onchange="this.form.submit()">
                        <option value="">Tingkat klasis</option>
                        @foreach($jemaatList as $j)<option value="{{ $j->id }}" @selected($jemaatId == $j->id)>{{ $j->nama_jemaat }}</option>@endforeach
                    </select>
                </div>
            @endif
            <div class="w-24">
                <label class="label">Tahun</label>
                <input type="number" name="tahun" value="{{ $tahun }}" min="2000" max="2100" class="input" onchange="this.form.submit()">
            </div>
            <a href="{{ route('admin.wadah.laporan.cetak', request()->query()) }}" target="_blank" class="btn-light"><i data-lucide="printer"></i> Cetak</a>
        </form>
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="stat"><p class="stat-label">Saldo awal</p><p class="stat-value text-xl">Rp {{ $rp($saldoAwal) }}</p></div>
        <div class="stat"><p class="stat-label">Penerimaan</p><p class="stat-value text-xl text-emerald-700">Rp {{ $rp($realMasuk) }}</p></div>
        <div class="stat"><p class="stat-label">Pengeluaran</p><p class="stat-value text-xl text-rose-700">Rp {{ $rp($realKeluar) }}</p></div>
        <div class="stat"><p class="stat-label">Saldo akhir</p><p class="stat-value text-xl {{ $saldoAkhir < 0 ? 'text-rose-700' : '' }}">Rp {{ $rp($saldoAkhir) }}</p></div>
    </div>

    @foreach(['Penerimaan' => $penerimaan, 'Pengeluaran' => $pengeluaran] as $judul => $daftar)
        <div class="card overflow-hidden">
            <div class="px-5 py-3 border-b border-slate-200 bg-slate-50/80 text-sm font-semibold text-slate-900">{{ $judul }}</div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="border-b border-slate-200 text-xs font-semibold text-slate-500">
                            <th class="px-5 py-2">Pos anggaran</th>
                            <th class="px-5 py-2 text-right">Target</th>
                            <th class="px-5 py-2 text-right">Realisasi</th>
                            <th class="px-5 py-2 text-right">Selisih</th>
                            <th class="px-5 py-2 text-right">%</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($daftar as $p)
                            <tr>
                                <td class="px-5 py-2"><a href="{{ route('admin.wadah.anggaran.show', $p->id) }}" class="text-slate-900 hover:text-brand-700">{{ $p->nama_pos_anggaran }}</a></td>
                                <td class="px-5 py-2 text-right tabular-nums">{{ $rp($p->jumlah_target) }}</td>
                                <td class="px-5 py-2 text-right tabular-nums">{{ $rp($p->jumlah_realisasi) }}</td>
                                <td class="px-5 py-2 text-right tabular-nums {{ $p->selisih < 0 ? 'text-amber-700' : 'text-slate-500' }}">{{ $rp($p->selisih) }}</td>
                                <td class="px-5 py-2 text-right tabular-nums text-slate-500">{{ $p->jumlah_target > 0 ? number_format($p->jumlah_realisasi / $p->jumlah_target * 100, 0) : '-' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-5 py-6 text-center text-slate-500">Belum ada pos {{ strtolower($judul) }} untuk tahun ini.</td></tr>
                        @endforelse
                    </tbody>
                    @if($daftar->isNotEmpty())
                        <tfoot>
                            <tr class="border-t border-slate-200 font-semibold">
                                <td class="px-5 py-2">Jumlah</td>
                                <td class="px-5 py-2 text-right tabular-nums">{{ $rp($daftar->sum('jumlah_target')) }}</td>
                                <td class="px-5 py-2 text-right tabular-nums">{{ $rp($daftar->sum('jumlah_realisasi')) }}</td>
                                <td class="px-5 py-2 text-right tabular-nums">{{ $rp($daftar->sum('jumlah_target') - $daftar->sum('jumlah_realisasi')) }}</td>
                                <td></td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </div>
    @endforeach

    @if(count($bulanan))
        <div class="card overflow-hidden">
            <div class="px-5 py-3 border-b border-slate-200 bg-slate-50/80 text-sm font-semibold text-slate-900">Arus kas per bulan</div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead><tr class="border-b border-slate-200 text-xs font-semibold text-slate-500"><th class="px-5 py-2">Bulan</th><th class="px-5 py-2 text-right">Masuk</th><th class="px-5 py-2 text-right">Keluar</th><th class="px-5 py-2 text-right">Saldo</th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @php $berjalan = $saldoAwal; @endphp
                        @foreach($bulanan as $b)
                            @php $berjalan += $b->masuk - $b->keluar; @endphp
                            <tr>
                                <td class="px-5 py-2">{{ \Carbon\Carbon::create($tahun, $b->bulan, 1)->translatedFormat('F') }}</td>
                                <td class="px-5 py-2 text-right tabular-nums">{{ $rp($b->masuk) }}</td>
                                <td class="px-5 py-2 text-right tabular-nums">{{ $rp($b->keluar) }}</td>
                                <td class="px-5 py-2 text-right tabular-nums font-medium">{{ $rp($berjalan) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
@endsection
