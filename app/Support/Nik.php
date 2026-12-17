<?php

namespace App\Support;

use Illuminate\Support\Carbon;

/**
 * Pemeriksaan NIK tanpa koneksi ke Dukcapil, berdasarkan susunan NIK:
 * 6 digit kode wilayah, 6 digit tanggal lahir (DDMMYY, tanggal +40 untuk perempuan), 4 digit urut.
 */
class Nik
{
    /** Bersihkan hasil ketik/pindai: huruf yang mirip angka diganti, selain angka dibuang. */
    public static function bersihkan(?string $nik): ?string
    {
        if ($nik === null) {
            return null;
        }
        $nik = strtr(strtoupper(trim($nik)), ['O' => '0', 'D' => '0', 'Q' => '0', 'I' => '1', 'L' => '1', '|' => '1', 'Z' => '2', 'S' => '5', 'B' => '8', 'G' => '6']);
        $nik = preg_replace('/\D/', '', $nik);

        return $nik === '' ? null : $nik;
    }

    /** Tanggal lahir & jenis kelamin yang tersimpan di dalam NIK. Null jika susunannya tidak sah. */
    public static function urai(?string $nik): ?array
    {
        $nik = static::bersihkan($nik);
        if (! $nik || strlen($nik) !== 16) {
            return null;
        }
        $hari = (int) substr($nik, 6, 2);
        $bulan = (int) substr($nik, 8, 2);
        $tahun = (int) substr($nik, 10, 2);
        $perempuan = $hari > 40;
        if ($perempuan) {
            $hari -= 40;
        }
        $abad = $tahun > (int) now()->format('y') ? 1900 : 2000;
        if (! checkdate($bulan, $hari, $abad + $tahun)) {
            return null;
        }

        return [
            'tanggal_lahir' => sprintf('%04d-%02d-%02d', $abad + $tahun, $bulan, $hari),
            'jenis_kelamin' => $perempuan ? 'Perempuan' : 'Laki-laki',
            'kode_wilayah' => substr($nik, 0, 6),
        ];
    }

    /** Daftar masalah NIK (kosong = tidak ada masalah). NIK kosong tidak dianggap masalah. */
    public static function masalah(?string $nik, $tanggalLahir = null, ?string $jenisKelamin = null): array
    {
        if ($nik === null || trim($nik) === '') {
            return [];
        }
        if (! preg_match('/^\d{16}$/', trim($nik))) {
            return ['NIK harus 16 angka.'];
        }
        $isi = static::urai($nik);
        if (! $isi) {
            return ['Tanggal di dalam NIK tidak sah (digit 7–12).'];
        }
        $hasil = [];
        if ($tanggalLahir) {
            $tgl = Carbon::parse($tanggalLahir);
            $nikTgl = Carbon::parse($isi['tanggal_lahir']);
            if ($tgl->format('dm') !== $nikTgl->format('dm') || $tgl->format('y') !== $nikTgl->format('y')) {
                $hasil[] = 'Tanggal lahir tidak cocok dengan NIK (menurut NIK: '.$nikTgl->format('d-m-y').').';
            }
        }
        if ($jenisKelamin && in_array($jenisKelamin, ['Laki-laki', 'Perempuan'], true) && $jenisKelamin !== $isi['jenis_kelamin']) {
            $hasil[] = 'Jenis kelamin tidak cocok dengan NIK (menurut NIK: '.$isi['jenis_kelamin'].').';
        }

        return $hasil;
    }

    /**
     * Kondisi SQL "NIK bermasalah" untuk filter daftar anggota (MySQL/MariaDB).
     * Bentuk salah, atau tanggal/jenis kelamin tidak cocok dengan data anggota.
     */
    public static function sqlBermasalah(): string
    {
        $hari = 'CAST(SUBSTRING(nik, 7, 2) AS UNSIGNED)';

        return "(nik IS NOT NULL AND nik <> '' AND (nik NOT REGEXP '^[0-9]{16}$'"
            ." OR (tanggal_lahir IS NOT NULL AND (SUBSTRING(nik, 9, 4) <> DATE_FORMAT(tanggal_lahir, '%m%y') OR $hari NOT IN (DAY(tanggal_lahir), DAY(tanggal_lahir) + 40)))"
            ." OR (jenis_kelamin = 'Perempuan' AND $hari BETWEEN 1 AND 31)"
            ." OR (jenis_kelamin = 'Laki-laki' AND $hari > 40)))";
    }
}
