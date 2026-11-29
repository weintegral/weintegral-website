<?php

namespace App\Services;

use App\Enums\ActivityAction;
use App\Models\ActivityLogEntry;
use App\Models\Setting;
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
     * Change a Workbook entry's Consultant, Vendor, period or Vendor amount,
     * validated as for addEntry(). Its Margin rate snapshot stays as it is.
     * Saving with nothing changed changes and logs nothing.
     */
    public function updateEntry(
        User $actor,
        WorkbookEntry $entry,
        User $consultant,
        Vendor $vendor,
        CarbonInterface $startDate,
        CarbonInterface $endDate,
        int $vendorAmountCents,
    ): void {
        $before = $this->editableFields($entry);

        $entry->fill([
            'start_date' => $startDate,
            'end_date' => $endDate,
            'vendor_amount_cents' => $vendorAmountCents,
        ]);
        $entry->consultant()->associate($consultant);
        $entry->vendor()->associate($vendor);

        $changes = [];
        foreach ($this->editableFields($entry) as $field => $to) {
            if ($before[$field]['key'] !== $to['key']) {
                $changes[$field] = ['from' => $before[$field]['shown'], 'to' => $to['shown']];
            }
        }
        if ($changes === []) {
            return;
        }

        DB::transaction(function () use ($actor, $entry, $changes) {
            $entry->save();

            ActivityLogEntry::record($actor, ActivityAction::WorkbookEntryUpdated, $entry, $changes, $entry->describe());
        });
    }

    /**
     * Delete a Workbook entry. Its activity log entry keeps what it was.
     */
    public function deleteEntry(User $actor, WorkbookEntry $entry): void
    {
        DB::transaction(function () use ($actor, $entry) {
            $split = $entry->split();
            ActivityLogEntry::record($actor, ActivityAction::WorkbookEntryDeleted, $entry, [
                'vendor_amount' => Money::format($split->vendorAmount),
                'margin_rate' => "{$entry->margin_rate}%",
                'margin' => Money::format($split->margin),
                'consultant_payout' => Money::format($split->consultantPayout),
            ], $entry->describe());

            $entry->delete();
        });
    }

    /**
     * Change one Workbook entry's Margin rate, so its Margin and Consultant
     * payout recalculate. The caller validates the rate as 0–100 and
     * normalizes it to two decimals. Setting the entry's current rate
     * changes and logs nothing.
     */
    public function setEntryMarginRate(User $actor, WorkbookEntry $entry, string $rate): void
    {
        $from = $entry->margin_rate;
        if ($from === $rate) {
            return;
        }

        DB::transaction(function () use ($actor, $entry, $from, $rate) {
            $before = $entry->split();
            $entry->margin_rate = $rate;
            $entry->save();
            $after = $entry->split();

            ActivityLogEntry::record($actor, ActivityAction::WorkbookEntryMarginRateChanged, $entry, [
                'margin_rate' => ['from' => "{$from}%", 'to' => "{$rate}%"],
                'margin' => ['from' => Money::format($before->margin), 'to' => Money::format($after->margin)],
                'consultant_payout' => ['from' => Money::format($before->consultantPayout), 'to' => Money::format($after->consultantPayout)],
            ], $entry->describe());
        });
    }

    /**
     * The Margin rate a new Workbook entry snapshots, as a percentage.
     */
    public function defaultMarginRate(): string
    {
        return Setting::valueOf(Setting::DEFAULT_MARGIN_RATE) ?? self::DEFAULT_MARGIN_RATE;
    }

    /**
     * Set the Margin rate new Workbook entries snapshot. The caller validates
     * it as 0–100 and normalizes it to two decimals, such as "17.50".
     * Existing entries keep their own rate. Setting the current rate changes
     * and logs nothing.
     */
    public function setDefaultMarginRate(User $actor, string $rate): void
    {
        $from = $this->defaultMarginRate();
        if ($from === $rate) {
            return;
        }

        DB::transaction(function () use ($actor, $from, $rate) {
            $setting = Setting::updateOrCreate(['key' => Setting::DEFAULT_MARGIN_RATE], ['value' => $rate]);

            ActivityLogEntry::record($actor, ActivityAction::DefaultMarginRateChanged, $setting, [
                'margin_rate' => ['from' => "{$from}%", 'to' => "{$rate}%"],
            ], 'Default Margin rate');
        });
    }

    /**
     * The fields an edit can change. Each is compared by its key (the
     * Consultant's and Vendor's ids, so two Users with the same name stay
     * distinct) and logged as shown.
     *
     * @return array<string, array{key: int|string, shown: string}>
     */
    private function editableFields(WorkbookEntry $entry): array
    {
        $startDate = $entry->start_date->toDateString();
        $endDate = $entry->end_date->toDateString();
        $vendorAmount = Money::format($entry->vendor_amount_cents);

        return [
            'consultant' => ['key' => (int) $entry->consultant_id, 'shown' => $entry->consultant->name],
            'vendor' => ['key' => (int) $entry->vendor_id, 'shown' => $entry->vendor->name],
            'start_date' => ['key' => $startDate, 'shown' => $startDate],
            'end_date' => ['key' => $endDate, 'shown' => $endDate],
            'vendor_amount' => ['key' => $vendorAmount, 'shown' => $vendorAmount],
        ];
    }
}
