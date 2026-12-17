{{--
  Halaman ketetapan baku.
  Parameter: $tentang, $menimbang (array), $mengingat (array, tambahan), $memperhatikan (array), $diktum (array [label => teks]).
--}}
@php
    $mengingatSemua = array_merge([
        'Tata Gereja GPI Papua Tahun 2022: Tata Dasar Bab X Pasal 17 tentang Klasis;',
        'Peraturan Pokok Nomor 2 tentang Klasis;',
        'Program Kerja Lima Tahunan (Renstra) Sinode GPI Papua;',
    ], $mengingat ?? []);
    $abjad = range('a', 'z');
@endphp
<p class="kop">GEREJA PROTESTAN INDONESIA DI PAPUA</p>
<p class="kop">KETETAPAN {{ strtoupper($buku->nama_jenis) }}{{ $buku->ke ? ' KE-'.strtoupper($buku->ke) : '' }}</p>
<p class="kop">KLASIS {{ strtoupper($namaKlasis) }}</p>
<p class="kop">NOMOR : {{ $nomor }}</p>
<p class="kop" style="margin-top:12pt">TENTANG</p>
<p class="kop" style="margin-bottom:12pt">{{ strtoupper($tentang) }}</p>
<p class="kop" style="margin-bottom:12pt">DENGAN RAHMAT TUHAN YESUS KRISTUS, KEPALA GEREJA<br>{{ strtoupper($buku->nama_jenis) }}{{ $buku->ke ? ' KE-'.strtoupper($buku->ke) : '' }} KLASIS {{ strtoupper($namaKlasis) }}</p>

<table class="pasal" style="width:100%">
    <tr>
        <td style="width:24%">Menimbang</td><td style="width:3%">:</td>
        <td>@foreach($menimbang as $i => $t)<p>{{ $abjad[$i] }}. {{ $t }}</p>@endforeach</td>
    </tr>
    <tr>
        <td>Mengingat</td><td>:</td>
        <td>@foreach($mengingatSemua as $i => $t)<p>{{ $i + 1 }}. {{ $t }}</p>@endforeach</td>
    </tr>
    <tr>
        <td>Memperhatikan</td><td>:</td>
        <td>@foreach($memperhatikan as $i => $t)<p>{{ $i + 1 }}. {{ $t }}</p>@endforeach</td>
    </tr>
</table>

<p class="kop" style="margin:12pt 0">MEMUTUSKAN</p>

<table class="pasal" style="width:100%">
    <tr><td style="width:24%">Menetapkan</td><td style="width:3%">:</td><td class="tebal">{{ strtoupper($tentang) }}</td></tr>
    @foreach($diktum as $label => $t)
        <tr><td>{{ $label }}</td><td>:</td><td><p>{!! $t !!}</p></td></tr>
    @endforeach
</table>

@include('admin.buku_sidang.templat._ttd')
