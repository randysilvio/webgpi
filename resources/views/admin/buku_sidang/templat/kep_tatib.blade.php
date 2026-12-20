@extends('admin.buku_sidang.templat._word')
@section('isi')
@php
    $tentang = 'Tata Tertib '.$buku->nama_jenis.($buku->ke ? ' ke-'.$buku->ke : '').' Klasis '.$namaKlasis.' Tahun '.$buku->tahun;
    $rapat = $buku->nama_jenis;
    $sidangKlasis = $buku->jenis === 'Sidang Klasis';
    // PP No. 2 tentang Klasis: Pasal 3 (persidangan & rapat kerja) dan Pasal 4 (peserta sidang klasis).
    $peserta = $sidangKlasis
        ? [
            'Peserta Biasa, yang memiliki hak bicara dan hak suara, terdiri atas Majelis Pekerja Sinode, Majelis Pekerja Klasis, Ketua Badan Pengawas Perbendaharaan Klasis, dan utusan setiap jemaat sebanyak 6 (enam) orang, yaitu 1 (satu) Pendeta/Ketua Majelis Jemaat dan 5 (lima) Penatua/Diaken/Pengajar.',
            'Peserta Luar Biasa, yang hanya memiliki hak bicara, terdiri atas Sekretaris dan anggota Badan Pengawas Perbendaharaan Klasis, Komisi Pelayanan Kategorial (KOMPEL) Klasis, peninjau dari jemaat dan pengurus wadah pelayanan kategorial jemaat, serta undangan.',
        ]
        : [
            'Peserta Biasa, yang memiliki hak bicara dan hak suara, terdiri atas Majelis Pekerja Sinode, Majelis Pekerja Klasis, serta Ketua Majelis Jemaat dan 2 (dua) orang Penatua/Diaken dari setiap jemaat.',
            'Peserta Luar Biasa, yang hanya memiliki hak bicara, terdiri atas Badan Pengawas Perbendaharaan Klasis, utusan Komisi Pelayanan Kategorial (KOMPEL) Klasis, serta undangan dan peninjau.',
        ];
    $pimpinan = $sidangKlasis
        ? [
            'Persidangan dipimpin oleh Majelis Pekerja Klasis pada pembukaan sampai terpilihnya Majelis Ketua.',
            'Majelis Ketua dipilih dari Peserta Biasa sebanyak-banyaknya 5 (lima) orang dan memimpin persidangan sampai terpilihnya Majelis Pekerja Klasis baru yang memimpin pleno akhir.',
            'Sekretaris Klasis karena jabatannya adalah Sekretaris Persidangan.',
        ]
        : [
            'Rapat dipimpin oleh Pimpinan Rapat yang terdiri atas Ketua dan Sekretaris.',
            'Pimpinan Rapat bertugas memimpin persidangan, menjaga ketertiban, dan menandatangani ketetapan-ketetapan rapat.',
        ];
    $pasal = [
        ['NAMA, WAKTU DAN TEMPAT', [
            "Rapat ini bernama {$rapat}".($buku->ke ? ' ke-'.$buku->ke : '')." Klasis {$namaKlasis}.",
            'Rapat dilaksanakan'.($buku->tempat ? ' di '.$buku->tempat : '').($waktuSidang ? ' pada '.$waktuSidang : '').'.',
        ]],
        ['PESERTA', array_merge($peserta, [
            'Nama peserta ditetapkan dalam Ketetapan tentang Peserta berdasarkan surat mandat.',
        ])],
        ['KEWAJIBAN PESERTA', [
            'Hadir tepat waktu, mengisi daftar hadir, dan mengikuti seluruh acara rapat.',
            'Menjaga ketertiban serta menghormati pimpinan rapat dan sesama peserta.',
        ]],
        [$sidangKlasis ? 'PIMPINAN PERSIDANGAN' : 'PIMPINAN RAPAT', $pimpinan],
        ['JENIS PERSIDANGAN', [
            'Sidang Pleno, yaitu sidang yang dihadiri seluruh peserta untuk membahas dan menetapkan keputusan.',
            'Sidang Komisi, yaitu sidang kelompok peserta untuk membahas bahan tertentu sesuai Ketetapan tentang Pembagian Komisi.',
        ]],
        ['KUORUM', [
            'Sidang sah apabila dihadiri utusan sekurang-kurangnya 2/3 (dua pertiga) dari jumlah jemaat dalam klasis.',
            'Apabila kuorum belum tercapai, sidang ditunda sampai kuorum terpenuhi.',
        ]],
        ['PENGAMBILAN KEPUTUSAN', [
            'Keputusan diambil atas dasar musyawarah untuk mufakat dalam terang Firman Tuhan.',
            'Keputusan mengenai soal-soal prinsipil yang tidak mencapai mufakat diserahkan kepada Majelis Pekerja Sinode atau ditangguhkan sampai persidangan berikut.',
            'Hal teknis yang tidak prinsipil dan tidak mencapai mufakat dapat diputuskan dengan suara terbanyak Peserta Biasa yang hadir.',
        ]],
        ['PENGESAHAN KEPUTUSAN', [
            'Keputusan '.$rapat.' disampaikan Majelis Pekerja Klasis kepada Majelis Pekerja Sinode untuk disahkan selambat-lambatnya 1 (satu) bulan sesudah '.($sidangKlasis ? 'persidangan' : 'rapat').'.',
            'Sebelum disahkan, keputusan belum dapat dilaksanakan kecuali hal-hal mendesak yang tidak melewati kewenangan Majelis Pekerja Sinode; apabila selambat-lambatnya 3 (tiga) bulan belum disahkan, keputusan dapat dilaksanakan.',
        ]],
        ['PENUTUP', [
            'Hal-hal yang belum diatur dalam Tata Tertib ini diputuskan oleh '.($sidangKlasis ? 'Majelis Ketua' : 'Pimpinan Rapat').' dengan berpedoman pada Tata Gereja GPI di Papua.',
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
