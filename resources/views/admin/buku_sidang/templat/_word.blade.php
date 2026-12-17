<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:w="urn:schemas-microsoft-com:office:word" xmlns="http://www.w3.org/TR/REC-html40">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
<meta name="ProgId" content="Word.Document">
<title>{{ $bagian->judul }}</title>
<!--[if gte mso 9]><xml><w:WordDocument><w:View>Print</w:View><w:Zoom>100</w:Zoom><w:DoNotOptimizeForBrowser/></w:WordDocument></xml><![endif]-->
<style>
/* Kertas F4 (21,59 x 33 cm). Tegak: kiri/jilid 4 cm, lainnya 3 cm. Mendatar: atas/jilid 4 cm, lainnya 3 cm.
   Tanpa nomor halaman: nomor diberikan sistem saat buku disusun (1,5 cm dari tepi bawah). */
@page Tegak { size: 21.59cm 33.0cm; margin: 3.0cm 3.0cm 3.0cm 4.0cm; mso-page-orientation: portrait; mso-header-margin: 1.5cm; mso-footer-margin: 1.5cm; }
@page Datar { size: 33.0cm 21.59cm; margin: 4.0cm 3.0cm 3.0cm 3.0cm; mso-page-orientation: landscape; mso-header-margin: 1.5cm; mso-footer-margin: 1.5cm; }
div.Tegak { page: Tegak; }
div.Datar { page: Datar; }
body { font-family: "Times New Roman", serif; font-size: 12pt; line-height: 115%; }
p { margin: 0 0 6pt 0; text-align: justify; }
.tengah { text-align: center; }
.kanan { text-align: right; }
.tebal { font-weight: bold; }
.kop { text-align: center; font-weight: bold; font-size: 12pt; margin: 0; }
.judul { text-align: center; font-weight: bold; font-size: 14pt; margin: 0 0 12pt 0; }
.isian { background: yellow; mso-highlight: yellow; }
table { border-collapse: collapse; }
table.grid { width: 100%; border-collapse: collapse; mso-table-layout-alt: fixed; }
table.grid td, table.grid th { border: solid windowtext 0.5pt; padding: 2pt 4pt; font-size: 10.5pt; vertical-align: top; }
table.grid th { background: #D9D9D9; font-weight: bold; text-align: center; vertical-align: middle; }
table.grid td.angka { text-align: right; white-space: nowrap; }
table.grid tr.subjudul td { background: #F2F2F2; font-weight: bold; }
table.pasal td { vertical-align: top; padding: 0 4pt 4pt 0; font-size: 12pt; }
table.ttd { width: 100%; }
table.ttd td { text-align: center; vertical-align: top; font-size: 12pt; }
h2 { font-size: 12pt; font-weight: bold; margin: 12pt 0 6pt 0; }
h3 { font-size: 12pt; font-weight: bold; margin: 9pt 0 4pt 0; }
</style>
</head>
<body lang="ID">
@yield('isi')
</body>
</html>
