@extends('layouts.app')

@section('title', 'Rencana Anggaran')

@section('content')
@php
    $rp = fn ($n) => 'Rp '.number_format((float) $n, 0, ',', '.');
    $realPendapatan = $anggarans->where('mataAnggaran.jenis', 'Pendapatan')->sum('jumlah_realisasi');
    $realBelanja = $anggarans->where('mataAnggaran.jenis', 'Belanja')->sum('jumlah_realisasi');
    $bukuKlasis = ! empty($buku['klasis_id']);
    $adaPos = $anggarans->isNotEmpty();
    $grup = $anggarans->groupBy(fn ($a) => \App\Models\MataAnggaran::labelKelompok($a->mataAnggaran->kode, $namaJudul));
@endphp

<div class="page-head">
    <div>
        <h2 class="page-title">Rencana Anggaran {{ $tahun }} · {{ \App\Support\BukuKas::nama($buku) }}</h2>
        <p class="page-sub">APB disusun {{ $bukuKlasis ? 'MPK, ditetapkan Rakersis, lalu disahkan MPS' : 'MPS dan ditetapkan persidangan/rapat kerja' }} (PP No. 5 Pasal 2).</p>
    </div>
    <div class="flex flex-wrap gap-2 items-center">
        <form method="GET" class="flex gap-2">
            @if($pilihanBuku = \App\Support\BukuKas::pilihan())
                <select name="klasis_id" onchange="this.form.submit()" class="input w-48">
                    @foreach($pilihanBuku as $id => $nama)
                        <option value="{{ $id }}" @selected((string) request('klasis_id') === (string) $id)>{{ $nama }}</option>
                    @endforeach
                </select>
            @endif
            <select name="tahun" onchange="this.form.submit()" class="input w-28">
                @for($i = now()->year + 1; $i >= now()->year - 5; $i--)
                    <option value="{{ $i }}" @selected($tahun == $i)>{{ $i }}</option>
                @endfor
            </select>
        </form>
        @if($bisaMengubah)
            <a href="{{ route('admin.perbendaharaan.anggaran.create', ['tahun' => $tahun]) }}" class="btn-primary">
                <i data-lucide="pencil"></i> {{ $adaPos ? 'Ubah anggaran '.$tahun : 'Susun anggaran '.$tahun }}
            </a>
        @endif
        <a href="{{ route('admin.perbendaharaan.laporan.realisasi', array_filter(['tahun' => $tahun, 'klasis_id' => request('klasis_id')])) }}" class="btn-light"><i data-lucide="file-text"></i> Laporan realisasi</a>
    </div>
</div>

@if($menunggu->isNotEmpty())
    <div class="card mb-5 overflow-hidden">
        <div class="px-5 py-3 border-b border-slate-200 bg-amber-50/60 text-sm font-semibold text-slate-800 flex items-center gap-2"><i data-lucide="inbox"></i> APB Klasis menunggu pengesahan MPS</div>
        <ul class="divide-y divide-slate-100">
            @foreach($menunggu as $m)
                <li class="px-5 py-3 flex flex-col md:flex-row md:items-center gap-2" x-data="{ balik: false }">
                    <div class="flex-1 text-sm">
                        <span class="font-medium text-slate-900">Klasis {{ preg_replace('/^Klasis\s+/i', '', $m->klasis->nama_klasis ?? '-') }} · {{ $m->tahun }}</span>
                        <span class="text-xs text-slate-500 block">Diajukan {{ $m->diajukan_pada?->translatedFormat('d M Y') }} · {{ $m->dasar }}</span>
                    </div>
                    <div class="flex flex-wrap gap-2 items-start">
                        <a href="{{ route('admin.perbendaharaan.laporan.realisasi', ['klasis_id' => $m->klasis_id, 'tahun' => $m->tahun]) }}" class="btn-light btn-sm"><i data-lucide="eye"></i> Periksa</a>
                        <form method="POST" action="{{ route('admin.perbendaharaan.anggaran.putuskan') }}" onsubmit="return confirm('Sahkan APB ini?')">
                            @csrf
                            <input type="hidden" name="klasis_id" value="{{ $m->klasis_id }}"><input type="hidden" name="tahun" value="{{ $m->tahun }}"><input type="hidden" name="aksi" value="sahkan">
                            <button class="btn-primary btn-sm"><i data-lucide="badge-check"></i> Sahkan</button>
                        </form>
                        <button type="button" class="btn-ghost btn-sm" @click="balik = !balik">Kembalikan</button>
                        <form x-show="balik" x-cloak method="POST" action="{{ route('admin.perbendaharaan.anggaran.putuskan') }}" class="flex gap-2 w-full md:w-auto">
                            @csrf
                            <input type="hidden" name="klasis_id" value="{{ $m->klasis_id }}"><input type="hidden" name="tahun" value="{{ $m->tahun }}"><input type="hidden" name="aksi" value="kembalikan">
                            <input type="text" name="catatan" required maxlength="1000" class="input" placeholder="Catatan perbaikan">
                            <button class="btn-light btn-sm">Kirim</button>
                        </form>
                    </div>
                </li>
            @endforeach
        </ul>
    </div>
@endif

{{-- Status pengesahan APB --}}
<div class="card card-body mb-5" x-data="{ ajukan: false }">
    <div class="flex flex-col md:flex-row md:items-center gap-3">
        <div class="flex-1">
            <p class="text-sm text-slate-700">Status APB {{ $tahun }}: <span class="{{ $pengesahan->kelas }}">{{ $pengesahan->label }}</span></p>
            <p class="text-xs text-slate-500 mt-1">
                @if($pengesahan->status === 'Disahkan')
                    {{ $bukuKlasis ? 'Disahkan MPS' : 'Ditetapkan' }} {{ $pengesahan->diputuskan_pada?->translatedFormat('d F Y') }}@if($pengesahan->dasar) · Dasar: {{ $pengesahan->dasar }}@endif
                @elseif($pengesahan->status === 'Diajukan')
                    Diajukan {{ $pengesahan->diajukan_pada?->translatedFormat('d F Y') }} · menunggu keputusan Majelis Pekerja Sinode.
                @elseif($pengesahan->status === 'Dikembalikan')
                    Catatan MPS: {{ $pengesahan->catatan }}
                @else
                    Selama APB belum disahkan, pelaksanaan mengikuti APB tahun lalu; lewat 2 bulan, APB yang ditetapkan dapat dilaksanakan (Pasal 2 ayat 6–7).
                @endif
                @if($pengesahan->status === 'Draft' && $pengesahan->catatan) <span class="block">Perubahan terakhir: {{ $pengesahan->catatan }}</span>@endif
            </p>
        </div>
        @if($bisaMengubah && $adaPos && in_array($pengesahan->status, ['Draft', 'Dikembalikan'], true) && \App\Models\PengesahanApb::tersedia())
            <button type="button" class="btn-primary" @click="ajukan = !ajukan"><i data-lucide="send"></i> {{ $bukuKlasis ? 'Ajukan ke MPS' : 'Catat penetapan' }}</button>
        @endif
        @if(! empty($pengesahan->riwayat))
            <button type="button" class="btn-ghost btn-sm" @click="$refs.riwayatApb.showModal()">Riwayat</button>
        @endif
    </div>
    @if($bisaMengubah)
        <form x-show="ajukan" x-cloak method="POST" action="{{ route('admin.perbendaharaan.anggaran.ajukan') }}" class="mt-4 pt-4 border-t border-slate-100 grid gap-3 sm:grid-cols-[1fr_auto] sm:items-end">
            @csrf
            <input type="hidden" name="tahun" value="{{ $tahun }}">
            <div>
                <label class="label">Dasar penetapan</label>
                <input type="text" name="dasar" required minlength="5" maxlength="255" class="input" value="{{ old('dasar', $pengesahan->dasar) }}"
                       placeholder="{{ $bukuKlasis ? 'Mis. Keputusan Rapat Kerja Klasis tanggal ...' : 'Mis. Keputusan Rapat Kerja MPS tanggal ...' }}">
                @error('dasar') <p class="field-error">{{ $message }}</p> @enderror
            </div>
            <button class="btn-primary">{{ $bukuKlasis ? 'Kirim ke MPS' : 'Simpan penetapan' }}</button>
        </form>
    @endif
    @if(! empty($pengesahan->riwayat))
        <dialog x-ref="riwayatApb" class="rounded-2xl p-0 w-full max-w-lg backdrop:bg-slate-900/40">
            <div class="p-6">
                <div class="flex items-center justify-between"><p class="font-semibold text-slate-900">Riwayat APB {{ $tahun }}</p>
                    <button type="button" class="btn-ghost btn-sm" @click="$refs.riwayatApb.close()" aria-label="Tutup"><i data-lucide="x"></i></button></div>
                <ul class="mt-4 divide-y divide-slate-100 text-sm">
                    @foreach(array_reverse($pengesahan->riwayat) as $r)
                        <li class="py-2"><span class="font-medium">{{ $r['aksi'] }}</span> <span class="text-xs text-slate-500">· {{ $r['oleh'] ?? '-' }} · {{ \Carbon\Carbon::parse($r['pada'])->translatedFormat('d M Y H:i') }}</span>
                            @if(! empty($r['keterangan']))<p class="text-xs text-slate-600">{{ $r['keterangan'] }}</p>@endif</li>
                    @endforeach
                </ul>
            </div>
        </dialog>
    @endif
</div>

<div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-5">
    <div class="card card-body">
        <div class="text-sm text-slate-500">Pendapatan</div>
        <div class="text-xl font-bold text-emerald-700">{{ $rp($realPendapatan) }}</div>
        <div class="text-xs text-slate-500">dari target {{ $rp($totalPendapatan) }}</div>
    </div>
    <div class="card card-body">
        <div class="text-sm text-slate-500">Belanja</div>
        <div class="text-xl font-bold text-red-700">{{ $rp($realBelanja) }}</div>
        <div class="text-xs text-slate-500">dari pagu {{ $rp($totalBelanja) }}</div>
    </div>
    <div class="card card-body">
        <div class="text-sm text-slate-500">Selisih (realisasi tahun ini)</div>
        <div class="text-xl font-bold {{ $realPendapatan - $realBelanja < 0 ? 'text-red-700' : 'text-slate-900' }}">{{ $rp($realPendapatan - $realBelanja) }}</div>
        <div class="text-xs text-slate-500">rencana {{ $rp($totalPendapatan - $totalBelanja) }}</div>
    </div>
</div>

<div class="card overflow-hidden">
    <div class="overflow-x-auto">
        <table class="table-base">
            <thead>
                <tr>
                    <th>Ayat / Pasal</th>
                    <th class="text-right">Target</th>
                    <th class="text-right">Realisasi</th>
                    <th class="w-48">Capaian</th>
                    @if($bisaMengubah)<th></th>@endif
                </tr>
            </thead>
            <tbody>
                @forelse($grup as $judulGrup => $daftar)
                    <tr class="bg-slate-50/70"><td colspan="{{ $bisaMengubah ? 5 : 4 }}" class="!py-2 text-xs font-semibold uppercase tracking-wide text-slate-600">{{ $judulGrup }}</td></tr>
                    @foreach($daftar as $ang)
                        @php
                            $pendapatan = $ang->mataAnggaran->jenis === 'Pendapatan';
                            $pm = (bool) ($ang->pro_memori ?? false);
                            $persen = $ang->jumlah_target > 0 ? $ang->jumlah_realisasi / $ang->jumlah_target * 100 : null;
                            $lebih = ! $pendapatan && $persen !== null && $persen > 100;
                        @endphp
                        <tr>
                            <td>
                                <div class="font-medium text-slate-900">{{ $ang->mataAnggaran->nama_mata_anggaran }}</div>
                                <div class="text-xs text-slate-500 font-mono">{{ $ang->mataAnggaran->kode }}
                                    <span class="{{ $pendapatan ? 'badge-sukses' : 'badge-bahaya' }} ml-1">{{ $pendapatan ? 'Ayat' : 'Pasal' }}</span>
                                </div>
                                @if($ang->catatan)<div class="text-xs text-slate-500 mt-0.5">{{ $ang->catatan }}</div>@endif
                            </td>
                            <td class="text-right font-mono whitespace-nowrap">{{ $pm ? 'PM' : number_format($ang->jumlah_target, 0, ',', '.') }}</td>
                            <td class="text-right font-mono whitespace-nowrap">{{ number_format($ang->jumlah_realisasi, 0, ',', '.') }}</td>
                            <td>
                                @if($persen === null)
                                    <span class="text-xs text-slate-400">–</span>
                                @else
                                    <div class="flex items-center gap-2">
                                        <div class="flex-1 h-2 rounded-full bg-slate-100 overflow-hidden">
                                            <div class="h-full {{ $pendapatan ? 'bg-emerald-500' : ($lebih ? 'bg-red-500' : 'bg-amber-500') }}" style="width: {{ min(100, round($persen)) }}%"></div>
                                        </div>
                                        <span class="text-xs w-12 text-right {{ $lebih ? 'text-red-600 font-semibold' : 'text-slate-600' }}" @if($lebih) title="Melampaui anggaran: perlu perubahan anggaran (PP No. 5 Pasal 3 ayat 4)" @endif>{{ round($persen) }}%</span>
                                    </div>
                                @endif
                            </td>
                            @if($bisaMengubah)
                                <td class="text-right">
                                    @if($ang->jumlah_realisasi == 0)
                                        <form action="{{ route('admin.perbendaharaan.anggaran.destroy', $ang->id) }}" method="POST" onsubmit="return confirm('Hapus pos anggaran ini?');">
                                            @csrf @method('DELETE')
                                            <button class="btn-ghost btn-sm text-rose-600" title="Hapus pos"><i data-lucide="trash-2"></i></button>
                                        </form>
                                    @endif
                                </td>
                            @endif
                        </tr>
                    @endforeach
                @empty
                    <tr>
                        <td colspan="5" class="py-12 text-center text-slate-500">
                            Belum ada rencana anggaran untuk tahun {{ $tahun }}.
                            @if($bisaMengubah)
                                <div class="mt-3"><a href="{{ route('admin.perbendaharaan.anggaran.create', ['tahun' => $tahun]) }}" class="btn-primary btn-sm">Susun sekarang</a></div>
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
