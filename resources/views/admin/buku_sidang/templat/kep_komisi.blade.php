@extends('admin.buku_sidang.templat._word')
@section('isi')
@php
    $tentang = 'Pembagian Komisi '.$buku->nama_jenis.($buku->ke ? ' ke-'.$buku->ke : '').' Klasis '.$namaKlasis.' Tahun '.$buku->tahun;
    $komisi = [
        'KOMISI I' => 'Program Bidang Pelayanan dan Pendidikan',
        'KOMISI II' => 'Program Bidang Keuangan dan Pembangunan serta Anggaran Pendapatan dan Belanja',
        'KOMISI III' => 'Program Bidang Organisasi serta Informasi dan Komunikasi',
    ];
@endphp
<div class="Tegak">
@include('admin.buku_sidang.templat._ketetapan', [
    'tentang' => $tentang,
    'menimbang' => [
        'bahwa untuk membahas bahan-bahan '.$buku->nama_jenis.' secara mendalam perlu dibentuk komisi-komisi;',
        'bahwa berdasarkan pertimbangan huruf a, perlu menetapkan Ketetapan tentang '.$tentang.'.',
    ],
    'memperhatikan' => ['Tata Tertib '.$buku->nama_jenis.';', 'Pembahasan dalam Sidang Pleno '.$buku->nama_jenis.'.'],
    'diktum' => [
        'Pertama' => 'Membentuk komisi-komisi beserta pimpinan, anggota, dan bahan pembahasannya sebagaimana tercantum dalam lampiran ketetapan ini.',
        'Kedua' => 'Hasil sidang komisi dilaporkan dalam Sidang Pleno untuk ditetapkan.',
        'Ketiga' => 'Ketetapan ini berlaku sejak tanggal ditetapkan.',
    ],
])
</div>
@include('admin.buku_sidang.templat._halaman_baru')
<div class="Tegak">
@include('admin.buku_sidang.templat._lampiran', ['tentang' => $tentang])
<p class="judul">PEMBAGIAN KOMISI</p>
@foreach($komisi as $nama => $bahan)
    <h3>{{ $nama }} — {{ $bahan }}</h3>
    <table class="grid" style="margin-bottom:9pt">
        <tr><th style="width:8%">No</th><th style="width:47%">Nama</th><th style="width:45%">Jabatan dalam Komisi / Utusan</th></tr>
        <tr><td class="tengah">1</td><td><span class="isian">&nbsp;</span></td><td>Ketua</td></tr>
        <tr><td class="tengah">2</td><td><span class="isian">&nbsp;</span></td><td>Sekretaris</td></tr>
        @foreach(range(3, 10) as $n)
            <tr><td class="tengah">{{ $n }}</td><td><span class="isian">&nbsp;</span></td><td>Anggota</td></tr>
        @endforeach
    </table>
@endforeach
@include('admin.buku_sidang.templat._ttd')
</div>
@endsection
