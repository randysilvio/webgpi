<?php

/*
| Aturan kepegawaian GPI Papua. Sumber utama: Peraturan Pokok No. 4 tentang Kepegawaian (Sidang Sinode X, 2022).
| Hal yang tidak diatur rinci di Tata Gereja memakai praktik baku kepegawaian nasional (ASN) dan ditandai.
*/
return [
    /* Pasal 11 ayat 1b: batas usia pensiun 60 tahun ('default' bila jenis tidak tercantum). */
    'usia_pensiun' => [
        'Pendeta' => (int) env('USIA_PENSIUN_PENDETA', 60),
        'default' => (int) env('USIA_PENSIUN_PEGAWAI', 60),
    ],

    /* Pasal 10 ayat 3: mutasi reguler setiap 2 (dua) sampai 4 (empat) tahun kerja. */
    'mutasi_reguler' => ['min_tahun' => 2, 'maks_tahun' => 4],

    /* Penjelasan Pasal 10 ayat 4: alasan mutasi khusus (sewaktu-waktu, keputusan MPS/MPK). */
    'alasan_mutasi_khusus' => [
        'Kebutuhan pelayanan di wilayah tujuan',
        'Alasan kedinasan',
        'Pembinaan pegawai',
        'Alasan lain (pertimbangan badan berwenang)',
    ],

    /* Pasal 7 ayat 3: masa percobaan calon pegawai sekurang-kurangnya 2 dan selambat-lambatnya 3 tahun. */
    'masa_percobaan' => ['min_tahun' => 2, 'maks_tahun' => 3],

    /* Praktik ASN: persiapan pensiun mulai 1 tahun sebelum batas usia; pegawai tidak dimutasi reguler lagi. */
    'persiapan_pensiun_bulan' => 12,

    /*
    | Kenaikan golongan reguler (Pasal 9): Tata Gereja tidak menyebut masa; dipakai standar nasional
    | kenaikan pangkat reguler PNS, sekurang-kurangnya 4 tahun dalam golongan terakhir (PP 99/2000).
    */
    'kenaikan_golongan_tahun' => 4,
];
