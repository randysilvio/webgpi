<?php

/*
| Aplikasi SIM GPI Papua untuk Android (.apk) dan Windows (.exe).
| Satu sumber versi: aplikasi/versi.json (dipakai juga oleh Gradle dan skrip build Windows).
| Berkas unduhan ada di public/unduh/SIM-GPI-Papua-{versi}.apk / .exe
*/

$info = [];
$berkas = base_path('aplikasi/versi.json');
if (is_file($berkas)) {
    $info = json_decode((string) file_get_contents($berkas), true) ?: [];
}

return [
    'versi' => $info['versi'] ?? '1.0.0',
    'kode' => (int) ($info['kode'] ?? 1),
    'nama' => $info['nama'] ?? 'SIM GPI Papua',
    'catatan' => $info['catatan'] ?? null,
    'paket_android' => $info['paket_android'] ?? 'org.gpipapua.sim',
    'sha256_sertifikat' => $info['sha256_sertifikat'] ?? null,
    'folder_unduh' => 'unduh',
];
