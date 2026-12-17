{{-- Kepala lampiran ketetapan. Parameter: $tentang, $ke (opsional, mis. "I") --}}
<table style="margin-left:45%;margin-bottom:12pt">
    <tr><td colspan="3" style="font-size:11pt" class="tebal">LAMPIRAN{{ isset($ke) ? ' '.$ke : '' }} KETETAPAN {{ strtoupper($buku->nama_jenis) }}{{ $buku->ke ? ' KE-'.strtoupper($buku->ke) : '' }} KLASIS {{ strtoupper($namaKlasis) }}</td></tr>
    <tr><td style="font-size:11pt">NOMOR</td><td style="font-size:11pt">:</td><td style="font-size:11pt">{{ $nomor }}</td></tr>
    <tr><td style="font-size:11pt">TENTANG</td><td style="font-size:11pt">:</td><td style="font-size:11pt">{{ strtoupper($tentang) }}</td></tr>
</table>
