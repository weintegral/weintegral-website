<?php

namespace App\Services;

use App\Enums\ActivityAction;
use App\Models\ActivityLogEntry;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Support\Facades\DB;

/**
 * The one module for Workbook changes: Vendors now, Workbook entries and
 * Margin rates later. Each operation writes exactly one activity log entry.
 * Callers validate input and check Permissions first.
 */
class Workbook
{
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
}
