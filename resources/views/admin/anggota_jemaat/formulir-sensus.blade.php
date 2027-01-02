<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Formulir Sensus Jemaat</title>
    <style>
        /* Margin dikecilkan agar muat 1 lembar F4 */
        @page { size: 21.59cm 33cm; margin: 10mm 12mm; }
        body { font-family: Arial, sans-serif; font-size: 9pt; color: #000; line-height: 1.15; }
        
        /* HEADER (Dibagi 3: Logo, Judul, Kotak Admin) */
        .header-table { width: 100%; border-bottom: 2px solid #000; padding-bottom: 6px; }
        .header-logo { width: 13%; text-align: left; vertical-align: middle; }
        .header-text { width: 57%; text-align: center; vertical-align: middle; }
        .header-admin { width: 30%; vertical-align: top; }
        
        .header-text h1 { margin: 0; font-size: 13pt; font-weight: bold; text-transform: uppercase; }
        .header-text h2 { margin: 2px 0; font-size: 11pt; font-weight: bold; text-transform: uppercase; }
        
        /* KOTAK ADMINISTRASI KHUSUS PETUGAS */
        .admin-box { border: 1.5px solid #000; padding: 3px; font-size: 8pt; font-weight: bold; }
        .admin-title { background-color: #000; color: #fff; text-align: center; padding: 2px 0; margin-bottom: 5px; font-size: 7.5pt; text-transform: uppercase; }
        
        .form-title { text-align: center; font-size: 11pt; font-weight: bold; text-decoration: underline; margin-top: 10px; margin-bottom: 2px;}
        .form-subtitle { text-align: center; font-size: 8pt; font-style: italic; margin-bottom: 8px; }

        /* TABEL FORMULIR (Dipadatkan) */
        .section-title { font-weight: bold; background-color: #e0e0e0; padding: 3px 6px; border: 1px solid #000; font-size: 9pt; margin-top: 6px; text-transform: uppercase;}
        table.form-table { width: 100%; border-collapse: collapse; font-size: 8.5pt; }
        table.form-table td { border: 1px solid #000; padding: 4px 6px; vertical-align: middle; }
        .label-col { width: 32%; background-color: #f9f9f9; font-weight: bold; }
        .input-col { color: #999; font-style: italic; }

        /* CHECKBOX / PILIHAN */
        .box { display: inline-block; width: 10px; height: 10px; border: 1px solid #000; margin-right: 4px; vertical-align: middle; }
        .pilihan { display: inline-block; margin-right: 12px; }

        .footer-ttd { width: 100%; margin-top: 15px; page-break-inside: avoid; text-align: center; font-size: 9pt; }
        .footer-ttd td { width: 50%; padding-top: 5px; }
    </style>
</head>
<body>

    @php
        $kop = \App\Support\Kop::wilayahPengguna();
        $logoBase64 = $kop['logo'];
    @endphp

    {{-- KOP SURAT --}}
    <table class="header-table">
        <tr>
            <td class="header-logo">
                @if($logoBase64) <img src="{{ $logoBase64 }}" width="60" alt="Logo">
                @else <div style="width:60px; height:60px; border:1px solid #000; text-align:center; line-height:60px; font-size:10px;">LOGO</div> @endif
            </td>
            <td class="header-text">
                <h1>{{ $kop['gereja'] }}</h1>
                <div style="font-size:7.5pt; font-weight:bold; text-transform:uppercase;">{{ $kop['keanggotaan'] }}</div>
                <h2>{{ $kop['badan'] }}</h2>
                @if($kop['sub'])<div style="font-size:9pt; font-weight:bold; text-transform:uppercase;">{{ $kop['sub'] }}</div>@endif
                @if($kop['alamat'])<div style="font-size:8pt;">{{ $kop['alamat'] }}</div>@endif
                @if($kop['kontak'])<div style="font-size:8pt;">{{ $kop['kontak'] }}</div>@endif
            </td>
            <td class="header-admin">
                <div class="admin-box">
                    <div class="admin-title">Kolom Petugas/Sekretariat</div>
                    <div>No. Induk Jemaat :</div>
                    <div style="margin-top:6px;">No. KK Internal &nbsp;&nbsp;&nbsp;:</div>
                </div>
            </td>
        </tr>
    </table>

    <div class="form-title">FORMULIR PEMUTAKHIRAN DATA JEMAAT</div>
    <div class="form-subtitle">Harap diisi menggunakan tulisan tangan huruf CETAK / KAPITAL yang jelas.</div>

    {{-- BAGIAN I --}}
    <div class="section-title">I. IDENTITAS DIRI (SESUAI KTP/KK)</div>
    <table class="form-table">
        <tr><td class="label-col">1. Nama Lengkap</td><td class="input-col" style="height: 14px;"></td></tr>
        <tr><td class="label-col">2. Nomor Induk Kependudukan (NIK)</td><td class="input-col" style="height: 14px;"></td></tr>
        <tr><td class="label-col">3. Tempat & Tanggal Lahir</td><td class="input-col" style="height: 14px;"></td></tr>
        <tr>
            <td class="label-col">4. Jenis Kelamin</td>
            <td>
                <span class="pilihan"><span class="box"></span> Laki-laki</span>
                <span class="pilihan"><span class="box"></span> Perempuan</span>
            </td>
        </tr>
        <tr>
            <td class="label-col">5. Golongan Darah & Disabilitas</td>
            <td>Gol. Darah: ........ &nbsp;&nbsp;&nbsp; Status Disabilitas Fisik/Mental: ...................................</td>
        </tr>
        <tr><td class="label-col">6. Nomor HP / Telepon / WA</td><td class="input-col" style="height: 14px;"></td></tr>
        <tr><td class="label-col" style="height: 25px;">7. Alamat Lengkap Domisili</td><td class="input-col"></td></tr>
        <tr>
            <td class="label-col">8. Pendidikan Terakhir</td>
            <td>
                <div style="margin-bottom: 4px;">
                    <span class="pilihan"><span class="box"></span> Tidak Sekolah</span>
                    <span class="pilihan"><span class="box"></span> SD/Sederajat</span>
                    <span class="pilihan"><span class="box"></span> SMP/Sederajat</span>
                    <span class="pilihan"><span class="box"></span> SMA/Sederajat</span>
                </div>
                <div>
                    <span class="pilihan"><span class="box"></span> Diploma (D1-D3)</span>
                    <span class="pilihan"><span class="box"></span> Sarjana (S1)</span>
                    <span class="pilihan"><span class="box"></span> Magister (S2)</span>
                    <span class="pilihan"><span class="box"></span> Doktor (S3)</span>
                </div>
            </td>
        </tr>
    </table>

    {{-- BAGIAN II --}}
    <div class="section-title">II. STRUKTUR KELUARGA</div>
    <table class="form-table">
        <tr><td class="label-col">9. Nomor Kartu Keluarga Sipil (KTP)</td><td class="input-col" style="height: 14px;"></td></tr>
        <tr><td class="label-col">10. Nama Kepala Keluarga</td><td class="input-col" style="height: 14px;"></td></tr>
        <tr>
            <td class="label-col">11. Kedudukan Dalam Keluarga</td>
            <td>
                <span class="pilihan"><span class="box"></span> Kepala Keluarga</span>
                <span class="pilihan"><span class="box"></span> Istri</span>
                <span class="pilihan"><span class="box"></span> Anak</span>
                <span class="pilihan"><span class="box"></span> Famili Lain</span>
            </td>
        </tr>
        <tr><td class="label-col">12. Nama Biologis Ayah & Ibu</td><td>Ayah: .............................................. Ibu: ..............................................</td></tr>
    </table>

    {{-- BAGIAN III --}}
    <div class="section-title">III. ADMINISTRASI GEREJAWI (BAPTISAN, SIDI, NIKAH)</div>
    <table class="form-table">
        <tr><td class="label-col">13. Jemaat & Sektor Pelayanan</td><td>Jemaat: .......................................... Sektor: ..........................................</td></tr>
        <tr>
            <td class="label-col">14. Status Keanggotaan</td>
            <td>
                <span class="pilihan"><span class="box"></span> Aktif Mengikuti</span>
                <span class="pilihan"><span class="box"></span> Tidak Aktif (Pasif)</span>
            </td>
        </tr>
        <tr>
            <td class="label-col">15. Tanggal & Lokasi Baptis Air</td>
            <td class="input-col">Tgl: ................................... Lokasi: ..............................................................</td>
        </tr>
        <tr>
            <td class="label-col">16. Tanggal & Lokasi Peneguhan Sidi</td>
            <td class="input-col">Tgl: ................................... Lokasi: ..............................................................</td>
        </tr>
        <tr>
            <td class="label-col">17. Status Perkawinan Sipil/Gereja</td>
            <td>
                <span class="pilihan"><span class="box"></span> Belum Menikah</span>
                <span class="pilihan"><span class="box"></span> Menikah</span>
                <span class="pilihan"><span class="box"></span> Cerai Hidup</span>
                <span class="pilihan"><span class="box"></span> Cerai Mati</span>
            </td>
        </tr>
    </table>

    {{-- BAGIAN IV --}}
    <div class="section-title">IV. ANALISIS KESEJAHTERAAN & EKONOMI (RENSTRA)</div>
    <table class="form-table">
        <tr><td class="label-col">18. Profesi / Pekerjaan Utama</td><td class="input-col" style="height: 14px;"></td></tr>
        <tr>
            <td class="label-col">19. Status & Kondisi Bangunan</td>
            <td>
                Milik: <span class="box"></span> Pribadi <span class="box"></span> Sewa/Kontrak <span class="box"></span> Numpang &nbsp;|&nbsp; Fisik: <span class="box"></span> Permanen <span class="box"></span> Kayu/Darurat
            </td>
        </tr>
        <tr>
            <td class="label-col">20. Pengeluaran Rutin Per Bulan</td>
            <td>
                <span class="pilihan"><span class="box"></span> Dibawah Rp 1 Juta</span>
                <span class="pilihan"><span class="box"></span> Rp 1 Juta s.d Rp 3 Juta</span>
                <span class="pilihan"><span class="box"></span> Diatas Rp 3 Juta</span>
            </td>
        </tr>
        <tr>
            <td class="label-col">21. Kapabilitas Digital Domestik</td>
            <td>
                Punya Smartphone (HP Pintar): <span class="box"></span> YA <span class="box"></span> TIDAK &nbsp;&nbsp;|&nbsp;&nbsp; Akses Internet di Rumah: <span class="box"></span> YA <span class="box"></span> TIDAK
            </td>
        </tr>
        <tr>
            <td class="label-col">22. Punya Aset Ekonomi / Lahan</td>
            <td>
                <span class="pilihan"><span class="box"></span> Kebun</span>
                <span class="pilihan"><span class="box"></span> Ternak</span>
                <span class="pilihan"><span class="box"></span> Usaha Mikro / Kios</span>
                <span class="pilihan"><span class="box"></span> Kendaraan (Transportasi)</span>
            </td>
        </tr>
    </table>

    <div style="font-size:8pt; margin-top:6px;">{{ \App\Support\PelindunganData::RINGKAS }}</div>

    <table class="footer-ttd">
        <tr>
            <td>
                Mengetahui / Pendata Sensus,<br><br><br><br>
                ( .................................................... )
            </td>
            <td>
                .........................................., ...... / ...... / 20.....<br>
                Yang Mengisi Data (Sesuai KTP),<br><br><br><br>
                ( .................................................... )
            </td>
        </tr>
    </table>

</body>
</html>