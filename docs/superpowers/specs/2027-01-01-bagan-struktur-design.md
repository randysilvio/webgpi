# Cetak bagan struktur organisasi berfoto

**Tujuan.** Bagan resmi (Sinode/Klasis/Jemaat/Kantor Perwakilan) untuk dipajang dan dilampirkan pada laporan, langsung dari menu Struktur Organisasi. Disetujui pengguna 2027-01-01.

**Pendekatan.** SVG dihitung di server lalu dicetak dari peramban (dipilih: garis presisi, selalu satu halaman). Ditolak: DomPDF (garis bagan tidak andal), bagan gambar statis (nama diketik ulang).

**Aturan**
- Jenis garis mengikuti bagan Tata Gereja hal. 187-190: komando, pengawasan, pertanggungjawaban, koordinasi/konsultasi, staf; beda warna DAN pola.
- KOMINFO di bawah Wakil Ketua III; BP/BPP di samping Ketua dengan garis koordinasi; anggota MPS 5, MPK 3.
- Satu jabatan hanya satu baris aktif per badan (kecuali Anggota/Staf). Satu orang satu jabatan per lingkup; majelis/bendahara boleh merangkap SATU bidang/sub bidang (petunjuk teknis). Rangkap antarlingkup: peringatan.
- Ketua MPK hanya diisi di Struktur; data klasis mengikuti otomatis.
- Foto pegawai dari data pegawai; foto warga disimpan sekali di data anggota.
- Panduan: hanya peran milik akun yang dapat dibuka/diunduh (ditegakkan server).

**Pelaksanaan:** (1) model + aturan ganda + lengkapi, (2) bagan SVG + halaman cetak, (3) layar admin, (4) panduan per peran; masing-masing dengan tes di tests/Feature/BaganStrukturTest.php dan PanduanTest.php.
