<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Berita Acara Pemeriksaan BPP · {{ $p->nama_wilayah }}</title>
    <style>
        @page { size: 21.59cm 33cm; margin: 3cm 3cm 3cm 4cm; }
        body { font-family: 'Times New Roman', Times, serif; color: #000; font-size: 12pt; line-height: 1.45; margin: 0; }
        .judul { text-align: center; font-weight: bold; text-transform: uppercase; margin: 4px 0 14px; }
        h4 { margin: 14px 0 4px; font-size: 12pt; }
        p { margin: 0 0 8px; text-align: justify; white-space: pre-line; }
        table.isi td { padding: 2px 4px; vertical-align: top; }
        table.data { width: 100%; border-collapse: collapse; font-size: 11pt; }
        table.data th, table.data td { border: 1px solid #000; padding: 4px 6px; vertical-align: top; }
        table.data th { background: #eee; }
        .ttd { width: 100%; margin-top: 30px; }
        .ttd td { width: 50%; text-align: center; vertical-align: top; }
        .ruang { height: 70px; }
        .tombol-cetak { position: fixed; top: 12px; right: 12px; font-family: sans-serif; }
        @media print { .tombol-cetak { display: none; } }
    </style>
</head>
<body>
@php
    $rp = fn ($n) => $n === null ? '–' : 'Rp '.number_format($n, 0, ',', '.');
    $jemaat = $p->lingkup === 'jemaat' ? $p->jemaat : null;
    $klasis = $p->lingkup === 'klasis' ? $p->klasis : null;
    $ttd = \App\Support\Kop::ttd($jemaat, $klasis);
    $pemeriksa = array_values(array_filter(array_map('trim', preg_split('/[,;\n]+/', (string) $p->pemeriksa))));
@endphp
<button class="tombol-cetak" onclick="window.print()">Cetak</button>
<x-kop-surat :kop="\App\Support\Kop::untuk($jemaat, $klasis)" />

<div class="judul">Berita Acara Pemeriksaan<br>Badan Pengawas Perbendaharaan</div>
<table class="isi">
    <tr><td style="width:35%">Yang diperiksa</td><td>:</td><td>{{ $ttd['badan'] }}</td></tr>
    <tr><td>Dasar</td><td>:</td><td>Permintaan tanggal {{ $p->diminta_pada->translatedFormat('d F Y') }} — {{ \App\Models\PemeriksaanBpp::ALASAN[$p->alasan] ?? '' }}{{ $p->nomor_surat_tugas ? '; Surat Tugas No. '.$p->nomor_surat_tugas : '' }}</td></tr>
    <tr><td>Periode yang diperiksa</td><td>:</td><td>{{ $p->periode_dari->translatedFormat('d F Y') }} s.d. {{ $p->periode_sampai->translatedFormat('d F Y') }}</td></tr>
    <tr><td>Tanggal pemeriksaan</td><td>:</td><td>{{ optional($p->tanggal_periksa)->translatedFormat('d F Y') ?? '–' }}</td></tr>
    <tr><td>Saldo buku kas</td><td>:</td><td>{{ $rp($p->saldo_buku) }}</td></tr>
    <tr><td>Kas fisik</td><td>:</td><td>{{ $rp($p->kas_fisik) }}{{ $p->selisih ? ' (selisih '.$rp($p->selisih).')' : '' }}</td></tr>
</table>

<h4>Kesimpulan</h4>
<p>{{ $p->kesimpulan ?: '–' }}</p>

<h4>Temuan dan Rekomendasi</h4>
<table class="data">
    <thead><tr><th style="width:6%">No</th><th>Temuan</th><th style="width:30%">Rekomendasi</th><th style="width:15%">Nilai</th></tr></thead>
    <tbody>
        @forelse($p->temuan as $i => $t)
            <tr><td style="text-align:center">{{ $i + 1 }}</td><td>{{ $t->uraian }}</td><td>{{ $t->rekomendasi }}</td><td style="text-align:right">{{ $t->nilai ? $rp($t->nilai) : '' }}</td></tr>
        @empty
            <tr><td colspan="4" style="text-align:center">Tidak ada temuan.</td></tr>
        @endforelse
    </tbody>
</table>

<p style="margin-top:16px">Hasil pemeriksaan ini disampaikan kepada {{ $ttd['badan'] }} untuk diketahui dan ditindaklanjuti (PK 3 Pasal 10 ayat 5).</p>
<table class="ttd">
    <tr>
        <td>Pemeriksa,<div class="ruang"></div>@forelse($pemeriksa as $n)<div><b><u>{{ $n }}</u></b></div>@empty<b>..............................</b>@endforelse</td>
        <td>Mengetahui,<br>{{ $ttd['sebutan_ketua'] }} {{ $ttd['badan'] }}<div class="ruang"></div><b><u>{{ $ttd['ketua']->nama ?? '..............................' }}</u></b></td>
    </tr>
</table>
</body>
</html>
