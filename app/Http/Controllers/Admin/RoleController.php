<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Models\Role;
use App\Services\AccessControl;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Roles: create, rename, edit, set "requires 2FA", grant and revoke
 * Permissions, delete. Every change goes through AccessControl.
 */
class RoleController extends Controller
{
    public function index(): View
    {
        $rows = Role::withCount('users')->orderBy('name')->get()
            ->map(fn (Role $role) => [
                'name' => $role->name,
                'description' => $role->description,
                'requires_two_factor' => $role->requires_two_factor ? 'Requires 2FA' : 'No',
                'members' => $role->users_count,
                'edit' => route('admin.roles.show', $role),
            ])
            ->all();

        return view('admin.roles.index', ['rows' => $rows]);
    }

    public function store(Request $request, AccessControl $access): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:roles,name'],
            'description' => ['required', 'string', 'max:255'],
        ], [
            'name.unique' => 'A Role with this name already exists.',
        ]);

        $role = $access->createRole($request->user(), $data['name'], $data['description']);

        return redirect()->route('admin.roles.index')->with('status', "Role {$role->name} is created.");
    }

    public function show(Role $role): View
    {
        return view('admin.roles.show', [
            'role' => $role,
            'permissions' => Permission::orderBy('key')->get(),
            'held' => $role->permissions()->pluck('permissions.id')->all(),
            'members' => $role->users()->orderBy('name')->get(),
        ]);
    }

    public function destroy(Request $request, Role $role, AccessControl $access): RedirectResponse
    {
        $access->deleteRole($request->user(), $role);

        return redirect()->route('admin.roles.index')->with('status', "Role {$role->name} is deleted.");
    }

    public function updatePermissions(Request $request, Role $role, AccessControl $access): RedirectResponse
    {
        $data = $request->validate([
            'permissions' => ['array'],
            'permissions.*' => ['integer', 'exists:permissions,id'],
        ]);

        $access->syncRolePermissions($request->user(), $role, $data['permissions'] ?? []);

        return redirect()->route('admin.roles.show', $role)->with('status', 'The Permissions are saved.');
    }

    public function update(Request $request, Role $role, AccessControl $access): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('roles', 'name')->ignore($role)],
            'description' => ['required', 'string', 'max:255'],
            'requires_two_factor' => ['nullable', 'boolean'],
        ], [
            'name.unique' => 'A Role with this name already exists.',
        ]);

        $access->updateRole($request->user(), $role, $data['name'], $data['description']);
        $access->setRoleRequiresTwoFactor($request->user(), $role, $request->boolean('requires_two_factor'));

        return redirect()->route('admin.roles.show', $role)->with('status', 'The Role is saved.');
    }
}
