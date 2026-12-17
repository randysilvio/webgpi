@extends('layouts.app')

@section('title', 'Disiplin Gereja · '.$d->nama)

@section('content')
<div class="page-head">
    <div>
        <h2 class="page-title">{{ $d->nama }} <span class="{{ $d->kelas }} align-middle">{{ $d->label }}</span></h2>
        <p class="page-sub">{{ $d->subjek === 'pegawai' ? 'Pegawai gereja' : 'Anggota jemaat' }} · {{ $d->jemaat->nama_jemaat ?? '' }} {{ $d->klasis ? '· '.$d->klasis->nama_klasis : '' }}</p>
    </div>
    <div class="flex gap-2">
        <a href="{{ route('admin.disiplin.cetak', $d) }}" target="_blank" class="btn-light"><i data-lucide="printer"></i> Cetak keputusan</a>
        <a href="{{ route('admin.disiplin.index') }}" class="btn-light"><i data-lucide="arrow-left"></i> Kembali</a>
    </div>
</div>

@if($d->subjek === 'pegawai' && $d->berjalan)
    <div class="alert alert-warning mb-4">Selama permasalahan belum terselesaikan, pegawai ini dilarang berfungsi pada jabatannya (PK 1 Pasal 6 ayat 2d).</div>
@endif
@if($d->berjalan && $d->sisa_hari !== null && $d->sisa_hari < 0)
    <div class="alert alert-warning mb-4">Tenggang waktu sudah berakhir {{ abs($d->sisa_hari) }} hari lalu. Evaluasi: pulihkan bila sudah tampak perubahan, atau perpanjang (Pasal 4 ayat 3).</div>
@endif

{{-- Tindakan yang menunggu pengguna ini: satu formulir, dua tombol. --}}
@if($bolehMpk || $bolehMps)
    <form method="POST" action="{{ route('admin.disiplin.putuskan', $d) }}" class="card mb-5 border-amber-300" x-data="{ tolak: false }">
        @csrf
        <div class="card-body">
            <h3 class="font-semibold text-slate-900 mb-1">{{ $bolehMpk ? 'Keputusan MPK' : 'Keputusan MPS' }}</h3>
            <p class="text-sm text-slate-600 mb-3">{{ $bolehMpk ? 'Terima keputusan Majelis Jemaat (diteruskan ke MPS) atau tolak.' : 'Kukuhkan atau batalkan tindakan disiplin ini.' }}</p>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                <input type="text" name="nomor" class="input" placeholder="Nomor keputusan (opsional)">
                <input type="text" name="catatan" class="input md:col-span-2" :required="tolak" placeholder="Catatan / alasan (wajib bila menolak)">
            </div>
            <div class="flex gap-2 mt-3">
                <button name="keputusan" value="terima" class="btn-primary" @click="tolak = false"><i data-lucide="check"></i> {{ $bolehMpk ? 'Terima' : 'Kukuhkan' }}</button>
                <button name="keputusan" value="tolak" class="btn-light" @click="tolak = true"><i data-lucide="x"></i> {{ $bolehMpk ? 'Tolak' : 'Batalkan' }}</button>
            </div>
        </div>
    </form>
@endif

<div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
    <div class="lg:col-span-2 space-y-5">
        <div class="card">
            <div class="card-body">
                <dl class="grid grid-cols-2 md:grid-cols-4 gap-4 text-sm">
                    <div><dt class="text-xs text-slate-500">Pelanggaran</dt><dd class="font-medium">{{ \App\Models\DisiplinGereja::PELANGGARAN[$d->pelanggaran] ?? $d->pelanggaran }}</dd></div>
                    <div><dt class="text-xs text-slate-500">Didengar</dt><dd class="font-medium">{{ optional($d->didengar_pada)->translatedFormat('d M Y') ?? '–' }}</dd></div>
                    <div><dt class="text-xs text-slate-500">Keputusan</dt><dd class="font-medium">{{ $d->tanggal_keputusan->translatedFormat('d M Y') }}<div class="text-xs text-slate-500">{{ $d->nomor_keputusan }}</div></dd></div>
                    <div><dt class="text-xs text-slate-500">Masa</dt><dd class="font-medium">{{ $d->mulai->translatedFormat('d M Y') }} – {{ $d->selesai->translatedFormat('d M Y') }}</dd></div>
                </dl>
                <h4 class="text-xs font-semibold text-slate-500 mt-5 mb-1">Bentuk tindakan</h4>
                <ul class="text-sm list-disc pl-5 space-y-0.5">
                    @foreach($d->uraian_bentuk as $b)<li>{{ $b }}</li>@endforeach
                </ul>
                <h4 class="text-xs font-semibold text-slate-500 mt-5 mb-1">Pertimbangan</h4>
                <p class="text-sm text-slate-700 whitespace-pre-line">{{ $d->pertimbangan }}</p>
            </div>
        </div>

        @if($d->subjek === 'anggota')
            <div class="card">
                <div class="card-body">
                    <div class="flex items-center justify-between mb-3">
                        <h3 class="font-semibold text-slate-900">Penggembalaan (Jurnal Pastoral)</h3>
                        @if($bolehTulisJurnal)
                            <a href="{{ route('admin.jurnal.create', ['anggota' => $d->anggota_jemaat_id]) }}" class="btn-primary btn-sm"><i data-lucide="notebook-pen"></i> Catat penggembalaan</a>
                        @endif
                    </div>
                    <p class="hint mb-3">Selama masa disiplin yang bersangkutan tetap mendapat penggembalaan (Pasal 4 ayat 4). Isi catatan rahasia hanya terbaca oleh pendeta jemaat.</p>
                    @forelse($jurnal as $j)
                        <div class="border-t border-slate-100 py-2 text-sm flex justify-between gap-3">
                            <div>
                                <span class="font-medium">{{ $j->tanggal_kegiatan->translatedFormat('d M Y') }}</span> · {{ $j->kategori }}
                                @if($j->bolehDibaca())<div class="text-slate-600">{{ \Illuminate\Support\Str::limit($j->konteks_situasi, 140) }}</div>@endif
                            </div>
                            @if($j->bolehDibaca())<a href="{{ route('admin.jurnal.show', $j) }}" class="btn-ghost btn-sm"><i data-lucide="eye"></i></a>@endif
                        </div>
                    @empty
                        <p class="text-sm text-slate-400">Belum ada catatan penggembalaan untuk anggota ini.</p>
                    @endforelse
                </div>
            </div>
        @endif
    </div>

    <div class="space-y-5">
        @if($bolehKelola && $d->berjalan)
            <div class="card" x-data="{ mode: null }">
                <div class="card-body space-y-3">
                    <h3 class="font-semibold text-slate-900">Evaluasi</h3>
                    <div class="flex gap-2">
                        <button type="button" class="btn-light btn-sm" @click="mode = 'pulih'"><i data-lucide="heart-handshake"></i> Pulihkan</button>
                        <button type="button" class="btn-light btn-sm" @click="mode = 'panjang'"><i data-lucide="calendar-plus"></i> Perpanjang</button>
                    </div>
                    <form x-show="mode === 'pulih'" x-cloak method="POST" action="{{ route('admin.disiplin.pulihkan', $d) }}" class="space-y-2">
                        @csrf
                        <textarea name="catatan" rows="2" class="input w-full" required placeholder="Perubahan yang tampak / dasar pemulihan"></textarea>
                        <button class="btn-primary btn-sm w-full">Nyatakan dipulihkan</button>
                    </form>
                    <form x-show="mode === 'panjang'" x-cloak method="POST" action="{{ route('admin.disiplin.perpanjang', $d) }}" class="space-y-2">
                        @csrf
                        <select name="lama_bulan" class="input w-full">
                            @foreach([3, 6, 12, 24, 36] as $b)<option value="{{ $b }}">{{ $b }} bulan</option>@endforeach
                        </select>
                        <textarea name="catatan" rows="2" class="input w-full" required placeholder="Alasan perpanjangan"></textarea>
                        <button class="btn-primary btn-sm w-full">Perpanjang</button>
                    </form>
                </div>
            </div>
        @endif

        <div class="card">
            <div class="card-body">
                <h3 class="font-semibold text-slate-900 mb-2">Riwayat</h3>
                <ol class="text-sm space-y-2">
                    @foreach(array_reverse((array) $d->riwayat) as $r)
                        <li class="border-l-2 border-slate-200 pl-3">
                            <div class="font-medium">{{ $r['aksi'] }}</div>
                            <div class="text-xs text-slate-500">{{ \Carbon\Carbon::parse($r['pada'])->translatedFormat('d M Y H:i') }} · {{ $r['oleh'] ?? '' }}</div>
                            @if(! empty($r['ket']))<div class="text-xs text-slate-600">{{ $r['ket'] }}</div>@endif
                        </li>
                    @endforeach
                </ol>
                @if($bolehHapus)
                    <form method="POST" action="{{ route('admin.disiplin.destroy', $d) }}" onsubmit="return confirm('Hapus catatan ini? Gunakan hanya untuk salah input.')" class="mt-4">
                        @csrf @method('DELETE')
                        <button class="text-xs text-red-700 hover:underline">Hapus (salah input)</button>
                    </form>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
