@extends('admin.buku_sidang.templat._word')
@section('isi')
@php $tentang = preg_replace('/^.*?\btentang\s+/i', '', $bagian->judul); @endphp
<div class="Tegak">
@include('admin.buku_sidang.templat._ketetapan', [
    'tentang' => $tentang,
    'menimbang' => ['bahwa ................................................................;', 'bahwa berdasarkan pertimbangan huruf a, perlu menetapkan Ketetapan tentang '.$tentang.'.'],
    'memperhatikan' => ['Pembahasan dalam Sidang Pleno '.$buku->nama_jenis.'.'],
    'diktum' => [
        'Pertama' => '<span class="isian">.................................................................</span>',
        'Kedua' => 'Ketetapan ini berlaku sejak tanggal ditetapkan.',
    ],
])
</div>
@endsection
