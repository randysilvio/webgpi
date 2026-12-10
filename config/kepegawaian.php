<?php

return [
    /*
    | Usia pensiun/emeritus per jenis pegawai, untuk menghitung estimasi tanggal pensiun.
    | Sesuaikan dengan Peraturan Kepegawaian GPI Papua. 'default' dipakai bila jenis tidak tercantum.
    */
    'usia_pensiun' => [
        'Pendeta' => (int) env('USIA_PENSIUN_PENDETA', 60),
        'default' => (int) env('USIA_PENSIUN_PEGAWAI', 60),
    ],
];
