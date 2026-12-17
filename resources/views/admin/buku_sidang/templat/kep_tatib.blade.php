@extends('admin.buku_sidang.templat._word')
@section('isi')
@php
    $tentang = 'Tata Tertib '.$buku->nama_jenis.($buku->ke ? ' ke-'.$buku->ke : '').' Klasis '.$namaKlasis.' Tahun '.$buku->tahun;
    $rapat = $buku->nama_jenis;
    $pasal = [
        ['NAMA, WAKTU DAN TEMPAT', [
            "Rapat ini bernama {$rapat}".($buku->ke ? ' ke-'.$buku->ke : '')." Klasis {$namaKlasis}.",
            'Rapat dilaksanakan'.($buku->tempat ? ' di '.$buku->tempat : '').($waktuSidang ? ' pada '.$waktuSidang : '').'.',
        ]],
        ['PESERTA', [
            'Peserta terdiri atas Majelis Pekerja Klasis, Badan Pemeriksa Perbendaharaan Klasis, Koordinator Pelayanan Kategorial Klasis, dan utusan jemaat-jemaat yang ditetapkan dalam Ketetapan tentang Peserta.',
            'Peserta memiliki hak bicara dan hak suara; peninjau dan undangan memiliki hak bicara atas izin pimpinan rapat.',
        ]],
        ['KEWAJIBAN PESERTA', [
            'Hadir tepat waktu, mengisi daftar hadir, dan mengikuti seluruh acara rapat.',
            'Menjaga ketertiban serta menghormati pimpinan rapat dan sesama peserta.',
        ]],
        ['PIMPINAN RAPAT', [
            'Rapat dipimpin oleh Pimpinan Rapat yang terdiri atas Ketua dan Sekretaris.',
            'Pimpinan Rapat bertugas memimpin persidangan, menjaga ketertiban, dan menandatangani ketetapan-ketetapan rapat.',
        ]],
        ['JENIS PERSIDANGAN', [
            'Sidang Pleno, yaitu sidang yang dihadiri seluruh peserta untuk membahas dan menetapkan keputusan.',
            'Sidang Komisi, yaitu sidang kelompok peserta untuk membahas bahan tertentu sesuai Ketetapan tentang Pembagian Komisi.',
        ]],
        ['KUORUM', [
            'Sidang Pleno sah apabila dihadiri lebih dari setengah jumlah peserta yang terdaftar.',
            'Apabila kuorum tidak tercapai, sidang ditunda paling lama 30 menit, kemudian dapat dilanjutkan dan dinyatakan sah.',
        ]],
        ['PENGAMBILAN KEPUTUSAN', [
            'Keputusan diambil secara musyawarah untuk mufakat dalam terang Firman Tuhan.',
            'Apabila mufakat tidak tercapai, keputusan diambil berdasarkan suara terbanyak peserta yang hadir.',
        ]],
        ['PENUTUP', [
            'Hal-hal yang belum diatur dalam Tata Tertib ini diputuskan oleh Pimpinan Rapat.',
            'Tata Tertib ini berlaku sejak ditetapkan.',
        ]],
    ];
@endphp
<div class="Tegak">
@include('admin.buku_sidang.templat._ketetapan', [
    'tentang' => $tentang,
    'menimbang' => [
        "bahwa agar {$rapat} berlangsung tertib, lancar, dan mencapai tujuannya perlu adanya tata tertib;",
        'bahwa berdasarkan pertimbangan huruf a, perlu menetapkan Ketetapan tentang '.$tentang.'.',
    ],
    'memperhatikan' => ['Rancangan Tata Tertib yang disampaikan Majelis Pekerja Klasis;', 'Pembahasan dalam Sidang Pleno I '.$rapat.'.'],
    'diktum' => [
        'Pertama' => 'Tata Tertib '.e($rapat).' sebagaimana tercantum dalam lampiran ketetapan ini.',
        'Kedua' => 'Ketetapan ini berlaku sejak tanggal ditetapkan.',
    ],
])
</div>
@include('admin.buku_sidang.templat._halaman_baru')
<div class="Tegak">
@include('admin.buku_sidang.templat._lampiran', ['tentang' => $tentang])
<p class="judul">TATA TERTIB<br>{{ strtoupper($rapat) }}{{ $buku->ke ? ' KE-'.strtoupper($buku->ke) : '' }} KLASIS {{ strtoupper($namaKlasis) }}</p>
<p class="isian" style="font-size:10pt">Periksa dan sesuaikan isi tata tertib ini dengan rancangan yang disahkan dalam sidang pleno.</p>
@foreach($pasal as $i => [$judul, $ayat])
    <p class="tengah tebal" style="margin-top:9pt;margin-bottom:0">Pasal {{ $i + 1 }}</p>
    <p class="tengah tebal">{{ $judul }}</p>
    @foreach($ayat as $j => $a)
        <p style="margin-left:0.75cm;text-indent:-0.75cm">({{ $j + 1 }})&nbsp;&nbsp;{{ $a }}</p>
    @endforeach
@endforeach
@include('admin.buku_sidang.templat._ttd')
</div>
@endsection
