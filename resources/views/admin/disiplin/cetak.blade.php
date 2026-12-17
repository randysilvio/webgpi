<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Keputusan Disiplin Gereja · {{ $d->nama }}</title>
    <style>
        @page { size: 21.59cm 33cm; margin: 3cm 3cm 3cm 4cm; }
        body { font-family: 'Times New Roman', Times, serif; color: #000; font-size: 12pt; line-height: 1.5; margin: 0; }
        .judul { text-align: center; margin: 6px 0 18px; }
        .judul .nama { font-size: 13pt; font-weight: bold; text-decoration: underline; text-transform: uppercase; }
        p { margin: 0 0 10px; text-align: justify; }
        table.isi { width: 100%; border-collapse: collapse; margin: 4px 0 12px; }
        table.isi td { padding: 2px 4px; vertical-align: top; }
        ol { margin: 0 0 10px; padding-left: 22px; }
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
    $jemaat = $d->subjek === 'anggota' ? $d->jemaat : null;
    $klasis = $d->subjek === 'pegawai' ? $d->klasis : null;
    $kop = \App\Support\Kop::untuk($jemaat, $klasis);
    $ttd = \App\Support\Kop::ttd($jemaat, $klasis);
    $tempat = $jemaat->nama_jemaat ?? ($klasis->nama_klasis ?? 'Fakfak');
@endphp
<button class="tombol-cetak" onclick="window.print()">Cetak</button>

<x-kop-surat :kop="$kop" />

<div class="judul">
    <div class="nama">Keputusan {{ $ttd['badan'] }}</div>
    <div>tentang Tindakan Disiplin Gereja (Sementara)</div>
    @if($d->nomor_keputusan)<div>Nomor: {{ $d->nomor_keputusan }}</div>@endif
</div>

<p>{{ $ttd['badan'] }}, setelah mendengar yang bersangkutan pada tanggal {{ optional($d->didengar_pada)->translatedFormat('d F Y') }}, dan berdasarkan Peraturan Khusus GPI Papua Nomor 1 tentang Penggembalaan dan Disiplin Gereja, menetapkan tindakan disiplin sementara kepada:</p>

<table class="isi">
    <tr><td style="width:30%">Nama</td><td style="width:3%">:</td><td><b>{{ $d->nama }}</b></td></tr>
    <tr><td>Kedudukan</td><td>:</td><td>{{ $d->subjek === 'pegawai' ? 'Pegawai Gereja' : 'Anggota Jemaat' }}{{ $d->jemaat ? ', '.$d->jemaat->nama_jemaat : '' }}</td></tr>
    <tr><td>Masa disiplin</td><td>:</td><td>{{ $d->mulai->translatedFormat('d F Y') }} s.d. {{ $d->selesai->translatedFormat('d F Y') }}</td></tr>
</table>

<p>dalam bentuk:</p>
<ol type="a">
    @foreach((array) $d->bentuk as $k)<li>{{ \App\Models\DisiplinGereja::BENTUK[$k] ?? $k }}</li>@endforeach
</ol>

<p>Selama menjalani tindakan disiplin, yang bersangkutan tetap mendapatkan pelayanan penggembalaan dan pelayanan lainnya (Pasal 4 ayat 4). Keputusan ini bersifat sementara dan
    {{ $d->subjek === 'anggota' ? 'disampaikan kepada Majelis Pekerja Klasis untuk diterima atau ditolak, selanjutnya kepada Majelis Pekerja Sinode untuk dikukuhkan atau dibatalkan (Pasal 6).' : 'disampaikan kepada Majelis Pekerja Sinode untuk dikukuhkan atau dibatalkan. Selama permasalahan belum terselesaikan, yang bersangkutan dilarang berfungsi pada jabatannya (Pasal 6 ayat 2).' }}</p>

<p>Ditetapkan di {{ $tempat }}, {{ $d->tanggal_keputusan->translatedFormat('d F Y') }}</p>

<table class="ttd">
    <tr>
        <td>{{ $ttd['sebutan_ketua'] }}<div class="ruang"></div><b><u>{{ $ttd['ketua']->nama ?? '..............................' }}</u></b></td>
        <td>{{ $ttd['sebutan_sekretaris'] }}<div class="ruang"></div><b><u>{{ $ttd['sekretaris']->nama ?? '..............................' }}</u></b></td>
    </tr>
</table>

<p class="kecil" style="margin-top:24px">Tembusan:
    @if($d->subjek === 'anggota') 1. Majelis Pekerja Klasis; 2. Majelis Pekerja Sinode; 3. Yang bersangkutan; 4. Arsip.
    @else 1. Majelis Pekerja Sinode; 2. Yang bersangkutan; 3. Arsip.
    @endif
</p>
</body>
</html>
