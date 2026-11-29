<?php

namespace App\Support;

/**
 * Margin rates as percentage strings with two decimals, such as "17.50".
 * Parsing uses string math, never floats.
 */
final class MarginRate
{
    /**
     * A rate a person may type: a whole number up to three digits with up
     * to two decimals and an optional trailing "%". The 0–100 bound is
     * checked by isInRange().
     */
    public const FORMAT = '/^\s*\d{1,3}(\.\d{1,2})?\s*%?\s*$/';

    /**
     * "17.5" or "17.5%" to "17.50". The input must match FORMAT.
     */
    public static function normalize(string $rate): string
    {
        [$whole, $fraction] = array_pad(explode('.', trim(str_replace('%', '', $rate)), 2), 2, '');

        return (int) $whole.'.'.str_pad($fraction, 2, '0');
    }

    /**
     * Whether a rate matching FORMAT is between 0% and 100%.
     */
    public static function isInRange(string $rate): bool
    {
        [$whole, $fraction] = explode('.', self::normalize($rate));

        return (int) $whole < 100 || ($whole === '100' && $fraction === '00');
    }

    /**
     * "17.50" to "17.5", "20.00" to "20", for display and form values.
     */
    public static function display(string $rate): string
    {
        return str_contains($rate, '.') ? rtrim(rtrim($rate, '0'), '.') : $rate;
    }
}
