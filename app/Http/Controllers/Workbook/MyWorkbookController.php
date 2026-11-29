<?php

namespace App\Http\Controllers\Workbook;

use App\Http\Controllers\Controller;
use App\Models\WorkbookEntry;
use App\Support\WorkbookTotals;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * My Workbook: the signed-in User's own Workbook entries, where they are
 * the Consultant, with their Consultant payout and its total. Read-only.
 * Open to holders of workbook.view_own (route middleware). Vendor amount,
 * Margin and Margin rate never appear.
 */
class MyWorkbookController extends Controller
{
    public function __invoke(Request $request): View
    {
        $entries = WorkbookEntry::query()
            ->whereBelongsTo($request->user(), 'consultant')
            ->with(['consultant', 'vendor'])
            ->inWorkbookOrder()
            ->get();

        return view('workbook.mine.index', [
            'entries' => $entries,
            'totals' => WorkbookTotals::of($entries),
        ]);
    }
}
