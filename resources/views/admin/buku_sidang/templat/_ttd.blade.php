{{-- Blok penetapan & tanda tangan pimpinan rapat --}}
<table style="margin-left:55%;margin-top:12pt">
    <tr><td style="font-size:12pt;padding-right:6pt">Ditetapkan di</td><td style="font-size:12pt">: {{ $buku->ditetapkan_di ?: $buku->tempat }}</td></tr>
    <tr><td style="font-size:12pt;padding-right:6pt">Pada Tanggal</td><td style="font-size:12pt">: {{ $tanggalTetap }}</td></tr>
</table>
<p class="tengah tebal" style="margin-top:12pt">PIMPINAN RAPAT</p>
<table class="ttd">
    <tr><td style="width:50%" class="tebal">KETUA,</td><td style="width:50%" class="tebal">SEKRETARIS,</td></tr>
    <tr><td style="height:60pt">&nbsp;</td><td>&nbsp;</td></tr>
    <tr>
        <td><b><u>@if($buku->nama_ketua){{ $buku->nama_ketua }}@else<span class="isian">NAMA KETUA</span>@endif</u></b><br>NIPG. {{ $buku->nipg_ketua ?: '.....................' }}</td>
        <td><b><u>@if($buku->nama_sekretaris){{ $buku->nama_sekretaris }}@else<span class="isian">NAMA SEKRETARIS</span>@endif</u></b><br>NIPG. {{ $buku->nipg_sekretaris ?: '.....................' }}</td>
    </tr>
</table>
