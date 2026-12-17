@extends('admin.buku_sidang.templat._word')
@section('isi')
@php
    $tentang = 'Peserta '.$buku->nama_jenis.($buku->ke ? ' ke-'.$buku->ke : '').' Klasis '.$namaKlasis.' Tahun '.$buku->tahun;
    $nama = fn ($p) => trim(($p->gelar_depan ? $p->gelar_depan.' ' : '').$p->nama_lengkap.($p->gelar_belakang ? ', '.$p->gelar_belakang : ''));
    $no = 0;
@endphp
<div class="Tegak">
@include('admin.buku_sidang.templat._ketetapan', [
    'tentang' => $tentang,
    'menimbang' => [
        'bahwa '.$buku->nama_jenis.' merupakan wadah evaluasi dan perencanaan pelayanan Klasis '.$namaKlasis.' yang dihadiri oleh unsur-unsur yang ditentukan Tata Gereja;',
        'bahwa untuk keabsahan persidangan perlu ditetapkan peserta yang memiliki hak suara dan hak bicara;',
        'bahwa berdasarkan pertimbangan huruf a dan b, perlu menetapkan Ketetapan tentang '.$tentang.'.',
    ],
    'memperhatikan' => ['Hasil pemeriksaan surat mandat utusan jemaat dan wadah pelayanan kategorial;', 'Pembahasan dalam Sidang Pleno I '.$buku->nama_jenis.'.'],
    'diktum' => [
        'Pertama' => 'Peserta '.e($buku->nama_jenis).' sebagaimana tercantum dalam lampiran ketetapan ini.',
        'Kedua' => 'Peserta sebagaimana dimaksud pada diktum Pertama memiliki hak dan kewajiban sesuai Tata Tertib '.e($buku->nama_jenis).'.',
        'Ketiga' => 'Ketetapan ini berlaku sejak tanggal ditetapkan.',
    ],
])
</div>
@include('admin.buku_sidang.templat._halaman_baru')
<div class="Tegak">
@include('admin.buku_sidang.templat._lampiran', ['tentang' => $tentang])
<p class="judul">DAFTAR PESERTA</p>
<table class="grid">
    <tr><th style="width:6%">No</th><th style="width:38%">Nama</th><th style="width:30%">Jabatan / Utusan</th><th style="width:12%">Status</th><th style="width:14%">Ket.</th></tr>

    <tr class="subjudul"><td colspan="5">A. MAJELIS PEKERJA KLASIS</td></tr>
    @if(($struktur['MPK'] ?? collect())->isNotEmpty())
        {{-- Dari Struktur Organisasi klasis --}}
        @foreach($struktur['MPK'] as $s)
            <tr><td class="tengah">{{ ++$no }}</td><td>@if($s->nama){{ $s->nama }}@else<span class="isian">&nbsp;</span>@endif</td><td>{{ $s->jabatan }} MPK</td><td class="tengah">Peserta</td><td></td></tr>
        @endforeach
    @else
        @if($ketuaMpk)
            <tr><td class="tengah">{{ ++$no }}</td><td>{{ $nama($ketuaMpk) }}</td><td>Ketua MPK</td><td class="tengah">Peserta</td><td></td></tr>
        @endif
        @foreach(['Wakil Ketua', 'Sekretaris', 'Bendahara', 'Anggota'] as $j)
            <tr><td class="tengah">{{ ++$no }}</td><td><span class="isian">&nbsp;</span></td><td>{{ $j }} MPK</td><td class="tengah">Peserta</td><td></td></tr>
        @endforeach
    @endif

    <tr class="subjudul"><td colspan="5">B. PEGAWAI KANTOR KLASIS</td></tr>
    @forelse($pegawaiKlasis as $p)
        <tr><td class="tengah">{{ ++$no }}</td><td>{{ $nama($p) }}</td><td>{{ $p->jabatan_terakhir ?: $p->jenis_pegawai }}</td><td class="tengah">Peninjau</td><td></td></tr>
    @empty
        <tr><td class="tengah">{{ ++$no }}</td><td><span class="isian">&nbsp;</span></td><td></td><td class="tengah">Peninjau</td><td></td></tr>
    @endforelse

    <tr class="subjudul"><td colspan="5">C. BADAN PEMERIKSA PERBENDAHARAAN (BPP) KLASIS</td></tr>
    @if(($struktur['BPP'] ?? collect())->isNotEmpty())
        @foreach($struktur['BPP'] as $s)
            <tr><td class="tengah">{{ ++$no }}</td><td>@if($s->nama){{ $s->nama }}@else<span class="isian">&nbsp;</span>@endif</td><td>{{ $s->jabatan }} BPP</td><td class="tengah">Peserta</td><td></td></tr>
        @endforeach
    @else
        @foreach(['Ketua', 'Sekretaris', 'Anggota'] as $j)
            <tr><td class="tengah">{{ ++$no }}</td><td><span class="isian">&nbsp;</span></td><td>{{ $j }} BPP</td><td class="tengah">Peserta</td><td></td></tr>
        @endforeach
    @endif

    <tr class="subjudul"><td colspan="5">D. KOORDINATOR PELAYANAN KATEGORIAL (KOMPEL) KLASIS</td></tr>
    @forelse($kompel as $k)
        <tr><td class="tengah">{{ ++$no }}</td><td>{{ $k->anggotaJemaat->nama_lengkap ?? '' }}</td><td>Ketua {{ $k->jenisWadah->nama_wadah ?? '' }} Klasis</td><td class="tengah">Peserta</td><td></td></tr>
    @empty
        @foreach(['PAR', 'PP', 'PERWATA', 'PERPRI', 'PERLANSIA'] as $w)
            <tr><td class="tengah">{{ ++$no }}</td><td><span class="isian">&nbsp;</span></td><td>Ketua {{ $w }} Klasis</td><td class="tengah">Peserta</td><td></td></tr>
        @endforeach
    @endforelse

    <tr class="subjudul"><td colspan="5">E. UTUSAN JEMAAT</td></tr>
    @foreach($jemaat as $j)
        <tr><td colspan="5" class="tebal">Jemaat {{ preg_replace('/^Jemaat\s+/i', '', $j->nama_jemaat) }}</td></tr>
        @forelse($pendeta->get($j->id, collect()) as $p)
            <tr><td class="tengah">{{ ++$no }}</td><td>{{ $nama($p) }}</td><td>Ketua Majelis Jemaat</td><td class="tengah">Peserta</td><td></td></tr>
        @empty
            <tr><td class="tengah">{{ ++$no }}</td><td><span class="isian">&nbsp;</span></td><td>Ketua Majelis Jemaat</td><td class="tengah">Peserta</td><td></td></tr>
        @endforelse
        @foreach(['Utusan Penatua', 'Utusan Diaken'] as $u)
            <tr><td class="tengah">{{ ++$no }}</td><td><span class="isian">&nbsp;</span></td><td>{{ $u }}</td><td class="tengah">Peserta</td><td></td></tr>
        @endforeach
    @endforeach

    <tr class="subjudul"><td colspan="5">F. PENINJAU / UNDANGAN</td></tr>
    @foreach(range(1, 3) as $x)
        <tr><td class="tengah">{{ ++$no }}</td><td><span class="isian">&nbsp;</span></td><td></td><td class="tengah">Peninjau</td><td></td></tr>
    @endforeach
</table>
<p style="margin-top:6pt;font-size:10pt"><i>Baris berlatar kuning diisi sesuai surat mandat. Baris yang tidak dipakai dapat dihapus.</i></p>
@include('admin.buku_sidang.templat._ttd')
</div>
@endsection
