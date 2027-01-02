# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

Sistem informasi Sinode GPI Papua: situs publik dan panel admin untuk kantor sinode, klasis, dan jemaat. Laravel 10, PHP 8.1+, MySQL/MariaDB, Blade + Alpine + Tailwind. Nama kelas, kolom, komentar, pesan, dan tes memakai bahasa Indonesia; ikuti gaya itu.

## Perintah

```bash
php artisan serve
php artisan migrate
php artisan test                                          # semua tes
php artisan test tests/Feature/SensusTest.php             # satu berkas
php artisan test --filter=test_kode_aset_berurutan_per_kantor   # satu tes
npm run aset            # bangun ulang gaya & ikon (npm run aset:pantau selama mengubah tampilan)
php artisan keamanan:periksa
php artisan data:impor <folder> --lihat   # impor folder data bersih sekaligus (klasis, jemaat, pegawai, anggota); aman diulang
php artisan akun:buat <folder> --lihat    # akun kantor sinode/klasis/jemaat yang belum ada; kata sandi awal wajib diganti (GantiSandiAwal)
php artisan data:kosongkan --lihat   # kosongkan data gereja sebelum impor ulang (mencadangkan dulu; akun & pengaturan tetap)
```

- Tes memerlukan MySQL menyala dan database `laravel_test` (dipaksa di `phpunit.xml`). `RefreshDatabase` mengosongkan database yang dipakainya; jangan arahkan ke database `laravel`.
- Di komputer ini setiap proses tes menjalankan semua migrasi lebih dulu, sekitar 3 menit pada MariaDB bawaan (satu tes pun sama lamanya). Gabungkan beberapa berkas/filter dalam satu proses. Untuk putaran cepat, jalankan `mysqld` sementara di port lain dengan `--innodb-flush-log-at-trx-commit=0`, muat skema hasil migrasi ke satu database per bagian, setel `RefreshDatabaseState::$migrated = true` di bootstrap PHPUnit, lalu jalankan paling banyak dua bagian bersamaan (seluruh tes selesai di bawah 1 menit).
- Jangan menjalankan dua proses tes sekaligus pada `laravel_test`.
- Linter belum dikonfigurasi di repo ini.
- Data contoh lokal: `php artisan db:seed --class=TampilanContohSeeder` untuk memuat, `--class=HapusContohSeeder` untuk menghapus.

## Aset tampilan

Panel admin dan situs memakai berkas di `public/aset`, hasil `resources/aset/bangun.mjs`, bukan Vite. Setelah menambah kelas Tailwind atau ikon Lucide baru di Blade/PHP/JS, jalankan `npm run aset` dan ikutkan hasilnya: server tidak memiliki Node.js. `bangun.mjs` hanya memasukkan ikon yang namanya tertulis sebagai teks berkutip di `resources/views`, `app`, atau `public/js`.

## Arsitektur

Aturan bisnis berada di `app/Support` (kelas dengan metode statis); controller di `app/Http/Controllers/Admin` memanggilnya. Periksa folder itu sebelum menulis rumus atau aturan baru.

**Hak akses dua lapis**, keduanya wajib:
1. `Akses` (per modul): `MODUL` = peran yang boleh membuka, `KELOLA` = peran yang boleh mengubah. Rute memakai `Akses::role('modul')`, yang memasang middleware `role:` dan `ubah:` (`BatasiUbah`, mode baca). Sidebar (`Menu`) dan buku panduan (`Panduan`) dihitung dari matriks yang sama. `Menu::grup()` adalah daftar lengkap; `Menu::susun()` menatanya per peran (modul baca saja masuk "Lihat Data", halaman sekeluarga menjadi satu menu ber-tab lewat kunci `gabung`/`baca`).
2. `Wilayah` (per data): tingkat `sinode`, `klasis`, `jemaat`, atau `none`. Batasi query dengan `scopeKolom`/`scopeRelasi` dan rekaman tunggal dengan `pastikanJemaat`/`pastikanRekaman`. Pengurus wadah kategorial dibatasi lagi oleh `Wadah`.

**Satu sumber untuk tiap hal:**
- `Hitungan`: jumlah jiwa/KK resmi. Hanya status Aktif dengan kategori Anggota yang dihitung (dasar sentralisasi); jangan menulis rumus tandingan.
- `Keluarga`: satu keluarga = jemaat yang sama dengan No. KK yang sama, atau `kode_keluarga_internal` bila No. KK kosong.
- Modul sakramen adalah sumber kebenaran; tanggal baptis/sidi di `anggota_jemaat` hanya salinan (`SakramenSinkron`).
- `Periode`: tutup buku kas. Dijaga di model, sehingga transaksi pada periode tertutup ditolak.
- `Kop`: kop surat dan penandatangan untuk semua dokumen cetak (F4).
- `BerkasPrivat`: lampiran rahasia di disk `privat`, dilayani controller yang memeriksa hak akses.

**Perubahan otomatis lewat event model**, bukan penjadwal (tidak ada tugas cron):
- `AnggotaJemaat` diperbarui: riwayat dicatat (`RiwayatAnggota`), sakramen diselaraskan, dan `JabatanOtomatis` menghentikan jabatan warga yang meninggal/pindah/keluar. Pesannya diambil dengan `JabatanOtomatis::ambilCatatan()` lalu ditampilkan sebagai `warning`.
- `Jemaat` berganti klasis: `PindahKlasis` memindahkan data yang masih berjalan; arsip tetap.
- Update massal lewat query builder tidak memicu event ini.
- Draf laporan triwulan dibuat saat halamannya dibuka. `Pengingat` menghitung pengingat Beranda saat diminta.

**Migrasi bisa terlambat di server.** Kode memeriksa tabel/kolom baru dengan `tersedia()` atau `Schema::hasColumn`, dan hasilnya disimpan statis. Di tes, panggil `lupakan()` / `Wilayah::reset()` pada `setUp` atau setelah mengganti data wilayah akun.

**Aplikasi Android dan Windows** (`aplikasi/`) hanya membuka situs di gpipapua.org, jadi perubahan web tidak memerlukan build ulang. Bila kode native berubah: naikkan `aplikasi/versi.json`, jalankan `aplikasi/bangun.ps1`, dan pakai kunci tanda tangan yang sudah ada. Mode luring ditangani `public/sw.js` (cache halaman) dan `public/js/offlineManager.js` (antrean kiriman). Pindai KK/KTP (OCR) berjalan di peramban lewat `public/js/pindai-kk.js`.

## Keputusan proyek

- Kode aset otomatis dan berurutan per kantor (`AsetGereja::kodeBaru`). Nomor induk, KK jemaat, akta, dan surat keluar diisi petugas; jangan diotomatiskan.
- Isi bagan struktur organisasi selalu dipilih manual. Sistem hanya mengingatkan.
- `pegawai.jemaat_id` = tempat tugas; `pegawai.jemaat_ibadah_id` = tempat beribadah saja. Ketua Majelis Jemaat hanya dari Struktur Organisasi (`Kop::pejabat`), jangan ditebak dari pendeta yang tercatat di jemaat.
- Surat dan laporan ditandatangani pejabat dari `Kop::pejabat`/`Kop::ttd`, tidak pernah oleh "sistem" atau nama akun yang masuk. Cetakan data tanpa penanggung jawab memakai `<x-cap-sistem />`.
- Perkara disiplin gereja rahasia: jangan tampilkan rinciannya kepada peran di luar `Akses::MODUL['disiplin']`.
- Bila alur suatu modul berubah, perbarui juga `app/Support/Panduan.php`.
