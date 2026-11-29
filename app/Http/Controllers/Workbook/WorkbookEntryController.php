<?php

namespace App\Http\Controllers\Workbook;

use App\Enums\AccountStatus;
use App\Enums\WorkbookColumn;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Vendor;
use App\Models\WorkbookEntry;
use App\Services\Workbook;
use App\Support\Money;
use App\Support\WorkbookFilter;
use App\Support\WorkbookTotals;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * The full Workbook: the table of every Workbook entry with totals (filtered
 * by App\Support\WorkbookFilter), and the form to add one. Platform Admin only for now (route middleware). Every
 * change goes through the Workbook service.
 */
class WorkbookEntryController extends Controller
{
    public function index(Request $request, Workbook $workbook): View
    {
        $filter = WorkbookFilter::fromRequest($request);
        $entries = $filter->apply(WorkbookEntry::query())->with(['consultant', 'vendor'])->inWorkbookOrder()->get();

        return view('workbook.entries.index', [
            'filter' => $filter,
            'entries' => $entries,
            'columns' => WorkbookColumn::all(),
            'totals' => WorkbookTotals::of($entries),
            'consultants' => User::approved()->orderBy('name')->get(),
            'vendors' => Vendor::orderBy('name')->get(),
            'marginRate' => $workbook->defaultMarginRate(),
        ]);
    }

    public function store(Request $request, Workbook $workbook): RedirectResponse
    {
        $data = $request->validate([
            'consultant_id' => ['required', 'integer', Rule::exists('users', 'id')->where('status', AccountStatus::Approved->value)],
            'vendor_id' => ['required', 'integer', 'exists:vendors,id'],
            'start_date' => ['required', 'date_format:Y-m-d'],
            'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'vendor_amount' => ['required', 'string', 'regex:'.Money::DOLLARS_FORMAT, function ($attribute, $value, $fail) {
                if (preg_match(Money::DOLLARS_FORMAT, $value) && Money::parseDollars($value) === 0) {
                    $fail('The Vendor amount must be more than $0.00.');
                }
            }],
        ], [
            'consultant_id.exists' => 'Choose an approved User as the Consultant.',
            'vendor_id.exists' => 'Choose a Vendor from the Vendors list.',
            'end_date.after_or_equal' => 'The end date must be on or after the start date.',
            'vendor_amount.regex' => 'Enter the Vendor amount in dollars, such as 1234.56.',
        ]);

        $entry = $workbook->addEntry(
            $request->user(),
            User::findOrFail($data['consultant_id']),
            Vendor::findOrFail($data['vendor_id']),
            Carbon::createFromFormat('Y-m-d', $data['start_date'])->startOfDay(),
            Carbon::createFromFormat('Y-m-d', $data['end_date'])->startOfDay(),
            Money::parseDollars($data['vendor_amount']),
        );

        return redirect()->route('workbook.entries.index')->with('status', "Workbook entry for {$entry->consultant->name} is added.");
    }
}
