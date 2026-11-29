<?php

namespace App\Http\Controllers\Workbook;

use App\Http\Controllers\Controller;
use App\Services\Workbook;
use App\Support\MarginRate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The default Margin rate that new Workbook entries take. Platform Admin
 * only (route middleware). Changes go through the Workbook service.
 */
class DefaultMarginRateController extends Controller
{
    public function edit(Workbook $workbook): View
    {
        return view('workbook.margin-rate.edit', [
            'marginRate' => $workbook->defaultMarginRate(),
        ]);
    }

    public function update(Request $request, Workbook $workbook): RedirectResponse
    {
        $workbook->setDefaultMarginRate($request->user(), MarginRate::validated($request));

        return redirect()->route('workbook.margin-rate.edit')->with('status', 'The default Margin rate is saved.');
    }
}
