@extends('layouts.app')

@section('title', 'Pemeriksaan BPP')

@section('content')
<div class="page-head">
    <div>
        <h2 class="page-title">Pemeriksaan Badan Pengawas Perbendaharaan</h2>
        <p class="page-sub">PK 3: pemeriksaan atas permintaan Majelis Jemaat / MPK / MPS, terutama sebelum sidang, pergantian badan pelayanan, dan mutasi pengelola perbendaharaan. Hasil diserahkan kepada pimpinan dan temuan ditindaklanjuti.</p>
    </div>
</div>

@if($bolehMinta)
    <form method="POST" action="{{ route('admin.bpp.store') }}" class="card mb-5">
        @csrf
        <div class="card-body grid grid-cols-1 md:grid-cols-6 gap-3 items-end">
            <div class="md:col-span-2">
                <label class="label">Alasan pemeriksaan</label>
                <select name="alasan" class="input w-full">@foreach(\App\Models\PemeriksaanBpp::ALASAN as $k => $t)<option value="{{ $k }}">{{ $t }}</option>@endforeach</select>
            </div>
            <div><label class="label">Diminta tanggal</label><input type="date" name="diminta_pada" value="{{ now()->toDateString() }}" class="input w-full" required></div>
            <div><label class="label">Periode dari</label><input type="date" name="periode_dari" value="{{ $awal }}" class="input w-full" required></div>
            <div><label class="label">s.d.</label><input type="date" name="periode_sampai" value="{{ $akhir }}" class="input w-full" required>@error('periode_sampai')<p class="field-error">{{ $message }}</p>@enderror</div>
            <div><button class="btn-primary w-full"><i data-lucide="file-search"></i> Minta pemeriksaan</button></div>
        </div>
    </form>
@endif

<div class="card overflow-hidden">
    <div class="table-wrap">
        <table class="table-base">
            <thead><tr><th>Diminta</th><th>Yang diperiksa</th><th>Periode</th><th>Status</th><th class="text-right">Temuan terbuka</th><th></th></tr></thead>
            <tbody>
                @forelse($data as $p)
                    <tr>
                        <td class="whitespace-nowrap">{{ $p->diminta_pada->translatedFormat('d M Y') }}</td>
                        <td class="font-medium">{{ $p->nama_wilayah }}<div class="text-xs text-slate-500">{{ \App\Models\PemeriksaanBpp::ALASAN[$p->alasan] ?? $p->alasan }}</div></td>
                        <td class="text-sm">{{ $p->periode_dari->translatedFormat('d M Y') }} – {{ $p->periode_sampai->translatedFormat('d M Y') }}</td>
                        <td><span class="{{ $p->kelas }}">{{ $p->status }}</span></td>
                        <td class="text-right {{ $p->temuan_terbuka_count ? 'text-red-700 font-semibold' : '' }}">{{ $p->temuan_terbuka_count }} / {{ $p->temuan_count }}</td>
                        <td class="text-right"><a href="{{ route('admin.bpp.show', $p) }}" class="btn-ghost btn-sm"><i data-lucide="chevron-right"></i></a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-slate-400 py-8">Belum ada pemeriksaan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-4">{{ $data->links() }}</div>
</div>
@endsection
