@extends('admin.buku_sidang.templat._word')
@section('isi')
@php
    $tentang = 'Penerimaan Laporan Realisasi Program dan Anggaran Klasis '.$namaKlasis.' Tahun '.$buku->tahun;
    $nama = fn ($p) => trim(($p->gelar_depan ? $p->gelar_depan.' ' : '').$p->nama_lengkap.($p->gelar_belakang ? ', '.$p->gelar_belakang : ''));
    $nol = fn ($n) => (int) $n ?: '-';
@endphp
<div class="Tegak">
@include('admin.buku_sidang.templat._ketetapan', [
    'tentang' => $tentang,
    'menimbang' => [
        'bahwa Majelis Pekerja Klasis wajib mempertanggungjawabkan pelaksanaan program dan anggaran kepada '.$buku->nama_jenis.';',
        'bahwa laporan tersebut telah diperiksa oleh Badan Pemeriksa Perbendaharaan Klasis dan dibahas dalam sidang;',
        'bahwa berdasarkan pertimbangan huruf a dan b, perlu menetapkan Ketetapan tentang '.$tentang.'.',
    ],
    'memperhatikan' => [
        'Laporan Majelis Pekerja Klasis '.$namaKlasis.' Tahun '.$buku->tahun.';',
        'Laporan Hasil Pemeriksaan Badan Pemeriksa Perbendaharaan Klasis;',
        'Pemandangan umum dan pembahasan dalam Sidang Pleno '.$buku->nama_jenis.'.',
    ],
    'diktum' => [
        'Pertama' => 'Menerima Laporan Realisasi Program dan Anggaran Klasis '.e($namaKlasis).' Tahun '.$buku->tahun.' sebagaimana tercantum dalam lampiran ketetapan ini.',
        'Kedua' => 'Menerima Laporan Hasil Pemeriksaan Badan Pemeriksa Perbendaharaan Klasis dengan catatan untuk ditindaklanjuti Majelis Pekerja Klasis.',
        'Ketiga' => 'Ketetapan ini berlaku sejak tanggal ditetapkan.',
    ],
])
</div>
@include('admin.buku_sidang.templat._halaman_baru')
<div class="Tegak">
@include('admin.buku_sidang.templat._lampiran', ['tentang' => $tentang])
<p class="judul">LAPORAN MAJELIS PEKERJA KLASIS {{ strtoupper($namaKlasis) }}<br>TAHUN {{ $buku->tahun }}</p>

<h2>I. GAMBARAN UMUM</h2>
<p>Klasis {{ $namaKlasis }} melayani {{ $jemaat->count() }} jemaat{{ $klasis->kabupaten_kota ? ' di wilayah '.$klasis->kabupaten_kota : '' }}. <span class="isian">[Uraikan keadaan umum pelayanan selama tahun {{ $buku->tahun }}.]</span></p>

<h3>A. Majelis Pekerja Klasis dan Pegawai Kantor Klasis</h3>
<table class="grid">
    <tr><th style="width:6%">No</th><th style="width:44%">Nama</th><th style="width:30%">Jabatan</th><th style="width:20%">NIPG</th></tr>
    @php $n = 0; @endphp
    @if($ketuaMpk)<tr><td class="tengah">{{ ++$n }}</td><td>{{ $nama($ketuaMpk) }}</td><td>Ketua MPK</td><td>{{ $ketuaMpk->nipg }}</td></tr>@endif
    @foreach($pegawaiKlasis->where('id', '!=', $ketuaMpk->id ?? 0) as $p)
        <tr><td class="tengah">{{ ++$n }}</td><td>{{ $nama($p) }}</td><td>{{ $p->jabatan_terakhir ?: $p->jenis_pegawai }}</td><td>{{ $p->nipg }}</td></tr>
    @endforeach
    @if($n === 0)<tr><td class="tengah">1</td><td><span class="isian">&nbsp;</span></td><td></td><td></td></tr>@endif
</table>

<h3>B. Koordinator Pelayanan Kategorial (KOMPEL) Klasis</h3>
<table class="grid">
    <tr><th style="width:6%">No</th><th style="width:30%">Wadah</th><th style="width:40%">Nama</th><th style="width:24%">Jabatan</th></tr>
    @php $n = 0; @endphp
    @forelse($kompel as $wadah => $pengurus)
        @foreach($pengurus as $p)
            <tr><td class="tengah">{{ ++$n }}</td><td>{{ $wadah }}</td><td>{{ $p->anggotaJemaat->nama_lengkap ?? '' }}</td><td>{{ $p->jabatan }}</td></tr>
        @endforeach
    @empty
        <tr><td class="tengah">1</td><td></td><td><span class="isian">&nbsp;</span></td><td></td></tr>
    @endforelse
</table>

<h3>C. Pelayan dan Warga Jemaat</h3>
<table class="grid">
    <tr><th style="width:5%">No</th><th style="width:31%">Jemaat</th><th>Pendeta</th><th>Penatua</th><th>Diaken</th><th>Pengajar</th><th>KK</th><th>Jiwa</th></tr>
    @php $tot = array_fill_keys(['pdt', 'pnt', 'dkn', 'pgj', 'kk', 'jiwa'], 0); @endphp
    @foreach($jemaat as $i => $j)
        @php
            $pj = $pejabat->get($j->id, collect());
            $st = $statistik->get($j->id);
            $baris = ['pdt' => $pendeta[$j->id] ?? 0, 'pnt' => $pj['Penatua'] ?? 0, 'dkn' => $pj['Diaken'] ?? 0, 'pgj' => $pj['Pengajar'] ?? 0, 'kk' => $st->kk ?? 0, 'jiwa' => $st->jiwa ?? 0];
            foreach ($baris as $k => $v) { $tot[$k] += $v; }
        @endphp
        <tr><td class="tengah">{{ $i + 1 }}</td><td>{{ $j->nama_jemaat }}</td>@foreach($baris as $v)<td class="angka">{{ $nol($v) }}</td>@endforeach</tr>
    @endforeach
    <tr class="subjudul"><td colspan="2" class="kanan">JUMLAH</td>@foreach($tot as $v)<td class="angka">{{ $nol($v) }}</td>@endforeach</tr>
</table>

<h3>D. Mutasi Warga Jemaat Tahun {{ $buku->tahun }}</h3>
<table class="grid">
    <tr><th style="width:5%">No</th><th style="width:31%">Jemaat</th><th>Lahir</th><th>Baptis</th><th>Sidi</th><th>Nikah</th><th>Meninggal</th><th>Masuk</th><th>Keluar</th></tr>
    @php $kolomMw = ['lahir', 'baptis', 'sidi', 'nikah', 'meninggal', 'masuk', 'keluar']; $totMw = array_fill_keys($kolomMw, 0); @endphp
    @foreach($jemaat as $i => $j)
        @php $mw = $mutasiWarga->get($j->id); @endphp
        <tr><td class="tengah">{{ $i + 1 }}</td><td>{{ $j->nama_jemaat }}</td>
            @foreach($kolomMw as $k)
                @php $totMw[$k] += $mw->{$k} ?? 0; @endphp
                <td class="angka">{{ $nol($mw->{$k} ?? 0) }}</td>
            @endforeach
        </tr>
    @endforeach
    <tr class="subjudul"><td colspan="2" class="kanan">JUMLAH</td>@foreach($totMw as $v)<td class="angka">{{ $nol($v) }}</td>@endforeach</tr>
</table>
<p style="font-size:10pt"><i>Diisi otomatis dari catatan sakramen, data warga, dan surat atestasi di sistem. Periksa kembali sebelum disahkan.</i></p>

<h2>II. INFORMASI KEPEJABATAN (MUTASI PENDETA)</h2>
<table class="grid">
    <tr><th style="width:5%">No</th><th style="width:25%">Nama</th><th style="width:22%">Nomor / Tanggal SK</th><th style="width:13%">Jenis</th><th style="width:35%">Dari → Ke</th></tr>
    @forelse($mutasi as $i => $m)
        <tr>
            <td class="tengah">{{ $i + 1 }}</td><td>{{ $m->pegawai ? $nama($m->pegawai) : '' }}</td>
            <td>{{ $m->nomor_sk }}<br>{{ $m->tanggal_sk ? \Illuminate\Support\Carbon::parse($m->tanggal_sk)->locale('id')->isoFormat('D MMM Y') : '' }}</td>
            <td>{{ $m->jenis_mutasi }}</td><td>{{ $m->penempatanAsal() }} → {{ $m->penempatanTujuan() }}</td>
        </tr>
    @empty
        <tr><td colspan="5" class="tengah"><i>Tidak ada mutasi pendeta yang tercatat.</i></td></tr>
    @endforelse
</table>

<h2>III. INVENTARIS KANTOR KLASIS</h2>
<table class="grid">
    <tr><th style="width:5%">No</th><th style="width:33%">Nama Barang</th><th style="width:17%">Kategori</th><th style="width:14%">Tahun</th><th style="width:15%">Kondisi</th><th style="width:16%">Nilai (Rp)</th></tr>
    @forelse($aset as $i => $a)
        <tr><td class="tengah">{{ $i + 1 }}</td><td>{{ $a->nama_aset }}</td><td>{{ $a->kategori }}</td><td class="tengah">{{ $a->tanggal_perolehan ? \Illuminate\Support\Carbon::parse($a->tanggal_perolehan)->year : '' }}</td><td>{{ $a->kondisi }}</td><td class="angka">{{ \App\Support\BukuSidangTemplat::rp($a->nilai_perolehan) }}</td></tr>
    @empty
        <tr><td colspan="6" class="tengah"><i>Belum ada inventaris kantor klasis yang tercatat.</i></td></tr>
    @endforelse
</table>
</div>

@include('admin.buku_sidang.templat._putus')
<div class="Datar">
<h2>IV. STATISTIK WARGA JEMAAT TAHUN {{ $buku->tahun }}</h2>
<table class="grid">
    <tr>
        <th rowspan="2" style="width:4%">No</th><th rowspan="2" style="width:20%">Jemaat</th><th rowspan="2">KK</th>
        <th colspan="2">Dewasa</th><th colspan="2">Anak</th><th rowspan="2">Jiwa</th>
        <th colspan="2">Baptis</th><th colspan="2">Sidi</th><th colspan="2">Nikah</th>
    </tr>
    <tr><th>L</th><th>P</th><th>L</th><th>P</th><th>S</th><th>B</th><th>S</th><th>B</th><th>S</th><th>B</th></tr>
    @php $kolom = ['kk', 'dewasa_l', 'dewasa_p', 'anak_l', 'anak_p', 'jiwa', 'baptis_s', 'baptis_b', 'sidi_s', 'sidi_b', 'nikah_s', 'nikah_b']; $tot = array_fill_keys($kolom, 0); @endphp
    @foreach($jemaat as $i => $j)
        @php
            $st = $statistik->get($j->id);
            $v = [];
            foreach ($kolom as $k) {
                $v[$k] = match ($k) {
                    'baptis_b' => ($st->jiwa ?? 0) - ($st->baptis_s ?? 0),
                    'sidi_b' => ($st->jiwa ?? 0) - ($st->sidi_s ?? 0),
                    default => (int) ($st->$k ?? 0),
                };
                $tot[$k] += $v[$k];
            }
        @endphp
        <tr><td class="tengah">{{ $i + 1 }}</td><td>{{ $j->nama_jemaat }}</td>@foreach($v as $x)<td class="angka">{{ $nol($x) }}</td>@endforeach</tr>
    @endforeach
    <tr class="subjudul"><td colspan="2" class="kanan">JUMLAH</td>@foreach($tot as $x)<td class="angka">{{ $nol($x) }}</td>@endforeach</tr>
</table>
<p style="font-size:9pt"><i>S = sudah, B = belum. Dewasa = usia 17 tahun ke atas. Sumber: data anggota jemaat aktif dalam sistem per {{ now()->locale('id')->isoFormat('D MMMM Y') }}.</i></p>

@include('admin.buku_sidang.templat._halaman_baru')
<h2>V. REALISASI PROGRAM TAHUN {{ $buku->tahun }}</h2>
<table class="grid">
    <tr><th style="width:4%">No</th><th style="width:20%">Program</th><th style="width:22%">Kegiatan</th><th style="width:16%">Realisasi</th><th style="width:12%">Biaya (Rp)</th><th style="width:14%">Kendala</th><th style="width:12%">Ket.</th></tr>
    @foreach(['BIDANG I — PELAYANAN DAN PENDIDIKAN', 'BIDANG II — KEUANGAN DAN PEMBANGUNAN', 'BIDANG III — ORGANISASI', 'BIDANG IV — INFORMASI DAN KOMUNIKASI'] as $b)
        <tr class="subjudul"><td colspan="7">{{ $b }}</td></tr>
        @foreach(range(1, 3) as $n)
            <tr><td class="tengah">{{ $n }}</td><td><span class="isian">&nbsp;</span></td><td></td><td></td><td></td><td></td><td></td></tr>
        @endforeach
    @endforeach
</table>

@include('admin.buku_sidang.templat._halaman_baru')
<h2>VI. REALISASI ANGGARAN PENDAPATAN DAN BELANJA TAHUN {{ $buku->tahun }}</h2>
@include('admin.buku_sidang.templat._apb', ['apb' => $apb, 'kolom' => 'realisasi'])
@include('admin.buku_sidang.templat._ttd')
</div>
@endsection
