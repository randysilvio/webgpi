@extends('admin.buku_sidang.templat._word')
@section('isi')
@php $tentang = 'Program dan Anggaran Pendapatan dan Belanja Klasis '.$namaKlasis.' Tahun '.$buku->tahun_program; @endphp
<div class="Tegak">
@include('admin.buku_sidang.templat._ketetapan', [
    'tentang' => $tentang,
    'menimbang' => [
        'bahwa pelayanan Klasis '.$namaKlasis.' perlu dilaksanakan secara terencana, terukur, dan bertanggung jawab;',
        'bahwa program dan anggaran tahun '.$buku->tahun_program.' telah dibahas dalam sidang komisi dan sidang pleno;',
        'bahwa berdasarkan pertimbangan huruf a dan b, perlu menetapkan Ketetapan tentang '.$tentang.'.',
    ],
    'memperhatikan' => [
        'Ketetapan tentang Penerimaan Laporan Realisasi Program dan Anggaran Tahun '.$buku->tahun.';',
        'Laporan komisi-komisi dan pembahasan dalam Sidang Pleno '.$buku->nama_jenis.'.',
    ],
    'diktum' => [
        'Pertama' => 'Program Kerja Klasis '.e($namaKlasis).' Tahun '.$buku->tahun_program.' sebagaimana tercantum dalam Lampiran I ketetapan ini.',
        'Kedua' => 'Anggaran Pendapatan dan Belanja Klasis '.e($namaKlasis).' Tahun '.$buku->tahun_program.' sebagaimana tercantum dalam Lampiran II ketetapan ini.',
        'Ketiga' => 'Menugaskan Majelis Pekerja Klasis untuk melaksanakan dan mempertanggungjawabkan program dan anggaran ini pada '.e($buku->nama_jenis).' berikutnya.',
        'Keempat' => 'Ketetapan ini berlaku sejak 1 Januari '.$buku->tahun_program.'.',
    ],
])
</div>

@include('admin.buku_sidang.templat._putus')
<div class="Datar">
@include('admin.buku_sidang.templat._lampiran', ['tentang' => $tentang, 'ke' => 'I'])
<p class="judul">PROGRAM KERJA KLASIS {{ strtoupper($namaKlasis) }} TAHUN {{ $buku->tahun_program }}</p>
<table class="grid">
    <tr>
        <th style="width:3%">No</th><th style="width:12%">Program</th><th style="width:13%">Kegiatan</th><th style="width:11%">Tujuan</th>
        <th style="width:9%">Sasaran</th><th style="width:10%">Indikator</th><th style="width:7%">Waktu</th><th style="width:7%">Tempat</th>
        <th style="width:9%">Penanggung Jawab</th><th style="width:8%">Sumber Dana</th><th style="width:11%">Biaya (Rp)</th>
    </tr>
    <tr>@foreach(range(1, 11) as $k)<th style="font-size:8pt;background:#F2F2F2">{{ $k }}</th>@endforeach</tr>
    @foreach($bidang as $b)
        <tr class="subjudul"><td colspan="11">{{ $b }}</td></tr>
        @foreach(range(1, 3) as $n)
            <tr><td class="tengah">{{ $n }}</td><td><span class="isian">&nbsp;</span></td>@foreach(range(1, 9) as $k)<td></td>@endforeach</tr>
        @endforeach
    @endforeach
</table>

@include('admin.buku_sidang.templat._halaman_baru')
@include('admin.buku_sidang.templat._lampiran', ['tentang' => $tentang, 'ke' => 'II'])
<p class="judul">ANGGARAN PENDAPATAN DAN BELANJA KLASIS {{ strtoupper($namaKlasis) }}<br>TAHUN {{ $buku->tahun_program }}</p>
@include('admin.buku_sidang.templat._apb', ['apb' => $apb, 'apbLalu' => $apbLalu, 'kolom' => 'rencana'])
@include('admin.buku_sidang.templat._ttd')
</div>
@endsection
