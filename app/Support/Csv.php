<?php

namespace App\Support;

/** Isi CSV yang aman dibuka di Excel: teks yang bisa dibaca sebagai rumus diberi tanda petik di depan. */
class Csv
{
    public static function baris(array $kolom): array
    {
        return array_map(fn ($v) => is_string($v) && preg_match('/^[=+\-@\t\r]/', $v) && ! preg_match('/^[+-]?[\d\s().,-]+$/', $v) ? "'".$v : $v, $kolom);
    }
}
