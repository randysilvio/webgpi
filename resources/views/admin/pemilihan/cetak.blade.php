<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ ['dpt' => 'Daftar Pemilih', 'calon' => 'Daftar Calon', 'laporan' => 'Laporan Hasil'][$jenis] }} · Pemilihan {{ $p->tahun }}</title>
    <style>
        @page { size: 21.59cm 33cm; margin: 3cm 3cm 3cm 4cm; }
        body { font-family: 'Times New Roman', Times, serif; color: #000; font-size: 12pt; line-height: 1.4; margin: 0; }
        .judul { text-align: center; margin: 4px 0 14px; font-weight: bold; text-transform: uppercase; }
        table.data { width: 100%; border-collapse: collapse; margin: 6px 0 14px; font-size: 11pt; }
        table.data th, table.data td { border: 1px solid #000; padding: 4px 6px; vertical-align: top; }
        table.data th { background: #eee; }
        .sektor { font-weight: bold; margin-top: 10px; }
        table.isi td { padding: 2px 4px; vertical-align: top; }
        .ttd { width: 100%; margin-top: 30px; }
        .ttd td { width: 50%; text-align: center; vertical-align: top; }
        .ruang { height: 70px; }
        .kecil { font-size: 10pt; }
        .tombol-cetak { position: fixed; top: 12px; right: 12px; font-family: sans-serif; }
        @media print { .tombol-cetak { display: none; } thead { display: table-header-group; } }
    </style>
</head>
<body>
@php
    $ttd = \App\Support\Kop::ttd($p->jemaat);
    $jumlahPemilih = $pemilih->count();
@endphp
<button class="tombol-cetak" onclick="window.print()">Cetak</button>
<x-kop-surat :kop="\App\Support\Kop::untuk($p->jemaat)" />

@if($jenis === 'dpt')
    <div class="judul">Daftar {{ $p->sudah('pencalonan') ? 'Pemilih Tetap' : 'Pemilih Sementara' }}<br>Pemilihan Penatua dan Diaken Tahun {{ $p->tahun }}</div>
    @if(! $p->sudah('dpt_diajukan'))
        <p class="kecil">Diumumkan untuk mendapat keberatan atau usul perubahan dalam waktu 14 hari{{ $p->dps_diumumkan ? ' sejak '.$p->dps_diumumkan->translatedFormat('d F Y') : '' }} (PK 5 Pasal 4).</p>
    @endif
    @foreach($pemilih->groupBy(fn ($r) => $r->sektor ?: 'Tanpa sektor') as $sektor => $baris)
        <div class="sektor">{{ $sektor }} ({{ $baris->count() }} orang)</div>
        <table class="data">
            <thead><tr><th style="width:8%">No</th><th>Nama</th><th style="width:25%">Paraf hadir</th></tr></thead>
            <tbody>@foreach($baris->values() as $i => $r)<tr><td style="text-align:center">{{ $i + 1 }}</td><td>{{ $r->nama }}</td><td></td></tr>@endforeach</tbody>
        </table>
    @endforeach
    <p>Jumlah pemilih: <b>{{ $jumlahPemilih }}</b> orang.@if($p->dpt_disahkan) Disahkan Majelis Pekerja Klasis pada {{ $p->dpt_disahkan->translatedFormat('d F Y') }}.@endif</p>

@elseif($jenis === 'calon')
    <div class="judul">Daftar Calon Penatua dan Diaken<br>Tahun {{ $p->tahun }}</div>
    @foreach(['Penatua', 'Diaken'] as $jabatan)
        <div class="sektor">Calon {{ $jabatan }}</div>
        <table class="data">
            <thead><tr><th style="width:8%">No</th><th>Nama</th><th style="width:30%">Sektor</th></tr></thead>
            <tbody>
                @forelse($calon->where('jabatan', $jabatan)->sortBy('nama')->values() as $i => $c)
                    <tr><td style="text-align:center">{{ $i + 1 }}</td><td>{{ $c->nama }}</td><td>{{ $c->sektor }}</td></tr>
                @empty
                    <tr><td colspan="3" style="text-align:center">–</td></tr>
                @endforelse
            </tbody>
        </table>
    @endforeach
    <p class="kecil">Keberatan dan usul perubahan atas daftar ini dapat diajukan kepada panitia dalam 14 hari sejak pengumuman terakhir (PK 5 Pasal 7 ayat 10).</p>

@else
    <div class="judul">Laporan Pelaksanaan Pemilihan Penatua dan Diaken<br>Tahun {{ $p->tahun }}</div>
    <table class="isi">
        <tr><td style="width:45%">Hari/tanggal pemilihan</td><td>:</td><td>{{ optional($p->tanggal_pemilihan)->translatedFormat('l, d F Y') }}</td></tr>
        <tr><td>Tempat</td><td>:</td><td>{{ $p->tempat_pemilihan }}</td></tr>
        <tr><td>Jumlah anggota jemaat pemilih</td><td>:</td><td>{{ $jumlahPemilih }} orang</td></tr>
        <tr><td>Jumlah pemilih yang menggunakan hak pilih</td><td>:</td><td>{{ (int) $p->surat_suara_sah + (int) $p->surat_suara_batal }} orang ({{ $jumlahPemilih ? number_format(((int) $p->surat_suara_sah + (int) $p->surat_suara_batal) / $jumlahPemilih * 100, 1, ',', '.') : 0 }}%)</td></tr>
        <tr><td>Surat suara sah / batal</td><td>:</td><td>{{ (int) $p->surat_suara_sah }} / {{ (int) $p->surat_suara_batal }}</td></tr>
    </table>
    @foreach(['Penatua' => $p->kuota_penatua, 'Diaken' => $p->kuota_diaken] as $jabatan => $kuota)
        <div class="sektor">Hasil perhitungan suara calon {{ $jabatan }} (dipilih {{ $kuota }} orang)</div>
        <table class="data">
            <thead><tr><th style="width:8%">No</th><th>Nama calon</th><th style="width:15%">Suara</th><th style="width:22%">Keterangan</th></tr></thead>
            <tbody>
                @foreach($calon->where('jabatan', $jabatan)->values() as $i => $c)
                    <tr><td style="text-align:center">{{ $i + 1 }}</td><td>{{ $c->nama }}</td><td style="text-align:right">{{ $c->suara }}</td><td>{{ $c->status === 'terpilih' ? 'Terpilih' : '' }}</td></tr>
                @endforeach
            </tbody>
        </table>
    @endforeach
    @if($panitia->isNotEmpty())
        <p class="kecil">Panitia pemilihan: {{ $panitia->implode(', ') }}.</p>
    @endif
@endif

<p>{{ $p->jemaat->nama_jemaat ?? '' }}, {{ now()->translatedFormat('d F Y') }}</p>
<table class="ttd">
    <tr>
        <td>{{ $jenis === 'laporan' ? 'Ketua Panitia / Ketua Majelis Jemaat' : $ttd['sebutan_ketua'].' Majelis Jemaat' }}<div class="ruang"></div><b><u>{{ $ttd['ketua']->nama ?? '..............................' }}</u></b></td>
        <td>{{ $ttd['sebutan_sekretaris'] }} Majelis Jemaat<div class="ruang"></div><b><u>{{ $ttd['sekretaris']->nama ?? '..............................' }}</u></b></td>
    </tr>
</table>
@if($jenis === 'laporan')
    <p class="kecil" style="margin-top:20px">Tembusan: 1. Majelis Pekerja Klasis {{ preg_replace('/^Klasis\s+/i', '', $p->jemaat->klasis->nama_klasis ?? '') }}; 2. Majelis Pekerja Sinode GPI Papua; 3. Arsip.</p>
@endif
</body>
</html>
