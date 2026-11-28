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
use App\Notifications\UserRolesChanged;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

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
     * Approve a Pending User: they can now reach the dashboard. Any Roles
     * given are assigned at the same time and named in the one approval email.
     *
     * @param  array<int>  $roleIds
     */
    public function approve(User $actor, User $user, array $roleIds = []): void
    {
        DB::transaction(function () use ($actor, $user, $roleIds) {
            $this->transition($actor, $user, AccountStatus::Pending, AccountStatus::Approved, ActivityAction::UserApproved);
            $this->syncUserRoles($actor, $user, $roleIds, notify: false);
        });

        $user->notify(new SignupApproved($user->roles()->orderBy('name')->pluck('name')->all()));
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
     * Make the User hold exactly these Roles: one log entry naming the Roles
     * added and removed, and an email to the User. No-op if nothing changes.
     *
     * @param  array<int>  $roleIds
     */
    public function syncUserRoles(User $actor, User $user, array $roleIds, bool $notify = true): void
    {
        $current = $user->roles()->pluck('roles.id')->all();
        $wanted = array_map('intval', $roleIds);

        $added = Role::whereIn('id', array_diff($wanted, $current))->orderBy('name')->pluck('name')->all();
        $removed = Role::whereIn('id', array_diff($current, $wanted))->orderBy('name')->pluck('name')->all();
        if (! $added && ! $removed) {
            return;
        }

        DB::transaction(function () use ($actor, $user, $wanted, $added, $removed) {
            $user->roles()->sync($wanted);

            ActivityLogEntry::record($actor, ActivityAction::UserRolesChanged, $user, array_filter([
                'roles_added' => $added,
                'roles_removed' => $removed,
            ]));
        });

        if ($notify) {
            $user->notify(new UserRolesChanged($user->roles()->orderBy('name')->pluck('name')->all()));
        }
    }

    /**
     * The User's effective Permissions: the union of what their Roles hold,
     * each with the names of the Roles that grant it. Ordered by key.
     *
     * @return Collection<int, array{permission: Permission, roles: array<string>}>
     */
    public function effectivePermissions(User $user): Collection
    {
        return Permission::query()
            ->whereHas('roles.users', fn ($query) => $query->whereKey($user->getKey()))
            ->with(['roles' => fn ($query) => $query
                ->whereHas('users', fn ($query) => $query->whereKey($user->getKey()))
                ->orderBy('name')])
            ->orderBy('key')
            ->get()
            ->map(fn (Permission $permission) => [
                'permission' => $permission,
                'roles' => $permission->roles->pluck('name')->all(),
            ]);
    }

    /**
     * The Gate's answer for $user and $ability, run before any other check.
     * A User who isn't Approved is denied everything; an Approved Platform
     * Admin passes everything. For anyone else, an ability shaped like a
     * Permission key is allowed only if one of their Roles holds a Permission
     * with that key, so a key with no Permission behind it is denied. Other
     * abilities (policy methods and the like) return null and fall through.
     * Effective keys are loaded once per request.
     */
    public function authorize(User $user, string $ability): ?bool
    {
        if (! $user->isApproved()) {
            return false;
        }

        if ($user->is_platform_admin) {
            return true;
        }

        if (! preg_match(Permission::KEY_FORMAT, $ability)) {
            return null;
        }

        return in_array($ability, $this->effectivePermissionKeys($user), true);
    }

    /**
     * @return array<string>
     */
    private function effectivePermissionKeys(User $user): array
    {
        $cache = request()->attributes;
        $slot = 'access-control.permission-keys.'.$user->getKey();

        if (! $cache->has($slot)) {
            $cache->set($slot, Permission::query()
                ->whereHas('roles.users', fn ($query) => $query->whereKey($user->getKey()))
                ->pluck('key')
                ->all());
        }

        return $cache->get($slot);
    }

    /**
     * Deactivate an Approved User. Bumping their session version ends every
     * existing session on its next request (see EndRevokedSessions), even
     * after a later reactivation, and cycling the remember token voids
     * remember-me cookies. A Platform Admin can't deactivate themselves or
     * the last Platform Admin.
     */
    public function deactivate(User $actor, User $user): void
    {
        if ($actor->is($user)) {
            throw new AccessChangeRefused("You can't deactivate yourself.");
        }

        $this->refuseIfLastPlatformAdmin($user, "{$user->name} is the last Platform Admin, so they can't be deactivated.");

        $user->setRememberToken(Str::random(60));
        $user->session_version++;
        $this->transition($actor, $user, AccountStatus::Approved, AccountStatus::Deactivated, ActivityAction::UserDeactivated);
    }

    /**
     * Reactivate a Deactivated User: they can reach the dashboard again.
     */
    public function reactivate(User $actor, User $user): void
    {
        $this->transition($actor, $user, AccountStatus::Deactivated, AccountStatus::Approved, ActivityAction::UserReactivated);
    }

    /**
     * Make an Approved User a Platform Admin.
     */
    public function grantPlatformAdmin(User $actor, User $user): void
    {
        if (! $user->isApproved()) {
            throw new AccessChangeRefused("Only an Approved User can be made a Platform Admin.");
        }

        if ($user->is_platform_admin) {
            throw new AccessChangeRefused("{$user->name} is already a Platform Admin.");
        }

        $this->setPlatformAdmin($actor, $user, true, ActivityAction::PlatformAdminGranted);
    }

    /**
     * Take Platform Admin away from a User, unless they're the last one.
     */
    public function removePlatformAdmin(User $actor, User $user): void
    {
        if (! $user->is_platform_admin) {
            throw new AccessChangeRefused("{$user->name} is not a Platform Admin.");
        }

        $this->refuseIfLastPlatformAdmin($user, "{$user->name} is the last Platform Admin, so they must stay one.");

        $this->setPlatformAdmin($actor, $user, false, ActivityAction::PlatformAdminRemoved);
    }

    /**
     * The last Approved Platform Admin keeps the flag and stays Approved, so
     * someone can always manage access.
     */
    private function refuseIfLastPlatformAdmin(User $user, string $message): void
    {
        if (! $user->is_platform_admin || ! $user->isApproved()) {
            return;
        }

        $others = User::where('is_platform_admin', true)
            ->where('status', AccountStatus::Approved)
            ->whereKeyNot($user->getKey())
            ->exists();

        if (! $others) {
            throw new AccessChangeRefused($message);
        }
    }

    private function setPlatformAdmin(User $actor, User $user, bool $flag, ActivityAction $action): void
    {
        DB::transaction(function () use ($actor, $user, $flag, $action) {
            $user->is_platform_admin = $flag;
            $user->save();

            ActivityLogEntry::record($actor, $action, $user);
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
     * Bootstrap path for the first Platform Admin: the User is made Approved
     * and verified and given the Platform Admin flag. A Rejected or
     * Deactivated User is refused unless $force is given, since that
     * overrides a Platform Admin's decision. Writes one activity log entry
     * with $actor (a system actor name) as the actor. Used only by the
     * platform-admin:make command.
     */
    public function bootstrapPlatformAdmin(User $user, string $actor, bool $force = false): void
    {
        $from = $user->status;

        if (! $force && in_array($from, [AccountStatus::Rejected, AccountStatus::Deactivated], true)) {
            throw new AccessChangeRefused("{$user->email} is {$from->value}. Pass --force to make them a Platform Admin anyway.");
        }

        if ($user->is_platform_admin && $from === AccountStatus::Approved && $user->hasVerifiedEmail()) {
            return;
        }

        DB::transaction(function () use ($user, $actor, $from) {
            if (! $user->hasVerifiedEmail()) {
                $user->email_verified_at = now();
            }

            $user->status = AccountStatus::Approved;
            $user->is_platform_admin = true;
            $user->save();

            ActivityLogEntry::record($actor, ActivityAction::PlatformAdminGranted, $user, $from === AccountStatus::Approved ? [] : [
                'status' => ['from' => $from?->value ?? 'unverified', 'to' => AccountStatus::Approved->value],
            ]);
        });
    }

    /**
     * Whether this User must have two-factor authentication on before using
     * routes behind the `two-factor` middleware: Platform Admins, and anyone
     * holding a Role marked "requires 2FA".
     */
    public function requiresTwoFactor(User $user): bool
    {
        return $user->is_platform_admin
            || $user->roles()->where('requires_two_factor', true)->exists();
    }
}
