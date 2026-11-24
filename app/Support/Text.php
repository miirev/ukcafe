<?php

namespace App\Support;

class Text
{
    /** Kunci pembanding nama: huruf kecil, spasi awal/akhir dibuang, spasi ganda dirapikan. */
    public static function key(?string $s): string
    {
        $s = preg_replace('/\s+/u', ' ', trim((string) $s));

        return mb_strtolower($s);
    }

    /** Normalisasi nomor HP: buang spasi/strip/titik, +62 / 62 diubah ke 0. */
    public static function phone(?string $s): string
    {
        $s = preg_replace('/[\s\-\.\(\)]/', '', (string) $s);
        if (str_starts_with($s, '+62')) {
            $s = '0'.substr($s, 3);
        } elseif (str_starts_with($s, '62')) {
            $s = '0'.substr($s, 2);
        }

        return $s;
    }
}
