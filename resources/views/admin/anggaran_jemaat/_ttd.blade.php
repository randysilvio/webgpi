@php
    $tempat = trim((string) ($jemaat->nama_jemaat ?? ''));
@endphp
<p style="text-align:right;font-size:10.5pt;margin-top:1cm">{{ preg_replace('/^Jemaat\s+/i', '', $tempat) }}, {{ now()->translatedFormat('d F Y') }}</p>
<div class="ttd">
    <div>
        <p>{{ $ttd['badan'] }}<br>Ketua,</p>
        <p class="nama">{{ $ttd['ketua']->nama ?? $titik }}</p>
    </div>
    <div>
        <p>&nbsp;<br>Bendahara,</p>
        <p class="nama">{{ $bendahara->nama ?? $titik }}</p>
    </div>
</div>
