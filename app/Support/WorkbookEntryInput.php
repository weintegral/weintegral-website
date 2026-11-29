<?php

namespace App\Support;

use App\Models\User;
use App\Models\Vendor;
use Carbon\CarbonInterface;

/**
 * What a person enters for a Workbook entry, adding or editing: the
 * Consultant, Vendor, period and Vendor amount. Built from validated input,
 * so the Consultant is Approved and the end date is on or after the start
 * date.
 */
final class WorkbookEntryInput
{
    /**
     * @param  int  $vendorAmountCents  more than zero
     */
    public function __construct(
        public readonly User $consultant,
        public readonly Vendor $vendor,
        public readonly CarbonInterface $startDate,
        public readonly CarbonInterface $endDate,
        public readonly int $vendorAmountCents,
    ) {}
}
