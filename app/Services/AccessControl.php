<?php

namespace App\Services;

use App\Enums\AccountStatus;
use App\Enums\ActivityAction;
use App\Exceptions\AccessChangeRefused;
use App\Models\ActivityLogEntry;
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
