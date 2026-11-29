<?php

namespace App\Support;

/**
 * USD amounts as integer cents. Parsing uses string math, never floats.
 */
final class Money
{
    /**
     * A dollar amount a person may type: digits with up to two decimals,
     * optionally with a leading "$" and thousands commas.
     */
    public const DOLLARS_FORMAT = '/^\$?\s*(\d{1,3}(,\d{3})+|\d+)(\.\d{1,2})?$/';

    /**
     * "1,234.5" or "$1234.50" to 123450. The input must match DOLLARS_FORMAT.
     */
    public static function parseDollars(string $dollars): int
    {
        $plain = str_replace(['$', ',', ' '], '', trim($dollars));
        [$whole, $fraction] = array_pad(explode('.', $plain, 2), 2, '');

        return (int) $whole * 100 + (int) str_pad($fraction, 2, '0');
    }

    /**
     * 123450 to "$1,234.50".
     */
    public static function format(int $cents): string
    {
        $sign = $cents < 0 ? '-' : '';
        $cents = abs($cents);

        return $sign.'$'.number_format(intdiv($cents, 100)).'.'.str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }
}
