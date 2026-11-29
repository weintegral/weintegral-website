<?php

namespace App\Http\Controllers\Workbook;

use App\Http\Controllers\Controller;
use App\Models\WorkbookEntry;
use App\Services\Workbook;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * One Workbook entry's Margin rate: the entry page that shows it and the
 * change that recalculates the entry's Margin and Consultant payout.
 * Platform Admin only (route middleware). Changes go through the Workbook
 * service.
 */
class EntryMarginRateController extends Controller
{
    public function edit(WorkbookEntry $entry): View
    {
        $entry->load(['consultant', 'vendor']);

        return view('workbook.entries.edit', ['entry' => $entry]);
    }

    public function update(Request $request, WorkbookEntry $entry, Workbook $workbook): RedirectResponse
    {
        $workbook->setEntryMarginRate($request->user(), $entry, DefaultMarginRateController::validatedRate($request));

        return redirect()->route('workbook.entries.edit', $entry)->with('status', 'The Margin rate for this entry is saved.');
    }
}
