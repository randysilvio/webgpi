<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Rekap Jiwa &amp; Basis Sentralisasi</title>
    <style>
        @page { size: 33cm 21.59cm; margin: 14mm; }
        body { font-family: Arial, Helvetica, sans-serif; font-size: 9.5pt; color: #111; margin: 0; }
        h1 { font-size: 14pt; margin: 0; }
        .sub { color: #444; margin: 2px 0 12px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #999; padding: 4px 6px; vertical-align: top; }
        th { background: #eee; text-align: left; }
        .r { text-align: right; }
        .klasis td { background: #f4f4f4; font-weight: bold; }
        .tinjau td { background: #fff7e0; }
        tfoot td { font-weight: bold; border-top: 2px solid #333; }
        .catatan { font-size: 8.5pt; color: #333; }
        .ket { margin-top: 10px; font-size: 8.5pt; color: #444; }
        .ttd { margin-top: 24px; width: 100%; }
        .ttd td { border: none; text-align: center; width: 50%; }
        .tombol-cetak { position: fixed; top: 10px; right: 10px; }
        @media print { .tombol-cetak { display: none; } }
    </style>
</head>
<body>
@php($n = fn ($x) => number_format((int) $x, 0, ',', '.'))
<button class="tombol-cetak" onclick="window.print()">Cetak</button>
<x-kop-surat :kop="$kop" ukuran="kecil" />
<h1>Rekap Jiwa &amp; Basis Sentralisasi</h1>
<p class="sub">{{ $filterInfo }} · keadaan data per {{ now()->translatedFormat('d F Y H:i') }}. Dihitung: anggota aktif berkategori Anggota jemaat.</p>

<table>
    <thead>
        <tr>
            <th>Jemaat</th><th class="r">KK</th><th class="r">Jiwa dihitung</th><th class="r">Sidi</th>
            <th class="r">Tamu</th><th class="r">Kel. pendeta</th><th class="r">% tidak dihitung</th><th>Catatan</th>
        </tr>
    </thead>
    <tbody>
        @foreach($perKlasis as $namaKlasis => $grup)
            <tr class="klasis">
                <td>Klasis {{ preg_replace('/^Klasis\s+/i', '', $namaKlasis) }}</td><td class="r">{{ $n($grup['jumlah']->kk) }}</td><td class="r">{{ $n($grup['jumlah']->jiwa) }}</td>
                <td class="r">{{ $n($grup['jumlah']->sidi) }}</td><td class="r">{{ $n($grup['jumlah']->tamu) }}</td><td class="r">{{ $n($grup['jumlah']->keluarga_pendeta) }}</td><td></td><td></td>
            </tr>
            @foreach($grup['baris'] as $b)
                <tr class="{{ $b->tinjau ? 'tinjau' : '' }}">
                    <td>{{ $b->jemaat }}</td><td class="r">{{ $n($b->kk) }}</td><td class="r">{{ $n($b->jiwa) }}{{ $b->manual ? '*' : '' }}</td>
                    <td class="r">{{ $b->sidi === null ? '-' : $n($b->sidi) }}</td><td class="r">{{ $n($b->tamu) }}</td>
                    <td class="r">{{ $n($b->keluarga_pendeta) }}{{ $b->pendeta ? ' ('.$b->pendeta.' kel.)' : '' }}</td>
                    <td class="r">{{ number_format($b->porsi * 100, 1, ',', '.') }}%</td>
                    <td class="catatan">{{ implode('; ', $b->catatan) }}</td>
                </tr>
            @endforeach
        @endforeach
    </tbody>
    <tfoot>
        <tr>
            <td>Total ({{ $total->jemaat }} jemaat)</td><td class="r">{{ $n($total->kk) }}</td><td class="r">{{ $n($total->jiwa) }}</td><td class="r">{{ $n($total->sidi) }}</td>
            <td class="r">{{ $n($total->tamu) }}</td><td class="r">{{ $n($total->keluarga_pendeta) }}</td><td></td><td></td>
        </tr>
    </tfoot>
</table>
<p class="ket">* Isian manual pada data jemaat (data anggota belum diinput). Baris berwarna: perlu ditinjau sebelum penetapan kewajiban sentralisasi.</p>

<table class="ttd">
    <tr>@foreach($penanda as [$peran, $jabatan])<td>{{ $peran }},<br>{{ $jabatan }}</td>@endforeach</tr>
    <tr><td style="height: 60px"></td><td></td></tr>
    <tr>@foreach($penanda as [, , $pejabat])<td>{{ $pejabat->nama ?? '( ............................ )' }}</td>@endforeach</tr>
</table>
</body>
</html>
