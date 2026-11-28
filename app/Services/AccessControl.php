<?php

namespace App\Services;

use App\Enums\AccountStatus;
use App\Enums\ActivityAction;
use App\Exceptions\AccessChangeRefused;
use App\Models\ActivityLogEntry;
use App\Models\Permission;
use App\Models\User;
use App\Notifications\SignupApproved;
use App\Notifications\SignupAwaitingApproval;
use App\Notifications\SignupRejected;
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

            $permission->delete();
        });
    }

    /**
     * Deactivate an Approved User. The gate refuses their existing sessions
     * on the next request, and cycling the remember token voids remember-me
     * cookies. An admin can't deactivate themselves or the last Platform Admin.
     */
    public function deactivate(User $actor, User $user): void
    {
        if ($actor->is($user)) {
            throw new AccessChangeRefused("You can't deactivate yourself.");
        }

        $this->refuseIfLastPlatformAdmin($user, "{$user->name} is the last Platform Admin, so they can't be deactivated.");

        $user->setRememberToken(Str::random(60));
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
