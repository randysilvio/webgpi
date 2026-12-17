{{-- Tabel APB. Parameter: $apb (dari BukuSidangTemplat::apb), $kolom: 'realisasi' | 'rencana', $apbLalu (opsional, untuk 'rencana') --}}
@php
    $rp = [\App\Support\BukuSidangTemplat::class, 'rp'];
    $lalu = isset($apbLalu) ? collect($apbLalu['Pendapatan'])->merge($apbLalu['Belanja'])->keyBy('kode') : collect();
@endphp
@unless($apb['ada'])
    <p class="isian" style="font-size:10pt">Anggaran kantor klasis tahun ini belum diisi di menu Perbendaharaan; daftar mata anggaran aktif ditampilkan dengan nilai kosong.</p>
@endunless
<table class="grid">
    @if($kolom === 'realisasi')
        <tr><th style="width:5%">No</th><th style="width:13%">Kode</th><th style="width:37%">Mata Anggaran</th><th style="width:16%">Anggaran (Rp)</th><th style="width:16%">Realisasi (Rp)</th><th style="width:6%">%</th><th style="width:7%">Ket.</th></tr>
    @else
        <tr><th style="width:5%">No</th><th style="width:13%">Kode</th><th style="width:37%">Mata Anggaran</th><th style="width:16%">APB {{ $buku->tahun }} (Rp)</th><th style="width:16%">APB {{ $buku->tahun_program }} (Rp)</th><th style="width:13%">Ket.</th></tr>
    @endif
    @foreach(['Pendapatan' => 'A. PENDAPATAN', 'Belanja' => 'B. BELANJA'] as $jenis => $label)
        <tr class="subjudul"><td colspan="{{ $kolom === 'realisasi' ? 7 : 6 }}">{{ $label }}</td></tr>
        @foreach($apb[$jenis] as $i => $b)
            <tr>
                <td class="tengah">{{ $i + 1 }}</td><td>{{ $b->kode }}</td><td>{{ $b->nama }}</td>
                @if($kolom === 'realisasi')
                    <td class="angka">{{ $rp($b->target) }}</td><td class="angka">{{ $rp($b->realisasi) }}</td><td class="angka">{{ $b->persen !== null ? number_format($b->persen, 1, ',', '.') : '' }}</td><td></td>
                @else
                    <td class="angka">{{ $rp(optional($lalu->get($b->kode))->target) }}</td><td class="angka">{{ $rp($b->target) }}</td><td></td>
                @endif
            </tr>
        @endforeach
        @php
            $jt = collect($apb[$jenis])->sum('target');
            $jr = collect($apb[$jenis])->sum('realisasi');
            $jl = collect($apb[$jenis])->sum(fn ($b) => optional($lalu->get($b->kode))->target);
        @endphp
        <tr class="subjudul">
            <td colspan="3" class="kanan">JUMLAH {{ strtoupper($jenis) }}</td>
            @if($kolom === 'realisasi')
                <td class="angka">{{ $rp($jt ?: null) }}</td><td class="angka">{{ $rp($jr ?: null) }}</td><td class="angka">{{ $jt ? number_format($jr / $jt * 100, 1, ',', '.') : '' }}</td><td></td>
            @else
                <td class="angka">{{ $rp($jl ?: null) }}</td><td class="angka">{{ $rp($jt ?: null) }}</td><td></td>
            @endif
        </tr>
    @endforeach
</table>
