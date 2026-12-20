@props(['kop' => \App\Support\Kop::data(), 'ukuran' => 'normal'])
{{--
    Kop surat resmi GPI Papua (sinode / klasis / jemaat). Gaya inline agar sama di DomPDF, cetak peramban, dan Word.
        GEREJA PROTESTAN INDONESIA DI PAPUA
        ANGGOTA PERSEKUTUAN GEREJA-GEREJA DI INDONESIA
        MAJELIS PEKERJA SINODE / MAJELIS PEKERJA KLASIS … / MAJELIS JEMAAT … (+ KLASIS …)
        alamat kantor
        Email: …
--}}
@php
    $kecil = $ukuran === 'kecil';
    $keanggotaan = $kop['keanggotaan'] ?? \App\Support\Kop::KEANGGOTAAN;
    // Nama badan panjang (mis. klasis dua kata) diperkecil agar tetap satu baris di F4.
    $badanPanjang = mb_strlen($kop['badan']) > 36;
@endphp
<table style="width:100%; border-collapse:collapse; border-bottom:3px double #000; margin-bottom:{{ $kecil ? '10px' : '16px' }};">
    <tr>
        <td style="width:{{ $kecil ? '60px' : '72px' }}; vertical-align:middle; padding:0 0 6px 0; border:none;">
            @if($kop['logo'])
                <img src="{{ $kop['logo'] }}" alt="Logo GPI Papua" style="width:{{ $kecil ? '54px' : '68px' }}; height:auto;">
            @endif
        </td>
        <td style="text-align:center; vertical-align:middle; padding:0 0 6px 0; border:none; font-family:'Times New Roman', Times, serif; color:#000; line-height:1.25;">
            <div style="font-size:{{ $kecil ? '12.5pt' : '14pt' }}; font-weight:bold; text-transform:uppercase;">{{ $kop['gereja'] }}</div>
            <div style="font-size:{{ $kecil ? '7.5pt' : '8.5pt' }}; font-weight:bold; text-transform:uppercase;">{{ $keanggotaan }}</div>
            <div style="font-size:{{ $badanPanjang ? ($kecil ? '10pt' : '11pt') : ($kecil ? '11.5pt' : '13pt') }}; font-weight:bold; text-transform:uppercase; margin-top:1px;">{{ $kop['badan'] }}</div>
            @if(! empty($kop['sub']))
                <div style="font-size:{{ $kecil ? '10pt' : '11pt' }}; font-weight:bold; text-transform:uppercase;">{{ $kop['sub'] }}</div>
            @endif
            @if(! empty($kop['alamat']))
                <div style="font-size:{{ $kecil ? '9pt' : '10pt' }}; margin-top:2px;">{{ $kop['alamat'] }}</div>
            @endif
            @if(! empty($kop['kontak']))
                <div style="font-size:{{ $kecil ? '9pt' : '10pt' }};">{{ $kop['kontak'] }}</div>
            @endif
        </td>
        <td style="width:{{ $kecil ? '60px' : '72px' }}; border:none;"></td>
    </tr>
</table>
