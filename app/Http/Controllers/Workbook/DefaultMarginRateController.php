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
        $workbook->setDefaultMarginRate($request->user(), self::validatedRate($request));

        return redirect()->route('workbook.margin-rate.edit')->with('status', 'The default Margin rate is saved.');
    }

    /**
     * The submitted margin_rate, validated as 0–100% with up to two
     * decimals and normalized, such as "17.50".
     */
    public static function validatedRate(Request $request): string
    {
        $data = $request->validate([
            'margin_rate' => ['required', 'string', 'regex:'.MarginRate::FORMAT, function ($attribute, $value, $fail) {
                if (preg_match(MarginRate::FORMAT, $value) && ! MarginRate::isInRange($value)) {
                    $fail('The Margin rate must be between 0% and 100%.');
                }
            }],
        ], [
            'margin_rate.required' => 'Enter a Margin rate.',
            'margin_rate.regex' => 'Enter the Margin rate as a percentage from 0 to 100, such as 17.5.',
        ]);

        return MarginRate::normalize($data['margin_rate']);
    }
}
