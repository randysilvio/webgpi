@extends('layouts.app')

@section('title', 'Rancangan APBJ '.$tahun)

@section('content')
@php
    $awal = ['Pendapatan' => [], 'Belanja' => []];
    foreach (array_values($baris) as $b) {
        $j = ($b['jenis'] ?? 'Pendapatan') === 'Belanja' ? 'Belanja' : 'Pendapatan';
        $awal[$j][] = ['kode' => (string) ($b['kode'] ?? ''), 'uraian' => (string) ($b['uraian'] ?? ''), 'jumlah' => $b['jumlah'] ?? '', 'keterangan' => (string) ($b['keterangan'] ?? '')];
    }
    $perubahan = in_array($apb->status, ['Diajukan', 'Disahkan'], true);
@endphp

<div class="page-head">
    <div>
        <h2 class="page-title">{{ $apb->status === 'Disahkan' ? 'Perubahan' : 'Rancangan' }} APBJ {{ $tahun }} · {{ $jemaat->nama_jemaat }}</h2>
        <p class="page-sub">Disusun Majelis Jemaat untuk ditetapkan Rapat Kerja Jemaat (PP No. 5 Pasal 2 ayat 2–3). Sebagai rujukan ditampilkan APBJ dan realisasi {{ $tahun - 1 }}.</p>
    </div>
    <a href="{{ route('admin.anggaran-jemaat.index', ['tahun' => $tahun]) }}" class="btn-ghost"><i data-lucide="arrow-left"></i> Kembali</a>
</div>

@if($dariContoh)
    <div class="alert alert-info mb-4"><i data-lucide="lightbulb"></i><div>Pos di bawah ini hanya <b>contoh</b> karena jemaat belum pernah menyusun APBJ. Ubah, hapus, atau tambah sesuai kebutuhan jemaat; isi jumlahnya, lalu simpan.</div></div>
@elseif(! $apb->exists && $lalu->exists)
    <div class="alert alert-info mb-4"><i data-lucide="copy"></i><div>Pos dan jumlah disalin dari APBJ {{ $tahun - 1 }}. Sesuaikan dengan program {{ $tahun }} dan hasil evaluasi realisasi.</div></div>
@endif
@if($perubahan)
    <div class="alert alert-warning mb-4"><i data-lucide="info"></i><div>APBJ ini sudah {{ $apb->status === 'Disahkan' ? 'disahkan MPK' : 'diajukan ke MPK' }}. Bila diubah, statusnya kembali menjadi rancangan dan harus ditetapkan Raker serta diajukan kembali (PP No. 5 Pasal 3 ayat 4–5).</div></div>
@endif

<form method="POST" action="{{ route('admin.anggaran-jemaat.simpan') }}"
      x-data="susunApbj(@js($awal), @js($rujukan))">
    @csrf
    <input type="hidden" name="tahun" value="{{ $tahun }}">

    @foreach(['Pendapatan' => ['I. Pendapatan', 'Ayat', 'P', 'target minimal'], 'Belanja' => ['II. Belanja', 'Pasal', 'B', 'batas maksimal']] as $jenis => [$judul, $sebutan, $awalan, $sifat])
        <div class="card overflow-hidden mb-5">
            <div class="px-5 py-3 border-b border-slate-200 flex items-center justify-between gap-3">
                <p class="text-sm font-semibold text-slate-800">{{ $judul }} <span class="font-normal text-slate-500">· {{ $sifat }}</span></p>
                <p class="text-sm tabular-nums">Jumlah: <b x-text="rupiah(jumlah('{{ $jenis }}'))"></b></p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 text-left text-xs text-slate-500">
                        <tr>
                            <th class="px-3 py-2 w-24">{{ $sebutan }}</th>
                            <th class="px-3 py-2 min-w-[16rem]">Uraian</th>
                            <th class="px-3 py-2 w-32 text-right">APBJ {{ $tahun - 1 }}</th>
                            <th class="px-3 py-2 w-32 text-right">Realisasi {{ $tahun - 1 }}</th>
                            <th class="px-3 py-2 w-44">Rancangan {{ $tahun }} (Rp)</th>
                            <th class="px-3 py-2 min-w-[12rem]">Keterangan</th>
                            <th class="px-3 py-2 w-10"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <template x-for="(r, i) in rows.{{ $jenis }}" :key="r._k">
                            <tr>
                                <td class="px-3 py-1.5">
                                    <input type="hidden" :name="`pos[{{ $awalan }}${i}][jenis]`" value="{{ $jenis }}">
                                    <input type="text" :name="`pos[{{ $awalan }}${i}][kode]`" x-model="r.kode" required maxlength="30" class="input py-1.5">
                                </td>
                                <td class="px-3 py-1.5"><input type="text" :name="`pos[{{ $awalan }}${i}][uraian]`" x-model="r.uraian" required maxlength="255" class="input py-1.5"></td>
                                <td class="px-3 py-1.5 text-right tabular-nums text-slate-500" x-text="ruj('{{ $jenis }}', r.kode, 'a')"></td>
                                <td class="px-3 py-1.5 text-right tabular-nums text-slate-500" x-text="ruj('{{ $jenis }}', r.kode, 'r')"></td>
                                <td class="px-3 py-1.5"><input type="number" :name="`pos[{{ $awalan }}${i}][jumlah]`" x-model="r.jumlah" min="0" step="any" class="input py-1.5 text-right tabular-nums"></td>
                                <td class="px-3 py-1.5"><input type="text" :name="`pos[{{ $awalan }}${i}][keterangan]`" x-model="r.keterangan" maxlength="500" class="input py-1.5" placeholder="Dasar perhitungan"></td>
                                <td class="px-3 py-1.5 text-center"><button type="button" class="btn-ghost btn-sm text-rose-600" title="Hapus" @click="rows.{{ $jenis }}.splice(i, 1)"><i data-lucide="x"></i></button></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
            <div class="px-5 py-3 border-t border-slate-100">
                <button type="button" class="btn-light btn-sm" @click="tambah('{{ $jenis }}')"><i data-lucide="plus"></i> Tambah {{ strtolower($sebutan) }}</button>
            </div>
        </div>
    @endforeach

    <div class="card card-body mb-5">
        <div class="flex flex-wrap gap-6 text-sm tabular-nums">
            <p>Pendapatan: <b x-text="rupiah(jumlah('Pendapatan'))"></b></p>
            <p>Belanja: <b x-text="rupiah(jumlah('Belanja'))"></b></p>
            <p :class="jumlah('Pendapatan') - jumlah('Belanja') < 0 ? 'text-rose-700' : 'text-emerald-700'">
                <span x-text="jumlah('Pendapatan') - jumlah('Belanja') < 0 ? 'Defisit' : 'Surplus'"></span>:
                <b x-text="rupiah(Math.abs(jumlah('Pendapatan') - jumlah('Belanja')))"></b>
            </p>
        </div>
        @if($perubahan)
            <div class="mt-4">
                <label class="label">Alasan perubahan anggaran {{ $apb->status === 'Disahkan' ? '(wajib)' : '' }}</label>
                <textarea name="alasan_perubahan" rows="2" maxlength="1000" class="input" @if($apb->status === 'Disahkan') required minlength="5" @endif placeholder="Mis. Penyesuaian biaya pembangunan sesuai keputusan Majelis Jemaat">{{ old('alasan_perubahan') }}</textarea>
            </div>
        @endif
        <div class="flex gap-2 mt-4">
            <button type="submit" class="btn-primary"><i data-lucide="save"></i> Simpan rancangan</button>
            <a href="{{ route('admin.anggaran-jemaat.index', ['tahun' => $tahun]) }}" class="btn-ghost">Batal</a>
        </div>
    </div>
</form>

@push('scripts')
<script>
function susunApbj(awal, rujukan) {
    let n = 0;
    const siap = (daftar) => daftar.map(r => ({ ...r, _k: ++n }));
    return {
        rows: { Pendapatan: siap(awal.Pendapatan || []), Belanja: siap(awal.Belanja || []) },
        kunci(k) { return String(k || '').replace(/\s+/g, '').toLowerCase(); },
        ruj(jenis, kode, kolom) {
            const v = (rujukan[jenis + '|' + this.kunci(kode)] || {})[kolom];
            return v === undefined ? '-' : this.angka(v);
        },
        jumlah(jenis) { return this.rows[jenis].reduce((s, r) => s + (parseFloat(r.jumlah) || 0), 0); },
        angka(v) { return Math.round(v).toLocaleString('id-ID'); },
        rupiah(v) { return 'Rp ' + this.angka(v); },
        tambah(jenis) {
            const daftar = this.rows[jenis];
            const awalan = jenis === 'Belanja' ? '2' : '1';
            const urut = daftar.map(r => parseInt(String(r.kode).split('.').pop(), 10)).filter(x => !isNaN(x));
            daftar.push({ kode: awalan + '.' + ((urut.length ? Math.max(...urut) : 0) + 1), uraian: '', jumlah: '', keterangan: '', _k: ++n });
            this.$nextTick(() => { window.lucide && lucide.createIcons(); });
        },
        init() { this.$nextTick(() => { window.lucide && lucide.createIcons(); }); },
    };
}
</script>
@endpush
@endsection
