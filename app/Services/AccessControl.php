<?php

namespace App\Services;

use App\Enums\AccountStatus;
use App\Enums\ActivityAction;
use App\Exceptions\AccessChangeRefused;
use App\Models\ActivityLogEntry;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Notifications\SignupApproved;
use App\Notifications\SignupAwaitingApproval;
use App\Notifications\SignupRejected;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/**
 * The one module for access changes: Account lifecycle transitions and
 * Platform Admin grants. Controllers, listeners and artisan commands call
 * into it rather than changing a User's status or admin flag themselves.
 */
class AccessControl
{
    /**
     * A Signup verified its email: it now waits for a Platform Admin.
     */
    public function signupVerified(User $user): void
    {
        if ($user->status !== null) {
            return;
        }

        $user->status = AccountStatus::Pending;
        $user->save();

        Notification::send(
            User::where('is_platform_admin', true)->get(),
            new SignupAwaitingApproval($user),
        );
    }

    /**
     * Approve a Pending User: they can now reach the dashboard.
     */
    public function approve(User $actor, User $user): void
    {
        $this->transition($actor, $user, AccountStatus::Pending, AccountStatus::Approved, ActivityAction::UserApproved);

        $user->notify(new SignupApproved);
    }

    /**
     * Reject a Pending User: they never get access unless moved back to Pending.
     */
    public function reject(User $actor, User $user): void
    {
        $this->transition($actor, $user, AccountStatus::Pending, AccountStatus::Rejected, ActivityAction::UserRejected);

        $user->notify(new SignupRejected);
    }

    /**
     * Undo a rejection: the User waits for review again. No email is sent.
     */
    public function returnToPending(User $actor, User $user): void
    {
        $this->transition($actor, $user, AccountStatus::Rejected, AccountStatus::Pending, ActivityAction::UserReturnedToPending);
    }

    /**
     * Create a Permission. Its key is validated by the caller and never changes.
     */
    public function createPermission(User $actor, string $key, string $description): Permission
    {
        return DB::transaction(function () use ($actor, $key, $description) {
            $permission = Permission::create(['key' => $key, 'description' => $description]);

            ActivityLogEntry::record($actor, ActivityAction::PermissionCreated, $permission, ['description' => $description]);

            return $permission;
        });
    }

    /**
     * Change a Permission's description, the only part of it that can change.
     */
    public function updatePermissionDescription(User $actor, Permission $permission, string $description): void
    {
        $from = $permission->description;
        if ($from === $description) {
            return;
        }

        DB::transaction(function () use ($actor, $permission, $from, $description) {
            $permission->description = $description;
            $permission->save();

            ActivityLogEntry::record($actor, ActivityAction::PermissionUpdated, $permission, [
                'description' => ['from' => $from, 'to' => $description],
            ]);
        });
    }

    /**
     * Delete a Permission that code doesn't check (see config/permissions.php).
     */
    public function deletePermission(User $actor, Permission $permission): void
    {
        if ($permission->isInUse()) {
            throw new AccessChangeRefused("{$permission->key} is in use by code, so it can't be deleted.");
        }

        DB::transaction(function () use ($actor, $permission) {
            ActivityLogEntry::record($actor, ActivityAction::PermissionDeleted, $permission);

            $permission->roles()->detach();
            $permission->delete();
        });
    }

    /**
     * Create a Role. It holds no Permissions and doesn't require 2FA until changed.
     */
    public function createRole(User $actor, string $name, string $description): Role
    {
        return DB::transaction(function () use ($actor, $name, $description) {
            $role = Role::create(['name' => $name, 'description' => $description]);

            ActivityLogEntry::record($actor, ActivityAction::RoleCreated, $role, ['description' => $description]);

            return $role;
        });
    }

    /**
     * Rename a Role and/or change its description. No-op and no log entry if unchanged.
     */
    public function updateRole(User $actor, Role $role, string $name, string $description): void
    {
        $changes = [];
        foreach (['name' => $name, 'description' => $description] as $field => $value) {
            if ($role->{$field} !== $value) {
                $changes[$field] = ['from' => $role->{$field}, 'to' => $value];
            }
        }
        if (! $changes) {
            return;
        }

        DB::transaction(function () use ($actor, $role, $name, $description, $changes) {
            $role->name = $name;
            $role->description = $description;
            $role->save();

            ActivityLogEntry::record($actor, ActivityAction::RoleUpdated, $role, $changes);
        });
    }

    /**
     * Delete a Role. Every User who held it loses it, and so its Permissions.
     */
    public function deleteRole(User $actor, Role $role): void
    {
        DB::transaction(function () use ($actor, $role) {
            ActivityLogEntry::record($actor, ActivityAction::RoleDeleted, $role, [
                'users_affected' => $role->users()->count(),
            ]);

            $role->users()->detach();
            $role->permissions()->detach();
            $role->delete();
        });
    }

    /**
     * Make the Role hold exactly these Permissions: one log entry listing the
     * keys granted and revoked. No-op and no log entry if nothing changes.
     *
     * @param  array<int>  $permissionIds
     */
    public function syncRolePermissions(User $actor, Role $role, array $permissionIds): void
    {
        $current = $role->permissions()->pluck('permissions.id')->all();
        $wanted = array_map('intval', $permissionIds);

        $granted = Permission::whereIn('id', array_diff($wanted, $current))->orderBy('key')->pluck('key')->all();
        $revoked = Permission::whereIn('id', array_diff($current, $wanted))->orderBy('key')->pluck('key')->all();
        if (! $granted && ! $revoked) {
            return;
        }

        DB::transaction(function () use ($actor, $role, $wanted, $granted, $revoked) {
            $role->permissions()->sync($wanted);

            ActivityLogEntry::record($actor, ActivityAction::RolePermissionsChanged, $role, array_filter([
                'permissions_granted' => $granted,
                'permissions_revoked' => $revoked,
            ]));
        });
    }

    /**
     * Set or clear a Role's "requires 2FA" flag. No-op and no log entry if unchanged.
     */
    public function setRoleRequiresTwoFactor(User $actor, Role $role, bool $required): void
    {
        if ($role->requires_two_factor === $required) {
            return;
        }

        DB::transaction(function () use ($actor, $role, $required) {
            $role->requires_two_factor = $required;
            $role->save();

            ActivityLogEntry::record(
                $actor,
                $required ? ActivityAction::RoleTwoFactorRequired : ActivityAction::RoleTwoFactorNotRequired,
                $role,
            );
        });
    }

    /**
     * Move $user from $from to $to and write one activity log entry, atomically.
     */
    private function transition(User $actor, User $user, AccountStatus $from, AccountStatus $to, ActivityAction $action): void
    {
        if ($user->status !== $from) {
            throw new AccessChangeRefused("{$user->name} is not {$from->value}, so this can't be done.");
        }

        DB::transaction(function () use ($actor, $user, $to, $action) {
            $user->status = $to;
            $user->save();

            ActivityLogEntry::record($actor, $action, $user);
        });
    }

    /**
     * Bootstrap path for the first Platform Admin: the account is made
     * Approved and verified and given the Platform Admin flag, whatever
     * state it was in. Used only by the platform-admin:make command.
     */
    public function bootstrapPlatformAdmin(User $user): void
    {
        if (! $user->hasVerifiedEmail()) {
            $user->email_verified_at = now();
        }

        $user->status = AccountStatus::Approved;
        $user->is_platform_admin = true;
        $user->save();
    }

    /**
     * Whether this User must have two-factor authentication on before using
     * routes behind the `two-factor` middleware. Platform Admins always do.
     * Roles marked "requires 2FA" add to this rule (ticket #78).
     */
    public function requiresTwoFactor(User $user): bool
    {
        return $user->is_platform_admin;
    }
}
