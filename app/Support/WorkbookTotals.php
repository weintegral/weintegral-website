<?php

namespace App\Support;

use App\Models\WorkbookEntry;

/**
 * Sums of Vendor amount, Margin and Consultant payout (cents) over a set of
 * Workbook entries. Margin is summed per entry, so the totals match the
 * rows exactly.
 */
final class WorkbookTotals
{
    private function __construct(
        public readonly int $vendorAmount,
        public readonly int $margin,
        public readonly int $consultantPayout,
    ) {}

    /**
     * @param  iterable<WorkbookEntry>  $entries
     */
    public static function of(iterable $entries): self
    {
        $vendorAmount = $margin = $consultantPayout = 0;
        foreach ($entries as $entry) {
            $split = $entry->split();
            $vendorAmount += $split->vendorAmount;
            $margin += $split->margin;
            $consultantPayout += $split->consultantPayout;
        }

        return new self($vendorAmount, $margin, $consultantPayout);
    }
}
