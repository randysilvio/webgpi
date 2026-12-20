@extends('layouts.app')

@section('title', 'Sektor & Unit · '.$jemaat->nama_jemaat)

@section('content')
@php
    $maksS = \App\Models\SektorUnit::MAKS_KK_SEKTOR;
    $maksU = \App\Models\SektorUnit::MAKS_KK_UNIT;
    $kkTanpa = $tanpaSektor->count();
    $periksaKk = \App\Support\Hitungan::PERIKSA_BATAS_KK;
@endphp
<div class="page-head">
    <div>
        <h2 class="page-title">Sektor & Unit Pelayanan · {{ $jemaat->nama_jemaat }}</h2>
        <p class="page-sub">PP No. 1 Pasal 22–23: sektor dan unit pelayanan masing-masing dipimpin koordinator.@if($periksaKk) Sektor paling banyak {{ $maksS }} KK (± 3 unit), unit ± {{ $maksU }} KK.@endif Rapat sektor sekurang-kurangnya sekali setahun sebelum Persidangan/Rapat Kerja Jemaat.</p>
    </div>
    <div class="flex gap-2">
        @if($pilihJemaat)<a href="{{ route('admin.sektor.index') }}" class="btn-light"><i data-lucide="arrow-left"></i> Semua jemaat</a>@endif
        @if($bolehUbah && $asing->isNotEmpty())
            <form method="POST" action="{{ route('admin.sektor.sinkron', $jemaat) }}">@csrf<button class="btn-primary"><i data-lucide="refresh-cw"></i> Ambil dari data anggota</button></form>
        @endif
    </div>
</div>

<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-5">
    <div class="stat"><p class="stat-label">Sektor</p><p class="stat-value text-xl">{{ $sektor->count() }}</p></div>
    <div class="stat"><p class="stat-label">Unit</p><p class="stat-value text-xl">{{ $sektor->sum(fn ($s) => $s->unit->count()) }}</p></div>
    <div class="stat"><p class="stat-label">KK aktif</p><p class="stat-value text-xl">{{ number_format($totalKk) }}</p></div>
    <div class="stat"><p class="stat-label">KK belum bersektor</p><p class="stat-value text-xl {{ $kkTanpa ? 'text-amber-700' : '' }}">{{ $kkTanpa }}{{ $kkTanpa >= 300 ? '+' : '' }}</p></div>
</div>

@if($asing->isNotEmpty())
    <div class="alert alert-warning mb-4">
        Nama sektor di data anggota yang belum terdaftar: {{ $asing->map(fn ($kk, $n) => $n.' ('.$kk.' KK)')->implode(', ') }}.
        @if($bolehUbah) Tekan <b>Ambil dari data anggota</b> untuk mendaftarkannya sekaligus.@endif
    </div>
@endif

<div class="grid grid-cols-1 xl:grid-cols-3 gap-5">
    <div class="xl:col-span-2 space-y-4">
        @forelse($sektor as $s)
            @php
                $lewat = $periksaKk && $s->kk > $maksS;
                $rapatLama = ! $s->rapat_terakhir || $s->rapat_terakhir->year < now()->year;
            @endphp
            <div class="card" x-data="{ ubah: false }">
                <div class="card-body">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div>
                            <h3 class="font-semibold text-slate-900">{{ $s->nama }}
                                <span class="{{ $lewat ? 'badge-bahaya' : 'badge-netral' }} ml-1">{{ $s->kk }} KK · {{ $s->jiwa }} jiwa</span>
                                @if($lewat)<span class="text-xs text-red-700 ml-1">melebihi {{ $maksS }} KK — pertimbangkan pemekaran sektor</span>@endif
                            </h3>
                            <p class="text-sm text-slate-600">Koordinator: {{ $s->koordinator->nama_lengkap ?? 'belum ditetapkan' }}
                                · Rapat sektor: <span class="{{ $rapatLama ? 'text-amber-700' : '' }}">{{ $s->rapat_terakhir ? $s->rapat_terakhir->translatedFormat('d M Y') : 'belum tercatat' }}</span></p>
                        </div>
                        <div class="flex gap-1">
                            <a href="{{ route('admin.anggota-jemaat.index', ['jemaat_id' => $jemaat->id, 'sektor' => $s->nama]) }}" class="btn-ghost btn-sm" title="Lihat anggota"><i data-lucide="users"></i></a>
                            @if($bolehUbah)<button type="button" class="btn-ghost btn-sm" @click="ubah = ! ubah" title="Ubah"><i data-lucide="pencil"></i></button>@endif
                        </div>
                    </div>

                    @if($bolehUbah)
                        <form x-show="ubah" x-cloak method="POST" action="{{ route('admin.sektor.update', $s) }}" class="grid grid-cols-1 md:grid-cols-4 gap-2 mt-3">
                            @csrf @method('PUT')
                            <input name="nama" value="{{ $s->nama }}" class="input" required>
                            <select name="koordinator_id" class="input">
                                <option value="">— koordinator —</option>
                                @foreach($calonKoordinator as $a)<option value="{{ $a->id }}" @selected($s->koordinator_id === $a->id)>{{ $a->nama_lengkap }}{{ $a->sektor_pelayanan ? ' · '.$a->sektor_pelayanan : '' }}</option>@endforeach
                            </select>
                            <input type="date" name="rapat_terakhir" value="{{ optional($s->rapat_terakhir)->toDateString() }}" class="input" title="Tanggal rapat sektor terakhir">
                            <div class="flex gap-2"><button class="btn-primary btn-sm">Simpan</button></div>
                        </form>
                    @endif

                    <div class="table-wrap mt-3">
                        <table class="table-base">
                            <thead><tr><th>Unit</th><th>Koordinator</th><th class="text-right">KK</th><th class="text-right">Jiwa</th><th></th></tr></thead>
                            <tbody>
                                @foreach($s->unit as $u)
                                    <tr x-data="{ ubah: false }">
                                        <td>
                                            <span x-show="! ubah">{{ $u->nama }}</span>
                                            @if($bolehUbah)
                                                <form x-show="ubah" x-cloak method="POST" action="{{ route('admin.sektor.update', $u) }}" class="flex gap-1">
                                                    @csrf @method('PUT')
                                                    <input name="nama" value="{{ $u->nama }}" class="input" required>
                                                    <select name="koordinator_id" class="input">
                                                        <option value="">— koordinator —</option>
                                                        @foreach($calonKoordinator as $a)<option value="{{ $a->id }}" @selected($u->koordinator_id === $a->id)>{{ $a->nama_lengkap }}</option>@endforeach
                                                    </select>
                                                    <button class="btn-primary btn-sm">Simpan</button>
                                                </form>
                                            @endif
                                        </td>
                                        <td class="text-sm">{{ $u->koordinator->nama_lengkap ?? '–' }}</td>
                                        <td class="text-right {{ $periksaKk && $u->kk > $maksU ? 'text-red-700 font-semibold' : '' }}">{{ $u->kk }}</td>
                                        <td class="text-right">{{ $u->jiwa }}</td>
                                        <td class="text-right whitespace-nowrap">
                                            @if($bolehUbah)
                                                <button type="button" class="btn-ghost btn-sm" @click="ubah = ! ubah"><i data-lucide="pencil"></i></button>
                                                @if(! $u->kk && ! $u->jiwa)
                                                    <form method="POST" action="{{ route('admin.sektor.destroy', $u) }}" class="inline" onsubmit="return confirm('Hapus unit ini?')">@csrf @method('DELETE')<button class="btn-ghost btn-sm"><i data-lucide="trash-2"></i></button></form>
                                                @endif
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                                @if($s->tanpa_unit)
                                    <tr><td colspan="5" class="text-xs text-amber-700">{{ $s->tanpa_unit }} KK di sektor ini belum masuk unit.</td></tr>
                                @endif
                                @if($bolehUbah)
                                    <tr>
                                        <td colspan="5">
                                            <form method="POST" action="{{ route('admin.sektor.store', $jemaat) }}" class="flex gap-2">
                                                @csrf
                                                <input type="hidden" name="jenis" value="unit"><input type="hidden" name="induk_id" value="{{ $s->id }}">
                                                <input name="nama" class="input" placeholder="Nama unit baru" required>
                                                <button class="btn-light btn-sm"><i data-lucide="plus"></i> Unit</button>
                                            </form>
                                        </td>
                                    </tr>
                                @endif
                            </tbody>
                        </table>
                    </div>
                    @if($bolehUbah && ! $s->kk && ! $s->jiwa && $s->unit->isEmpty())
                        <form method="POST" action="{{ route('admin.sektor.destroy', $s) }}" class="mt-2" onsubmit="return confirm('Hapus sektor ini?')">@csrf @method('DELETE')<button class="text-xs text-red-700 hover:underline">Hapus sektor kosong</button></form>
                    @endif
                </div>
            </div>
        @empty
            <div class="card"><div class="card-body text-sm text-slate-500">Belum ada sektor terdaftar. Tambahkan di samping, atau tekan “Ambil dari data anggota” bila anggota sudah berisi nama sektor.</div></div>
        @endforelse
    </div>

    <div class="space-y-4">
        @if($bolehUbah)
            <form method="POST" action="{{ route('admin.sektor.store', $jemaat) }}" class="card">
                @csrf
                <input type="hidden" name="jenis" value="sektor">
                <div class="card-body space-y-2">
                    <h3 class="font-semibold text-slate-900">Tambah sektor</h3>
                    <input name="nama" class="input w-full" placeholder="mis. Sektor Betlehem" required>
                    @error('nama')<p class="field-error">{{ $message }}</p>@enderror
                    <button class="btn-primary btn-sm w-full"><i data-lucide="plus"></i> Tambah</button>
                </div>
            </form>
        @endif

        <div class="card">
            <div class="card-body">
                <h3 class="font-semibold text-slate-900 mb-1">KK belum bersektor</h3>
                @if($tanpaSektor->isEmpty())
                    <p class="text-sm text-slate-500">Semua KK aktif sudah masuk sektor.</p>
                @elseif($bolehUbah && $sektor->isNotEmpty())
                    <form method="POST" action="{{ route('admin.sektor.tempatkan', $jemaat) }}" x-data="{ semua: false }">
                        @csrf
                        <p class="hint mb-2">Centang KK lalu pilih tujuan; seluruh anggota keluarganya ikut dipindahkan.</p>
                        <label class="text-xs flex items-center gap-2 mb-1"><input type="checkbox" @change="semua = $event.target.checked; $root.querySelectorAll('.pilih-kk').forEach(c => c.checked = semua)"> Pilih semua</label>
                        <div class="max-h-80 overflow-y-auto border border-slate-200 rounded-lg divide-y divide-slate-100">
                            @foreach($tanpaSektor as $k)
                                <label class="flex items-start gap-2 p-2 text-sm">
                                    <input type="checkbox" name="kepala[]" value="{{ $k->id }}" class="pilih-kk mt-1">
                                    <span>{{ $k->nama_lengkap }}<span class="block text-xs text-slate-500">{{ \Illuminate\Support\Str::limit($k->alamat_lengkap, 50) }}</span></span>
                                </label>
                            @endforeach
                        </div>
                        <select name="tujuan" class="input w-full mt-2" required>
                            <option value="">— tempatkan ke —</option>
                            @foreach($sektor as $s)
                                <option value="{{ $s->id }}">{{ $s->nama }} ({{ $s->kk }} KK)</option>
                                @foreach($s->unit as $u)<option value="{{ $u->id }}">&nbsp;&nbsp;{{ $s->nama }} / {{ $u->nama }} ({{ $u->kk }} KK)</option>@endforeach
                            @endforeach
                        </select>
                        @error('kepala')<p class="field-error">{{ $message }}</p>@enderror
                        <button class="btn-primary btn-sm w-full mt-2">Tempatkan</button>
                    </form>
                @else
                    <ul class="text-sm space-y-1 max-h-80 overflow-y-auto">
                        @foreach($tanpaSektor as $k)<li>{{ $k->nama_lengkap }}</li>@endforeach
                    </ul>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
