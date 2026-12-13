<?php

namespace App\Services\Recon;

final class Normalize
{
    /** Money to whole minor units (kobo), so sums never drift. */
    public static function minor(mixed $value): int
    {
        if (is_string($value)) {
            $value = str_replace([',', ' '], '', $value);
        }

        return is_numeric($value) ? (int) round(((float) $value) * 100) : 0;
    }

    /** Joins the key parts into one comparable string. Empty if every part is blank. */
    public static function key(array $parts): string
    {
        $parts = array_map(function ($p) {
            if (is_float($p) && floor($p) == $p) {
                $p = (int) $p;
            }

            return strtoupper(trim((string) $p));
        }, $parts);

        return array_filter($parts, 'strlen') ? implode('|', $parts) : '';
    }
}