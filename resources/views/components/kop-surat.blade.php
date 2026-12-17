@props(['kop' => \App\Support\Kop::data(), 'ukuran' => 'normal'])
{{-- Kop surat resmi GPI Papua. Gaya inline agar sama di DomPDF, cetak peramban, dan Word. --}}
@php($kecil = $ukuran === 'kecil')
<table style="width:100%; border-collapse:collapse; border-bottom:3px double #000; margin-bottom:{{ $kecil ? '10px' : '16px' }};">
    <tr>
        <td style="width:{{ $kecil ? '60px' : '86px' }}; vertical-align:middle; padding:0 0 6px 0; border:none;">
            @if($kop['logo'])
                <img src="{{ $kop['logo'] }}" alt="Logo GPI Papua" style="width:{{ $kecil ? '54px' : '76px' }}; height:auto;">
            @endif
        </td>
        <td style="text-align:center; vertical-align:middle; padding:0 0 6px 0; border:none; font-family:'Times New Roman', Times, serif; color:#000;">
            <div style="font-size:{{ $kecil ? '12pt' : '15pt' }}; font-weight:bold; text-transform:uppercase; letter-spacing:.5px; line-height:1.2;">{{ $kop['gereja'] }}</div>
            <div style="font-size:{{ $kecil ? '11pt' : '13pt' }}; font-weight:bold; text-transform:uppercase; line-height:1.2;">({{ $kop['singkatan'] }})</div>
            <div style="font-size:{{ $kecil ? '11pt' : '13pt' }}; font-weight:bold; text-transform:uppercase; line-height:1.3;">{{ $kop['badan'] }}</div>
            @if(! empty($kop['sub']))
                <div style="font-size:{{ $kecil ? '10pt' : '11pt' }}; font-weight:bold; text-transform:uppercase;">{{ $kop['sub'] }}</div>
            @endif
            <div style="font-size:{{ $kecil ? '8.5pt' : '9.5pt' }}; font-style:italic; margin-top:2px;">{{ $kop['alamat'] }}@if($kop['kontak']) · {{ $kop['kontak'] }}@endif</div>
        </td>
        <td style="width:{{ $kecil ? '60px' : '86px' }}; border:none;"></td>
    </tr>
</table>
