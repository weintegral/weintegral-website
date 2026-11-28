<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

/**
 * Turning two-factor authentication on and off from the profile page,
 * recovery codes, and the code challenge at sign-in.
 */
class TwoFactorAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    private function approvedUser(): User
    {
        $user = User::factory()->create(['email' => 'jane@example.com', 'name' => 'Jane Doe']);
        $user->forceFill(['status' => 'approved'])->save();

        return $user;
    }

    /**
     * What the User's authenticator app would show right now.
     */
    private function currentCode(User $user): string
    {
        return (new Google2FA)->getCurrentOtp(decrypt($user->fresh()->two_factor_secret));
    }

    /**
     * What the authenticator app shows half a minute later. Fortify refuses
     * a code that was already used, so a second sign-in needs a fresh one.
     */
    private function nextCode(User $user): string
    {
        $engine = new Google2FA;

        return $engine->oathTotp(decrypt($user->fresh()->two_factor_secret), $engine->getTimestamp() + 1);
    }

    private function withConfirmedPassword(): static
    {
        return $this->withSession(['auth.password_confirmed_at' => time()]);
    }

    private function enableTwoFactor(User $user): void
    {
        $this->actingAs($user)->withConfirmedPassword();
        $this->post('/user/two-factor-authentication');
        $this->post('/user/confirmed-two-factor-authentication', ['code' => $this->currentCode($user)]);
    }

    public function test_enabling_two_factor_asks_for_the_password_first(): void
    {
        $user = $this->approvedUser();

        $this->actingAs($user)->from('/profile')
            ->post('/user/two-factor-authentication')
            ->assertRedirect('/user/confirm-password');

        $this->get('/user/confirm-password')->assertOk()->assertSee('Confirm your password');

        $this->post('/user/confirm-password', ['password' => 'wrong'])
            ->assertSessionHasErrors('password');
        $this->post('/user/confirm-password', ['password' => 'password'])
            ->assertSessionHasNoErrors();

        $this->from('/profile')->post('/user/two-factor-authentication')->assertRedirect('/profile');
    }

    public function test_two_factor_is_enabled_by_scanning_a_qr_code_and_confirming_a_code(): void
    {
        $user = $this->approvedUser();
        $this->actingAs($user)->withConfirmedPassword();

        $this->from('/profile')->post('/user/two-factor-authentication')->assertRedirect('/profile');

        $this->get('/profile')->assertOk()
            ->assertSee('<svg', false)
            ->assertSee('Enter the code from your authenticator app')
            ->assertDontSee('Two-factor authentication is on');

        $this->from('/profile')
            ->post('/user/confirmed-two-factor-authentication', ['code' => '000000'])
            ->assertSessionHasErrorsIn('confirmTwoFactorAuthentication', 'code');

        $this->from('/profile')
            ->post('/user/confirmed-two-factor-authentication', ['code' => $this->currentCode($user)])
            ->assertRedirect('/profile')
            ->assertSessionHasNoErrors();

        $codes = $user->fresh()->recoveryCodes();
        $this->assertCount(8, $codes);
        $this->get('/profile')->assertOk()
            ->assertSee('Two-factor authentication is on')
            ->assertSee($codes[0]);
    }

    public function test_recovery_codes_can_be_regenerated_after_confirming_the_password(): void
    {
        $user = $this->approvedUser();
        $this->enableTwoFactor($user);
        $old = $user->fresh()->recoveryCodes();

        $this->flushSession();
        $this->actingAs($user)->post('/user/two-factor-recovery-codes')->assertRedirect('/user/confirm-password');

        $this->withConfirmedPassword()->from('/profile')
            ->post('/user/two-factor-recovery-codes')
            ->assertRedirect('/profile');

        $new = $user->fresh()->recoveryCodes();
        $this->assertCount(8, $new);
        $this->assertEmpty(array_intersect($old, $new));
        $this->get('/profile')->assertSee($new[0])->assertDontSee($old[0]);
    }

    public function test_two_factor_can_be_turned_off_after_confirming_the_password(): void
    {
        $user = $this->approvedUser();
        $this->enableTwoFactor($user);

        $this->flushSession();
        $this->actingAs($user)->delete('/user/two-factor-authentication')->assertRedirect('/user/confirm-password');
        $this->get('/profile')->assertSee('Two-factor authentication is on');

        $this->withConfirmedPassword()->from('/profile')
            ->delete('/user/two-factor-authentication')
            ->assertRedirect('/profile');

        $this->get('/profile')->assertSee('Turn on two-factor authentication')
            ->assertDontSee('Two-factor authentication is on');

        $this->post('/logout');
        $this->post('/login', ['email' => 'jane@example.com', 'password' => 'password'])->assertRedirect('/dashboard');
    }

    public function test_sign_in_asks_for_a_code_once_two_factor_is_on(): void
    {
        $user = $this->approvedUser();
        $this->enableTwoFactor($user);
        $this->post('/logout');
        $this->flushSession();

        $this->post('/login', ['email' => 'jane@example.com', 'password' => 'password'])
            ->assertRedirect('/two-factor-challenge');
        $this->assertGuest();
        $this->get('/dashboard')->assertRedirect('/login');

        $this->get('/two-factor-challenge')->assertOk()->assertSee('Two-factor code');
        $this->post('/two-factor-challenge', ['code' => '000000'])->assertRedirect('/two-factor-challenge');
        $this->assertGuest();

        $this->post('/two-factor-challenge', ['code' => $this->nextCode($user)])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
    }

    public function test_a_recovery_code_signs_in_once(): void
    {
        $user = $this->approvedUser();
        $this->enableTwoFactor($user);
        $code = $user->fresh()->recoveryCodes()[0];
        $this->post('/logout');
        $this->flushSession();

        $this->post('/login', ['email' => 'jane@example.com', 'password' => 'password']);
        $this->post('/two-factor-challenge', ['recovery_code' => $code])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);

        $this->post('/logout');
        $this->post('/login', ['email' => 'jane@example.com', 'password' => 'password']);
        $this->post('/two-factor-challenge', ['recovery_code' => $code])->assertRedirect('/two-factor-challenge');
        $this->assertGuest();
    }
}
