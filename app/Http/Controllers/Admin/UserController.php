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
 * The Users list and User detail. Every access change goes through AccessControl.
 */
class UserController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $status = AccountStatus::tryFrom((string) $request->query('status', ''));
        $roles = Role::orderBy('name')->get();
        $role = $roles->firstWhere('id', (int) $request->query('role'));

        $users = User::query()
            ->when($status, fn ($query) => $query->where('status', $status))
            ->when($role, fn ($query) => $query->whereHas('roles', fn ($query) => $query->whereKey($role->id)))
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")))
            ->orderBy('name')
            ->get()
            ->map(fn (User $user) => [
                'name' => $user->name,
                'email' => $user->email,
                'state' => $user->status ? ucfirst($user->status->value) : 'Unverified',
                'platform_admin' => $user->is_platform_admin ? 'Yes' : 'No',
                'open' => route('admin.users.show', $user),
            ])
            ->all();

        return view('admin.users.index', [
            'users' => $users,
            'search' => $search,
            'status' => $status,
            'roles' => $roles,
            'role' => $role,
        ]);
    }

    public function show(User $user, AccessControl $access): View
    {
        return view('admin.users.show', [
            'managed' => $user,
            'roles' => Role::orderBy('name')->get(),
            'heldRoleIds' => $user->roles()->pluck('roles.id')->all(),
            'effectivePermissions' => $access->effectivePermissions($user),
        ]);
    }

    public function deactivate(Request $request, User $user, AccessControl $access): RedirectResponse
    {
        $access->deactivate($request->user(), $user);

        return $this->backTo($user, "{$user->name} is deactivated and signed out.");
    }

    public function reactivate(Request $request, User $user, AccessControl $access): RedirectResponse
    {
        $access->reactivate($request->user(), $user);

        return $this->backTo($user, "{$user->name} is reactivated.");
    }

    public function updateRoles(Request $request, User $user, AccessControl $access): RedirectResponse
    {
        $data = $request->validate([
            'roles' => ['array'],
            'roles.*' => ['integer', 'exists:roles,id'],
        ]);

        $access->syncUserRoles($request->user(), $user, $data['roles'] ?? []);

        return $this->backTo($user, "{$user->name}'s Roles are saved.");
    }

    public function grantPlatformAdmin(Request $request, User $user, AccessControl $access): RedirectResponse
    {
        $access->grantPlatformAdmin($request->user(), $user);

        return $this->backTo($user, "{$user->name} is now a Platform Admin.");
    }

    public function removePlatformAdmin(Request $request, User $user, AccessControl $access): RedirectResponse
    {
        $access->removePlatformAdmin($request->user(), $user);

        return $this->backTo($user, "{$user->name} is no longer a Platform Admin.");
    }

    private function backTo(User $user, string $status): RedirectResponse
    {
        return redirect()->route('admin.users.show', $user)->with('status', $status);
    }
}
