@extends('layouts.app')

@section('title', 'Log Aktivitas')

@section('content')
<div class="page-head">
    <div>
        <h2 class="page-title">Log Aktivitas</h2>
        <p class="page-sub">Siapa masuk dan mengubah apa. Catatan disimpan {{ \App\Support\Aktivitas::SIMPAN_BULAN }} bulan dan tidak dapat diubah.</p>
    </div>
</div>

@if(! $log)
    <div class="card card-body text-sm text-slate-700">Log belum aktif. Jalankan <code>php artisan migrate --force</code> di server.</div>
@else
<div class="card overflow-hidden">
    <form method="GET" class="grid grid-cols-2 lg:grid-cols-12 gap-3 items-end p-4 border-b border-slate-200">
        <div class="col-span-2 lg:col-span-3">
            <label class="label" for="cari">Akun atau nama data</label>
            <input type="search" id="cari" name="cari" value="{{ $saring['cari'] }}" placeholder="Nama, email, atau data" class="input">
        </div>
        <div class="lg:col-span-2">
            <label class="label" for="aksi">Kegiatan</label>
            <select id="aksi" name="aksi" class="input">
                <option value="">Semua</option>
                @foreach(\App\Support\Aktivitas::AKSI as $kode => [$label])
                    <option value="{{ $kode }}" @selected($saring['aksi'] === $kode)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="lg:col-span-2">
            <label class="label" for="bagian">Bagian</label>
            <select id="bagian" name="bagian" class="input">
                <option value="">Semua</option>
                @foreach($bagian as $b)
                    <option value="{{ $b }}" @selected($saring['bagian'] === $b)>{{ $b }}</option>
                @endforeach
            </select>
        </div>
        <div class="lg:col-span-2">
            <label class="label" for="dari">Dari tanggal</label>
            <input type="date" id="dari" name="dari" value="{{ $saring['dari'] }}" class="input">
        </div>
        <div class="lg:col-span-2">
            <label class="label" for="sampai">Sampai tanggal</label>
            <input type="date" id="sampai" name="sampai" value="{{ $saring['sampai'] }}" class="input">
        </div>
        <button class="btn-light col-span-2 lg:col-span-1 justify-center">Cari</button>
    </form>

    <div class="overflow-x-auto">
        <table class="table-base">
            <thead class="hidden sm:table-header-group">
                <tr><th>Waktu</th><th>Akun</th><th>Kegiatan</th><th>Data</th></tr>
            </thead>
            <tbody>
                @forelse($log as $l)
                    @php([$label, $kelas] = \App\Support\Aktivitas::AKSI[$l->aksi] ?? [$l->aksi, 'badge-netral'])
                    <tr class="block sm:table-row py-3 sm:py-0 border-b sm:border-b-0 border-slate-200">
                        <td class="block sm:table-cell !py-0 sm:!py-2.5 !border-b-0 sm:!border-b whitespace-nowrap">
                            <div class="text-xs sm:text-sm text-slate-500 sm:text-slate-900">{{ $l->created_at->translatedFormat('d M Y') }}<span class="sm:hidden">, {{ $l->created_at->format('H.i') }}</span></div>
                            <div class="hidden sm:block text-xs text-slate-500">{{ $l->created_at->format('H.i') }}</div>
                        </td>
                        <td class="block sm:table-cell !py-0 sm:!py-2.5 !border-b-0 sm:!border-b">
                            <div class="font-medium text-slate-900">{{ $l->nama_akun }}</div>
                            @if($l->user)<div class="text-xs text-slate-500">{{ $l->user->email }}</div>@endif
                            @if($l->penyamar_id)<div class="text-xs text-amber-700">Dipakai oleh {{ $l->penyamar->name ?? 'Super Admin' }}</div>@endif
                        </td>
                        <td class="block sm:table-cell !py-1 sm:!py-2.5 !border-b-0 sm:!border-b whitespace-nowrap"><span class="{{ $kelas }}">{{ $label }}</span></td>
                        <td class="block sm:table-cell !py-0 sm:!py-2.5 !border-b-0 sm:!border-b">
                            @if($l->bagian)<div class="text-slate-900"><span class="font-medium">{{ $l->bagian }}</span>{{ $l->keterangan ? ': '.$l->keterangan : '' }}</div>@else{{ $l->keterangan }}@endif
                            @if($l->kolom)<div class="text-xs text-slate-500" title="{{ $l->kolom }}">Kolom: {{ \Illuminate\Support\Str::limit($l->kolom, 160) }}</div>@endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center text-slate-500 py-10">Tidak ada catatan yang cocok.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($log->hasPages())
        <div class="px-4 py-3 border-t border-slate-200">{{ $log->links() }}</div>
    @endif
</div>
@endif
@endsection
