<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Formulir Sensus Jemaat</title>
    <style>
        @page { size: A4 portrait; margin: 12mm 15mm; }
        body { font-family: Arial, sans-serif; font-size: 10pt; color: #000; line-height: 1.3; }
        
        /* HEADER */
        .header-table { width: 100%; border-bottom: 3px double #000; margin-bottom: 10px; padding-bottom: 5px; }
        .header-logo { width: 12%; text-align: left; vertical-align: middle; }
        .header-text { width: 88%; text-align: center; vertical-align: middle; padding-right: 12%; }
        .header-text h1 { margin: 0; font-size: 14pt; font-weight: bold; text-transform: uppercase; }
        .header-text h2 { margin: 2px 0; font-size: 12pt; font-weight: bold; text-transform: uppercase; }
        
        .form-title { text-align: center; font-size: 12pt; font-weight: bold; text-decoration: underline; margin-bottom: 3px; margin-top: 15px;}
        .form-subtitle { text-align: center; font-size: 9pt; font-style: italic; margin-bottom: 15px; }

        /* TABEL FORMULIR */
        .section-title { font-weight: bold; background-color: #e0e0e0; padding: 4px 8px; border: 1px solid #000; font-size: 10pt; margin-top: 10px; text-transform: uppercase;}
        table.form-table { width: 100%; border-collapse: collapse; margin-bottom: 5px; font-size: 9.5pt; }
        table.form-table td { border: 1px solid #000; padding: 6px 8px; vertical-align: middle; }
        .label-col { width: 35%; background-color: #f9f9f9; font-weight: bold; }
        .input-col { width: 65%; color: #999; font-style: italic; }

        /* CHECKBOX / PILIHAN */
        .box { display: inline-block; width: 12px; height: 12px; border: 1px solid #000; margin-right: 5px; vertical-align: middle; }
        .pilihan { display: inline-block; margin-right: 15px; }

        .footer-ttd { width: 100%; margin-top: 20px; page-break-inside: avoid; text-align: center; }
        .footer-ttd td { width: 50%; padding-top: 10px; }
    </style>
</head>
<body>

    @php
        $logoBase64 = null;
        if(isset($setting) && $setting->logo_path) {
            $path = storage_path('app/public/' . $setting->logo_path);
            if (file_exists($path)) {
                $type = pathinfo($path, PATHINFO_EXTENSION);
                $dataImg = file_get_contents($path);
                $logoBase64 = 'data:image/' . $type . ';base64,' . base64_encode($dataImg);
            }
        }
    @endphp

    {{-- KOP SURAT --}}
    <table class="header-table">
        <tr>
            <td class="header-logo">
                @if($logoBase64) <img src="{{ $logoBase64 }}" width="65" alt="Logo">
                @else <div style="width:65px; height:65px; border:1px solid #000; text-align:center; line-height:65px; font-size:10px;">LOGO</div> @endif
            </td>
            <td class="header-text">
                <h1>GEREJA PROTESTAN INDONESIA DI PAPUA</h1>
                <h2>(GPI PAPUA)</h2>
            </td>
        </tr>
    </table>

    <div class="form-title">FORMULIR PEMUTAKHIRAN DATA JEMAAT</div>
    <div class="form-subtitle">Harap diisi menggunakan huruf CETAK / KAPITAL dengan jelas.</div>

    {{-- BAGIAN I --}}
    <div class="section-title">I. IDENTITAS DIRI (SESUAI KTP/KK)</div>
    <table class="form-table">
        <tr><td class="label-col">1. Nama Lengkap</td><td class="input-col"></td></tr>
        <tr><td class="label-col">2. Nomor Induk Kependudukan (NIK)</td><td class="input-col"></td></tr>
        <tr><td class="label-col">3. Tempat & Tanggal Lahir</td><td class="input-col"></td></tr>
        <tr>
            <td class="label-col">4. Jenis Kelamin</td>
            <td>
                <span class="pilihan"><span class="box"></span> Laki-laki</span>
                <span class="pilihan"><span class="box"></span> Perempuan</span>
            </td>
        </tr>
        <tr>
            <td class="label-col">5. Golongan Darah & Disabilitas</td>
            <td>Gol. Darah: ........ &nbsp;&nbsp;&nbsp; Disabilitas: ............................................</td>
        </tr>
        <tr><td class="label-col">6. Nomor HP / Telepon / WA</td><td class="input-col"></td></tr>
        <tr><td class="label-col" style="height: 35px;">7. Alamat Lengkap Domisili</td><td class="input-col"></td></tr>
    </table>

    {{-- BAGIAN II --}}
    <div class="section-title">II. STRUKTUR KELUARGA</div>
    <table class="form-table">
        <tr><td class="label-col">8. Nomor Kartu Keluarga (KK)</td><td class="input-col"></td></tr>
        <tr><td class="label-col">9. Nama Kepala Keluarga</td><td class="input-col"></td></tr>
        <tr>
            <td class="label-col">10. Status Dalam Keluarga</td>
            <td>
                <span class="pilihan"><span class="box"></span> Kep. Keluarga</span>
                <span class="pilihan"><span class="box"></span> Istri</span>
                <span class="pilihan"><span class="box"></span> Anak</span>
                <span class="pilihan"><span class="box"></span> Lainnya: ........</span>
            </td>
        </tr>
        <tr><td class="label-col">11. Nama Biologis Ayah & Ibu</td><td>Ayah: ........................................... Ibu: ...........................................</td></tr>
    </table>

    {{-- BAGIAN III --}}
    <div class="section-title">III. ADMINISTRASI GEREJA & SAKRAMEN</div>
    <table class="form-table">
        <tr><td class="label-col">12. Jemaat & Sektor Pelayanan</td><td>Jemaat: ........................................... Sektor: ...........................................</td></tr>
        <tr>
            <td class="label-col">13. Status Keanggotaan</td>
            <td>
                <span class="pilihan"><span class="box"></span> Aktif</span>
                <span class="pilihan"><span class="box"></span> Tidak Aktif (Pasif)</span>
            </td>
        </tr>
        <tr>
            <td class="label-col">14. Tanggal & Lokasi Baptis Air</td>
            <td class="input-col">Tgl: ................................... Lokasi: ..............................................................</td>
        </tr>
        <tr>
            <td class="label-col">15. Tanggal & Lokasi Peneguhan Sidi</td>
            <td class="input-col">Tgl: ................................... Lokasi: ..............................................................</td>
        </tr>
        <tr>
            <td class="label-col">16. Status Perkawinan</td>
            <td>
                <span class="pilihan"><span class="box"></span> Belum Menikah</span>
                <span class="pilihan"><span class="box"></span> Menikah</span>
                <span class="pilihan"><span class="box"></span> Cerai (Hidup/Mati)</span>
            </td>
        </tr>
    </table>

    {{-- BAGIAN IV --}}
    <div class="section-title">IV. ANALISIS KESEJAHTERAAN & EKONOMI (RENSTRA)</div>
    <table class="form-table">
        <tr><td class="label-col">17. Pekerjaan Utama Saat Ini</td><td class="input-col"></td></tr>
        <tr>
            <td class="label-col">18. Status & Kondisi Rumah</td>
            <td>
                Milik: <span class="box"></span> Pribadi <span class="box"></span> Sewa <span class="box"></span> Numpang &nbsp;&nbsp;|&nbsp;&nbsp; Fisik: <span class="box"></span> Permanen <span class="box"></span> Kayu/Darurat
            </td>
        </tr>
        <tr>
            <td class="label-col">19. Pengeluaran Rutin Per Bulan</td>
            <td>
                <span class="pilihan"><span class="box"></span> Dibawah 1 Juta</span>
                <span class="pilihan"><span class="box"></span> 1 Juta s.d 3 Juta</span>
                <span class="pilihan"><span class="box"></span> Diatas 3 Juta</span>
            </td>
        </tr>
        <tr>
            <td class="label-col">20. Kapabilitas Digital</td>
            <td>
                Punya HP Pintar (Smartphone): <span class="box"></span> YA <span class="box"></span> TIDAK <br>
                Akses Internet di Rumah: <span class="box"></span> YA <span class="box"></span> TIDAK
            </td>
        </tr>
        <tr>
            <td class="label-col">21. Punya Aset Ekonomi / Lahan</td>
            <td>
                <span class="pilihan"><span class="box"></span> Kebun</span>
                <span class="pilihan"><span class="box"></span> Ternak</span>
                <span class="pilihan"><span class="box"></span> Usaha Mikro / Kios</span>
                <span class="pilihan"><span class="box"></span> Transportasi</span>
            </td>
        </tr>
    </table>

    <table class="footer-ttd">
        <tr>
            <td>
                Mengetahui / Pendata,<br><br><br><br><br>
                ( .................................................... )
            </td>
            <td>
                ................................., ...... / ...... / 20.....<br>
                Yang Mengisi Data,<br><br><br><br>
                ( .................................................... )
            </td>
        </tr>
    </table>

</body>
</html>