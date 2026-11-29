<?php

namespace App\Http\Controllers\Workbook;

use App\Http\Controllers\Controller;
use App\Models\WorkbookEntry;
use App\Support\WorkbookFilter;
use App\Support\WorkbookTotals;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * My Workbook: the signed-in User's own Workbook entries, where they are
 * the Consultant, with their Consultant payout and its total. Read-only.
 * Open to holders of workbook.view_own (route middleware). Vendor amount,
 * Margin and Margin rate never appear. Filters by date range only: the
 * filter is datesOnly(), so the URL can't widen it to other Consultants.
 */
class MyWorkbookController extends Controller
{
    public function __invoke(Request $request): View
    {
        $filter = WorkbookFilter::fromRequest($request)->datesOnly();

        $entries = $filter->apply(WorkbookEntry::query())
            ->whereBelongsTo($request->user(), 'consultant')
            ->with(['consultant', 'vendor'])
            ->inWorkbookOrder()
            ->get();

        return view('workbook.mine.index', [
            'filter' => $filter,
            'entries' => $entries,
            'totals' => WorkbookTotals::of($entries),
        ]);
    }
}
