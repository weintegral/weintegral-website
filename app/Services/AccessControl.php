<?php

namespace App\Services;

use App\Enums\AccountStatus;
use App\Models\User;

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
