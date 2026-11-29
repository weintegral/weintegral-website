<?php

namespace App\Support;

use Illuminate\Http\Request;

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
     * The request's margin_rate, validated as 0–100% with up to two
     * decimals and normalized, such as "17.50". Shared by the default
     * Margin rate and each entry's Margin rate.
     */
    public static function validated(Request $request): string
    {
        $data = $request->validate([
            'margin_rate' => ['required', 'string', 'regex:'.self::FORMAT, function ($attribute, $value, $fail) {
                if (preg_match(self::FORMAT, $value) && ! self::isInRange($value)) {
                    $fail('The Margin rate must be between 0% and 100%.');
                }
            }],
        ], [
            'margin_rate.required' => 'Enter a Margin rate.',
            'margin_rate.regex' => 'Enter the Margin rate as a percentage from 0 to 100, such as 17.5.',
        ]);

        return self::normalize($data['margin_rate']);
    }

    /**
     * "17.5" or "17.5%" to "17.50". The input must match FORMAT.
     */
    public static function normalize(string $rate): string
    {
        [$whole, $fraction] = array_pad(explode('.', trim(str_replace('%', '', $rate)), 2), 2, '');

        return (int) $whole.'.'.str_pad($fraction, 2, '0');
    }

    /**
     * "17.5" to 1750, without floats. The input must match FORMAT.
     */
    public static function basisPoints(string $rate): int
    {
        return (int) str_replace('.', '', self::normalize($rate));
    }

    /**
     * Whether a rate matching FORMAT is between 0% and 100%.
     */
    public static function isInRange(string $rate): bool
    {
        return self::basisPoints($rate) <= 10000;
    }

    /**
     * "17.50" to "17.5", "20.00" to "20", for display and form values.
     */
    public static function display(string $rate): string
    {
        return str_contains($rate, '.') ? rtrim(rtrim($rate, '0'), '.') : $rate;
    }
}
