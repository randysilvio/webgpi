@extends('layouts.app')

@section('title', 'Susun Rencana Anggaran')

@section('content')
@php
    $rp = fn ($n) => number_format((float) $n, 0, ',', '.');
    $grup = $mataAnggarans->groupBy(fn ($m) => $m->jenis.'|'.\App\Models\MataAnggaran::labelKelompok($m->kode, $namaJudul));
    $sudahSah = $pengesahan->status === 'Disahkan';
@endphp
<div class="max-w-5xl mx-auto">
    <div class="flex items-center gap-3 mb-5">
        <a href="{{ route('admin.perbendaharaan.anggaran.index', ['tahun' => $tahun]) }}" class="w-9 h-9 flex items-center justify-center rounded-full bg-white border border-slate-300 text-slate-500 hover:bg-slate-50" title="Kembali"><i data-lucide="arrow-left" class="text-sm"></i></a>
        <div>
            <h2 class="page-title">Rencana Anggaran {{ \App\Support\BukuKas::nama($buku) }}</h2>
            <p class="page-sub">Isi target per ayat/pasal. Kosongkan bila tidak dianggarkan; centang <strong>PM</strong> bila dianggarkan tanpa angka pasti (pro memori).</p>
        </div>
    </div>

    <form method="GET" class="card card-body mb-4 flex flex-wrap items-center gap-3">
        <label class="text-sm font-medium text-slate-700">Tahun anggaran</label>
        <select name="tahun" onchange="this.form.submit()" class="input w-32">
            @for($i = now()->year + 1; $i >= now()->year - 2; $i--)
                <option value="{{ $i }}" @selected($tahun == $i)>{{ $i }}</option>
            @endfor
        </select>
        <span class="{{ $pengesahan->kelas }}">{{ $pengesahan->label }}</span>
        @if($tahunLalu->isNotEmpty())<span class="text-xs text-slate-500">Angka abu-abu = target {{ $tahun - 1 }} sebagai rujukan.</span>@endif
    </form>

    @if($mataAnggarans->isEmpty())
        <div class="card card-body text-sm text-slate-600">
            Belum ada kode akun. Minta Bidang 2 memasang kode akun baku di menu <strong>Kode Akun</strong>.
        </div>
    @else
    <form action="{{ route('admin.perbendaharaan.anggaran.store') }}" method="POST" x-data="apb()" @input="hitung()" @change="hitung()">
        @csrf
        <input type="hidden" name="tahun_anggaran" value="{{ $tahun }}">

        @if($sudahSah)
            <div class="alert alert-warning mb-4">
                <i data-lucide="info"></i>
                <div class="flex-1">
                    <p class="font-semibold">APB {{ $tahun }} sudah disahkan.</p>
                    <p class="text-sm">Setiap perubahan adalah <em>perubahan anggaran</em> (PP No. 5 Pasal 3 ayat 4–5): tuliskan alasannya, lalu {{ $buku['klasis_id'] ? 'ajukan kembali ke MPS' : 'tetapkan kembali' }}.</p>
                    <textarea name="alasan_perubahan" rows="2" required minlength="5" maxlength="1000" class="input mt-2" placeholder="Mis. Penyesuaian biaya perjalanan dinas sesuai keputusan Rapat MPK tanggal ...">{{ old('alasan_perubahan') }}</textarea>
                    @error('alasan_perubahan') <p class="field-error">{{ $message }}</p> @enderror
                </div>
            </div>
        @elseif($pengesahan->status === 'Diajukan')
            <div class="alert alert-warning mb-4"><i data-lucide="info"></i><span>APB ini sedang menunggu pengesahan MPS. Bila diubah, statusnya kembali menjadi rancangan dan perlu diajukan ulang.</span></div>
        @endif

        @php $no = 0; $jenisAktif = null; @endphp
        @foreach($grup as $kunci => $daftar)
            @php [$jenis, $judulGrup] = explode('|', $kunci, 2); @endphp
            @if($jenis !== $jenisAktif)
                @php $jenisAktif = $jenis; @endphp
                <div class="flex items-center justify-between mt-6 mb-2 px-1">
                    <h3 class="font-semibold text-slate-800 flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full {{ $jenis === 'Pendapatan' ? 'bg-emerald-500' : 'bg-rose-500' }}"></span>
                        {{ $jenis === 'Pendapatan' ? 'I. Pendapatan' : 'II. Belanja' }}
                    </h3>
                    <span class="text-sm font-mono font-semibold" x-text="rupiah(total['{{ $jenis }}'])"></span>
                </div>
            @endif
            <div class="card overflow-hidden mb-3">
                <div class="px-5 py-2 bg-slate-50 border-b border-slate-200 text-xs font-semibold uppercase tracking-wide text-slate-600">{{ $judulGrup }}</div>
                <div class="divide-y divide-slate-100">
                    @foreach($daftar as $ma)
                        @php $ada = $tersimpan[$ma->id] ?? null; $pmLama = $adaPm && $ada && $ada->pro_memori; @endphp
                        <div class="px-5 py-3 hover:bg-slate-50/60" x-data="{ pm: @js((bool) old("anggaran.$no.pm", $pmLama)), rinci: @js((bool) ($ada->catatan ?? false)) }">
                            <div class="flex flex-col sm:flex-row sm:items-center gap-2">
                                <span class="flex-1 min-w-0">
                                    <span class="font-mono text-xs text-slate-500 mr-2">{{ $ma->kode }}</span>
                                    <span class="text-sm text-slate-800">{{ $ma->nama_mata_anggaran }}</span>
                                    @if($ma->sifat === 'titipan')<span class="badge-netral ml-1">titipan</span>@endif
                                    @if($ma->trashed() || ! $ma->is_active)<span class="badge-peringatan ml-1">nonaktif</span>@endif
                                    @if(isset($tahunLalu[$ma->id]))<span class="ml-2 text-xs text-slate-400 font-mono">{{ $tahun - 1 }}: {{ $rp($tahunLalu[$ma->id]) }}</span>@endif
                                </span>
                                <input type="hidden" name="anggaran[{{ $no }}][mata_anggaran_id]" value="{{ $ma->id }}">
                                <span class="flex items-center gap-3">
                                    <span class="relative w-48">
                                        <span class="absolute left-3 top-1/2 -translate-y-1/2 text-xs text-slate-400">Rp</span>
                                        <input type="number" min="0" step="1" inputmode="numeric" data-jenis="{{ $jenis }}" :disabled="pm"
                                               name="anggaran[{{ $no }}][jumlah_target]"
                                               value="{{ old("anggaran.$no.jumlah_target", $ada && ! $pmLama && $ada->jumlah_target > 0 ? (int) $ada->jumlah_target : '') }}"
                                               :placeholder="pm ? 'PM' : '0'" class="input pl-9 text-right font-mono disabled:bg-slate-100">
                                    </span>
                                    @if($adaPm)
                                        <label class="flex items-center gap-1 text-xs text-slate-600" title="Pro memori: dianggarkan tanpa angka pasti">
                                            <input type="checkbox" name="anggaran[{{ $no }}][pm]" value="1" x-model="pm" class="rounded border-slate-300"> PM
                                        </label>
                                    @endif
                                    <button type="button" class="btn-ghost btn-sm" @click="rinci = !rinci" title="Keterangan / penjelasan"><i data-lucide="message-square-text"></i></button>
                                </span>
                            </div>
                            <div x-show="rinci" x-cloak class="mt-2">
                                <input type="text" name="anggaran[{{ $no }}][catatan]" value="{{ old("anggaran.$no.catatan", $ada->catatan ?? '') }}" maxlength="1000"
                                       class="input text-sm" placeholder="Penjelasan, mis. Iuran 15 jemaat × 12 bulan">
                            </div>
                        </div>
                        @php $no++; @endphp
                    @endforeach
                </div>
            </div>
        @endforeach

        <div class="card card-body flex flex-col sm:flex-row items-center justify-between gap-3 sticky bottom-4 mt-4">
            <div class="text-sm">
                Pendapatan <span class="font-mono font-semibold" x-text="rupiah(total.Pendapatan)"></span>
                · Belanja <span class="font-mono font-semibold" x-text="rupiah(total.Belanja)"></span>
                · Selisih <span class="font-mono font-bold" :class="total.Pendapatan - total.Belanja < 0 ? 'text-red-600' : 'text-emerald-700'" x-text="rupiah(total.Pendapatan - total.Belanja)"></span>
                <p class="text-xs text-slate-500" x-show="total.Pendapatan !== total.Belanja">APB disusun berimbang (PP No. 5 Pasal 2 ayat 1); selisih biasanya ditutup dengan biaya tak terduga atau sisa lebih tahun lalu.</p>
            </div>
            <button type="submit" class="btn-primary"><i data-lucide="save"></i> Simpan rencana {{ $tahun }}</button>
        </div>
    </form>
    @endif
</div>

@push('scripts')
<script>
    function apb() {
        return {
            total: { Pendapatan: 0, Belanja: 0 },
            init() { this.$nextTick(() => this.hitung()); },
            hitung() {
                const t = { Pendapatan: 0, Belanja: 0 };
                this.$root.querySelectorAll('input[data-jenis]').forEach(i => { if (!i.disabled) t[i.dataset.jenis] += Number(i.value || 0); });
                this.total = t;
            },
            rupiah(n) { return 'Rp ' + Number(n || 0).toLocaleString('id-ID'); },
        };
    }
</script>
@endpush
@endsection
