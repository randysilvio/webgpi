<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $mode === 'raker' ? 'Bahan Rapat Kerja Jemaat' : 'Perhitungan Anggaran' }} {{ $tahun }} - {{ $jemaat->nama_jemaat }}</title>
    <style>
        @page { size: 21.59cm 33cm; margin: 3cm 3cm 3cm 4cm; }
        * { box-sizing: border-box; }
        body { font-family: "Times New Roman", Times, serif; color: #000; background: #e5e7eb; margin: 0; }
        .kertas { background: #fff; width: 21.59cm; min-height: 33cm; margin: 1.5rem auto; padding: 3cm 3cm 3cm 4cm; box-shadow: 0 10px 30px rgba(0,0,0,.15); }
        h3 { font-size: 12.5pt; line-height: 1.3; text-align: center; text-transform: uppercase; text-decoration: underline; margin: 18px 0 4px; }
        .sub { text-align: center; font-size: 10.5pt; margin: 0 0 12px; }
        h4 { font-size: 11pt; margin: 14px 0 4px; text-transform: uppercase; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #000; padding: 3px 5px; font-size: 9.5pt; vertical-align: top; }
        th { background: #f1f5f9; text-align: center; font-weight: bold; }
        .r { text-align: right; white-space: nowrap; }
        .c { text-align: center; }
        .b { font-weight: bold; }
        .kecil { font-size: 8.5pt; }
        .catatan { font-size: 9.5pt; margin: 6px 0; }
        .ringkas td { border: none; padding: 1px 4px; font-size: 10pt; }
        .ttd { display: grid; grid-template-columns: 1fr 1fr; gap: 2cm; margin-top: 1.2cm; font-size: 10.5pt; text-align: center; page-break-inside: avoid; }
        .ttd .nama { margin-top: 2.2cm; font-weight: bold; text-decoration: underline; text-transform: uppercase; }
        .tombol { position: fixed; right: 2rem; bottom: 2rem; background: #1e3a8a; color: #fff; border: 0; border-radius: 999px; padding: .8rem 1.4rem; font-weight: bold; cursor: pointer; box-shadow: 0 6px 18px rgba(0,0,0,.25); }
        .pisah { page-break-before: always; }
        tr { page-break-inside: avoid; }
        @media print {
            body { background: #fff; }
            .kertas { width: auto; min-height: 0; margin: 0; padding: 0; box-shadow: none; }
            .tombol { display: none; }
        }
    </style>
</head>
<body>
@php
    $rp = fn ($n) => number_format((float) $n, 0, ',', '.');
    $kurung = fn ($n) => $n < 0 ? '('.number_format(-$n, 0, ',', '.').')' : number_format($n, 0, ',', '.');
    $namaBulan = \Carbon\Carbon::create(null, $sampai, 1)->translatedFormat('F');
    $apb = $hitung['apb'];
    $ttd = \App\Support\Kop::ttd($jemaat);
    $bendahara = \App\Support\Kop::pejabat('jemaat', 'Bendahara', null, $jemaat->id);
    $titik = '(.........................................)';
    $tP = $hitung['total']['Pendapatan'];
    $tB = $hitung['total']['Belanja'];
@endphp
<button class="tombol" onclick="window.print()">Cetak</button>
<div class="kertas">
    <x-kop-surat :kop="\App\Support\Kop::untuk($jemaat)" />

    <h3>Perhitungan Anggaran Pendapatan<br>dan Belanja Jemaat Tahun {{ $tahun }}</h3>
    <p class="sub">Keadaan s.d. akhir {{ $namaBulan }} {{ $tahun }}</p>

    @if($apb)
        <p class="catatan">
            Dasar: APBJ {{ $apb->tahun }}
            @if($apb->raker_nomor) — Keputusan Rapat Kerja Jemaat Nomor {{ $apb->raker_nomor }}{{ $apb->raker_tanggal ? ' tanggal '.$apb->raker_tanggal->translatedFormat('d F Y') : '' }}@endif
            @if($apb->status === 'Disahkan' && $apb->diputuskan_pada), disahkan Majelis Pekerja Klasis tanggal {{ $apb->diputuskan_pada->translatedFormat('d F Y') }}@endif.
            @if($hitung['catatan'])<br><i>{{ $hitung['catatan'] }}</i>@endif
        </p>
    @else
        <p class="catatan"><i>Belum ada APBJ untuk tahun {{ $tahun }}; yang ditampilkan hanya realisasi dari Buku Kas Jemaat.</i></p>
    @endif

    @foreach(['Pendapatan' => ['I. PENDAPATAN', 'Ayat'], 'Belanja' => ['II. BELANJA', 'Pasal']] as $jenis => [$judul, $sebutan])
        <h4>{{ $judul }}</h4>
        <table>
            <thead>
                <tr>
                    <th style="width:9%">{{ $sebutan }}</th>
                    <th>Uraian</th>
                    <th style="width:15%">Anggaran (Rp)</th>
                    <th style="width:15%">Realisasi (Rp)</th>
                    <th style="width:14%">{{ $jenis === 'Pendapatan' ? 'Lebih/(Kurang)' : 'Sisa/(Lebih)' }}</th>
                    <th style="width:6%">%</th>
                </tr>
            </thead>
            <tbody>
                @forelse($hitung['baris'][$jenis] as $b)
                    <tr>
                        <td class="c">{{ $b->kode }}</td>
                        <td>{{ $b->uraian }}@if($b->keterangan)<br><span class="kecil"><i>{{ $b->keterangan }}</i></span>@endif</td>
                        <td class="r">{{ $rp($b->anggaran) }}</td>
                        <td class="r">{{ $rp($b->realisasi) }}</td>
                        <td class="r">{{ $kurung($jenis === 'Belanja' ? -$b->selisih : $b->selisih) }}</td>
                        <td class="r">{{ $b->persen !== null ? number_format($b->persen, 0, ',', '.') : '-' }}</td>
                    </tr>
                @empty
                    @if(empty($hitung['luar'][$jenis]))<tr><td colspan="6" class="c"><i>Nihil</i></td></tr>@endif
                @endforelse
                @foreach($hitung['luar'][$jenis] as $l)
                    <tr>
                        <td class="c">{{ $l->kode !== '' ? $l->kode : '-' }}</td>
                        <td><i>{{ $l->kode !== '' ? 'Di luar APBJ' : 'Tanpa kode ayat/pasal' }}</i></td>
                        <td class="r">-</td>
                        <td class="r">{{ $rp($l->realisasi) }}</td>
                        <td></td><td></td>
                    </tr>
                @endforeach
                <tr class="b">
                    <td colspan="2" class="r">JUMLAH {{ strtoupper($jenis) }}</td>
                    <td class="r">{{ $rp($hitung['total'][$jenis]['anggaran']) }}</td>
                    <td class="r">{{ $rp($hitung['total'][$jenis]['realisasi']) }}</td>
                    <td class="r">{{ $kurung($jenis === 'Belanja' ? $hitung['total'][$jenis]['anggaran'] - $hitung['total'][$jenis]['realisasi'] : $hitung['total'][$jenis]['realisasi'] - $hitung['total'][$jenis]['anggaran']) }}</td>
                    <td class="r">{{ $hitung['total'][$jenis]['anggaran'] > 0 ? number_format($hitung['total'][$jenis]['realisasi'] / $hitung['total'][$jenis]['anggaran'] * 100, 0, ',', '.') : '-' }}</td>
                </tr>
            </tbody>
        </table>
    @endforeach

    <h4>III. Ringkasan Kas</h4>
    <table class="ringkas" style="width:auto">
        <tr><td>Sisa kas per 1 Januari {{ $tahun }}</td><td>: Rp</td><td class="r">{{ $rp($hitung['saldo_awal']) }}</td></tr>
        <tr><td>Jumlah pendapatan</td><td>: Rp</td><td class="r">{{ $rp($tP['realisasi']) }}</td></tr>
        <tr><td>Jumlah belanja</td><td>: Rp</td><td class="r">({{ $rp($tB['realisasi']) }})</td></tr>
        <tr class="b"><td>Sisa kas per {{ $hitung['akhir']->translatedFormat('d F Y') }}</td><td>: Rp</td><td class="r">{{ $kurung($hitung['saldo_akhir']) }}</td></tr>
    </table>

    @if($hitung['peringatan'])
        <h4>IV. Penjelasan Selisih</h4>
        <ol class="catatan" style="padding-left:1.2em;margin:0">
            @foreach($hitung['peringatan'] as $p)<li>{{ $p }}</li>@endforeach
        </ol>
    @endif

    @if($mode !== 'raker')
        @include('admin.anggaran_jemaat._ttd')
    @endif

    @if($mode === 'raker')
        <div class="pisah"></div>
        <x-kop-surat :kop="\App\Support\Kop::untuk($jemaat)" ukuran="kecil" />
        <h3>Rancangan Anggaran Pendapatan<br>dan Belanja Jemaat Tahun {{ $tahun + 1 }}</h3>
        <p class="sub">Bahan Rapat Kerja Jemaat (Tata Gereja Pasal 21; PP No. 5 Pasal 4 ayat 6)</p>
        @if(! $rancangan || ! $rancangan->exists || $rancangan->pos->isEmpty())
            <p class="catatan"><i>Rancangan APBJ {{ $tahun + 1 }} belum disusun.</i></p>
        @else
            @php
                $jumlahR = fn ($jenis, $kolom) => $rancangan->pos->where('jenis', $jenis)->sum($kolom);
            @endphp
            @foreach(['Pendapatan' => ['I. PENDAPATAN', 'Ayat'], 'Belanja' => ['II. BELANJA', 'Pasal']] as $jenis => [$judul, $sebutan])
                <h4>{{ $judul }}</h4>
                <table>
                    <thead>
                        <tr>
                            <th style="width:9%">{{ $sebutan }}</th>
                            <th>Uraian</th>
                            <th style="width:14%">APBJ {{ $tahun }}</th>
                            <th style="width:14%">Realisasi s.d. {{ $namaBulan }}</th>
                            <th style="width:15%">Rancangan {{ $tahun + 1 }}</th>
                            <th style="width:17%">Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($rancangan->pos->where('jenis', $jenis) as $p)
                            <tr>
                                <td class="c">{{ $p->kode }}</td>
                                <td>{{ $p->uraian }}</td>
                                <td class="r">{{ $p->anggaran_lalu !== null ? $rp($p->anggaran_lalu) : '-' }}</td>
                                <td class="r">{{ $rp($p->realisasi_lalu) }}</td>
                                <td class="r b">{{ $rp($p->jumlah) }}</td>
                                <td class="kecil">{{ $p->keterangan }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="c"><i>Nihil</i></td></tr>
                        @endforelse
                        <tr class="b">
                            <td colspan="2" class="r">JUMLAH {{ strtoupper($jenis) }}</td>
                            <td class="r">{{ $rp($jumlahR($jenis, 'anggaran_lalu')) }}</td>
                            <td class="r">{{ $rp($jumlahR($jenis, 'realisasi_lalu')) }}</td>
                            <td class="r">{{ $rp($jumlahR($jenis, 'jumlah')) }}</td>
                            <td></td>
                        </tr>
                    </tbody>
                </table>
            @endforeach
            @php
                $selisihR = $jumlahR('Pendapatan', 'jumlah') - $jumlahR('Belanja', 'jumlah');
            @endphp
            <p class="catatan b">{{ $selisihR < 0 ? 'Defisit' : 'Surplus' }} rancangan: Rp {{ $rp(abs($selisihR)) }}</p>
            <p class="catatan">Status: {{ $rancangan->label }}@if($rancangan->raker_nomor) — Keputusan Rapat Kerja Jemaat Nomor {{ $rancangan->raker_nomor }}@endif.</p>
        @endif
        @include('admin.anggaran_jemaat._ttd')
    @endif
</div>
</body>
</html>
