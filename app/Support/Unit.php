<?php

namespace App\Support;

/**
 * Normalisasi satuan data klien ke satuan dasar: g, ml, pcs.
 *  kg -> g (x1000), liter -> ml (x1000). Harga per satuan dibagi faktor yang sama.
 */
class Unit
{
    private const MAP = [
        'kg' => ['g', 1000], 'kilogram' => ['g', 1000],
        'g' => ['g', 1], 'gr' => ['g', 1], 'gram' => ['g', 1],
        'liter' => ['ml', 1000], 'l' => ['ml', 1000], 'lt' => ['ml', 1000],
        'ml' => ['ml', 1], 'mililiter' => ['ml', 1],
        'pcs' => ['pcs', 1], 'pc' => ['pcs', 1], 'buah' => ['pcs', 1], 'biji' => ['pcs', 1],
    ];

    public static function known(?string $unit): bool
    {
        return isset(self::MAP[Text::key($unit)]);
    }

    public static function base(?string $unit): ?string
    {
        return self::MAP[Text::key($unit)][0] ?? null;
    }

    public static function factor(?string $unit): ?float
    {
        $f = self::MAP[Text::key($unit)][1] ?? null;

        return $f === null ? null : (float) $f;
    }

    /** angka CSV: titik = desimal; koma tunggal juga diterima. */
    public static function num(?string $s): ?float
    {
        $s = trim(str_replace(' ', '', (string) $s));
        if ($s === '') {
            return null;
        }
        if (str_contains($s, ',') && ! str_contains($s, '.')) {
            $s = str_replace(',', '.', $s);
        }

        return is_numeric($s) ? (float) $s : null;
    }
}
