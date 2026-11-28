<?php

namespace Tests\Concerns;

use App\Models\User;
use PragmaRX\Google2FA\Google2FA;

/**
 * Turns two-factor authentication on for a User the way they would: from
 * the profile, with the password freshly confirmed, by entering the code
 * their authenticator app shows. Afterwards nobody is signed in, so the
 * test says who acts next.
 */
trait EnablesTwoFactor
{
    protected function enableTwoFactor(User $user): void
    {
        $this->actingAs($user)->withSession(['auth.password_confirmed_at' => time()]);
        $this->post('/user/two-factor-authentication')->assertSessionHasNoErrors();

        $code = (new Google2FA)->getCurrentOtp(decrypt($user->fresh()->two_factor_secret));
        $this->post('/user/confirmed-two-factor-authentication', ['code' => $code])->assertSessionHasNoErrors();

        $this->app['auth']->forgetGuards();
    }
}
