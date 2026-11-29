<?php

namespace App\Http\Controllers\Workbook;

use App\Http\Controllers\Controller;
use App\Models\WorkbookEntry;
use App\Services\Workbook;
use App\Support\MarginRate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * One Workbook entry's Margin rate: the change that recalculates the
 * entry's Margin and Consultant payout. Its form sits on the entry page
 * (WorkbookEntryController::edit). Platform Admin only (route middleware).
 * Changes go through the Workbook service.
 */
class EntryMarginRateController extends Controller
{
    public function update(Request $request, WorkbookEntry $entry, Workbook $workbook): RedirectResponse
    {
        $workbook->setEntryMarginRate($request->user(), $entry, MarginRate::validated($request));

        return redirect()->route('workbook.entries.edit', $entry)->with('status', 'The Margin rate for this entry is saved.');
    }
}
