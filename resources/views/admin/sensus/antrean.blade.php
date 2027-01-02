@extends('layouts.app')

@section('title', 'Antrean Verifikasi Data Warga')

@section('content')
@php
    use App\Support\KolomSensus;
    use App\Support\Nik;
    $tampil = function ($k, $v) {
        if ($v === null || $v === '') return '—';
        return str_starts_with($k, 'tanggal_') ? \Illuminate\Support\Carbon::parse($v)->translatedFormat('d M Y') : $v;
    };
@endphp
<div class="space-y-6">
    <div class="page-head flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="page-title">Antrean verifikasi</h1>
            <p class="page-sub">Perubahan yang dikirim warga lewat link. Data resmi baru berubah setelah disetujui. Isian usulan bisa dikoreksi langsung; hapus centang kolom yang tidak ingin diterapkan. Selama belum disetujui, warga juga masih bisa memperbaiki kirimannya lewat link yang sama.</p>
        </div>
        <a href="{{ route('admin.sensus.index') }}" class="btn-light">Sensus</a>
    </div>

    @forelse($perKeluarga as $daftar)
        @php $kepala = $daftar->first()->kepala; @endphp
        <div class="card">
            <div class="card-head flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="card-title">Keluarga {{ $kepala->nama_lengkap ?? '-' }}</h2>
                    <p class="text-xs text-slate-500">{{ $daftar->first()->jemaat->nama_jemaat ?? '' }} · dikirim {{ $daftar->max('updated_at')->diffForHumans() }}</p>
                </div>
                @if($bolehUbah && $daftar->count() > 1)
                    <form method="POST" action="{{ route('admin.sensus.usulan.setujui-semua') }}">@csrf
                        @foreach($daftar as $u)<input type="hidden" name="ids[]" value="{{ $u->id }}">@endforeach
                        <button class="btn-primary btn-sm">Setujui semua ({{ $daftar->count() }})</button>
                    </form>
                @endif
            </div>
            <div class="divide-y divide-slate-100">
                @foreach($daftar as $u)
                    @php
                        $ubah = $u->data['ubah'] ?? [];
                        $lama = $u->data['lama'] ?? [];
                        $kel = $u->data['keluarga'] ?? [];
                        $a = $u->anggota;
                        $nikCek = Nik::masalah($ubah['nik'] ?? $a?->nik, $ubah['tanggal_lahir'] ?? $a?->tanggal_lahir, $ubah['jenis_kelamin'] ?? $a?->jenis_kelamin);
                    @endphp
                    <div class="card-body space-y-3">
                        <div class="flex flex-wrap items-center gap-2">
                            <p class="font-medium text-slate-900">{{ $a ? $a->nama_lengkap : 'Anggota baru: '.($ubah['nama_lengkap'] ?? '-') }}</p>
                            @if(! $a)<span class="badge-brand">Tambah anggota keluarga</span>@endif
                            @if($u->laporan === 'meninggal')<span class="badge-bahaya">Dilaporkan meninggal {{ isset($u->data['tanggal_meninggal']) ? \Illuminate\Support\Carbon::parse($u->data['tanggal_meninggal'])->translatedFormat('d M Y') : '' }}</span>@endif
                            @if($u->laporan === 'pindah')<span class="badge-peringatan">Dilaporkan pindah domisili</span>@endif
                        </div>
                        @if($u->catatan)<p class="text-sm text-slate-600 bg-slate-50 rounded-lg px-3 py-2">“{{ $u->catatan }}”</p>@endif
                        @foreach($nikCek as $m)<p class="text-xs text-amber-700">{{ $m }}</p>@endforeach

                        <form method="POST" action="{{ route('admin.sensus.usulan.setujui', $u->id) }}" class="space-y-3">@csrf
                            @if($ubah || $kel)
                                <div class="table-wrap">
                                    <table class="table-base text-sm">
                                        <thead><tr><th class="w-8"></th><th>Kolom</th><th>Sekarang</th><th>Usulan warga</th></tr></thead>
                                        <tbody>
                                        @foreach($ubah + $kel as $k => $v)
                                            <tr>
                                                <td><input type="checkbox" name="kolom[]" value="{{ $k }}" checked></td>
                                                <td class="text-slate-600">{{ KolomSensus::label($k) }}{{ isset($kel[$k]) ? ' (seluruh keluarga)' : '' }}</td>
                                                <td class="text-slate-500">{{ $tampil($k, $a ? (isset($kel[$k]) ? $kepala : $a)?->{$k} : null) }}
                                                    @if($a && array_key_exists($k, $lama) && ! KolomSensus::sama($k, $a->{$k}, $lama[$k]))<span class="block text-xs text-amber-700">Diubah kantor setelah warga mengirim</span>@endif
                                                </td>
                                                <td>
                                                    @php $pil = KolomSensus::pilihan($k); @endphp
                                                    @if(! $bolehUbah)
                                                        <span class="font-medium text-slate-900">{{ $tampil($k, $v) }}</span>
                                                    @elseif($pil)
                                                        <select name="nilai[{{ $k }}]" class="input py-1 text-sm">@foreach($pil as $p)<option @selected($p === $v)>{{ $p }}</option>@endforeach</select>
                                                    @elseif(str_starts_with($k, 'tanggal_'))
                                                        <input type="date" name="nilai[{{ $k }}]" value="{{ $v }}" max="{{ now()->toDateString() }}" class="input py-1 text-sm">
                                                    @else
                                                        <input type="text" name="nilai[{{ $k }}]" value="{{ $v }}" class="input py-1 text-sm" maxlength="500">
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                        </tbody>
                                    </table>
                                </div>
                                <input type="hidden" name="kolom[]" value="__">
                            @endif
                            @if($bolehUbah && isset($mungkinSama[$u->id]))
                                <div class="alert alert-warning"><div>
                                    <p>Mungkin sudah terdaftar: <b>{{ implode(', ', $mungkinSama[$u->id]) }}</b>. Orang yang sama akan dilengkapi datanya, tidak dibuat dua kali.</p>
                                    <label class="mt-1 flex items-center gap-2"><input type="checkbox" name="orang_baru" value="1"> Ini orang baru, bukan orang di atas</label>
                                </div></div>
                            @endif
                            @if($bolehUbah)
                                <div class="flex gap-2">
                                    <button class="btn-primary btn-sm">Setujui</button>
                                    <button type="submit" form="tolak-{{ $u->id }}" class="btn-light btn-sm" onclick="return confirm('Tolak usulan ini?')"><i data-lucide="x"></i> Tolak</button>
                                    @if($u->laporan === 'pindah' && $a)
                                        <a href="{{ route('admin.atestasi.create', ['anggota' => $a->id]) }}" class="btn-ghost btn-sm">Buat atestasi</a>
                                    @endif
                                </div>
                            @endif
                        </form>
                        <form id="tolak-{{ $u->id }}" method="POST" action="{{ route('admin.sensus.usulan.tolak', $u->id) }}" class="hidden">@csrf</form>
                    </div>
                @endforeach
            </div>
        </div>
    @empty
        <div class="card card-body empty">Tidak ada usulan yang menunggu. Kirim link pembaruan data dari halaman Sensus.</div>
    @endforelse
</div>
@endsection
