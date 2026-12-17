@extends('admin.buku_sidang.templat._word')
@section('isi')
@php
    $tentang = 'Jadwal Acara '.$buku->nama_jenis.($buku->ke ? ' ke-'.$buku->ke : '').' Klasis '.$namaKlasis.' Tahun '.$buku->tahun;
    $acaraBaku = [
        ['Ibadah Pembukaan', 'Panitia'],
        ['Sambutan-sambutan', 'Panitia'],
        ['Sidang Pleno I: Pengesahan Peserta, Tata Tertib dan Jadwal Acara', 'Pimpinan Rapat'],
        ['Laporan Majelis Pekerja Klasis', 'MPK'],
        ['Laporan Badan Pemeriksa Perbendaharaan', 'BPP Klasis'],
        ['Pemandangan Umum Peserta', 'Pimpinan Rapat'],
        ['Sidang Komisi', 'Pimpinan Komisi'],
        ['Sidang Pleno: Laporan Komisi-komisi', 'Pimpinan Rapat'],
        ['Sidang Pleno: Penetapan Program dan Anggaran Tahun '.$buku->tahun_program, 'Pimpinan Rapat'],
        ['Ibadah Penutupan', 'Panitia'],
    ];
    $perHari = (int) ceil(count($acaraBaku) / max(count($hari), 1));
@endphp
<div class="Tegak">
@include('admin.buku_sidang.templat._ketetapan', [
    'tentang' => $tentang,
    'menimbang' => [
        'bahwa untuk kelancaran '.$buku->nama_jenis.' perlu ditetapkan jadwal acara;',
        'bahwa berdasarkan pertimbangan huruf a, perlu menetapkan Ketetapan tentang '.$tentang.'.',
    ],
    'memperhatikan' => ['Rancangan jadwal acara dari Panitia dan Majelis Pekerja Klasis;', 'Pembahasan dalam Sidang Pleno I '.$buku->nama_jenis.'.'],
    'diktum' => [
        'Pertama' => 'Jadwal Acara '.e($buku->nama_jenis).' sebagaimana tercantum dalam lampiran ketetapan ini.',
        'Kedua' => 'Perubahan jadwal karena keadaan tertentu diatur oleh Pimpinan Rapat.',
        'Ketiga' => 'Ketetapan ini berlaku sejak tanggal ditetapkan.',
    ],
])
</div>
@include('admin.buku_sidang.templat._halaman_baru')
<div class="Tegak">
@include('admin.buku_sidang.templat._lampiran', ['tentang' => $tentang])
<p class="judul">JADWAL ACARA</p>
<table class="grid">
    <tr><th style="width:22%">Hari / Tanggal</th><th style="width:16%">Waktu (WIT)</th><th style="width:40%">Acara</th><th style="width:22%">Penanggung Jawab</th></tr>
    @foreach($hari as $h => $namaHari)
        @php $acara = array_slice($acaraBaku, $h * $perHari, $perHari); @endphp
        @foreach($acara ?: [['', '']] as $k => [$a, $pj])
            <tr>
                <td>{{ $k === 0 ? $namaHari : '' }}</td>
                <td class="tengah"><span class="isian">..... – .....</span></td>
                <td>{{ $a }}</td>
                <td>{{ $pj }}</td>
            </tr>
        @endforeach
    @endforeach
</table>
@include('admin.buku_sidang.templat._ttd')
</div>
@endsection
