<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

/**
 * Platform Admins must have two-factor authentication on before they reach
 * the admin dashboard or anything else in the signed-in area.
 */
class TwoFactorRequirementTest extends TestCase
{
    use RefreshDatabase;

    private function user(bool $platformAdmin): User
    {
        $user = User::factory()->create(['email' => 'jane@example.com']);
        $user->forceFill(['status' => 'approved', 'is_platform_admin' => $platformAdmin])->save();

        return $user;
    }

    private function startTwoFactorSetup(User $user): void
    {
        $this->actingAs($user)->withSession(['auth.password_confirmed_at' => time()]);
        $this->post('/user/two-factor-authentication');
    }

    private function finishTwoFactorSetup(User $user): void
    {
        $code = (new Google2FA)->getCurrentOtp(decrypt($user->fresh()->two_factor_secret));
        $this->post('/user/confirmed-two-factor-authentication', ['code' => $code])->assertSessionHasNoErrors();
    }

    public function test_a_platform_admin_without_two_factor_is_sent_to_set_it_up(): void
    {
        $admin = $this->user(platformAdmin: true);

        $this->actingAs($admin)->get('/dashboard/users')->assertRedirect('/profile');

        $this->get('/profile')->assertOk()
            ->assertSee('Turn on two-factor authentication to continue.')
            ->assertSee('Turn on two-factor authentication');
    }

    public function test_every_admin_page_and_action_waits_for_two_factor(): void
    {
        $admin = $this->user(platformAdmin: true);
        $other = User::factory()->create();
        $this->actingAs($admin);

        $this->get('/dashboard')->assertRedirect('/profile');
        $this->get('/dashboard/signups')->assertRedirect('/profile');
        $this->get('/dashboard/roles')->assertRedirect('/profile');
        $this->get('/dashboard/permissions')->assertRedirect('/profile');
        $this->get('/dashboard/activity')->assertRedirect('/profile');
        $this->post("/dashboard/users/{$other->id}/platform-admin")->assertRedirect('/profile');
        $this->assertFalse((bool) $other->fresh()->is_platform_admin);
    }

    public function test_a_platform_admin_who_has_not_confirmed_the_code_is_still_sent_to_set_it_up(): void
    {
        $admin = $this->user(platformAdmin: true);
        $this->startTwoFactorSetup($admin);

        $this->get('/dashboard/users')->assertRedirect('/profile');
    }

    public function test_a_platform_admin_with_two_factor_reaches_the_admin_area(): void
    {
        $admin = $this->user(platformAdmin: true);
        $this->startTwoFactorSetup($admin);
        $this->finishTwoFactorSetup($admin);

        $this->get('/dashboard/users')->assertOk()->assertSee('Users');
    }

    public function test_after_setting_up_two_factor_the_profile_links_back_to_the_admin_page(): void
    {
        $admin = $this->user(platformAdmin: true);
        $this->actingAs($admin)->get('/dashboard/users');

        $this->startTwoFactorSetup($admin);
        $this->get('/profile')->assertDontSee('Continue to where you were going');
        $this->from('/profile');
        $this->finishTwoFactorSetup($admin);

        $this->get('/profile')->assertOk()
            ->assertSee($admin->fresh()->recoveryCodes()[0])
            ->assertSee('Continue to where you were going')
            ->assertSee(url('/dashboard/users'));

        $this->get('/dashboard/users')->assertOk();
        $this->get('/profile')->assertDontSee('Continue to where you were going');
    }

    public function test_the_requirement_does_not_apply_to_users_who_do_not_need_two_factor(): void
    {
        $user = $this->user(platformAdmin: false);

        $this->actingAs($user)->get('/dashboard/users')->assertForbidden();
        $this->get('/dashboard')->assertOk();
    }

    public function test_json_requests_are_refused_rather_than_redirected(): void
    {
        $admin = $this->user(platformAdmin: true);

        $this->actingAs($admin)->getJson('/dashboard/users')->assertForbidden();
    }
}
