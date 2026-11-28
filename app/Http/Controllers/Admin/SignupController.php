<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AccountStatus;
use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use App\Services\AccessControl;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Pending Signups review. Every state change goes through AccessControl.
 */
class SignupController extends Controller
{
    public function index(): View
    {
        $rows = fn (AccountStatus $status) => User::where('status', $status)
            ->whereNotNull('email_verified_at')
            ->orderBy('created_at')
            ->get()
            ->map(fn (User $user) => [
                'name' => $user->name,
                'email' => $user->email,
                'signed_up' => $user->created_at->toDateString(),
                'review' => route('admin.signups.show', $user),
            ])
            ->all();

        return view('admin.signups.index', [
            'pending' => $rows(AccountStatus::Pending),
            'rejected' => $rows(AccountStatus::Rejected),
        ]);
    }

    public function show(User $user): View
    {
        return view('admin.signups.show', [
            'signup' => $user,
            'roles' => Role::orderBy('name')->get(),
        ]);
    }

    public function approve(Request $request, User $user, AccessControl $access): RedirectResponse
    {
        $data = $request->validate([
            'roles' => ['array'],
            'roles.*' => ['integer', 'exists:roles,id'],
        ]);

        $access->approve($request->user(), $user, $data['roles'] ?? []);

        return redirect()->route('admin.signups.index')->with('status', "{$user->name} is approved and has been emailed.");
    }

    public function reject(Request $request, User $user, AccessControl $access): RedirectResponse
    {
        $access->reject($request->user(), $user);

        return redirect()->route('admin.signups.index')->with('status', "{$user->name} is rejected and has been emailed.");
    }

    public function returnToPending(Request $request, User $user, AccessControl $access): RedirectResponse
    {
        $access->returnToPending($request->user(), $user);

        return redirect()->route('admin.signups.index')->with('status', "{$user->name} is back in Pending.");
    }
}
