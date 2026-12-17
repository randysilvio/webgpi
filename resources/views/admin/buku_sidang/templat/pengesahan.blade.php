@extends('admin.buku_sidang.templat._word')
@section('isi')
<div class="Tegak">
    <p class="judul">LEMBAR PENGESAHAN</p>
    <p class="tengah" style="margin-bottom:24pt">BUKU HASIL {{ strtoupper($buku->nama_jenis) }}{{ $buku->ke ? ' KE-'.strtoupper($buku->ke) : '' }}<br>KLASIS {{ strtoupper($namaKlasis) }} TAHUN {{ $buku->tahun }}</p>

    <p style="text-indent:1.25cm">Buku ini memuat ketetapan-ketetapan {{ $buku->nama_jenis }}{{ $buku->ke ? ' ke-'.$buku->ke : '' }} Klasis {{ $namaKlasis }} yang dilaksanakan{{ $buku->tempat ? ' di '.$buku->tempat : '' }}{{ $waktuSidang ? ' pada '.$waktuSidang : '' }}, sebagai berikut:</p>
    <table class="pasal" style="margin-left:1.25cm">
        @foreach($buku->bagian->where('kelompok', 'isi')->where('sub', false)->values() as $i => $b)
            <tr><td>{{ $i + 1 }}.</td><td>{{ $b->judul }}</td></tr>
        @endforeach
    </table>
    <p style="text-indent:1.25cm;margin-top:6pt">dan telah disahkan dalam sidang pleno untuk dilaksanakan oleh Majelis Pekerja Klasis serta seluruh jemaat dalam wilayah Klasis {{ $namaKlasis }}.</p>

    @include('admin.buku_sidang.templat._ttd')

    <p class="tengah tebal" style="margin-top:24pt">MENGETAHUI,<br>MAJELIS PEKERJA KLASIS {{ strtoupper($namaKlasis) }}<br>KETUA,</p>
    <p style="height:50pt">&nbsp;</p>
    <p class="tengah"><b><u>@if($ketuaMpk){{ $ketuaMpk->nama_lengkap }}@else<span class="isian">NAMA KETUA MPK</span>@endif</u></b><br>NIPG. {{ $ketuaMpk->nipg ?? '.....................' }}</p>
</div>
@endsection
