<?php

namespace App\Services;

use App\Enums\ActivityAction;
use App\Models\ActivityLogEntry;
use App\Models\User;
use App\Models\Vendor;
use App\Models\WorkbookEntry;
use App\Support\Money;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * The one module for Workbook changes: Vendors, Workbook entries and
 * Margin rates. Each operation writes exactly one activity log entry.
 * Callers validate input and check Permissions first.
 */
class Workbook
{
    /**
     * The Margin rate, as a percentage, until a Platform Admin sets one.
     */
    public const DEFAULT_MARGIN_RATE = '20.00';

    /**
     * Add a Vendor. Its name is validated as unique by the caller.
     */
    public function addVendor(User $actor, string $name): Vendor
    {
        return DB::transaction(function () use ($actor, $name) {
            $vendor = Vendor::create(['name' => $name]);

            ActivityLogEntry::record($actor, ActivityAction::VendorAdded, $vendor);

            return $vendor;
        });
    }

    /**
     * Rename a Vendor. The new name is validated as unique by the caller.
     * Renaming to the same name changes and logs nothing.
     */
    public function renameVendor(User $actor, Vendor $vendor, string $name): void
    {
        $from = $vendor->name;
        if ($from === $name) {
            return;
        }

        DB::transaction(function () use ($actor, $vendor, $from, $name) {
            $vendor->name = $name;
            $vendor->save();

            ActivityLogEntry::record($actor, ActivityAction::VendorRenamed, $vendor, [
                'name' => ['from' => $from, 'to' => $name],
            ]);
        });
    }

    /**
     * Add a Workbook entry. The caller validates that the Consultant is
     * Approved and the end date is on or after the start date. The entry
     * snapshots the default Margin rate.
     */
    public function addEntry(
        User $actor,
        User $consultant,
        Vendor $vendor,
        CarbonInterface $startDate,
        CarbonInterface $endDate,
        int $vendorAmountCents,
    ): WorkbookEntry {
        return DB::transaction(function () use ($actor, $consultant, $vendor, $startDate, $endDate, $vendorAmountCents) {
            $entry = new WorkbookEntry([
                'start_date' => $startDate,
                'end_date' => $endDate,
                'vendor_amount_cents' => $vendorAmountCents,
                'margin_rate' => $this->defaultMarginRate(),
            ]);
            $entry->consultant()->associate($consultant);
            $entry->vendor()->associate($vendor);
            $entry->save();

            $split = $entry->split();
            ActivityLogEntry::record($actor, ActivityAction::WorkbookEntryAdded, $entry, [
                'vendor_amount' => Money::format($split->vendorAmount),
                'margin_rate' => "{$entry->margin_rate}%",
                'margin' => Money::format($split->margin),
                'consultant_payout' => Money::format($split->consultantPayout),
            ], $entry->describe());

            return $entry;
        });
    }

    /**
     * The Margin rate a new Workbook entry snapshots, as a percentage.
     */
    public function defaultMarginRate(): string
    {
        return self::DEFAULT_MARGIN_RATE;
    }
}
