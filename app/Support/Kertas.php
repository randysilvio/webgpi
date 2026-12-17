<?php

namespace App\Support;

/** Ukuran kertas resmi cetak dokumen GPI Papua: F4 (21,59 x 33 cm). */
class Kertas
{
    /** Untuk DomPDF setPaper(): [x, y, lebar, tinggi] dalam point (1 cm = 28,3465 pt). */
    public const F4 = [0, 0, 612.0, 935.43];
}
