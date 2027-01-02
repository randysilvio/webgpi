<?php

namespace App\Support;

/** Satu sumber kalimat pelindungan data pribadi. Sengaja singkat: hanya pemberitahuan, tanpa pencatatan persetujuan. */
class PelindunganData
{
    public const RINGKAS = 'Data keluarga hanya dipakai untuk pelayanan gereja dan tidak dibagikan kepada pihak di luar GPI Papua.';

    public const PETUGAS = 'Data warga hanya untuk tugas pelayanan. Jangan membagikannya dan jangan meminjamkan akun Anda.';

    /** Halaman publik: judul => isi. */
    public const RINCIAN = [
        'Untuk apa dipakai' => 'Buku induk jemaat, sakramen, surat gerejawi, dan laporan gereja.',
        'Siapa yang dapat melihat' => 'Petugas kantor jemaat, klasis, dan sinode sesuai tugasnya. Data tidak dibagikan kepada pihak di luar GPI Papua.',
        'Memperbaiki data' => 'Hubungi kantor jemaat Anda bila ada data yang salah atau perlu dihapus.',
    ];
}
