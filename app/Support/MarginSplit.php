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
        $margin = intdiv($vendorAmount * MarginRate::basisPoints($marginRate) + 5000, 10000);

        return new self($vendorAmount, $margin, $vendorAmount - $margin);
    }
}
