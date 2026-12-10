<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Surat Atestasi {{ $atestasi->nomor_surat }}</title>
    <style>
        @page { size: A4 portrait; margin: 18mm 20mm; }
        body { font-family: 'Times New Roman', Times, serif; color: #000; font-size: 12pt; line-height: 1.45; margin: 0; }
        .kop { width: 100%; border-bottom: 3px double #000; padding-bottom: 8px; margin-bottom: 18px; }
        .kop td { vertical-align: middle; }
        .kop img { width: 74px; height: auto; }
        .kop .teks { text-align: center; text-transform: uppercase; }
        .kop .utama { font-size: 14pt; font-weight: bold; letter-spacing: .5px; }
        .kop .sub { font-size: 12pt; font-weight: bold; }
        .kop .alamat { font-size: 9.5pt; font-style: italic; text-transform: none; }
        .judul { text-align: center; margin-bottom: 18px; }
        .judul .nama { font-size: 15pt; font-weight: bold; text-decoration: underline; letter-spacing: 1px; }
        .judul .nomor { font-size: 11pt; margin-top: 2px; }
        p { margin: 0 0 10px; text-align: justify; }
        table.data { width: 100%; border-collapse: collapse; margin: 6px 0 14px; font-size: 11pt; }
        table.data th, table.data td { border: 1px solid #000; padding: 5px 6px; vertical-align: top; }
        table.data th { background: #eee; text-align: center; }
        .ttd { width: 100%; margin-top: 30px; }
        .ttd td { width: 50%; text-align: center; vertical-align: top; }
        .ruang { height: 70px; }
        .catatan { margin-top: 24px; font-size: 9.5pt; color: #333; border-top: 1px solid #999; padding-top: 6px; }
        .tombol-cetak { position: fixed; top: 12px; right: 12px; font-family: sans-serif; }
        @media print { .tombol-cetak { display: none; } }
    </style>
</head>
<body>
@php($logo = null)
@if(isset($setting) && $setting->logo_path && file_exists(storage_path('app/public/'.$setting->logo_path)))
    @php($logo = 'data:image/'.pathinfo($setting->logo_path, PATHINFO_EXTENSION).';base64,'.base64_encode(file_get_contents(storage_path('app/public/'.$setting->logo_path))))
@endif
@php($asal = $atestasi->jemaatAsal)

<button class="tombol-cetak" onclick="window.print()">Cetak</button>

<table class="kop">
    <tr>
        <td style="width: 15%; text-align: center;">@if($logo)<img src="{{ $logo }}" alt="">@endif</td>
        <td class="teks">
            <div class="utama">{{ $setting->site_name ?? 'Gereja Protestan Indonesia di Papua' }}</div>
            <div class="sub">Majelis Jemaat {{ $asal->nama_jemaat ?? '' }}</div>
            <div class="sub" style="font-weight: normal">{{ $asal->klasis->nama_klasis ?? '' }}</div>
            <div class="alamat">{{ $asal->alamat_gereja ?? $setting->contact_address ?? '' }}</div>
        </td>
    </tr>
</table>

<div class="judul">
    <div class="nama">SURAT ATESTASI</div>
    <div class="nomor">Nomor: {{ $atestasi->nomor_surat }}</div>
</div>

<p>Majelis Jemaat {{ $asal->nama_jemaat ?? '' }}, {{ $asal->klasis->nama_klasis ?? '' }}, Gereja Protestan Indonesia di Papua, dengan ini menerangkan bahwa yang tersebut di bawah ini adalah anggota jemaat kami:</p>

<table class="data">
    <thead>
        <tr>
            <th style="width: 5%">No</th>
            <th>Nama lengkap</th>
            <th style="width: 24%">Tempat, tanggal lahir</th>
            <th style="width: 13%">Hubungan</th>
            <th style="width: 15%">Baptis</th>
            <th style="width: 15%">Sidi</th>
        </tr>
    </thead>
    <tbody>
        @foreach($atestasi->anggota as $i => $a)
            <tr>
                <td style="text-align: center">{{ $i + 1 }}</td>
                <td>{{ $a->nama_lengkap }}</td>
                <td>{{ $a->tempat_lahir ?: '-' }}, {{ $a->tanggal_lahir ? \Carbon\Carbon::parse($a->tanggal_lahir)->translatedFormat('d F Y') : '-' }}</td>
                <td>{{ $a->status_dalam_keluarga ?: '-' }}</td>
                <td>{{ $a->tanggal_baptis ? \Carbon\Carbon::parse($a->tanggal_baptis)->translatedFormat('d M Y') : '-' }}</td>
                <td>{{ $a->tanggal_sidi ? \Carbon\Carbon::parse($a->tanggal_sidi)->translatedFormat('d M Y') : '-' }}</td>
            </tr>
        @endforeach
    </tbody>
</table>

<p>
    Atas permohonan yang bersangkutan{{ $atestasi->alasan ? ' ('.$atestasi->alasan.')' : '' }}, keanggotaannya kami serahkan dengan kasih kepada
    @if($atestasi->jenis === 'antar_jemaat')
        <strong>Majelis Jemaat {{ $atestasi->jemaatTujuan->nama_jemaat ?? '' }}, {{ $atestasi->jemaatTujuan->klasis->nama_klasis ?? '' }}</strong>, Gereja Protestan Indonesia di Papua.
    @else
        <strong>{{ $atestasi->gereja_tujuan }}</strong>{{ $atestasi->alamat_tujuan ? ', '.$atestasi->alamat_tujuan : '' }}.
    @endif
    Selama menjadi anggota jemaat kami, yang bersangkutan tidak berada di bawah penggembalaan khusus.
</p>
<p>Kami mohon kiranya saudara-saudara ini diterima dalam persekutuan jemaat yang baru dan dilayani dalam kasih Tuhan Yesus Kristus. Demikian surat atestasi ini dibuat untuk dipergunakan sebagaimana mestinya.</p>

<table class="ttd">
    <tr>
        <td></td>
        <td>{{ $asal->kota ?? ($asal->klasis->pusat_klasis ?? 'Papua') }}, {{ $atestasi->tanggal_surat->translatedFormat('d F Y') }}</td>
    </tr>
    <tr>
        <td>Majelis Jemaat {{ $asal->nama_jemaat ?? '' }}<br>Sekretaris,</td>
        <td><br>Ketua,</td>
    </tr>
    <tr><td class="ruang"></td><td class="ruang"></td></tr>
    <tr>
        <td>( ........................................ )</td>
        <td>( ........................................ )</td>
    </tr>
</table>

@if($atestasi->jenis === 'antar_jemaat')
    <div class="catatan">Surat ini tercatat dalam sistem informasi GPI Papua. Jemaat tujuan menerima atestasi melalui menu Atestasi &rsaquo; Masuk.</div>
@endif
</body>
</html>
