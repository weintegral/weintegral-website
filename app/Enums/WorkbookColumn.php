<?php

namespace App\Enums;

use App\Models\User;
use App\Models\WorkbookEntry;
use App\Support\Money;
use App\Support\WorkbookTotals;

/**
 * The columns a Workbook table can show. A page picks which to show, in
 * order, and passes them to the workbook.entries.table partial, which
 * renders headers, cells and totals from here.
 */
enum WorkbookColumn: string
{
    case StartDate = 'start_date';
    case EndDate = 'end_date';
    case Vendor = 'vendor';
    case Consultant = 'consultant';
    case VendorAmount = 'vendor_amount';
    case Margin = 'margin';
    case ConsultantPayout = 'consultant_payout';

    /**
     * Every column, in table order: the Platform Admin's full view.
     *
     * @return list<self>
     */
    public static function all(): array
    {
        return self::cases();
    }

    /**
     * The columns this User may see, in table order: every column with
     * workbook.view_revenue (Platform Admins always), otherwise all but Margin.
     *
     * @return list<self>
     */
    public static function visibleTo(User $user): array
    {
        if ($user->can('workbook.view_revenue')) {
            return self::all();
        }

        return array_values(array_filter(self::all(), fn (self $column) => $column !== self::Margin));
    }

    public function label(): string
    {
        return match ($this) {
            self::StartDate => 'Start date',
            self::EndDate => 'End date',
            self::Vendor => 'Vendor',
            self::Consultant => 'Consultant',
            self::VendorAmount => 'Vendor amount',
            self::Margin => 'Margin',
            self::ConsultantPayout => 'Consultant payout',
        };
    }

    /**
     * Amount columns are right-aligned and totalled.
     */
    public function isAmount(): bool
    {
        return in_array($this, [self::VendorAmount, self::Margin, self::ConsultantPayout], true);
    }

    public function cell(WorkbookEntry $entry): string
    {
        return match ($this) {
            self::StartDate => $entry->start_date->toDateString(),
            self::EndDate => $entry->end_date->toDateString(),
            self::Vendor => $entry->vendor->name,
            self::Consultant => $entry->consultant->name,
            self::VendorAmount => Money::format($entry->split()->vendorAmount),
            self::Margin => Money::format($entry->split()->margin),
            self::ConsultantPayout => Money::format($entry->split()->consultantPayout),
        };
    }

    /**
     * The formatted total for an amount column, or null for the others.
     */
    public function total(WorkbookTotals $totals): ?string
    {
        return match ($this) {
            self::VendorAmount => Money::format($totals->vendorAmount),
            self::Margin => Money::format($totals->margin),
            self::ConsultantPayout => Money::format($totals->consultantPayout),
            default => null,
        };
    }
}
