<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan {{ $l->nama_periode }}</title>
    <style>
        @page { size: 21.59cm 33cm; margin: 3cm 3cm 3cm 4cm; }
        body { font-family: 'Times New Roman', Times, serif; color: #000; font-size: 12pt; line-height: 1.45; margin: 0; }
        .judul { text-align: center; font-weight: bold; text-transform: uppercase; margin: 4px 0 14px; }
        h4 { margin: 14px 0 4px; font-size: 12pt; }
        p { margin: 0 0 8px; text-align: justify; white-space: pre-line; }
        table.data { width: 100%; border-collapse: collapse; font-size: 11pt; }
        table.data td { border: 1px solid #000; padding: 3px 6px; }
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
    $jemaat = $l->lingkup === 'jemaat' ? $l->jemaat : null;
    $klasis = $l->lingkup === 'klasis' ? $l->klasis : null;
    $ttd = \App\Support\Kop::ttd($jemaat, $klasis);
    $statistik = (array) $l->statistik;
    $baris = array_chunk($statistik, (int) ceil(max(1, count($statistik)) / 2), true);
@endphp
<button class="tombol-cetak" onclick="window.print()">Cetak</button>
<x-kop-surat :kop="\App\Support\Kop::untuk($jemaat, $klasis)" />

<div class="judul">Laporan Pelayanan {{ $l->nama_periode }}</div>
<p class="kecil">Kepada: {{ $l->lingkup === 'jemaat' ? 'Majelis Pekerja Klasis '.preg_replace('/^Klasis\s+/i', '', $l->jemaat->klasis->nama_klasis ?? '') : 'Majelis Pekerja Sinode GPI Papua' }}</p>

<h4>I. Kegiatan Pelayanan</h4>
<p>{{ $l->kegiatan ?: '–' }}</p>
<h4>II. Masalah dan Penanganannya</h4>
<p>{{ $l->masalah ?: '–' }}</p>
<h4>III. Rencana Triwulan Berikutnya</h4>
<p>{{ $l->rencana ?: '–' }}</p>
<h4>IV. Statistik</h4>
<table class="data">
    @for($i = 0; $i < count($baris[0] ?? []); $i++)
        @php
            $kiri = array_slice($baris[0], $i, 1, true);
            $kanan = array_slice($baris[1] ?? [], $i, 1, true);
        @endphp
        <tr>
            @foreach($kiri as $k => $v)<td>{{ \App\Models\LaporanTriwulan::LABEL_STATISTIK[$k] ?? $k }}</td><td style="text-align:right; width:12%">{{ number_format((int) $v) }}</td>@endforeach
            @forelse($kanan as $k => $v)<td>{{ \App\Models\LaporanTriwulan::LABEL_STATISTIK[$k] ?? $k }}</td><td style="text-align:right; width:12%">{{ number_format((int) $v) }}</td>@empty<td></td><td></td>@endforelse
        </tr>
    @endfor
</table>

<p style="margin-top:16px">{{ $jemaat->nama_jemaat ?? ($klasis->nama_klasis ?? '') }}, {{ ($l->dikirim_pada ?? now())->translatedFormat('d F Y') }}</p>
<table class="ttd">
    <tr>
        <td>{{ $ttd['sebutan_ketua'] }}<div class="ruang"></div><b><u>{{ $ttd['ketua']->nama ?? '..............................' }}</u></b></td>
        <td>{{ $ttd['sebutan_sekretaris'] }}<div class="ruang"></div><b><u>{{ $ttd['sekretaris']->nama ?? '..............................' }}</u></b></td>
    </tr>
</table>
@if($l->lingkup === 'klasis')
    <p class="kecil" style="margin-top:20px">Tembusan: 1. Badan Pengawas Perbendaharaan lingkup Sinode; 2. Badan Pengawas Perbendaharaan lingkup Klasis; 3. Arsip.</p>
@endif
</body>
</html>
