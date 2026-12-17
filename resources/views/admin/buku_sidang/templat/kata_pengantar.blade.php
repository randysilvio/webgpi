@extends('admin.buku_sidang.templat._word')
@section('isi')
<div class="Tegak">
    <p class="judul">KATA PENGANTAR</p>
    @php
        $kalimat = e($buku->nama_jenis.($buku->ke ? ' ke-'.$buku->ke : '').' Klasis '.$namaKlasis).' telah dilaksanakan'
            .($buku->tempat ? ' di '.e($buku->tempat) : '').($waktuSidang ? ' pada '.e($waktuSidang) : '')
            .($buku->tema ? ', dengan tema "<i>'.e($buku->tema).'</i>"' : '')
            .($buku->subtema ? ' dan subtema "<i>'.e($buku->subtema).'</i>"' : '');
    @endphp
    <p style="text-indent:1.25cm">Puji dan syukur kepada Tuhan Yesus Kristus, Kepala Gereja, karena atas penyertaan-Nya {!! $kalimat !!}.</p>
    <p style="text-indent:1.25cm">Buku ini memuat seluruh ketetapan {{ $buku->nama_jenis }}, termasuk Program dan Anggaran Pendapatan dan Belanja Klasis Tahun {{ $buku->tahun_program }}, sebagai pedoman bagi Majelis Pekerja Klasis, jemaat-jemaat, dan wadah pelayanan kategorial dalam melaksanakan tugas panggilan gereja di wilayah Klasis {{ $namaKlasis }}.</p>
    <p style="text-indent:1.25cm"><span class="isian">[Tambahkan ucapan terima kasih kepada pemerintah daerah, Majelis Pekerja Sinode, panitia, dan seluruh peserta.]</span></p>
    <p style="text-indent:1.25cm">Kiranya buku ini dapat dipergunakan dengan sebaik-baiknya. Tuhan Yesus memberkati.</p>

    <table style="margin-left:50%;margin-top:24pt">
        <tr><td class="tengah" style="font-size:12pt">{{ $buku->ditetapkan_di ?: $buku->tempat }}, {{ $tanggalTetap }}</td></tr>
        <tr><td class="tengah tebal" style="font-size:12pt">MAJELIS PEKERJA KLASIS {{ strtoupper($namaKlasis) }}<br>KETUA,</td></tr>
        <tr><td style="height:60pt">&nbsp;</td></tr>
        <tr><td class="tengah" style="font-size:12pt"><b><u>@if($ketuaMpk){{ trim(($ketuaMpk->gelar_depan ? $ketuaMpk->gelar_depan.' ' : '').$ketuaMpk->nama_lengkap.($ketuaMpk->gelar_belakang ? ', '.$ketuaMpk->gelar_belakang : '')) }}@else<span class="isian">NAMA KETUA MPK</span>@endif</u></b><br>NIPG. {{ $ketuaMpk->nipg ?? '.....................' }}</td></tr>
    </table>
</div>
@endsection
