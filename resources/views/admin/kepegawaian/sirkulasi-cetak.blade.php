<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Rencana Sirkulasi Pegawai {{ now()->year }}</title>
    <style>
        @page { size: 33cm 21.59cm; margin: 3cm 3cm 3cm 4cm; }
        body { font-family: 'Times New Roman', Times, serif; color: #000; font-size: 11pt; margin: 0; }
        .judul { text-align: center; margin: 6px 0 14px; }
        .judul b { font-size: 13pt; text-decoration: underline; }
        table.data { width: 100%; border-collapse: collapse; font-size: 10pt; }
        table.data th, table.data td { border: 1px solid #000; padding: 4px 5px; vertical-align: top; }
        table.data th { background: #eee; }
        .kanan { text-align: right; } .tengah { text-align: center; }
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

<div class="judul"><b>RENCANA SIRKULASI PEGAWAI</b><br>Keadaan per {{ now()->translatedFormat('d F Y') }}</div>

<table class="data">
    <thead><tr><th>No</th><th>Nama / NIPG</th><th>Jenis · Gol.</th><th>Penempatan sekarang</th><th>Sejak</th><th>Masa tugas</th><th>Usia</th><th>Status sirkulasi</th><th>Rencana / Keterangan</th></tr></thead>
    <tbody>
        @forelse($daftar as $i => $r)
            @php $p = $r->pegawai; $a = $r->a; @endphp
            <tr>
                <td class="tengah">{{ $i + 1 }}</td>
                <td>{{ $p->nama_gelar }}@if($p->nipg)<br><small>{{ $p->nipg }}</small>@endif</td>
                <td>{{ $p->jenis_pegawai }}{{ $p->golongan_terakhir ? ' · '.$p->golongan_terakhir : '' }}</td>
                <td>{{ $p->jemaat?->nama_jemaat ?? ($p->klasis ? 'Kantor Klasis' : 'Kantor Sinode') }}@if($p->klasis)<br><small>Klasis {{ preg_replace('/^Klasis\s+/i', '', $p->klasis->nama_klasis) }}</small>@endif</td>
                <td class="tengah">{{ $a->sejak?->format('d/m/Y') ?? '-' }}</td>
                <td class="kanan">{{ \App\Support\Sirkulasi::masa($a->bulan) }}</td>
                <td class="kanan">{{ $a->usia ?? '-' }}</td>
                <td>{{ $a->label }}</td>
                <td style="width: 22%"></td>
            </tr>
        @empty
            <tr><td colspan="9" class="tengah">Tidak ada data.</td></tr>
        @endforelse
    </tbody>
</table>
<p class="catatan">Dasar: Peraturan Pokok GPI di Papua No. 4 tentang Kepegawaian Pasal 7 (masa percobaan 2–3 tahun), Pasal 10 (mutasi reguler setiap 2–4 tahun kerja; mutasi khusus sewaktu-waktu), Pasal 11 (pensiun usia 60 tahun).</p>

<table class="ttd">
    <tr><td></td><td>{{ now()->translatedFormat('d F Y') }}</td></tr>
    <tr><td>{{ $ttd['badan'] }}</td><td>&nbsp;</td></tr>
    <tr><td>{{ $ttd['sebutan_sekretaris'] }},</td><td>{{ $ttd['sebutan_ketua'] }},</td></tr>
    <tr><td class="ruang"></td><td class="ruang"></td></tr>
    <tr>
        <td><u><b>{{ $ttd['sekretaris']->nama ?? '........................................' }}</b></u></td>
        <td><u><b>{{ $ttd['ketua']->nama ?? '........................................' }}</b></u></td>
    </tr>
</table>
</body>
</html>
