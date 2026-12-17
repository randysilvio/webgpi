@extends('admin.buku_sidang.templat._word')
@section('isi')
<div class="Tegak">
    <p class="tengah" style="margin-top:36pt"><span class="isian">[Sisipkan logo GPI Papua di sini]</span></p>
    <p class="tengah tebal" style="font-size:20pt;margin-top:48pt">BUKU HASIL</p>
    <p class="tengah tebal" style="font-size:22pt">{{ strtoupper($buku->nama_jenis) }}{{ $buku->ke ? ' KE-'.strtoupper($buku->ke) : '' }}</p>
    <p class="tengah tebal" style="font-size:20pt">KLASIS {{ strtoupper($namaKlasis) }}</p>
    <p class="tengah tebal" style="font-size:16pt;margin-top:12pt">TAHUN {{ $buku->tahun }}</p>

    <p class="tengah" style="font-size:13pt;margin-top:60pt"><b>TEMA:</b></p>
    <p class="tengah" style="font-size:13pt"><i>@if($buku->tema)"{{ $buku->tema }}"@else<span class="isian">Tema</span>@endif</i></p>
    <p class="tengah" style="font-size:13pt;margin-top:12pt"><b>SUBTEMA:</b></p>
    <p class="tengah" style="font-size:13pt"><i>@if($buku->subtema)"{{ $buku->subtema }}"@else<span class="isian">Subtema</span>@endif</i></p>

    <p class="tengah" style="font-size:13pt;margin-top:90pt">{{ $buku->tempat ?: '' }}{{ $buku->tempat && $waktuSidang ? ', ' : '' }}{{ $waktuSidang }}</p>
    <p class="tengah tebal" style="font-size:14pt;margin-top:24pt">GEREJA PROTESTAN INDONESIA DI PAPUA<br>KLASIS {{ strtoupper($namaKlasis) }}</p>
</div>
@endsection
