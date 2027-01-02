<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Buku panduan pengguna per peran, dari sinode sampai jemaat.
 *
 * Daftar menu dan wewenang (kelola/baca) setiap peran DIHITUNG dari App\Support\Menu dan
 * App\Support\Akses, sehingga buku panduan selalu sama dengan hak akses sebenarnya.
 * Di sini hanya ditulis uraian tugas per peran dan petunjuk singkat per menu.
 */
class Panduan
{
    public const JENJANG = ['Sinode', 'Klasis', 'Jemaat'];

    /** Uraian peran: jenjang, ringkasan, dan tugas pokok (sesuai Tata Gereja GPI Papua). */
    public const PERAN = [
        'Super Admin' => [
            'jenjang' => 'Sinode',
            'ringkas' => 'Pengelola sistem. Membuka semua modul, membuat akun pengguna, dan membantu kantor lain saat ada kendala.',
            'tugas' => [
                'Membuat, mengubah, dan menonaktifkan akun pengguna sesuai Struktur Organisasi; memberi peran dan wilayah yang tepat.',
                'Memastikan setiap akun klasis/jemaat terhubung ke klasis/jemaatnya, dan akun pengurus wadah ke jenis wadah serta wilayahnya.',
                'Memakai “Menyamar sebagai” untuk melihat persis apa yang dilihat pengguna saat membantu menyelesaikan masalah.',
                'Memakai “Log Aktivitas” untuk mengetahui siapa yang mengubah atau menghapus data.',
                'Memakai “Pemeriksaan Sistem” untuk mencari sumber kendala sebelum menghubungi pengelola aplikasi.',
                'Menjaga data induk: klasis, jemaat, kode akun, dan jenis wadah bersama bidang pemiliknya.',
            ],
            'catatan' => 'Gunakan wewenang penuh dengan hati-hati: perubahan langsung berlaku untuk seluruh sinode. Data pokok tetap menjadi tanggung jawab bidang pemiliknya.',
        ],
        'Admin Sinode' => [
            'jenjang' => 'Sinode',
            'ringkas' => 'Sekretariat umum sinode. Melihat data seluruh wilayah untuk pengawasan dan pelaporan, sebagian besar dalam mode baca.',
            'tugas' => [
                'Memantau kelengkapan data jemaat, anggota, sensus, dan laporan dari klasis-klasis.',
                'Mengelola persuratan (surat masuk/keluar) dan menyiapkan rekap untuk pimpinan MPS.',
                'Membantu verifikasi sensus di tingkat sinode.',
            ],
            'catatan' => 'Pada modul milik bidang lain, Admin Sinode hanya membaca; perubahan dilakukan oleh bidang atau kantor pemiliknya.',
        ],
        'Admin Bidang 1' => [
            'jenjang' => 'Sinode',
            'ringkas' => 'Bidang Teologi, Pelayanan & Pendidikan. Pemilik modul sakramen, tata gereja, dan pelayanan kategorial di tingkat sinode.',
            'tugas' => [
                'Mengawasi pencatatan baptisan, sidi, dan pernikahan di seluruh jemaat.',
                'Mewakili MPS dalam mengesahkan hasil Persidangan/Rapat Kerja Klasis pada menu Sidang & Keputusan.',
                'Mengelola data pejabat gerejawi, jenis wadah kategorial, dan memantau program wadah.',
                'Mengelola katalog tata ibadah dan menyetujui permohonan unduhan.',
            ],
        ],
        'Admin Bidang 2' => [
            'jenjang' => 'Sinode',
            'ringkas' => 'Bidang Keuangan & Pembangunan. Pemilik perbendaharaan sinode, kode akun, dan aset.',
            'tugas' => [
                'Menyusun Rencana Anggaran (APB) sinode dan mencatat Buku Kas Sinode.',
                'Mengelola kode akun (ayat/pasal) yang dipakai sinode, klasis, dan jemaat.',
                'Memantau laporan keuangan bulanan klasis dan jemaat serta mengawasi kas wadah.',
                'Mencatat pemeriksaan BPP dan inventaris aset gereja.',
            ],
        ],
        'Admin Bidang 3' => [
            'jenjang' => 'Sinode',
            'ringkas' => 'Bidang Organisasi & Kepegawaian. Pemilik data pegawai/pendeta, mutasi, serta data klasis dan jemaat.',
            'tugas' => [
                'Mengelola buku induk pegawai dan pendeta, riwayat SK, pendidikan, dan keluarga.',
                'Menetapkan mutasi berdasarkan usulan MPK dan peta sirkulasi pegawai.',
                'Mendaftarkan dan memperbarui data klasis serta jemaat.',
                'Menyusun Struktur Organisasi tingkat sinode dan Kantor Perwakilan (dipakai di kop, tanda tangan surat, dan bagan cetak).',
            ],
        ],
        'Admin Bidang 4' => [
            'jenjang' => 'Sinode',
            'ringkas' => 'Bidang Informasi & Komunikasi. Pengelola situs gpipapua.org, berita, tampilan, dan pengaturan.',
            'tugas' => [
                'Memeriksa dan menerbitkan berita kiriman kantor lain (redaksi).',
                'Mengatur tema musiman, warna, logo tematik, popup pengumuman, dan kop surat di Tampilan & Popup.',
                'Mengelola daftar layanan, pesan dari situs, dan pengaturan identitas situs.',
            ],
        ],
        'Pengurus Wadah Sinode' => [
            'jenjang' => 'Sinode',
            'ringkas' => 'Badan Pengurus / KOMPEL wadah kategorial tingkat sinode (PP No. 6). Hanya membuka modul Kategorial untuk satu jenis wadah.',
            'tugas' => [
                'Mencatat pengurus, program kerja, kegiatan, dan anggaran wadah tingkat sinode.',
                'Memantau program, kegiatan, anggota, dan laporan keuangan wadah yang sama di semua klasis dan jemaat (mode baca).',
                'Menyusun laporan keuangan wadah tingkat sinode dan menutup buku kas wadah sinode.',
            ],
            'catatan' => 'Masa pelayanan pengurus tingkat sinode 5 tahun. Data klasis dan jemaat diubah oleh pengurus/kantor di jenjang itu sendiri.',
        ],
        'Admin Klasis' => [
            'jenjang' => 'Klasis',
            'ringkas' => 'Kantor klasis / Majelis Pekerja Klasis (MPK). Mengelola data klasis dan jemaat-jemaat di dalamnya.',
            'tugas' => [
                'Mengesahkan hasil Persidangan/Rapat Kerja Jemaat (Sidang & Keputusan) dan APB Jemaat.',
                'Mengajukan hasil Persidangan/Rapat Kerja Klasis kepada MPS paling lambat 1 bulan sesudah sidang; menyusun Buku Rakersis.',
                'Memverifikasi sensus, data anggota, atestasi, dan laporan triwulan jemaat; melaporkan ke MPS.',
                'Mencatat Buku Kas dan Rencana Anggaran klasis, mengusulkan mutasi pegawai, dan melakukan visitasi ke jemaat.',
            ],
            'catatan' => 'Data jemaat dapat dibuka seluruhnya, tetapi pembukuan kas jemaat tetap dicatat oleh kantor jemaat sendiri.',
        ],
        'Pengurus Wadah Klasis' => [
            'jenjang' => 'Klasis',
            'ringkas' => 'Badan Pengurus / KOMPEL wadah kategorial tingkat klasis (PP No. 6). Hanya modul Kategorial untuk satu jenis wadah di klasisnya.',
            'tugas' => [
                'Mencatat pengurus, program kerja, kegiatan, dan anggaran wadah tingkat klasis.',
                'Memantau wadah yang sama di jemaat-jemaat dalam klasis (mode baca), termasuk jemaat yang belum memiliki Ketua.',
                'Menyusun laporan keuangan wadah klasis dan menutup buku kas wadah klasis.',
            ],
            'catatan' => 'Masa pelayanan pengurus tingkat klasis 5 tahun. Program klasis dapat menjadi induk program jemaat.',
        ],
        'Admin Jemaat' => [
            'jenjang' => 'Jemaat',
            'ringkas' => 'Kantor jemaat / sekretariat Majelis Jemaat. Pemilik data anggota, sakramen, dan kas jemaat.',
            'tugas' => [
                'Mendaftarkan dan memperbarui data anggota dan keluarga, termasuk lewat sensus (link WhatsApp, pindai KK/KTP).',
                'Mencatat baptisan, sidi, pernikahan, atestasi/pindah, pejabat gerejawi, sektor dan unit.',
                'Mencatat Buku Kas Jemaat dan menyusun APB Jemaat untuk ditetapkan Rapat Kerja Jemaat.',
                'Mencatat hasil sidang/rapat kerja jemaat untuk disahkan MPK serta mengirim laporan triwulan.',
            ],
            'catatan' => 'Anggota yang keluar wajib dicatat dengan tanggal pernyataan tertulis dan tanggal diumumkan dalam Ibadah Minggu (PP No. 1 Pasal 3 ayat 5).',
        ],
        'Pendeta' => [
            'jenjang' => 'Jemaat',
            'ringkas' => 'Pendeta yang bertugas di jemaat. Menjadi Ketua Majelis Jemaat hanya bila ditetapkan di Struktur Organisasi. Menulis jurnal pastoral dan membaca data pelayanan jemaatnya.',
            'tugas' => [
                'Menulis Jurnal Pastoral (kunjungan, konseling, pelayanan khusus).',
                'Menjalankan pemilihan Penatua dan Diaken bersama Majelis Jemaat.',
                'Memimpin proses penggembalaan dan disiplin gereja tahap jemaat.',
                'Mengunduh tata ibadah dari katalog resmi sinode.',
            ],
            'catatan' => 'Data anggota, sakramen, dan pejabat dapat dibaca; pencatatannya dilakukan kantor jemaat.',
        ],
        'Pengurus Wadah Jemaat' => [
            'jenjang' => 'Jemaat',
            'ringkas' => 'Badan Pengurus wadah kategorial tingkat jemaat (PP No. 6). Hanya modul Kategorial untuk satu jenis wadah di jemaatnya.',
            'tugas' => [
                'Melihat daftar anggota wadah yang otomatis diambil dari data anggota jemaat (usia dan jenis kelamin).',
                'Mencatat pengurus, program kerja, laporan kegiatan, dan anggaran serta kas wadah jemaat.',
                'Mencetak laporan keuangan wadah untuk dipertanggungjawabkan kepada Majelis Jemaat.',
            ],
            'catatan' => 'Masa pelayanan pengurus tingkat jemaat 3 tahun. Pengurus inti paling banyak 5 orang: Ketua, Wakil Ketua, Sekretaris, Wakil Sekretaris, Bendahara.',
        ],
    ];

    /** Petunjuk per menu (kunci = nama route menu). */
    public const MENU = [
        'admin.dashboard' => ['Halaman pertama setelah masuk: ringkasan jumlah klasis/jemaat/anggota, keuangan, tugas yang menunggu, aksi cepat, dan pengingat (ulang tahun, HUT nikah).', ['Periksa kotak “Perlu ditindaklanjuti” setiap kali masuk.', 'Gunakan tombol aksi cepat untuk pekerjaan yang paling sering.']],
        'admin.panduan.index' => ['Buku panduan ini, sesuai jenjang akun Anda: akun sinode membuka semua panduan, akun klasis panduan klasis dan jemaat, akun jemaat panduan jemaat saja.', ['Panduan untuk akun Anda ada di bagian atas; klik Baca atau PDF.', 'Gunakan “Unduh semua” untuk bahan pelatihan di jenjang Anda.']],
        'admin.anggota-jemaat.index' => ['Buku induk anggota jemaat beserta keluarganya.', ['Cari dengan nama, NIK, atau No. KK pada kotak cari di atas.', 'Klik “Tambah” untuk anggota baru; isi data pribadi, keluarga, lalu baptis/sidi/nikah bila ada. Bila muncul “Mungkin sudah terdaftar”, buka nama itu dulu; centang “Ini orang yang berbeda” hanya bila memang orang lain.', 'Impor Excel: pilih “Lengkapi yang kosong saja” untuk data lama supaya isi web tidak tertimpa. Keluarga tanpa No. KK diikat lewat kolom No. KK Jemaat; sektor dan unit di berkas didaftarkan otomatis. Nama yang hanya mirip dengan warga terdaftar tidak dimasukkan dulu, tetapi dilaporkan. Periksa laporannya: bila orang yang sama, samakan penulisannya di berkas; bila orang lain, impor ulang dengan centang “yang mirip memang orang lain”.', 'Bila dua petugas mengubah biodata yang sama, hanya kolom yang Anda ubah yang disimpan. Kolom yang sama-sama diubah diberitahukan supaya diperiksa.', 'Di halaman biodata, tombol “Tindakan lain” berisi Cetak KK, Lengkapi keluarga (pindai KK), Tambah anggota (pindai KTP), Pindai KTP, Link pembaruan data, dan Atestasi sesuai hak akun.', 'Yang merantau atau beda agama dicatat Tidak Aktif beserta alasannya: tetap tercatat dalam keluarga, tidak masuk hitungan jiwa dan sentralisasi.', 'Bila kepala keluarga meninggal, pindah, atau tidak aktif, buka biodata ibu lalu pilih “Tindakan lain” → “Jadikan kepala keluarga” supaya KK tetap terhitung.', 'Ubah status menjadi Pindah/Meninggal/Keluar bila terjadi perubahan. Jabatan Penatua/Diaken, pengurus wadah, dan koordinator sektornya langsung nonaktif; bila meninggal, pasangannya menjadi Cerai Mati. Bagan struktur tetap Anda ubah sendiri.', 'Status Keluar wajib disertai tanggal pernyataan tertulis dan tanggal pengumuman.', 'Gunakan saringan “Jemaat tamu > 6 bulan” untuk mendaftarkan tamu sebagai anggota (PP No. 1 Pasal 3 ayat 6).']],
        'admin.sensus.index' => ['Pembaruan data keluarga secara berkala.', ['Kirim link pembaruan ke tiap keluarga lewat WhatsApp.', 'Atau pindai Kartu Keluarga / KTP elektronik: pilih sektor dan unit dulu, baru ambil foto. Foto diproses di perangkat dan tidak diunggah.', 'Hasil pindai KK muncul sebagai tabel dan belum tersimpan. Tekan × untuk menghapus satu baris, isi kolom Keterangan (tinggal di sini, sektor lain, merantau, beda agama), lalu Simpan.', 'Keluarga yang baru tercatat sebagian: buka biodata salah satu anggotanya → “Tindakan lain” → “Lengkapi keluarga (pindai KK)”, atau pilih keluarganya di halaman Pindai KK. Yang sudah ada diperbarui, yang belum ada ditambahkan ke keluarga itu.', 'Orang yang sudah terdaftar diperbarui, tidak dibuat dua kali: NIK sama, nama dan tanggal lahir sama, atau nama sama di KK yang sama. Bila hanya mirip, pilih “perbarui” atau “orang baru” di bawah namanya sebelum menyimpan.', 'Kolom yang masih kosong langsung dilengkapi. Isi lama yang berbeda dari KK tidak diganti, kecuali Anda mencentangnya pada daftar “Berbeda dari data lama”.', 'Perantau dan yang beda agama tersimpan sebagai Tidak Aktif dan tidak dihitung. Daftar “Keluarga tanpa kepala keluarga aktif” dipakai untuk menetapkan ibu sebagai kepala keluarga.', 'Periksa usulan perubahan dari warga, koreksi bila perlu, lalu setujui. Data resmi baru berubah setelah disetujui. Warga baru yang namanya mirip warga terdaftar diberi tanda; centang “Ini orang baru” hanya bila memang orang lain.']],
        'admin.atestasi.index' => ['Surat pindah keanggotaan.', ['Pilih “Buat”: antar jemaat GPI Papua menghasilkan Surat Keterangan Pindah; ke gereja lain menghasilkan Surat Atestasi (PP No. 1 Pasal 3).', 'Cetak surat (F4) dan serahkan kepada anggota. Surat tercatat sendiri di Surat Keluar dengan nomor yang sama.', 'Bila muncul peringatan penggembalaan, bicarakan dulu dengan Ketua Majelis Jemaat. Surat yang 30 hari belum dijawab diingatkan di Beranda jemaat asal.', 'Jemaat tujuan menerima atau menolak kedatangan pada tab Masuk; data anggota berpindah otomatis setelah diterima. Sektor dan unit dikosongkan karena berbeda di tiap jemaat; isi yang baru setelah menerima.']],
        'admin.sektor.index' => ['Sektor dan unit pelayanan beserta koordinatornya (PP No. 1 Pasal 22–23).', ['Pilih jemaat, tambahkan sektor dan unit, lalu tetapkan koordinator.', 'Hubungkan keluarga ke sektor/unit agar statistik per sektor terbaca.']],
        'admin.jemaat.index' => ['Data jemaat: alamat, status (Jemaat Mandiri, Bakal Jemaat, Pos Pelayanan), dan statistik.', ['Buka jemaat untuk melihat profil, statistik, dan peta.', 'Ubah data jemaat bila ada perubahan alamat atau status.', 'Letak di Peta (pada formulir Ubah): klik letak gedung gereja, geser pinnya, atau tekan Pakai lokasi saya saat berada di gereja. Hapus centang Letak masih perkiraan bila sudah tepat.', 'Impor Excel dapat sekaligus mengisi letak lewat kolom Koordinat GPS dan Titik Perkiraan.', 'Bila jemaat dipindah klasis (oleh kantor sinode), akun, pegawai, aset, pengurus wadah, dan urusan yang masih berjalan ikut ke klasis baru; arsip lama tetap di klasis sebelumnya.']],
        'admin.klasis.index' => ['Data klasis dan jemaat-jemaat di dalamnya.', ['Buka klasis untuk melihat jemaat, statistik, dan pejabat.', 'Nama Ketua MPK mengikuti menu Struktur Organisasi, tidak diisi di data klasis.', 'Peta di halaman klasis menampilkan wilayah, kantor klasis, dan pin tiap jemaat. Pin berlubang berarti letaknya masih perkiraan; perbaiki lewat Ubah data jemaat.', 'Di peta seluruh Papua, pin jemaat baru muncul setelah peta diperbesar dan warnanya mengikuti klasis. Centang “Tampilkan jemaat” untuk melihat semuanya dari jauh.', 'Cetak peta: pilih Wilayah klasis saja (pin bernomor beserta daftar jemaat) atau Di peta Papua utuh. Di cetakan, nomor pada peta sama dengan nomor pada tabel.']],
        'admin.struktur.index' => [
            'Susunan MPS, MPK, Majelis Jemaat, Bendahara, bidang dan sub bidang, serta Badan Pengawas Perbendaharaan. Satu-satunya tempat mengisi jabatan: kop, tanda tangan surat, data klasis, situs, dan bagan cetak mengikuti dari sini.',
            [
                'Pilih lingkup, klik “Siapkan jabatan sesuai Tata Gereja” bila masih kosong, atau “Lengkapi susunan” untuk menambah jabatan yang belum ada. Nama yang sudah diisi tidak berubah.',
                'Klik “Ubah” pada baris jabatan, lalu ketik sebagian nama, NIPG, atau tempat tugas pada kotak cari dan pilih orangnya. Urutan kata bebas dan ejaan lama (Johanis/Yohanis) tetap ditemukan. Saringan seperti “Bertugas di sini” mempersempit daftar. Jangan membuat baris baru untuk jabatan yang sudah ada.',
                'Ketua Majelis Jemaat (KMJ) dipilih di sini. Pendeta yang bertugas atau beribadah di jemaat tidak otomatis menjadi KMJ; bila belum dipilih, nama pada tanda tangan surat dikosongkan.',
                'Salah memilih periode? Jangan dihapus. Isi tahun yang benar pada “Ubah periode” di bagian atas halaman; semua jabatan aktif ikut berubah dan nama pejabat tetap.',
                'Sistem menolak jabatan ganda: satu jabatan satu orang, dan satu orang satu jabatan per lingkup. Anggota majelis dan bendahara boleh merangkap satu bidang/sub bidang.',
                'Pergantian pejabat: nonaktifkan baris lama (hilangkan centang Aktif), lalu tambahkan pejabat baru.',
                'Foto pegawai/pendeta diambil dari data pegawai; foto penatua, diaken, dan warga diunggah di formulir jabatan.',
                'Klik “Cetak bagan”, pilih ukuran (F4 sampai spanduk 2 × 3 m) dan dengan atau tanpa foto, lalu “Cetak / Simpan PDF”. Kirim PDF ke percetakan karena tidak pecah; pakai JPG hanya bila diminta.',
                'Jabatan yang belum ada pengisinya tetap tampil di bagan. Untuk bagan tanpa nama yang dapat ditulisi, klik “Template kosong”.',
                'Bila muncul peringatan “kurang tajam”, ganti foto atau logo dengan berkas yang lebih besar, atau pilih ukuran cetak yang lebih kecil.',
            ],
            [
                'Pilih lingkup untuk melihat susunan pejabatnya.',
                'Klik “Cetak bagan”, pilih ukuran (F4 sampai spanduk 2 × 3 m) dan dengan atau tanpa foto, lalu “Cetak / Simpan PDF”. Untuk percetakan, kirim PDF.',
                'Jabatan yang belum ada pengisinya tetap tampil di bagan. Untuk bagan tanpa nama yang dapat ditulisi, klik “Template kosong”.',
                'Bila ada nama atau jabatan yang keliru, sampaikan kepada kantor pemilik data.',
            ],
        ],
        'admin.sakramen.baptis.index' => ['Catatan baptisan kudus.', ['Klik “Tambah”, pilih anggota, isi tanggal, tempat, pendeta, dan saksi.', 'Cetak surat baptis (A4) dari daftar.']],
        'admin.sakramen.sidi.index' => ['Catatan peneguhan sidi.', ['Klik “Tambah”, pilih anggota, isi tanggal dan pendeta yang meneguhkan.', 'Cetak surat sidi (A4).']],
        'admin.sakramen.nikah.index' => ['Catatan peneguhan dan pemberkatan nikah.', ['Klik “Tambah”, pilih kedua mempelai dan saksi, isi tanggal dan tempat.', 'Cetak surat nikah (A4).']],
        'admin.tata-gereja.pejabat.index' => ['Data Penatua, Diaken, dan Pengajar.', ['Tambah pejabat dengan memilih anggota, jabatan, dan periode.', 'Beranda mengingatkan masa jabatan yang berakhir tahun ini atau sudah lewat; pergantiannya tetap Anda putuskan.', 'Penatua/Diaken paling lama 2 periode berturut-turut (5 tahun per periode); Pengajar diangkat MPS sehingga tidak dibatasi periode.']],
        'admin.pemilihan.index' => ['Pemilihan Penatua dan Diaken (Peraturan Khusus No. 5).', ['Buat pemilihan; daftar pemilih tersusun otomatis dari anggota sidi.', 'Umumkan DPS 14 hari, perbarui, lalu minta pengesahan MPK.', 'Catat panitia, calon, hasil suara, sampai pentahbisan.']],
        'admin.tata-gereja.sidang.index' => ['Hasil Persidangan (5 tahunan), Persidangan Luar Biasa, dan Rapat Kerja (tahunan) beserta pengesahannya.', ['Isi lingkup, jenis, tanggal, judul, nomor keputusan, lalu unggah PDF hasil sidang.', 'Hasil sidang jemaat otomatis diajukan ke MPK; hasil sidang klasis diajukan ke MPS paling lambat 1 bulan sesudah sidang. Keputusan Sidang Sinode langsung berlaku.', 'Pengesah membuka antrean di halaman yang sama lalu memilih Sahkan atau Kembalikan dengan catatan.', 'Bila dikembalikan, perbaiki berkas lalu ajukan ulang. Keputusan klasis boleh dilaksanakan bila 3 bulan belum ada jawaban MPS.']],
        'admin.buku-sidang.index' => ['Buku hasil Rapat Kerja/Persidangan Klasis yang disusun otomatis.', ['Buat buku, lalu unggah dokumen yang sudah disahkan per bagian (atau pakai templat: tata tertib, peserta, jadwal).', 'Klik Susun untuk menghasilkan satu buku F4 lengkap dengan daftar isi dan nomor halaman.', 'Tetapkan buku: hasilnya otomatis tercatat di Sidang & Keputusan dan diajukan ke MPS.']],
        'admin.jurnal.index' => ['Jurnal pastoral pendeta.', ['Klik “Tulis”, isi tanggal, jenis pelayanan, dan catatan.', 'Jurnal bersifat pribadi bagi pendeta yang menulisnya.']],
        'admin.disiplin.index' => ['Penggembalaan dan disiplin gereja (Peraturan Khusus No. 1).', ['Majelis Jemaat mencatat kasus dan menetapkan disiplin sementara setelah mendengar yang bersangkutan.', 'MPK menerima/menolak, MPS mengukuhkan/membatalkan; tenggang 3 bulan – 3 tahun.', 'Bila huruf d (dibebaskan dari jabatan) dikukuhkan, jabatan Penatua/Diaken, pengurus wadah, dan koordinator dihentikan sistem. Setelah dipulihkan, jabatan diaktifkan kembali secara manual.', 'Catat pemulihan bila masa disiplin berakhir. Data bersifat rahasia.']],
        'admin.bursa.index' => ['Katalog materi khotbah dan tata ibadah resmi sinode.', ['Cari materi, lalu ajukan unduhan.', 'Bidang 1 mengunggah materi dan menyetujui permohonan.']],
        'admin.bursa.transaksi.index' => ['Permohonan unduhan tata ibadah.', ['Periksa permohonan masuk, lalu setujui atau tolak.']],
        'admin.wadah.ringkasan' => ['Ringkasan setiap wadah kategorial (PAR, PP, PERWATA, PERPRI, PERLANSIA) untuk satu tahun.', ['Pilih tahun dan wilayah (klasis/jemaat) bila tersedia.', 'Perhatikan peringatan: pengurus kedaluwarsa dan jemaat yang belum memiliki Ketua.']],
        'admin.wadah.anggota.index' => ['Anggota wadah, diambil otomatis dari data anggota jemaat menurut usia dan jenis kelamin (tidak diinput ulang).', ['Pilih wadah dan wilayah; unduh CSV bila perlu.', 'Bila ada anggota yang tidak muncul, perbaiki tanggal lahir/jenis kelamin di data anggota jemaat.']],
        'admin.wadah.pengurus.index' => ['Susunan pengurus wadah per unit (PP No. 6 Pasal 4).', ['Klik “Tambah”, pilih wadah, tingkat, anggota, jabatan, nomor SK, dan periode.', 'Pengurus inti paling banyak 5 orang, masing-masing satu yang aktif per jabatan.', 'Masa pelayanan: jemaat 3 tahun, klasis dan sinode 5 tahun; sistem memberi peringatan bila periode tidak sesuai.']],
        'admin.wadah.program.index' => ['Program kerja wadah per tahun.', ['Klik “Tambah”, pilih wadah, tahun, tingkat, nama program, dan target anggaran.', 'Program klasis dapat diturunkan dari program sinode, program jemaat dari program klasis.', 'Perbarui status: Direncanakan, Sedang Berjalan, Selesai.']],
        'admin.wadah.kegiatan.index' => ['Laporan pelaksanaan kegiatan wadah.', ['Catat setelah kegiatan berlangsung: nama, tanggal, tempat, jumlah peserta, ringkasan, dan dokumen.', 'Kaitkan ke program kerja; program yang direncanakan otomatis menjadi sedang berjalan.']],
        'admin.wadah.anggaran.index' => ['Pos anggaran dan buku kas wadah.', ['Buat pos penerimaan/pengeluaran per tahun.', 'Buka pos untuk mencatat transaksi beserta bukti; realisasi terhitung otomatis.', 'Tutup buku per bulan agar transaksi lama tidak berubah.']],
        'admin.wadah.laporan.index' => ['Laporan keuangan wadah satu unit untuk satu tahun: target vs realisasi, saldo awal, arus kas bulanan, saldo akhir.', ['Pilih wadah, tahun, dan unit, lalu Cetak (F4).']],
        'admin.wadah.statistik.index' => ['Statistik demografi anggota wadah.', ['Pilih wilayah; cetak PDF untuk laporan.']],
        'admin.wadah.jenis.index' => ['Data induk jenis wadah: nama, rentang usia, jenis kelamin, urutan.', ['Ubah dengan hati-hati: rentang usia menentukan siapa yang menjadi anggota wadah.']],
        'admin.keuangan-jemaat.index' => ['Buku Kas Jemaat: penerimaan dan pengeluaran menurut kode ayat/pasal.', ['Klik “Catat”, pilih jenis, kode akun, tanggal, nominal, uraian, dan bukti.', 'Tutup buku setiap bulan; laporan bulanan dianggap terkirim setelah tutup buku.']],
        'admin.anggaran-jemaat.index' => ['APB Jemaat: disusun Majelis Jemaat, ditetapkan Rapat Kerja Jemaat, disahkan MPK (PP No. 5 Pasal 2).', ['Susun rancangan per ayat/pasal; APBJ dan realisasi tahun lalu tampil sebagai rujukan.', 'Tetapkan setelah Rapat Kerja Jemaat, lalu ajukan kepada MPK untuk disahkan.', 'Realisasi otomatis diambil dari Buku Kas Jemaat.']],
        'admin.perbendaharaan.transaksi.index' => ['Buku Kas Sinode/Klasis.', ['Catat transaksi menurut kode akun dan lampirkan bukti.', 'Tutup buku bulanan paling lambat tanggal 10 bulan berikutnya (PP No. 5 Pasal 5).']],
        'admin.perbendaharaan.anggaran.index' => ['Rencana Anggaran (APB) sinode/klasis.', ['Isi target per ayat/pasal; kosongkan bila tidak dianggarkan.', 'APB klasis disusun MPK, ditetapkan Rakersis, disahkan MPS.']],
        'admin.perbendaharaan.laporan.pemantauan' => ['Pemantauan laporan keuangan bulanan dari klasis/jemaat.', ['Lihat siapa yang belum menutup buku bulan wajib, lalu tindak lanjuti.']],
        'admin.bpp.index' => ['Pemeriksaan oleh Badan Pengawas Perbendaharaan (PK 3).', ['Catat permintaan pemeriksaan, periode, dan hasil.', 'Catat temuan dan tindak lanjutnya sampai selesai.']],
        'admin.perbendaharaan.aset.index' => ['Aset dan inventaris gereja.', ['Kode aset dibuat otomatis dan berurutan per kantor, misalnya AST-SINODE-0001. Kode lama tidak berubah.', 'Tambah aset: nama, jenis, lokasi, nilai, kondisi, dan foto/dokumen.']],
        'admin.perbendaharaan.mata-anggaran.index' => ['Kode akun (ayat/pasal) penerimaan dan pengeluaran.', ['Tambah atau ubah kode; kode yang sudah dipakai sebaiknya dinonaktifkan, bukan dihapus.']],
        'admin.kepegawaian.pegawai.index' => ['Buku induk pegawai dan pendeta.', ['Cari pegawai, buka profil untuk riwayat SK, pendidikan, dan keluarga.', 'Bidang 3 menambah dan mengubah data; kantor lain membaca.', 'Penempatan Jemaat adalah tempat tugas menurut SK. Isi langsung bila masih kosong; setelah terisi hanya berubah lewat SK Mutasi. Jemaat Tempat Beribadah hanya mencatat keanggotaannya, boleh di klasis lain, dan tidak menjadikannya pendeta jemaat itu.', 'Impor Excel: unduh templat, isi lembar Data dan Keluarga, lalu unggah. Pegawai yang sudah terdaftar hanya dilengkapi kolom kosongnya. Yang belum punya NIPG diberi nomor sementara BELUM-0001 dan seterusnya; ganti dengan NIPG resmi lewat Edit. Impor tidak membuat akun login.']],
        'admin.kepegawaian.sirkulasi' => ['Peta masa tugas, Daftar Urut Golongan, dan usulan mutasi (PP No. 4).', ['Perhatikan pegawai yang sudah 2–4 tahun di penempatan dan yang mendekati pensiun (60 tahun).', 'MPK mengusulkan mutasi; MPS/Bidang 3 menetapkan dengan SK.']],
        'admin.mutasi.index' => ['Penetapan mutasi pegawai.', ['Buka profil pegawai, pilih tab Riwayat Mutasi, lalu “Catat Mutasi Baru”. Tempat tugas, wilayah akun, dan tempat beribadahnya ikut berubah.', 'Bila ia masih menjabat di jemaat lama (misalnya Ketua Majelis Jemaat), pilih apakah jabatannya diakhiri. Centang “Tetapkan juga sebagai Ketua Majelis Jemaat” hanya bila memang ditetapkan di jemaat tujuan.', 'SK yang tanggal berlakunya belum tiba berstatus “Menunggu berlaku” dan diterapkan sendiri pada tanggal itu. Batalkan SK untuk mengembalikan semuanya.', 'Keluarga pendeta ikut pindah ke jemaat tujuan dengan sektor dan unit kosong; jemaat baru yang menentukannya. Bila SK dibatalkan, sektor lamanya kembali.']],
        'admin.e-office.surat-masuk.index' => ['Agenda surat masuk dan disposisi.', ['Catat surat, unggah pindaian, lalu buat disposisi kepada bidang/pejabat.']],
        'admin.e-office.surat-keluar.index' => ['Agenda surat keluar.', ['Catat nomor, tujuan, perihal, dan unggah arsip surat.', 'Surat pindah dan atestasi sudah tercatat sendiri; tidak perlu dicatat lagi.']],
        'admin.triwulan.index' => ['Laporan triwulan: Majelis Jemaat ke MPK, MPK ke MPS (PP No. 1 Pasal 8 ayat 4).', ['Draf muncul sendiri setelah triwulan berakhir; statistik terisi otomatis dari data anggota, sakramen, atestasi, dan pejabat.', 'Lengkapi uraian pelayanan lalu kirim; penerima memeriksa dan memberi catatan.']],
        'admin.visitasi.index' => ['Visitasi MPK ke jemaat dan MPS ke klasis.', ['Catat tanggal, tim, temuan, dan rekomendasi; jemaat mencatat tindak lanjutnya.', 'Cetak laporan visitasi (F4).']],
        'admin.laporan.jiwa.index' => ['Rekap jumlah jiwa dan KK per wilayah (sentralisasi data).', ['Pilih wilayah, lalu cetak atau unduh CSV.']],
        'admin.laporan.renstra.index' => ['Laporan capaian rencana strategis.', ['Pilih periode dan cetak.']],
        'admin.perbendaharaan.laporan.gabungan' => ['Laporan keuangan gabungan.', ['Pilih buku kas dan periode, lalu cetak.']],
        'admin.perbendaharaan.laporan.realisasi' => ['Realisasi anggaran terhadap APB.', ['Pilih tahun dan buku kas; bandingkan target dengan realisasi per ayat/pasal.']],
        'admin.posts.index' => ['Berita untuk situs gpipapua.org.', ['Tulis berita, unggah foto, lalu kirim.', 'Berita dari kantor lain diperiksa redaksi (Admin Bidang 4) sebelum tayang; redaksi menerbitkan.']],
        'admin.tampilan' => ['Kop surat, tema musiman, popup, dan foto halaman depan.', ['Kop: isi lima baris kop resmi; dipakai semua surat dan laporan.', 'Tema: otomatis mengikuti kalender gerejawi, atau pilih sendiri dengan jadwal. Atur ucapan, warna custom, dan unggah logo tematik (mis. logo HUT) yang tampil di samping logo situs.', 'Popup: unggah gambar pengumuman dengan jadwal tayang.', 'Foto Beranda: ganti foto bagian visi dan misi, tiga panel pelayanan, dan kontak. Foto pembuka mengikuti berita terbaru yang berfoto; foto bagian Tentang diganti di Pengaturan Situs.']],
        'admin.services.index' => ['Daftar layanan di halaman depan situs.', ['Tambah, ubah urutan, atau sembunyikan layanan.']],
        'admin.messages' => ['Pesan yang dikirim pengunjung lewat formulir kontak situs.', ['Baca dan tindak lanjuti; hapus pesan yang sudah selesai.']],
        'admin.users.index' => ['Akun pengguna dan perannya.', ['Klik “Tambah”, isi nama, email, kata sandi, lalu pilih peran.', 'Isi wilayah sesuai peran: Admin Klasis → klasis; Admin Jemaat/Pendeta → jemaat; Pengurus Wadah → jenis wadah ditambah klasis/jemaat sesuai jenjang.', 'Akun sinode, bidang, klasis, dan jemaat dapat dibuat sekaligus dari terminal server: php artisan akun:buat ~/akun-gpi. Kata sandi awalnya berbeda-beda, tersimpan di satu berkas Excel dengan satu lembar per klasis, dan wajib diganti saat pertama masuk.', 'Akun baru dan akun yang kata sandinya Anda isi ulang meminta pemiliknya membuat kata sandi sendiri sebelum panel terbuka.', 'Tulisan “Kata sandi awal belum diganti” menunjukkan akun yang belum pernah dipakai pemiliknya. Bila kata sandinya hilang, isi kata sandi baru lewat Ubah.', 'Gunakan “Menyamar” untuk melihat tampilan pengguna saat membantu; kembali lewat tombol di bagian atas.']],
        'admin.aktivitas.index' => ['Catatan akun mana yang masuk dan mengubah data, serta kapan.', ['Bila ada data yang berubah atau hilang, cari nama datanya atau akunnya, lalu batasi dengan kegiatan, bagian, atau tanggal.', 'Yang tertulis adalah nama kolom yang berubah, bukan isinya. Isi lama dan baru anggota jemaat ada di riwayat pada halaman biodatanya.', 'Impor Excel tercatat satu baris per berkas. Bila Super Admin memakai akun lain, tertulis “Dipakai oleh” di bawah nama akunnya.', 'Catatan disimpan 12 bulan lalu terhapus sendiri, dan tidak dapat diubah dari web.']],
        'admin.pemeriksaan.index' => ['Mencari sumber kendala per bagian. Hanya membaca data, tidak mengubah apa pun.', ['Klik “Periksa” pada bagian yang bermasalah, atau “Periksa semua”.', '“Masalah” perlu segera diperbaiki, “Perhatikan” perlu dilihat, “Baik” tidak ada kendala. Saran perbaikan tertulis di sebelahnya.', 'Bila ada halaman yang tidak terbuka, lihat “Catatan galat” lalu kirim pesannya kepada pengelola aplikasi.', 'Setelah OPcache dinyalakan di hosting, klik “Periksa” pada bagian Server untuk memastikannya sudah aktif.']],
        'admin.settings' => ['Identitas situs: nama, logo, kontak, media sosial.', ['Ubah dan simpan; perubahan langsung tampil di situs.']],
    ];

    /** Bab umum yang berlaku untuk semua peran. */
    public const UMUM = [
        ['Masuk dan keluar', ['Buka gpipapua.org lalu klik “Masuk”, atau buka aplikasi Android/Windows GPI Papua.', 'Masukkan email dan kata sandi dari admin sinode.', 'Selalu klik nama Anda di kanan atas lalu “Keluar” bila memakai perangkat bersama.']],
        ['Mengganti kata sandi', ['Klik nama Anda di kanan atas → Profil.', 'Isi kata sandi lama dan kata sandi baru, lalu simpan. Jangan berbagi akun dengan orang lain.']],
        ['Membaca layar', ['Menu di sebelah kiri berisi pekerjaan peran Anda. Data milik kantor atau bidang lain yang hanya Anda baca ada di kelompok “Lihat Data” paling bawah.', 'Beberapa halaman yang berkaitan berada dalam satu menu, misalnya baptisan, sidi, dan pernikahan. Pindah halamannya lewat pilihan di atas isi halaman.', 'Klik nama kelompok (misalnya “Data Jemaat”) untuk membuka atau menutup daftar menunya. Kelompok yang sedang dipakai selalu terbuka.', 'Di komputer, tombol di samping nama aplikasi menciutkan menu menjadi ikon supaya tabel lebih lebar; klik ikonnya untuk memilih menu. Di HP, menu dibuka dengan tombol tiga garis di kiri atas.', 'Angka merah di menu menandakan pekerjaan yang menunggu.', 'Kain di belakang logo memakai warna liturgis yang sedang berlaku.', 'Bila tertulis “mode baca”, data hanya dapat dilihat; perubahan dilakukan pemilik modul.']],
        ['Mencetak', ['Surat dan laporan dicetak pada kertas F4 (21,59 × 33 cm), margin kiri 4 cm dan sisi lain 3 cm. Surat sakramen memakai A4.', 'Nama penanda tangan diambil otomatis dari Struktur Organisasi; yang belum ditetapkan dicetak sebagai garis kosong. Akta sakramen ditandatangani Pelayan Firman yang melayani.', 'Cetakan yang hanya berisi data (biodata, profil jemaat, statistik, laporan renstra) memakai cap sistem, bukan tanda tangan.', 'Bagan struktur organisasi dicetak mendatar, dari F4 sampai spanduk 2 × 3 m. Pada jendela cetak pilih “Simpan sebagai PDF” dengan skala 100%.']],
        ['Bila ada kendala', ['Catat halaman dan pesan yang muncul, lalu hubungi admin sinode.', 'Pesan “di luar wilayah pelayanan Anda” berarti data milik klasis/jemaat lain atau akun belum dihubungkan ke wilayahnya.']],
    ];

    /** Impor Excel menurut urutannya: berkas berikutnya mencari data dari berkas sebelumnya. [peran yang mengimpor, petunjuk] */
    public const IMPOR = [
        [['Super Admin', 'Admin Bidang 3'], 'Klasis: menu Klasis, tombol impor. Didahulukan karena jemaat dan pegawai dicocokkan dengan nama klasisnya.'],
        [['Super Admin', 'Admin Klasis'], 'Jemaat: menu Jemaat → Import Data. Klasisnya harus sudah ada. Kode Jemaat dipakai impor pegawai, jadi jangan diubah di tengah proses.'],
        [['Super Admin', 'Admin Bidang 3'], 'Pegawai dan pendeta: menu Pegawai & Pendeta → Impor Excel. Kode Jemaat diisi hanya untuk tempat tugas menurut SK; yang sekadar beribadah di jemaat itu diisi di Kode Jemaat Ibadah.'],
        [['Super Admin', 'Admin Klasis', 'Admin Jemaat'], 'Anggota jemaat: menu Anggota Jemaat → Import Data. Satu berkas untuk satu jemaat; pilih jemaat yang sama dengan nama berkasnya, lalu “Lengkapi yang kosong saja”. Sektor dan unit didaftarkan otomatis.'],
        [['Super Admin', 'Admin Klasis', 'Admin Jemaat'], 'Struktur Organisasi: pilih Ketua Majelis Jemaat dan pejabat lain satu per satu. Jabatan ini tidak ikut diimpor.'],
    ];

    /** Cara dan urutan impor untuk satu peran; kosong bila peran itu tidak mengimpor apa pun. */
    public static function impor(string $peran): array
    {
        $langkah = array_column(array_filter(self::IMPOR, fn ($i) => in_array($peran, $i[0], true)), 1);
        if (! $langkah) {
            return [];
        }

        return array_merge(
            $peran === 'Super Admin'
                ? ['Cadangkan database lebih dulu. Setelah memasang kode terbaru, jalankan php artisan migrate di server.']
                : ['Pastikan data kantor di atasnya sudah diimpor. Urutan lengkapnya: klasis, jemaat, pegawai dan pendeta, anggota jemaat, lalu Struktur Organisasi.'],
            ['Unduh templat di halaman impor. Jangan mengubah judul kolom, dan hapus baris contohnya. Tanggal ditulis TTTT-BB-HH.'],
            $langkah,
            ['Sesudah tiap impor, baca pesan di atas halaman: baris yang dilewati disebut beserta alasannya. Perbaiki baris itu di Excel, lalu impor lagi berkas yang sama; orang yang sudah terdaftar tidak digandakan.'],
        );
    }

    public static function slug(string $peran): string
    {
        return Str::slug($peran);
    }

    public static function dariSlug(string $slug): ?string
    {
        foreach (array_keys(self::PERAN) as $peran) {
            if (static::slug($peran) === $slug) {
                return $peran;
            }
        }

        return null;
    }

    /** Peran dikelompokkan per jenjang. */
    public static function perJenjang(): array
    {
        $hasil = array_fill_keys(self::JENJANG, []);
        foreach (self::PERAN as $peran => $p) {
            $hasil[$p['jenjang']][] = $peran;
        }

        return $hasil;
    }

    /**
     * Peran yang panduannya boleh dibuka akun ini, menurut jenjang tertingginya:
     * sinode -> semua; klasis -> klasis dan jemaat; jemaat -> jemaat saja.
     */
    public static function terlihat(?\App\Models\User $user): array
    {
        $jenjang = collect($user?->getRoleNames() ?? [])
            ->map(fn ($r) => array_search(self::PERAN[$r]['jenjang'] ?? null, self::JENJANG, true))
            ->filter(fn ($i) => $i !== false)->min();

        return $jenjang === null ? [] : array_slice(static::perJenjang(), $jenjang, null, true);
    }

    /** Apakah peran boleh membuka/mengubah modul (dihitung dari matriks Akses). */
    public static function boleh(string $peran, ?string $modul): bool
    {
        return $modul === null || in_array($peran, Akses::MODUL[$modul] ?? [], true);
    }

    public static function kelola(string $peran, ?string $modul): bool
    {
        if ($modul === null) {
            return true;
        }

        // Modul "x_lihat" hanya untuk membuka; hak ubahnya ada di pasangannya (x_kelola / x_ubah).
        if (str_ends_with($modul, '_lihat')) {
            $dasar = substr($modul, 0, -6);
            $ubah = Akses::MODUL[$dasar.'_kelola'] ?? Akses::MODUL[$dasar.'_ubah'] ?? null;
            if ($ubah !== null) {
                return in_array($peran, $ubah, true);
            }
        }

        return in_array($peran, Akses::KELOLA[$modul] ?? Akses::MODUL[$modul] ?? [], true);
    }

    /**
     * Isi buku panduan satu peran: uraian, bab umum, lalu menu yang terbuka (dengan mode kelola/baca).
     *
     * @return array{peran:string, info:array, umum:array, bagian:array<int, array{judul:string, item:array}>, jumlah:int}
     */
    public static function untuk(string $peran): array
    {
        $info = self::PERAN[$peran] ?? abort(404);
        $wadah = in_array($peran, Akses::PENGURUS_WADAH, true);
        $bagian = [];
        $jumlah = 0;

        // Urutan dan letaknya sama dengan menu yang dilihat peran ini, termasuk halaman yang dibuka lewat tab.
        foreach (Menu::susun([$peran]) as $grup) {
            $item = [];
            $daftar = collect($grup['item'])->flatMap(fn ($i) => array_map(
                fn ($m) => $m + ['letak' => implode(' › ', array_filter([$grup['judul'], isset($i['tab']) ? $i['label'] : null, $m['label']]))], $i['tab'] ?? [$i]));
            foreach ($daftar as $m) {
                $modul = $m['akses'] ?? null;
                // Pengurus wadah diarahkan langsung ke Ringkasan Wadah, bukan beranda umum.
                if ($wadah && $m['route'] === 'admin.dashboard') {
                    continue;
                }
                [$tujuan, $langkah] = self::MENU[$m['route']] ?? ['', []];
                $mode = static::kelola($peran, $modul) ? 'Kelola' : 'Baca';
                // Petunjuk khusus mode baca (unsur ketiga) bila langkah mengubah data tidak berlaku.
                if ($mode === 'Baca') {
                    $langkah = self::MENU[$m['route']][2] ?? $langkah;
                }
                $item[] = [
                    'label' => $m['label'],
                    'letak' => $m['letak'],
                    'mode' => $mode,
                    'tujuan' => $tujuan,
                    'langkah' => $langkah,
                ];
            }
            if ($item) {
                $bagian[] = ['judul' => $grup['asal'] ?? 'Halaman Utama', 'item' => $item];
                $jumlah += count($item);
            }
        }

        $umum = self::UMUM;
        if ($impor = static::impor($peran)) {
            array_splice($umum, -1, 0, [['Cara dan urutan impor data', $impor]]);
        }

        return ['peran' => $peran, 'info' => $info, 'umum' => $umum, 'bagian' => $bagian, 'jumlah' => $jumlah];
    }
}
