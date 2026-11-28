<?php

namespace App\Http\Controllers;

use App\Enums\AccountStatus;
use Illuminate\Http\Request;

/**
 * The only page a signed-in User who isn't Approved can see.
 */
class AccountStatusController extends Controller
{
    public function __invoke(Request $request)
    {
        $user = $request->user();

        if ($user->isApproved()) {
            return redirect()->route('dashboard');
        }

        return view('auth.account-status', [
            'awaitingApproval' => $user->status === AccountStatus::Pending,
        ]);
    }
}
