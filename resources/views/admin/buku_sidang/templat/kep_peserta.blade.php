@extends('admin.buku_sidang.templat._word')
@section('isi')
@php
    $tentang = 'Peserta '.$buku->nama_jenis.($buku->ke ? ' ke-'.$buku->ke : '').' Klasis '.$namaKlasis.' Tahun '.$buku->tahun;
    $nama = fn ($p) => trim(($p->gelar_depan ? $p->gelar_depan.' ' : '').$p->nama_lengkap.($p->gelar_belakang ? ', '.$p->gelar_belakang : ''));
    $no = 0;
    // Tata Gereja PP No. 2: Rakersis = Pasal 3 ayat 3; Sidang Klasis = Pasal 4.
    $sidangKlasis = $buku->jenis === 'Sidang Klasis';
    $biasa = 'Peserta Biasa';
    $luarBiasa = 'Peserta Luar Biasa';
    $bppKlasis = ($struktur['BPP'] ?? collect());
@endphp
<div class="Tegak">
@include('admin.buku_sidang.templat._ketetapan', [
    'tentang' => $tentang,
    'menimbang' => [
        'bahwa '.$buku->nama_jenis.' merupakan wadah evaluasi dan perencanaan pelayanan Klasis '.$namaKlasis.' yang dihadiri oleh unsur-unsur yang ditentukan Tata Gereja;',
        'bahwa untuk keabsahan persidangan perlu ditetapkan peserta biasa yang memiliki hak bicara dan hak suara serta peserta luar biasa yang hanya memiliki hak bicara;',
        'bahwa berdasarkan pertimbangan huruf a dan b, perlu menetapkan Ketetapan tentang '.$tentang.'.',
    ],
    'memperhatikan' => [
        'Peraturan Pokok GPI di Papua Nomor 2 tentang Klasis Pasal '.($sidangKlasis ? '4' : '3 ayat (3)').';',
        'Hasil pemeriksaan surat mandat utusan jemaat dan wadah pelayanan kategorial;',
        'Pembahasan dalam Sidang Pleno I '.$buku->nama_jenis.'.',
    ],
    'diktum' => [
        'Pertama' => 'Peserta '.e($buku->nama_jenis).' sebagaimana tercantum dalam lampiran ketetapan ini.',
        'Kedua' => 'Peserta Biasa memiliki hak bicara dan hak suara; Peserta Luar Biasa, peninjau, dan undangan hanya memiliki hak bicara.',
        'Ketiga' => 'Ketetapan ini berlaku sejak tanggal ditetapkan.',
    ],
])
</div>
@include('admin.buku_sidang.templat._halaman_baru')
<div class="Tegak">
@include('admin.buku_sidang.templat._lampiran', ['tentang' => $tentang])
<p class="judul">DAFTAR PESERTA</p>
<table class="grid">
    <tr><th style="width:6%">No</th><th style="width:36%">Nama</th><th style="width:30%">Jabatan / Utusan</th><th style="width:16%">Status</th><th style="width:12%">Ket.</th></tr>

    <tr class="subjudul"><td colspan="5">A. MAJELIS PEKERJA SINODE</td></tr>
    @forelse($mps as $s)
        <tr><td class="tengah">{{ ++$no }}</td><td>@if($s->nama){{ $s->nama }}@else<span class="isian">&nbsp;</span>@endif</td><td>{{ $s->jabatan }} MPS</td><td class="tengah">{{ $biasa }}</td><td></td></tr>
    @empty
        <tr><td class="tengah">{{ ++$no }}</td><td><span class="isian">&nbsp;</span></td><td>Utusan MPS</td><td class="tengah">{{ $biasa }}</td><td></td></tr>
    @endforelse

    <tr class="subjudul"><td colspan="5">B. MAJELIS PEKERJA KLASIS</td></tr>
    @if(($struktur['MPK'] ?? collect())->isNotEmpty())
        {{-- Dari Struktur Organisasi klasis --}}
        @foreach($struktur['MPK'] as $s)
            <tr><td class="tengah">{{ ++$no }}</td><td>@if($s->nama){{ $s->nama }}@else<span class="isian">&nbsp;</span>@endif</td><td>{{ $s->jabatan }} MPK</td><td class="tengah">{{ $biasa }}</td><td></td></tr>
        @endforeach
    @else
        {{-- Susunan MPK menurut PP No. 2 Pasal 6 ayat 1 --}}
        @if($ketuaMpk)
            <tr><td class="tengah">{{ ++$no }}</td><td>{{ $nama($ketuaMpk) }}</td><td>Ketua MPK</td><td class="tengah">{{ $biasa }}</td><td></td></tr>
        @endif
        @foreach(array_merge($ketuaMpk ? [] : ['Ketua'], ['Wakil Ketua I', 'Wakil Ketua II', 'Sekretaris', 'Wakil Sekretaris', 'Anggota', 'Anggota', 'Anggota']) as $j)
            <tr><td class="tengah">{{ ++$no }}</td><td><span class="isian">&nbsp;</span></td><td>{{ $j }} MPK</td><td class="tengah">{{ $biasa }}</td><td></td></tr>
        @endforeach
    @endif

    <tr class="subjudul"><td colspan="5">C. BADAN PENGAWAS PERBENDAHARAAN (BPP) KLASIS</td></tr>
    @if($bppKlasis->isNotEmpty())
        @foreach($bppKlasis as $s)
            {{-- Sidang Klasis: Ketua BPP peserta biasa, lainnya luar biasa. Rakersis: seluruh BPP peserta luar biasa. --}}
            <tr><td class="tengah">{{ ++$no }}</td><td>@if($s->nama){{ $s->nama }}@else<span class="isian">&nbsp;</span>@endif</td><td>{{ $s->jabatan }} BPP</td><td class="tengah">{{ $sidangKlasis && $s->jabatan === 'Ketua' ? $biasa : $luarBiasa }}</td><td></td></tr>
        @endforeach
    @else
        @foreach(['Ketua', 'Sekretaris', 'Anggota'] as $j)
            <tr><td class="tengah">{{ ++$no }}</td><td><span class="isian">&nbsp;</span></td><td>{{ $j }} BPP</td><td class="tengah">{{ $sidangKlasis && $j === 'Ketua' ? $biasa : $luarBiasa }}</td><td></td></tr>
        @endforeach
    @endif

    <tr class="subjudul"><td colspan="5">D. UTUSAN JEMAAT</td></tr>
    @foreach($jemaat as $j)
        <tr><td colspan="5" class="tebal">Jemaat {{ preg_replace('/^Jemaat\s+/i', '', $j->nama_jemaat) }}</td></tr>
        @forelse($pendeta->get($j->id, collect())->take(1) as $p)
            <tr><td class="tengah">{{ ++$no }}</td><td>{{ $nama($p) }}</td><td>{{ $sidangKlasis ? 'Pendeta / Ketua Majelis Jemaat' : 'Ketua Majelis Jemaat' }}</td><td class="tengah">{{ $biasa }}</td><td></td></tr>
        @empty
            <tr><td class="tengah">{{ ++$no }}</td><td><span class="isian">&nbsp;</span></td><td>{{ $sidangKlasis ? 'Pendeta / Ketua Majelis Jemaat' : 'Ketua Majelis Jemaat' }}</td><td class="tengah">{{ $biasa }}</td><td></td></tr>
        @endforelse
        {{-- Rakersis: 2 Penatua/Diaken. Sidang Klasis: 5 Penatua/Diaken/Pengajar (utusan 6 orang per jemaat). --}}
        @foreach(range(1, $sidangKlasis ? 5 : 2) as $u)
            <tr><td class="tengah">{{ ++$no }}</td><td><span class="isian">&nbsp;</span></td><td>{{ $sidangKlasis ? 'Utusan Penatua/Diaken/Pengajar' : 'Utusan Penatua/Diaken' }}</td><td class="tengah">{{ $biasa }}</td><td></td></tr>
        @endforeach
    @endforeach

    <tr class="subjudul"><td colspan="5">E. KOMISI PELAYANAN KATEGORIAL (KOMPEL) KLASIS</td></tr>
    @forelse($kompel as $k)
        <tr><td class="tengah">{{ ++$no }}</td><td>{{ $k->anggotaJemaat->nama_lengkap ?? '' }}</td><td>Ketua KOMPEL {{ $k->jenisWadah->nama_wadah ?? '' }} Klasis</td><td class="tengah">{{ $luarBiasa }}</td><td></td></tr>
    @empty
        @foreach(['PAR', 'PP', 'PERWATA', 'PERPRI', 'PERLANSIA'] as $w)
            <tr><td class="tengah">{{ ++$no }}</td><td><span class="isian">&nbsp;</span></td><td>Utusan KOMPEL {{ $w }} Klasis</td><td class="tengah">{{ $luarBiasa }}</td><td></td></tr>
        @endforeach
    @endforelse

    <tr class="subjudul"><td colspan="5">F. PEGAWAI KANTOR KLASIS</td></tr>
    @forelse($pegawaiKlasis as $p)
        <tr><td class="tengah">{{ ++$no }}</td><td>{{ $nama($p) }}</td><td>{{ $p->jabatan_terakhir ?: $p->jenis_pegawai }}</td><td class="tengah">Peninjau</td><td></td></tr>
    @empty
        <tr><td class="tengah">{{ ++$no }}</td><td><span class="isian">&nbsp;</span></td><td></td><td class="tengah">Peninjau</td><td></td></tr>
    @endforelse

    <tr class="subjudul"><td colspan="5">G. PENINJAU / UNDANGAN</td></tr>
    @foreach(range(1, 3) as $x)
        <tr><td class="tengah">{{ ++$no }}</td><td><span class="isian">&nbsp;</span></td><td>{{ $sidangKlasis && $x === 1 ? 'Peninjau jemaat / pengurus wadah kategorial jemaat' : '' }}</td><td class="tengah">Peninjau</td><td></td></tr>
    @endforeach
</table>
<p style="margin-top:6pt;font-size:10pt"><i>Baris berlatar kuning diisi sesuai surat mandat. Baris yang tidak dipakai dapat dihapus. Peserta Biasa: hak bicara dan hak suara; Peserta Luar Biasa, peninjau, dan undangan: hak bicara (PP No. 2 Pasal {{ $sidangKlasis ? '4' : '3 ayat 3' }}).</i></p>
@include('admin.buku_sidang.templat._ttd')
</div>
@endsection
