@extends('layouts.app')

@section('title', 'Susun Rencana Anggaran')

@section('content')
<div class="max-w-4xl mx-auto">
    <div class="flex items-center gap-3 mb-5">
        <a href="{{ route('admin.perbendaharaan.anggaran.index', ['tahun' => $tahun]) }}" class="w-9 h-9 flex items-center justify-center rounded-full bg-white border border-slate-300 text-slate-500 hover:bg-slate-50" title="Kembali"><i data-lucide="arrow-left" class="text-sm"></i></a>
        <div>
            <h2 class="page-title">Rencana Anggaran {{ \App\Support\BukuKas::nama($buku) }}</h2>
            <p class="page-sub">Isi target per pos. Kosongkan atau isi 0 bila pos tidak dianggarkan.</p>
        </div>
    </div>

    <form method="GET" class="card card-body mb-4 flex items-center gap-3">
        <label class="text-sm font-medium text-slate-700">Tahun anggaran</label>
        <select name="tahun" onchange="this.form.submit()" class="input w-32">
            @for($i = now()->year + 1; $i >= now()->year - 2; $i--)
                <option value="{{ $i }}" @selected($tahun == $i)>{{ $i }}</option>
            @endfor
        </select>
        <span class="text-xs text-slate-500">Angka yang sudah tersimpan untuk tahun ini otomatis tampil.</span>
    </form>

    <form action="{{ route('admin.perbendaharaan.anggaran.store') }}" method="POST" x-data="apb()" @input="hitung()">
        @csrf
        <input type="hidden" name="tahun_anggaran" value="{{ $tahun }}">

        @php $no = 0; @endphp
        @foreach(['Pendapatan' => 'bg-emerald-500', 'Belanja' => 'bg-rose-500'] as $jenis => $ikon)
            <div class="card overflow-hidden mb-4">
                <div class="px-5 py-3 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                    <h3 class="font-semibold text-slate-800 flex items-center gap-2"><span class="w-2 h-2 rounded-full {{ $ikon }}"></span>{{ $jenis }}</h3>
                    <span class="text-sm font-mono font-semibold" x-text="rupiah(total['{{ $jenis }}'])"></span>
                </div>
                <div class="divide-y divide-slate-100">
                    @forelse($mataAnggarans->where('jenis', $jenis) as $ma)
                        <label class="flex flex-col sm:flex-row sm:items-center gap-2 px-5 py-3 hover:bg-slate-50">
                            <span class="flex-1">
                                <span class="font-mono text-xs text-slate-500 mr-2">{{ $ma->kode }}</span>
                                <span class="text-sm text-slate-800">{{ $ma->nama_mata_anggaran }}</span>
                            </span>
                            <input type="hidden" name="anggaran[{{ $no }}][mata_anggaran_id]" value="{{ $ma->id }}">
                            <span class="relative sm:w-56">
                                <span class="absolute left-3 top-1/2 -translate-y-1/2 text-xs text-slate-400">Rp</span>
                                <input type="number" min="0" step="1000" inputmode="numeric" data-jenis="{{ $jenis }}"
                                       name="anggaran[{{ $no }}][jumlah_target]"
                                       value="{{ old("anggaran.$no.jumlah_target", isset($targets[$ma->id]) ? (int) $targets[$ma->id] : '') }}"
                                       placeholder="0" class="input pl-9 text-right font-mono">
                            </span>
                        </label>
                        @php $no++; @endphp
                    @empty
                        <p class="px-5 py-4 text-sm text-slate-500">Belum ada kode akun {{ strtolower($jenis) }}. Tambahkan di menu Kode Akun.</p>
                    @endforelse
                </div>
            </div>
        @endforeach

        <div class="card card-body flex flex-col sm:flex-row items-center justify-between gap-3 sticky bottom-4">
            <div class="text-sm">
                Proyeksi saldo: <span class="font-mono font-bold" :class="total.Pendapatan - total.Belanja < 0 ? 'text-red-600' : 'text-emerald-700'" x-text="rupiah(total.Pendapatan - total.Belanja)"></span>
            </div>
            <button type="submit" class="btn-primary"><i data-lucide="save"></i> Simpan rencana {{ $tahun }}</button>
        </div>
    </form>
</div>

@push('scripts')
<script>
    function apb() {
        return {
            total: { Pendapatan: 0, Belanja: 0 },
            init() { this.hitung(); },
            hitung() {
                const t = { Pendapatan: 0, Belanja: 0 };
                this.$root.querySelectorAll('input[data-jenis]').forEach(i => t[i.dataset.jenis] += Number(i.value || 0));
                this.total = t;
            },
            rupiah(n) { return 'Rp ' + Number(n || 0).toLocaleString('id-ID'); },
        };
    }
</script>
@endpush
@endsection
