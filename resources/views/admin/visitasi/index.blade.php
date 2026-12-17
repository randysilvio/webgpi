@extends('layouts.app')

@section('title', 'Visitasi')

@section('content')
<div class="page-head">
    <div>
        <h2 class="page-title">Visitasi {{ $tahun }}</h2>
        <p class="page-sub">MPK melakukan visitasi ke jemaat-jemaat dan melaporkan hasilnya secara tertulis kepada MPS; MPS melakukan visitasi ke klasis-klasis. Jemaat yang divisitasi mencatat tindak lanjut rekomendasi.</p>
    </div>
    <form method="GET"><input type="number" name="tahun" value="{{ $tahun }}" class="input w-24" onchange="this.form.submit()"></form>
</div>

@if($bolehCatat)
    <form method="POST" action="{{ route('admin.visitasi.store') }}" class="card mb-5">
        @csrf
        <div class="card-body grid grid-cols-1 md:grid-cols-5 gap-3 items-end">
            <div><label class="label">Tanggal</label><input type="date" name="tanggal" value="{{ old('tanggal', now()->toDateString()) }}" class="input w-full" required></div>
            @if($pelaksana === 'sinode')
                <div>
                    <label class="label">Klasis</label>
                    <select name="klasis_id" class="input w-full" required>@foreach($klasisPilihan as $k)<option value="{{ $k->id }}">{{ $k->nama_klasis }}</option>@endforeach</select>
                </div>
            @endif
            <div>
                <label class="label">Jemaat{{ $pelaksana === 'sinode' ? ' (opsional)' : '' }}</label>
                <select name="jemaat_id" class="input w-full" @required($pelaksana === 'klasis')>
                    <option value="">{{ $pelaksana === 'sinode' ? '— seluruh klasis —' : '— pilih —' }}</option>
                    @foreach($jemaatPilihan as $j)<option value="{{ $j->id }}">{{ $j->nama_jemaat }}</option>@endforeach
                </select>
                @error('jemaat_id')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <div class="{{ $pelaksana === 'sinode' ? '' : 'md:col-span-2' }}"><label class="label">Tim visitasi</label><input name="tim" class="input w-full" placeholder="Nama-nama anggota tim"></div>
            <div><button class="btn-primary w-full"><i data-lucide="plus"></i> Catat visitasi</button></div>
        </div>
    </form>
@endif

@if($belum->isNotEmpty())
    <div class="alert alert-warning mb-4">Belum divisitasi tahun {{ $tahun }} ({{ $belum->count() }}): {{ $belum->implode(', ') }}.</div>
@endif

<div class="card overflow-hidden">
    <div class="table-wrap">
        <table class="table-base">
            <thead><tr><th>Tanggal</th><th>Sasaran</th><th>Pelaksana</th><th>Status</th><th>Tindak lanjut</th><th></th></tr></thead>
            <tbody>
                @forelse($data as $v)
                    <tr>
                        <td class="whitespace-nowrap">{{ $v->tanggal->translatedFormat('d M Y') }}</td>
                        <td class="font-medium">{{ $v->sasaran }}@if($v->jemaat)<div class="text-xs text-slate-400">{{ $v->klasis->nama_klasis ?? '' }}</div>@endif</td>
                        <td>{{ $v->pelaksana === 'klasis' ? 'MPK' : 'MPS' }}</td>
                        <td><span class="{{ $v->status[1] }}">{{ $v->status[0] }}</span></td>
                        <td>{!! $v->tindak_lanjut ? '<span class="badge-sukses">Ada</span>' : '<span class="badge-netral">Belum</span>' !!}</td>
                        <td class="text-right"><a href="{{ route('admin.visitasi.show', $v) }}" class="btn-ghost btn-sm"><i data-lucide="chevron-right"></i></a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-slate-400 py-8">Belum ada visitasi pada tahun ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-4">{{ $data->links() }}</div>
</div>
@endsection
