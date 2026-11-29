<?php

namespace App\Http\Controllers\Workbook;

use App\Http\Controllers\Controller;
use App\Models\Vendor;
use App\Services\Workbook;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Vendors: list, add and rename. Open to Platform Admins and holders of
 * workbook.manage (checked by route middleware). Every change goes through
 * the Workbook service. Vendors can't be deleted.
 */
class VendorController extends Controller
{
    /**
     * Validation messages for a Vendor's name, shared by adding and renaming.
     */
    private const MESSAGES = [
        'name.unique' => 'A Vendor with this name already exists.',
    ];

    public function index(): View
    {
        return view('workbook.vendors.index', ['vendors' => Vendor::orderBy('name')->get()]);
    }

    public function store(Request $request, Workbook $workbook): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:vendors,name'],
        ], self::MESSAGES);

        $vendor = $workbook->addVendor($request->user(), $data['name']);

        return redirect()->route('workbook.vendors.index')->with('status', "Vendor {$vendor->name} is added.");
    }

    public function show(Vendor $vendor): View
    {
        return view('workbook.vendors.show', ['vendor' => $vendor]);
    }

    public function update(Request $request, Vendor $vendor, Workbook $workbook): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('vendors', 'name')->ignore($vendor)],
        ], self::MESSAGES);

        $workbook->renameVendor($request->user(), $vendor, $data['name']);

        return redirect()->route('workbook.vendors.index')->with('status', "Vendor {$vendor->name} is saved.");
    }
}
