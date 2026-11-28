<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Services\AccessControl;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Permissions: create, edit the description, delete when unused. Every
 * change goes through AccessControl. The key can't be edited.
 */
class PermissionController extends Controller
{
    public function index(): View
    {
        $rows = Permission::orderBy('key')->get()
            ->map(fn (Permission $permission) => [
                'key' => $permission->key,
                'description' => $permission->description,
                'in_use' => $permission->isInUse() ? 'In use' : 'Not in use',
                'edit' => route('admin.permissions.show', $permission),
            ])
            ->all();

        return view('admin.permissions.index', ['rows' => $rows]);
    }

    public function store(Request $request, AccessControl $access): RedirectResponse
    {
        $data = $request->validate([
            'key' => ['required', 'string', 'max:100', 'regex:'.Permission::KEY_FORMAT, 'unique:permissions,key'],
            'description' => ['required', 'string', 'max:255'],
        ], [
            'key.regex' => 'The key must be lowercase segments separated by dots, like payroll.edit.',
            'key.unique' => 'A Permission with this key already exists.',
        ]);

        $permission = $access->createPermission($request->user(), $data['key'], $data['description']);

        return redirect()->route('admin.permissions.index')->with('status', "Permission {$permission->key} is created.");
    }

    public function show(Permission $permission): View
    {
        return view('admin.permissions.show', ['permission' => $permission]);
    }

    public function update(Request $request, Permission $permission, AccessControl $access): RedirectResponse
    {
        $data = $request->validate([
            'description' => ['required', 'string', 'max:255'],
        ]);

        $access->updatePermissionDescription($request->user(), $permission, $data['description']);

        return redirect()->route('admin.permissions.show', $permission)->with('status', 'The description is saved.');
    }

    public function destroy(Request $request, Permission $permission, AccessControl $access): RedirectResponse
    {
        $access->deletePermission($request->user(), $permission);

        return redirect()->route('admin.permissions.index')->with('status', "Permission {$permission->key} is deleted.");
    }
}
