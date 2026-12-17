@extends('layouts.app')

@section('title', 'Sektor & Unit Pelayanan')

@section('content')
<div class="page-head">
    <div>
        <h2 class="page-title">Sektor & Unit Pelayanan</h2>
        <p class="page-sub">Ringkasan per jemaat (PP No. 1 Pasal 22–23). Pilih jemaat untuk mengatur sektor, unit, dan koordinatornya.</p>
    </div>
</div>

<div class="card overflow-hidden">
    <div class="table-wrap">
        <table class="table-base">
            <thead><tr><th>Jemaat</th><th class="text-right">Sektor</th><th class="text-right">KK aktif</th><th class="text-right">KK belum bersektor</th><th></th></tr></thead>
            <tbody>
                @forelse($baris as $b)
                    <tr>
                        <td class="font-medium text-slate-900">{{ $b->jemaat->nama_jemaat }}</td>
                        <td class="text-right">{{ $b->sektor ?: '–' }}</td>
                        <td class="text-right">{{ number_format($b->kk) }}</td>
                        <td class="text-right {{ $b->tanpa ? 'text-amber-700 font-semibold' : '' }}">{{ $b->tanpa }}</td>
                        <td class="text-right"><a href="{{ route('admin.sektor.index', ['jemaat_id' => $b->jemaat->id]) }}" class="btn-ghost btn-sm"><i data-lucide="chevron-right"></i></a></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-slate-400 py-8">Belum ada jemaat di wilayah Anda.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
