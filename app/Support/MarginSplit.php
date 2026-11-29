<?php

namespace App\Support;

/**
 * The one place that splits a Vendor amount into Margin and Consultant
 * payout. Margin is the Vendor amount times the Margin rate, rounded half
 * up to the cent; Consultant payout is the rest, so the two always sum
 * exactly to the Vendor amount.
 */
final class MarginSplit
{
    private function __construct(
        public readonly int $vendorAmount,
        public readonly int $margin,
        public readonly int $consultantPayout,
    ) {}

    /**
     * @param  int  $vendorAmount  cents, not negative
     * @param  string  $marginRate  a percentage with up to two decimals, such as "20" or "17.50"
     */
    public static function of(int $vendorAmount, string $marginRate): self
    {
        $margin = intdiv($vendorAmount * self::basisPoints($marginRate) + 5000, 10000);

        return new self($vendorAmount, $margin, $vendorAmount - $margin);
    }

    /**
     * "17.5" to 1750, without floats.
     */
    private static function basisPoints(string $rate): int
    {
        [$whole, $fraction] = array_pad(explode('.', trim($rate), 2), 2, '');

        return (int) $whole * 100 + (int) str_pad(substr($fraction, 0, 2), 2, '0');
    }
}
