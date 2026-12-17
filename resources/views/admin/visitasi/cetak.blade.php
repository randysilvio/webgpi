<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Visitasi · {{ $v->sasaran }}</title>
    <style>
        @page { size: 21.59cm 33cm; margin: 3cm 3cm 3cm 4cm; }
        body { font-family: 'Times New Roman', Times, serif; color: #000; font-size: 12pt; line-height: 1.45; margin: 0; }
        .judul { text-align: center; font-weight: bold; text-transform: uppercase; margin: 4px 0 14px; }
        h4 { margin: 14px 0 4px; font-size: 12pt; }
        p { margin: 0 0 8px; text-align: justify; white-space: pre-line; }
        table.isi td { padding: 2px 4px; vertical-align: top; }
        .ttd { width: 100%; margin-top: 30px; }
        .ttd td { width: 50%; text-align: center; vertical-align: top; }
        .ruang { height: 70px; }
        .kecil { font-size: 10pt; }
        .tombol-cetak { position: fixed; top: 12px; right: 12px; font-family: sans-serif; }
        @media print { .tombol-cetak { display: none; } }
    </style>
</head>
<body>
@php
    $klasisPelaksana = $v->pelaksana === 'klasis' ? $v->klasis : null;
    $ttd = \App\Support\Kop::ttd(null, $klasisPelaksana);
@endphp
<button class="tombol-cetak" onclick="window.print()">Cetak</button>
<x-kop-surat :kop="\App\Support\Kop::untuk(null, $klasisPelaksana)" />

<div class="judul">Laporan Hasil Visitasi</div>
<table class="isi">
    <tr><td style="width:30%">Sasaran</td><td>:</td><td>{{ $v->sasaran }}{{ $v->jemaat ? ', '.($v->klasis->nama_klasis ?? '') : '' }}</td></tr>
    <tr><td>Tanggal</td><td>:</td><td>{{ $v->tanggal->translatedFormat('l, d F Y') }}</td></tr>
    <tr><td>Tim visitasi</td><td>:</td><td>{{ $v->tim ?: '–' }}</td></tr>
</table>
<h4>I. Hasil dan Temuan</h4>
<p>{{ $v->temuan ?: '–' }}</p>
<h4>II. Rekomendasi</h4>
<p>{{ $v->rekomendasi ?: '–' }}</p>
@if($v->tindak_lanjut)
    <h4>III. Tindak Lanjut</h4>
    <p>{{ $v->tindak_lanjut }}</p>
@endif

<p style="margin-top:16px">{{ $klasisPelaksana->nama_klasis ?? 'Fakfak' }}, {{ ($v->dilaporkan_pada ?? now())->translatedFormat('d F Y') }}</p>
<table class="ttd">
    <tr>
        <td>{{ $ttd['sebutan_ketua'] }}<div class="ruang"></div><b><u>{{ $ttd['ketua']->nama ?? '..............................' }}</u></b></td>
        <td>{{ $ttd['sebutan_sekretaris'] }}<div class="ruang"></div><b><u>{{ $ttd['sekretaris']->nama ?? '..............................' }}</u></b></td>
    </tr>
</table>
@if($v->pelaksana === 'klasis')
    <p class="kecil" style="margin-top:20px">Disampaikan kepada Majelis Pekerja Sinode GPI Papua. Tembusan: Majelis Jemaat yang bersangkutan; Arsip.</p>
@endif
</body>
</html>
