<?php

if (! function_exists('rp')) {
    /** Format rupiah: Rp53.130 */
    function rp($n): string
    {
        $n = (float) $n;
        $neg = $n < 0 ? '-' : '';
        $dec = abs($n - round($n)) > 0.004 ? 2 : 0;

        return $neg.'Rp'.number_format(abs($n), $dec, ',', '.');
    }
}

if (! function_exists('angka')) {
    /** Format angka tanpa nol di belakang koma (1.250,5) */
    function angka($n, int $maks = 3): string
    {
        $s = number_format((float) $n, $maks, ',', '.');
        if (str_contains($s, ',')) {
            $s = rtrim(rtrim($s, '0'), ',');
        }

        return $s;
    }
}
