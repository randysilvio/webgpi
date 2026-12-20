@extends('layouts.app')

@section('title', 'Pemeriksaan BPP · '.$p->nama_wilayah)

@section('content')
@php
    $rp = fn ($n) => $n === null ? '–' : 'Rp '.number_format($n, 0, ',', '.');
@endphp
<div class="page-head">
    <div>
        <h2 class="page-title">Pemeriksaan BPP · {{ $p->nama_wilayah }} <span class="{{ $p->kelas }} align-middle">{{ $p->status }}</span></h2>
        <p class="page-sub">{{ \App\Models\PemeriksaanBpp::ALASAN[$p->alasan] ?? '' }} · periode {{ $p->periode_dari->translatedFormat('d M Y') }} – {{ $p->periode_sampai->translatedFormat('d M Y') }}</p>
    </div>
    <div class="flex gap-2">
        <a href="{{ route('admin.bpp.cetak', $p) }}" target="_blank" class="btn-light"><i data-lucide="printer"></i> Cetak berita acara</a>
        <a href="{{ route('admin.bpp.index') }}" class="btn-light"><i data-lucide="arrow-left"></i></a>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-4 mb-5">
    <div class="stat"><p class="stat-label">Saldo buku kas (sistem)</p><p class="stat-value text-xl">{{ $rp($p->saldo_buku) }}</p></div>
    <div class="stat"><p class="stat-label">Kas fisik (hasil hitung BPP)</p><p class="stat-value text-xl">{{ $rp($p->kas_fisik) }}</p></div>
    <div class="stat"><p class="stat-label">Selisih</p><p class="stat-value text-xl {{ $p->selisih ? 'text-red-700' : '' }}">{{ $p->selisih === null ? '–' : $rp($p->selisih) }}</p></div>
</div>

<div class="grid grid-cols-1 xl:grid-cols-2 gap-5">
    <div>
        @if($bolehUbah)
            <form method="POST" action="{{ route('admin.bpp.update', $p) }}" class="card">
                @csrf @method('PUT')
                <div class="card-body space-y-3">
                    <h3 class="font-semibold text-slate-900">Hasil pemeriksaan</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <div><label class="label">Nomor surat tugas BPP</label><input name="nomor_surat_tugas" value="{{ $p->nomor_surat_tugas }}" class="input w-full"></div>
                        <div><label class="label">Tanggal pemeriksaan</label><input type="date" name="tanggal_periksa" value="{{ optional($p->tanggal_periksa)->toDateString() }}" class="input w-full">@error('tanggal_periksa')<p class="field-error">{{ $message }}</p>@enderror</div>
                    </div>
                    <div><label class="label">Pemeriksa (anggota BPP)</label><input name="pemeriksa" value="{{ $p->pemeriksa }}" class="input w-full">@error('pemeriksa')<p class="field-error">{{ $message }}</p>@enderror</div>
                    <div><label class="label">Kas fisik pada akhir periode (Rp)</label><input type="number" step="1" min="0" name="kas_fisik" value="{{ $p->kas_fisik !== null ? (int) $p->kas_fisik : '' }}" class="input w-full"></div>
                    <div><label class="label">Kesimpulan</label><textarea name="kesimpulan" rows="6" class="input w-full">{{ $p->kesimpulan }}</textarea>@error('kesimpulan')<p class="field-error">{{ $message }}</p>@enderror</div>
                </div>
                <div class="px-6 py-4 border-t border-slate-200 flex flex-wrap justify-between gap-2">
                    @if(! $p->disampaikan_pada)<button form="hapus-bpp" class="text-xs text-red-700 hover:underline" onclick="return confirm('Hapus pemeriksaan ini?')">Hapus</button>@else<span></span>@endif
                    <div class="flex gap-2">
                        <button name="aksi" value="simpan" class="btn-light"><i data-lucide="save"></i> Simpan</button>
                        @if(! $p->disampaikan_pada)<button name="aksi" value="sampaikan" class="btn-primary"><i data-lucide="send"></i> Sampaikan ke pimpinan</button>@endif
                    </div>
                </div>
            </form>
            <form id="hapus-bpp" method="POST" action="{{ route('admin.bpp.destroy', $p) }}" class="hidden">@csrf @method('DELETE')</form>
        @else
            <div class="card"><div class="card-body text-sm space-y-2">
                <p><b>Tanggal periksa:</b> {{ optional($p->tanggal_periksa)->translatedFormat('d F Y') ?? '–' }}</p>
                <p><b>Pemeriksa:</b> {{ $p->pemeriksa ?: '–' }}</p>
                <p class="whitespace-pre-line"><b>Kesimpulan:</b> {{ $p->kesimpulan ?: '–' }}</p>
            </div></div>
        @endif
    </div>

    <div class="card">
        <div class="card-body">
            <h3 class="font-semibold text-slate-900 mb-3">Temuan & tindak lanjut</h3>
            @foreach($p->temuan as $i => $t)
                <div class="border border-slate-200 rounded-lg p-3 mb-3" x-data="{ buka: false }">
                    <div class="flex justify-between gap-2">
                        <div class="text-sm"><b>{{ $i + 1 }}.</b> {{ $t->uraian }}@if($t->nilai)<span class="text-red-700"> · {{ $rp($t->nilai) }}</span>@endif
                            @if($t->rekomendasi)<div class="text-xs text-slate-600 mt-1">Rekomendasi: {{ $t->rekomendasi }}</div>@endif
                            @if($t->tanggapan)<div class="text-xs text-emerald-800 mt-1">Tindak lanjut: {{ $t->tanggapan }}</div>@endif
                        </div>
                        <div class="text-right whitespace-nowrap">
                            <span class="{{ \App\Models\TemuanBpp::STATUS[$t->status] }}">{{ $t->status }}</span>
                            @if(\App\Support\Akses::bolehUbah('bpp'))<button type="button" class="btn-ghost btn-sm" @click="buka = ! buka"><i data-lucide="pencil"></i></button>@endif
                        </div>
                    </div>
                    @if(\App\Support\Akses::bolehUbah('bpp'))
                        <form x-show="buka" x-cloak method="POST" action="{{ route('admin.bpp.tindak-lanjut', [$p, $t]) }}" class="mt-2 space-y-2">
                            @csrf
                            <select name="status" class="input w-full">@foreach(array_keys(\App\Models\TemuanBpp::STATUS) as $s)<option @selected($t->status === $s)>{{ $s }}</option>@endforeach</select>
                            <textarea name="tanggapan" rows="2" class="input w-full" placeholder="Tindak lanjut yang sudah dilakukan">{{ $t->tanggapan }}</textarea>
                            <div class="flex justify-between">
                                @if($bolehUbah && ! $p->disampaikan_pada)<button name="aksi" value="hapus" class="text-xs text-red-700">Hapus temuan</button>@else<span></span>@endif
                                <button class="btn-primary btn-sm">Simpan</button>
                            </div>
                        </form>
                    @endif
                </div>
            @endforeach
            @if($p->temuan->isEmpty())<p class="text-sm text-slate-400 mb-3">Tidak ada temuan.</p>@endif

            @if($bolehUbah)
                <form method="POST" action="{{ route('admin.bpp.temuan', $p) }}" class="space-y-2 border-t border-slate-200 pt-3">
                    @csrf
                    <textarea name="uraian" rows="2" class="input w-full" placeholder="Uraian temuan" required></textarea>
                    <div class="grid grid-cols-3 gap-2">
                        <input name="rekomendasi" class="input col-span-2" placeholder="Rekomendasi">
                        <input type="number" name="nilai" min="0" class="input" placeholder="Nilai (Rp)">
                    </div>
                    <button class="btn-light btn-sm"><i data-lucide="plus"></i> Tambah temuan</button>
                </form>
            @endif
        </div>
    </div>
</div>
@endsection
