<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Keuangan {{ $wadah->nama_wadah }} {{ $tahun }}</title>
    <style>
        @page { size: 21.59cm 33cm; margin: 16mm; }
        body { font-family: Arial, Helvetica, sans-serif; font-size: 10pt; color: #111; margin: 0; }
        h1 { font-size: 14pt; margin: 0; }
        h2 { font-size: 11pt; margin: 16px 0 6px; }
        .sub { color: #444; margin: 2px 0 12px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #999; padding: 4px 6px; }
        th { background: #eee; text-align: left; }
        .r { text-align: right; }
        tfoot td { font-weight: bold; }
        .ringkas td { border: none; padding: 2px 0; }
        .ttd { margin-top: 32px; width: 100%; }
        .ttd td { border: none; text-align: center; width: 50%; }
        .tombol-cetak { position: fixed; top: 10px; right: 10px; }
        @media print { .tombol-cetak { display: none; } }
    </style>
</head>
<body>
@php
    $rp = fn ($n) => number_format((float) $n, 0, ',', '.');
    $realMasuk = $penerimaan->sum('jumlah_realisasi');
    $realKeluar = $pengeluaran->sum('jumlah_realisasi');
    $terkunci = $kodeBuku ? \App\Support\Periode::sampai($kodeBuku) : null;
@endphp
<button class="tombol-cetak" onclick="window.print()">Cetak</button>
<x-kop-surat :kop="\App\Support\Kop::wilayahPengguna()" ukuran="kecil" />
<h1>Laporan Keuangan {{ $wadah->nama_lengkap ?: $wadah->nama_wadah }}</h1>
<p class="sub">{{ $setting->site_name ?? 'GPI Papua' }} · {{ $unit }} · Tahun anggaran {{ $tahun }}
    · dicetak {{ now()->translatedFormat('d F Y H:i') }}@if($terkunci) · buku ditutup sampai {{ $terkunci->translatedFormat('d F Y') }}@else · buku belum ditutup (angka sementara)@endif</p>

<table class="ringkas" style="width:60%">
    <tr><td>Saldo awal (akhir tahun sebelumnya)</td><td class="r">Rp {{ $rp($saldoAwal) }}</td></tr>
    <tr><td>Jumlah penerimaan</td><td class="r">Rp {{ $rp($realMasuk) }}</td></tr>
    <tr><td>Jumlah pengeluaran</td><td class="r">Rp {{ $rp($realKeluar) }}</td></tr>
    <tr><td><strong>Saldo akhir</strong></td><td class="r"><strong>Rp {{ $rp($saldoAwal + $realMasuk - $realKeluar) }}</strong></td></tr>
</table>

@foreach(['Penerimaan' => $penerimaan, 'Pengeluaran' => $pengeluaran] as $judul => $daftar)
    <h2>{{ $judul }}</h2>
    <table>
        <thead><tr><th style="width:5%">No</th><th>Pos anggaran</th><th class="r">Target</th><th class="r">Realisasi</th><th class="r">Selisih</th></tr></thead>
        <tbody>
            @forelse($daftar as $i => $p)
                <tr><td>{{ $i + 1 }}</td><td>{{ $p->nama_pos_anggaran }}</td><td class="r">{{ $rp($p->jumlah_target) }}</td><td class="r">{{ $rp($p->jumlah_realisasi) }}</td><td class="r">{{ $rp($p->selisih) }}</td></tr>
            @empty
                <tr><td colspan="5">Tidak ada pos.</td></tr>
            @endforelse
        </tbody>
        <tfoot><tr><td colspan="2">Jumlah</td><td class="r">{{ $rp($daftar->sum('jumlah_target')) }}</td><td class="r">{{ $rp($daftar->sum('jumlah_realisasi')) }}</td><td class="r">{{ $rp($daftar->sum('jumlah_target') - $daftar->sum('jumlah_realisasi')) }}</td></tr></tfoot>
    </table>
@endforeach

<table class="ttd">
    <tr><td>Mengetahui,<br>Ketua {{ $wadah->nama_wadah }}</td><td>Bendahara {{ $wadah->nama_wadah }}</td></tr>
    <tr><td style="height:60px"></td><td></td></tr>
    <tr>@foreach(['Ketua', 'Bendahara'] as $j)<td>{{ $pengurus[$j] ?? '(................................)' }}</td>@endforeach</tr>
</table>
</body>
</html>
