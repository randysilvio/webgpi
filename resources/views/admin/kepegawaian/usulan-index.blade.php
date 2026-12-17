@extends('layouts.app')

@section('title', 'Usulan Mutasi')

@section('content')
<div class="space-y-6">
    <div class="page-head flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="page-title">Usulan Mutasi</h1>
            <p class="page-sub">Usulan Majelis Pekerja Klasis; ditetapkan atau ditolak oleh Majelis Pekerja Sinode.</p>
        </div>
        <a href="{{ route('admin.kepegawaian.sirkulasi') }}" class="btn-light"><i data-lucide="arrow-left"></i> Sirkulasi pegawai</a>
    </div>

    <div class="tabs">
        @foreach(['' => 'Semua', 'Diusulkan' => 'Menunggu', 'Ditetapkan' => 'Ditetapkan', 'Ditolak' => 'Ditolak', 'Dibatalkan' => 'Dibatalkan'] as $nilai => $label)
            <a href="{{ route('admin.kepegawaian.usulan', array_filter(['status' => $nilai])) }}" class="tab {{ request('status', '') === $nilai ? 'tab-aktif' : '' }}">{{ $label }}</a>
        @endforeach
    </div>

    <div class="space-y-3">
        @forelse($usulan as $u)
            <div class="card card-body" x-data="{ tolak: false }">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-semibold text-slate-900">{{ $u->pegawai?->nama_lengkap }}</span>
                            <span class="badge {{ $u->jenis === 'Khusus' ? 'badge-peringatan' : 'badge-brand' }}">Mutasi {{ strtolower($u->jenis) }}</span>
                            <span class="badge {{ ['Diusulkan' => 'badge-peringatan', 'Ditetapkan' => 'badge-sukses', 'Ditolak' => 'badge-bahaya'][$u->status] ?? 'badge-netral' }}">{{ $u->status }}</span>
                        </div>
                        <p class="text-sm mt-1">{{ $u->asalTeks() }} <span class="text-slate-400">→</span> <b>{{ $u->tujuanTeks() }}</b>
                            @if($u->rencana_tmt)<span class="text-slate-500"> · rencana TMT {{ $u->rencana_tmt->format('d/m/Y') }}</span>@endif</p>
                        @if($u->alasan_khusus)<p class="text-xs text-slate-600 mt-1">Alasan: {{ $u->alasan_khusus }}</p>@endif
                        <p class="text-sm text-slate-600 mt-2 whitespace-pre-line">{{ $u->pertimbangan }}</p>
                        <p class="text-xs text-slate-400 mt-2">Diusulkan {{ $u->pengusul?->name ?? '-' }}, {{ $u->created_at->format('d/m/Y H:i') }}
                            @if($u->diputuskan_pada) · diputuskan {{ $u->pemutus?->name }} {{ $u->diputuskan_pada->format('d/m/Y') }}@endif</p>
                        @if($u->catatan_keputusan)<p class="text-sm mt-2 rounded-lg bg-rose-50 text-rose-800 px-3 py-2">Catatan MPS: {{ $u->catatan_keputusan }}</p>@endif
                        @if($u->mutasi)<a href="{{ route('admin.mutasi.show', $u->mutasi_id) }}" class="text-sm text-brand-700 underline mt-2 inline-block">SK {{ $u->mutasi->nomor_sk }}</a>@endif
                    </div>
                    @if($u->status === 'Diusulkan')
                        <div class="flex flex-wrap gap-2">
                            @if($bolehTetapkan)
                                <a href="{{ route('admin.kepegawaian.pegawai.mutasi.create', [$u->pegawai_id, 'usulan' => $u->id]) }}" class="btn-sm btn-primary"><i data-lucide="stamp"></i> Tetapkan SK</a>
                                <button type="button" class="btn-sm btn-light" @click="tolak = !tolak">Tolak</button>
                            @endif
                            @if((int) $u->diusulkan_oleh === (int) auth()->id() || $bolehTetapkan)
                                <form method="POST" action="{{ route('admin.kepegawaian.usulan.batal', $u->id) }}" onsubmit="return confirm('Batalkan usulan ini?')">@csrf
                                    <button class="btn-sm btn-ghost">Batalkan</button></form>
                            @endif
                        </div>
                    @endif
                </div>
                @if($bolehTetapkan && $u->status === 'Diusulkan')
                    <form x-show="tolak" x-cloak method="POST" action="{{ route('admin.kepegawaian.usulan.tolak', $u->id) }}" class="mt-3 flex flex-wrap gap-2 items-end">@csrf
                        <div class="flex-1 min-w-[16rem]"><label class="label">Alasan penolakan</label><input name="catatan_keputusan" class="input" required></div>
                        <button class="btn-sm btn-danger">Tolak usulan</button>
                    </form>
                @endif
            </div>
        @empty
            <div class="card card-body empty">Belum ada usulan mutasi.</div>
        @endforelse
    </div>
    {{ $usulan->links() }}
</div>
@endsection
