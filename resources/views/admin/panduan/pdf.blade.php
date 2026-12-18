<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Buku Panduan Pengguna</title>
    {{--
        Header & footer berjalan TIDAK dibuat dengan position:fixed (merusak tabel di DomPDF: satu baris
        per halaman). Keduanya digambar PanduanController lewat callback kanvas, memakai penanda
        data-sampul / data-judul / data-toc di bawah ini.
    --}}
    <style>
        @page { size: 21.59cm 33cm; margin: 3cm 3cm 3cm 4cm; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 9.5pt; color: #2a262e; line-height: 1.55; margin: 0; }
        p { margin: 0 0 7pt; }
        .serif { font-family: 'DejaVu Serif', serif; }
        .putus { page-break-before: always; }

        /* ---------- SAMPUL ---------- */
        .sampul { position: relative; height: 26cm; page-break-after: always; }
        .s-latar { position: absolute; top: -3cm; left: -4cm; width: 21.59cm; height: 19.5cm; background: #7d1324; }
        .s-pita { position: absolute; top: -3cm; left: -4cm; width: 0.8cm; height: 33cm; background: #4f0b16; }
        .s-emas { position: absolute; top: 16.5cm; left: -3.2cm; width: 20.79cm; height: 0.16cm; background: #c9a24d; }
        .s-logo { position: absolute; top: -0.7cm; left: -1cm; width: 2.8cm; height: 2.8cm; background: #fff; border-radius: 1.4cm; }
        .s-logo img { width: 2.1cm; height: 2.1cm; margin: 0.35cm; }
        .s-lembaga { position: absolute; top: -0.35cm; left: 2.3cm; width: 12cm; color: #fff; }
        .s-lembaga .g { font-size: 10pt; font-weight: bold; letter-spacing: 1.4pt; text-transform: uppercase; }
        .s-lembaga .b { font-size: 9.5pt; color: #f0dfe2; margin-top: 2pt; }
        .s-lembaga .k { font-size: 7.5pt; color: #d9b9be; margin-top: 2pt; }
        .s-judul { position: absolute; top: 6.2cm; left: -1cm; width: 15.6cm; color: #fff; }
        .s-judul .atas { font-size: 9.5pt; font-weight: bold; letter-spacing: 3pt; color: #e2c47c; text-transform: uppercase; }
        .s-judul .peran { font-family: 'DejaVu Serif', serif; font-size: 30pt; font-weight: bold; line-height: 1.15; margin-top: 10pt; }
        .s-judul .garis { width: 2.4cm; height: 2.2pt; background: #c9a24d; margin: 16pt 0 12pt; }
        .s-judul .sistem { font-size: 12.5pt; color: #f6eaec; }
        .s-judul .jenjang { display: inline-block; margin-top: 14pt; padding: 3pt 10pt; border: 0.8pt solid #e2c47c; color: #e2c47c; font-size: 8.5pt; font-weight: bold; letter-spacing: 1.6pt; text-transform: uppercase; }
        .s-bawah { position: absolute; top: 18.2cm; left: -1cm; width: 15.6cm; }
        .label { font-size: 7.5pt; font-weight: bold; letter-spacing: 1.4pt; text-transform: uppercase; color: #8d1a2c; }
        .s-bawah .ringkas { font-family: 'DejaVu Serif', serif; font-style: italic; font-size: 11pt; color: #3a353e; line-height: 1.5; margin-top: 5pt; }
        table.meta { width: 100%; border-collapse: collapse; margin-top: 22pt; }
        table.meta td { width: 33%; padding: 7pt 10pt 7pt 0; border-top: 1.4pt solid #7d1324; vertical-align: top; }
        table.meta .kecil { font-size: 7pt; letter-spacing: 1.2pt; text-transform: uppercase; color: #7a7480; }
        table.meta .nilai { font-size: 10.5pt; font-weight: bold; color: #1d1b22; margin-top: 2pt; }
        .s-kaki { position: absolute; top: 25.1cm; left: -1cm; width: 15.6cm; border-top: 0.5pt solid #d9d2d5; padding-top: 6pt; font-size: 7.5pt; color: #7a7480; line-height: 1.5; }

        /* ---------- JUDUL HALAMAN & BAB ---------- */
        .judul-hal { font-family: 'DejaVu Serif', serif; font-size: 18pt; font-weight: bold; color: #1d1b22; padding-bottom: 6pt; border-bottom: 1.6pt solid #7d1324; margin: 0 0 12pt; }
        .bab { margin: 0 0 18pt; }
        .bab .nomor { font-size: 8pt; font-weight: bold; letter-spacing: 2.4pt; color: #a8842f; text-transform: uppercase; }
        .bab h1 { font-family: 'DejaVu Serif', serif; font-size: 21pt; font-weight: bold; color: #1d1b22; margin: 3pt 0 8pt; line-height: 1.2; }
        .bab .rule { height: 2pt; background: #7d1324; }
        .bab .rule2 { height: 0.6pt; background: #c9a24d; margin-top: 1.6pt; }
        .bab .intro { font-size: 9.5pt; color: #5d5763; margin-top: 9pt; }
        h2.sub { font-family: 'DejaVu Serif', serif; font-size: 12.5pt; font-weight: bold; color: #1d1b22; margin: 16pt 0 6pt; }
        h2.sub .nr { color: #8d1a2c; padding-right: 6pt; }
        .mini { font-size: 7.5pt; font-weight: bold; letter-spacing: 1.3pt; text-transform: uppercase; color: #8d1a2c; margin: 9pt 0 4pt; }

        /* ---------- DAFTAR ISI & INFO ---------- */
        table.info { width: 100%; border-collapse: collapse; margin-bottom: 22pt; }
        table.info td { padding: 5pt 8pt; border-bottom: 0.5pt solid #e6e0e3; vertical-align: top; font-size: 9pt; }
        table.info td.k { width: 30%; color: #6b6570; }
        .toc { border-bottom: 0.4pt dotted #c9c1c5; padding: 3.2pt 0; font-size: 9pt; }
        .toc .hal { float: right; color: #3d3842; }
        .toc .nr { float: left; width: 1.1cm; color: #8d1a2c; }
        .toc-bab { font-weight: bold; font-size: 9.5pt; color: #1d1b22; padding-top: 8pt; border-bottom: 0.6pt solid #b9b0b5; }
        .toc-sub { padding-left: 0.6cm; color: #3d3842; }

        /* ---------- ISI ---------- */
        ul.tugas { margin: 4pt 0 8pt; padding: 0; list-style: none; }
        ul.tugas li { position: relative; padding-left: 14pt; margin-bottom: 4pt; }
        ul.tugas li .tanda { position: absolute; left: 1pt; top: 4.2pt; width: 4.5pt; height: 4.5pt; background: #8d1a2c; }
        .catatan { border-left: 2.4pt solid #c9a24d; background: #fbf6ea; padding: 7pt 10pt; margin: 8pt 0 10pt; font-size: 9pt; }
        .catatan b { color: #7a5a12; }
        .baca-saja { border-left: 2.4pt solid #9a949f; background: #f4f2f5; padding: 6pt 10pt; margin: 6pt 0 8pt; font-size: 8.8pt; color: #4b4650; }

        table.angka { width: 100%; border-collapse: separate; border-spacing: 6pt 0; margin: 6pt -6pt 12pt; }
        table.angka td { width: 33%; padding: 9pt 10pt; background: #f7f3f4; border-top: 2pt solid #7d1324; }
        table.angka td.k { border-top-color: #1f7a4d; }
        table.angka td.b { border-top-color: #8a8490; }
        table.angka .n { font-family: 'DejaVu Serif', serif; font-size: 20pt; font-weight: bold; color: #1d1b22; line-height: 1.1; }
        table.angka .t { font-size: 7.5pt; letter-spacing: 1pt; text-transform: uppercase; color: #6b6570; }

        table.peta { width: 100%; border-collapse: collapse; margin: 0 0 10pt; page-break-inside: avoid; }
        table.peta th { text-align: left; font-size: 7.5pt; letter-spacing: 1.2pt; text-transform: uppercase; color: #fff; background: #4a4450; padding: 4pt 8pt; }
        table.peta td { padding: 4pt 8pt; border-bottom: 0.5pt solid #e6e0e3; font-size: 9pt; }
        table.peta td.w { width: 22%; text-align: right; }

        .lencana { font-size: 6.8pt; font-weight: bold; letter-spacing: 1pt; padding: 1.5pt 6pt; border-radius: 2pt; }
        .lencana-Kelola { color: #fff; background: #1f7a4d; }
        .lencana-Baca { color: #4b4650; background: #e4e0e6; }

        .menu { margin: 0 0 6pt; padding-bottom: 10pt; border-bottom: 0.5pt solid #e6e0e3; page-break-inside: avoid; }
        table.kepala { width: 100%; border-collapse: collapse; margin-top: 12pt; }
        table.kepala td { padding: 0; vertical-align: middle; }
        table.kepala h3 { font-family: 'DejaVu Serif', serif; font-size: 12pt; font-weight: bold; color: #1d1b22; margin: 0; }
        table.kepala h3 .nr { color: #8d1a2c; padding-right: 5pt; }
        .jalur { font-size: 7.8pt; color: #807a86; margin: 2pt 0 6pt; }
        .jalur b { color: #5d5763; font-weight: normal; }
        .tujuan { font-size: 9.5pt; }

        table.langkah { width: 100%; border-collapse: collapse; margin: 2pt 0 2pt; }
        table.langkah td { padding: 2.5pt 0; vertical-align: top; }
        table.langkah td.nr { width: 22pt; }
        table.langkah .bulat { width: 13pt; height: 10.5pt; padding-top: 2.5pt; border-radius: 6.5pt; background: #7d1324; color: #fff; font-size: 7pt; font-weight: bold; text-align: center; line-height: 1; }
        table.langkah.abu .bulat { background: #a7a1ac; }

        table.istilah { width: 100%; border-collapse: collapse; }
        table.istilah td { padding: 5pt 8pt; border-bottom: 0.5pt solid #e6e0e3; vertical-align: top; font-size: 9pt; }
        table.istilah td.k { width: 24%; font-weight: bold; color: #1d1b22; }
        .akhir { text-align: center; margin-top: 30pt; font-size: 8pt; letter-spacing: 2pt; color: #a8a2ad; text-transform: uppercase; }
    </style>
</head>
<body>
@php
    $hal = fn (string $id) => $halaman[$id] ?? '';
    $istilah = [
        'APB / APBJ' => 'Anggaran Pendapatan dan Belanja; APBJ untuk tingkat jemaat.',
        'Atestasi' => 'Surat keterangan pindah keanggotaan ke gereja lain.',
        'BPP' => 'Badan Pengawas Perbendaharaan.',
        'DPS' => 'Daftar Pemilih Sementara dalam pemilihan Penatua dan Diaken.',
        'F4' => 'Ukuran kertas 21,59 × 33 cm yang dipakai untuk surat dan laporan.',
        'Kelola' => 'Wewenang menambah, mengubah, dan menghapus data pada suatu menu.',
        'Baca' => 'Wewenang melihat dan mencetak data tanpa mengubahnya.',
        'KOMPEL' => 'Komisi Pelayanan kategorial.',
        'MPK' => 'Majelis Pekerja Klasis.',
        'MPS' => 'Majelis Pekerja Sinode.',
        'PP / PK' => 'Peraturan Pokok / Peraturan Khusus GPI Papua.',
        'Rakersis' => 'Rapat Kerja Klasis.',
        'Tutup buku' => 'Penguncian transaksi satu bulan agar tidak dapat diubah lagi.',
        'Wadah kategorial' => 'Wadah pelayanan menurut usia dan jenis kelamin: PAR, PP, PERWATA, PERPRI, PERLANSIA.',
    ];
@endphp

@foreach($daftarBuku as $bi => $buku)
    @php
        $info = $buku['info'];
        $semua = collect($buku['bagian'])->flatMap(fn ($b) => $b['item']);
        $nKelola = $semua->where('mode', 'Kelola')->count();
        $nBaca = $semua->count() - $nKelola;

        // Daftar isi disusun dari struktur yang sama dengan isi, agar nomor dan urutannya selalu cocok.
        $toc = [
            ["$bi-1", '1', 'Pendahuluan', 0],
            ["$bi-1.1", '1.1', 'Tentang buku ini', 1],
            ["$bi-1.2", '1.2', 'Peran dan tanggung jawab', 1],
            ["$bi-1.3", '1.3', 'Peta wewenang', 1],
            ["$bi-1.4", '1.4', 'Ketentuan penulisan', 1],
            ["$bi-2", '2', 'Memulai', 0],
        ];
        foreach ($buku['umum'] as $u => [$judul]) {
            $toc[] = ["$bi-2.".($u + 1), '2.'.($u + 1), $judul, 1];
        }
        foreach ($buku['bagian'] as $k => $b) {
            $no = $k + 3;
            $toc[] = ["$bi-$no", (string) $no, $b['judul'], 0];
            foreach ($b['item'] as $j => $m) {
                $toc[] = ["$bi-$no.".($j + 1), "$no.".($j + 1), $m['label'], 1];
            }
        }
        $toc[] = ["$bi-L", 'L', 'Lampiran: Daftar istilah dan bantuan', 0];
    @endphp

    {{-- ================= SAMPUL ================= --}}
    <div class="sampul" data-sampul="{{ $buku['peran'] }}">
        <div class="s-latar"></div>
        <div class="s-pita"></div>
        <div class="s-emas"></div>
        @if($kop['logo'])<div class="s-logo"><img src="{{ $kop['logo'] }}" alt=""></div>@endif
        <div class="s-lembaga">
            <div class="g">{{ $kop['gereja'] }}</div>
            <div class="b">{{ $kop['badan'] }}</div>
            <div class="k">{{ $kop['keanggotaan'] }}</div>
        </div>
        <div class="s-judul">
            <div class="atas">Buku Panduan Pengguna</div>
            <div class="peran">{{ $buku['peran'] }}</div>
            <div class="garis"></div>
            <div class="sistem">Sistem Informasi Sinode {{ $kop['singkatan'] }}</div>
            <div class="jenjang">Jenjang {{ $info['jenjang'] }}</div>
        </div>
        <div class="s-bawah">
            <div class="label">Untuk siapa buku ini</div>
            <div class="ringkas">{{ $info['ringkas'] }}</div>
            <table class="meta">
                <tr>
                    <td><div class="kecil">Edisi</div><div class="nilai">{{ $tanggal }}</div></td>
                    <td><div class="kecil">Cakupan</div><div class="nilai">{{ $buku['jumlah'] }} menu</div></td>
                    <td><div class="kecil">Wewenang</div><div class="nilai">{{ $nKelola }} kelola · {{ $nBaca }} baca</div></td>
                </tr>
            </table>
        </div>
        <div class="s-kaki">
            {{ $kop['gereja'] }} · {{ $kop['badan'] }}<br>
            {{ collect([$kop['alamat'], $kop['kontak']])->filter()->implode(' · ') }}
        </div>
    </div>

    {{-- ================= INFORMASI DOKUMEN & DAFTAR ISI ================= --}}
    <div class="judul-hal" data-judul="Informasi Dokumen">Informasi Dokumen</div>
    <table class="info">
        <tr><td class="k">Judul</td><td>Buku Panduan Pengguna Sistem Informasi Sinode {{ $kop['singkatan'] }}</td></tr>
        <tr><td class="k">Peran</td><td><b>{{ $buku['peran'] }}</b></td></tr>
        <tr><td class="k">Jenjang</td><td>{{ $info['jenjang'] }}</td></tr>
        <tr><td class="k">Penerbit</td><td>{{ $kop['badan'] }} {{ $kop['gereja'] }}</td></tr>
        <tr><td class="k">Edisi</td><td>{{ $tanggal }}</td></tr>
        <tr><td class="k">Dasar penyusunan</td><td>Tata Gereja GPI Papua dan pengaturan hak akses aplikasi. Daftar menu dan wewenang dihasilkan otomatis, sehingga selalu sesuai dengan menu yang tampil setelah Anda masuk.</td></tr>
        <tr><td class="k">Pembaruan</td><td>Unduh ulang buku ini dari menu <b>Buku Panduan</b> setiap kali peran atau hak akses Anda berubah.</td></tr>
    </table>

    <div class="judul-hal" data-judul="Daftar Isi">Daftar Isi</div>
    @foreach($toc as [$id, $nr, $judul, $tingkat])
        <div class="toc {{ $tingkat === 0 ? 'toc-bab' : 'toc-sub' }}"><span class="hal">{{ $hal($id) }}</span><span class="nr">{{ $nr === 'L' ? '' : $nr }}</span>{{ $judul }}</div>
    @endforeach

    {{-- ================= BAB 1 ================= --}}
    <div class="putus"></div>
    <div class="bab" data-toc="{{ $bi }}-1" data-judul="Bab 1 · Pendahuluan">
        <div class="nomor">Bab 1</div>
        <h1>Pendahuluan</h1>
        <div class="rule"></div><div class="rule2"></div>
    </div>

    <h2 class="sub" data-toc="{{ $bi }}-1.1"><span class="nr">1.1</span>Tentang buku ini</h2>
    <p>Buku ini menjadi pedoman bagi pengguna dengan peran <b>{{ $buku['peran'] }}</b> pada jenjang {{ strtolower($info['jenjang']) }} dalam memakai Sistem Informasi Sinode {{ $kop['singkatan'] }}. Setiap menu yang dapat Anda buka dijelaskan dalam satu subbab: kegunaannya, letaknya di menu, wewenang Anda, dan langkah kerjanya.</p>
    <p>Bab 2 memuat petunjuk umum yang berlaku untuk semua pengguna. Bab 3 dan seterusnya mengikuti urutan kelompok menu di sisi kiri layar, sehingga buku ini dapat dibaca sambil membuka aplikasi.</p>

    <h2 class="sub" data-toc="{{ $bi }}-1.2"><span class="nr">1.2</span>Peran dan tanggung jawab</h2>
    <p>{{ $info['ringkas'] }}</p>
    <div class="mini">Tugas pokok di aplikasi</div>
    <ul class="tugas">
        @foreach($info['tugas'] as $t)<li><span class="tanda"></span>{{ $t }}</li>@endforeach
    </ul>
    @if(! empty($info['catatan']))
        <div class="catatan"><b>Perhatian.</b> {{ $info['catatan'] }}</div>
    @endif

    <h2 class="sub" data-toc="{{ $bi }}-1.3"><span class="nr">1.3</span>Peta wewenang</h2>
    <p>Ringkasan menu yang terbuka untuk peran ini beserta wewenangnya.</p>
    <table class="angka">
        <tr>
            <td><div class="n">{{ $buku['jumlah'] }}</div><div class="t">Menu terbuka</div></td>
            <td class="k"><div class="n">{{ $nKelola }}</div><div class="t">Kelola</div></td>
            <td class="b"><div class="n">{{ $nBaca }}</div><div class="t">Baca saja</div></td>
        </tr>
    </table>
    @foreach($buku['bagian'] as $k => $b)
        <table class="peta">
            <tr><th>{{ $k + 3 }}. {{ $b['judul'] }}</th><th style="text-align:right">Wewenang</th></tr>
            @foreach($b['item'] as $j => $m)
                <tr><td>{{ $k + 3 }}.{{ $j + 1 }}&nbsp;&nbsp;{{ $m['label'] }}</td><td class="w"><span class="lencana lencana-{{ $m['mode'] }}">{{ strtoupper($m['mode']) }}</span></td></tr>
            @endforeach
        </table>
    @endforeach

    <h2 class="sub" data-toc="{{ $bi }}-1.4"><span class="nr">1.4</span>Ketentuan penulisan</h2>
    <table class="istilah">
        <tr><td class="k"><span class="lencana lencana-Kelola">KELOLA</span></td><td>Anda dapat menambah, mengubah, dan menghapus data pada menu tersebut.</td></tr>
        <tr><td class="k"><span class="lencana lencana-Baca">BACA</span></td><td>Anda dapat melihat dan mencetak data; pencatatan dilakukan oleh kantor atau bidang pemilik modul.</td></tr>
        <tr><td class="k">Grup › Menu</td><td>Letak menu di sisi kiri layar, misalnya <i>Data Jemaat › Anggota Jemaat</i>.</td></tr>
        <tr><td class="k">“Tambah”</td><td>Teks dalam tanda petik adalah nama tombol atau isian yang tampil di layar.</td></tr>
        <tr><td class="k" style="border-left:2.4pt solid #c9a24d">Perhatian</td><td>Ketentuan Tata Gereja atau aturan aplikasi yang wajib dipatuhi.</td></tr>
    </table>

    {{-- ================= BAB 2 ================= --}}
    <div class="putus"></div>
    <div class="bab" data-toc="{{ $bi }}-2" data-judul="Bab 2 · Memulai">
        <div class="nomor">Bab 2</div>
        <h1>Memulai</h1>
        <div class="rule"></div><div class="rule2"></div>
        <div class="intro">Petunjuk dasar yang berlaku untuk semua pengguna: masuk, menjaga akun, membaca layar, mencetak, dan meminta bantuan.</div>
    </div>
    @foreach($buku['umum'] as $u => [$judul, $langkah])
        <div class="menu">
            <h2 class="sub" data-toc="{{ $bi }}-2.{{ $u + 1 }}" style="margin-top:12pt"><span class="nr">2.{{ $u + 1 }}</span>{{ $judul }}</h2>
            <table class="langkah">
                @foreach($langkah as $n => $l)
                    <tr><td class="nr"><div class="bulat">{{ $n + 1 }}</div></td><td>{{ $l }}</td></tr>
                @endforeach
            </table>
        </div>
    @endforeach

    {{-- ================= BAB 3 dst: PER KELOMPOK MENU ================= --}}
    @foreach($buku['bagian'] as $k => $b)
        @php $no = $k + 3; $nk = collect($b['item'])->where('mode', 'Kelola')->count(); @endphp
        <div class="putus"></div>
        <div class="bab" data-toc="{{ $bi }}-{{ $no }}" data-judul="Bab {{ $no }} · {{ $b['judul'] }}">
            <div class="nomor">Bab {{ $no }}</div>
            <h1>{{ $b['judul'] }}</h1>
            <div class="rule"></div><div class="rule2"></div>
            <div class="intro">Bab ini memuat {{ count($b['item']) }} menu{{ $nk === count($b['item']) ? ', semuanya dengan wewenang kelola' : ($nk === 0 ? ', semuanya baca saja' : ': '.$nk.' kelola dan '.(count($b['item']) - $nk).' baca saja') }}.</div>
        </div>

        @foreach($b['item'] as $j => $m)
            <div class="menu">
                <table class="kepala">
                    <tr>
                        <td><h3 data-toc="{{ $bi }}-{{ $no }}.{{ $j + 1 }}"><span class="nr">{{ $no }}.{{ $j + 1 }}</span>{{ $m['label'] }}</h3></td>
                        <td style="width:20%; text-align:right"><span class="lencana lencana-{{ $m['mode'] }}">{{ strtoupper($m['mode']) }}</span></td>
                    </tr>
                </table>
                <div class="jalur">Letak menu: <b>{{ $b['judul'] }} › {{ $m['label'] }}</b></div>
                @if($m['tujuan'])<p class="tujuan">{{ $m['tujuan'] }}</p>@endif

                @if($m['langkah'])
                    @if($m['mode'] === 'Kelola')
                        <div class="mini">Langkah kerja</div>
                        <table class="langkah">
                            @foreach($m['langkah'] as $n => $l)
                                <tr><td class="nr"><div class="bulat">{{ $n + 1 }}</div></td><td>{{ $l }}</td></tr>
                            @endforeach
                        </table>
                    @else
                        <div class="baca-saja">Wewenang Anda pada menu ini: <b>baca saja</b>. Pencatatan dilakukan oleh pemilik modul; alurnya sebagai rujukan:</div>
                        <table class="langkah abu">
                            @foreach($m['langkah'] as $n => $l)
                                <tr><td class="nr"><div class="bulat">{{ $n + 1 }}</div></td><td>{{ $l }}</td></tr>
                            @endforeach
                        </table>
                    @endif
                @endif
            </div>
        @endforeach
    @endforeach

    {{-- ================= LAMPIRAN ================= --}}
    <div class="putus"></div>
    <div class="bab" data-toc="{{ $bi }}-L" data-judul="Lampiran">
        <div class="nomor">Lampiran</div>
        <h1>Daftar Istilah dan Bantuan</h1>
        <div class="rule"></div><div class="rule2"></div>
    </div>
    <h2 class="sub">A. Daftar istilah</h2>
    <table class="istilah">
        @foreach($istilah as $k => $v)<tr><td class="k">{{ $k }}</td><td>{{ $v }}</td></tr>@endforeach
    </table>

    <h2 class="sub">B. Bantuan</h2>
    <p>Kendala akun, wilayah, atau hak akses diselesaikan oleh admin sinode (Super Admin). Saat melapor, sebutkan nama akun, halaman yang dibuka, dan pesan yang tampil di layar.</p>
    <table class="info">
        <tr><td class="k">Kantor</td><td>{{ $kop['badan'] }} {{ $kop['gereja'] }}</td></tr>
        @if($kop['alamat'])<tr><td class="k">Alamat</td><td>{{ $kop['alamat'] }}</td></tr>@endif
        @if($kop['kontak'])<tr><td class="k">Kontak</td><td>{{ $kop['kontak'] }}</td></tr>@endif
        <tr><td class="k">Situs</td><td>gpipapua.org</td></tr>
    </table>

    <div class="akhir">Akhir Buku Panduan · {{ $buku['peran'] }}</div>
    @unless($loop->last)<div class="putus"></div>@endunless
@endforeach
</body>
</html>
