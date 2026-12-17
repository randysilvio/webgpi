<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Daftar Urut Golongan {{ now()->year }}</title>
    <style>
        @page { size: 33cm 21.59cm; margin: 3cm 3cm 3cm 4cm; }
        body { font-family: 'Times New Roman', Times, serif; color: #000; font-size: 11pt; margin: 0; }
        .judul { text-align: center; margin: 6px 0 14px; }
        .judul b { font-size: 13pt; text-decoration: underline; }
        table.data { width: 100%; border-collapse: collapse; font-size: 10pt; }
        table.data th, table.data td { border: 1px solid #000; padding: 4px 5px; vertical-align: top; }
        table.data th { background: #eee; }
        .tengah { text-align: center; }
        .ttd { width: 100%; margin-top: 26px; page-break-inside: avoid; }
        .ttd td { width: 50%; text-align: center; vertical-align: top; }
        .ruang { height: 64px; }
        .catatan { font-size: 9pt; margin-top: 10px; }
        .tombol-cetak { position: fixed; top: 12px; right: 12px; font-family: sans-serif; }
        @media print { .tombol-cetak { display: none; } }
    </style>
</head>
<body>
<button class="tombol-cetak" onclick="window.print()">Cetak</button>
<x-kop-surat :kop="$kop" />
<div class="judul"><b>DAFTAR URUT GOLONGAN PEGAWAI ORGANIK</b><br>Keadaan per {{ now()->translatedFormat('d F Y') }}</div>

@include('admin.kepegawaian._tabel-dug', ['cetak' => true])

<p class="catatan">Urutan menurut Penjelasan Pasal 9 ayat 6 Peraturan Pokok No. 4: senioritas dalam golongan, jabatan, pendidikan, masa kerja, dan usia.
    "Dapat diusulkan naik golongan": telah {{ config('kepegawaian.kenaikan_golongan_tahun') }} tahun dalam golongan terakhir (acuan kenaikan pangkat reguler nasional); keputusan tetap pada MPS.</p>
<table class="ttd">
    <tr><td></td><td>{{ now()->translatedFormat('d F Y') }}</td></tr>
    <tr><td>{{ $ttd['badan'] }}</td><td>&nbsp;</td></tr>
    <tr><td>{{ $ttd['sebutan_sekretaris'] }},</td><td>{{ $ttd['sebutan_ketua'] }},</td></tr>
    <tr><td class="ruang"></td><td class="ruang"></td></tr>
    <tr><td><u><b>{{ $ttd['sekretaris']->nama ?? '........................................' }}</b></u></td><td><u><b>{{ $ttd['ketua']->nama ?? '........................................' }}</b></u></td></tr>
</table>
</body>
</html>
