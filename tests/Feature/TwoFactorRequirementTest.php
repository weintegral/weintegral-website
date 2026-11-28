<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

/**
 * Platform Admins must have two-factor authentication on before they reach
 * the admin area. The admin area here is a test-only route group that
 * carries the same `two-factor` middleware the real admin routes will.
 */
class TwoFactorRequirementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware(['web', 'auth', 'verified', 'approved', 'two-factor'])->group(function () {
            Route::get('/dashboard/test-admin-area', function () {
                abort_unless(auth()->user()->is_platform_admin, 403);

                return 'Admin area';
            });
        });
    }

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

        $this->actingAs($admin)->get('/dashboard/test-admin-area')->assertRedirect('/profile');

        $this->get('/profile')->assertOk()
            ->assertSee('Turn on two-factor authentication to continue.')
            ->assertSee('Turn on two-factor authentication');
    }

    public function test_a_platform_admin_who_has_not_confirmed_the_code_is_still_sent_to_set_it_up(): void
    {
        $admin = $this->user(platformAdmin: true);
        $this->startTwoFactorSetup($admin);

        $this->get('/dashboard/test-admin-area')->assertRedirect('/profile');
    }

    public function test_a_platform_admin_with_two_factor_reaches_the_admin_area(): void
    {
        $admin = $this->user(platformAdmin: true);
        $this->startTwoFactorSetup($admin);
        $this->finishTwoFactorSetup($admin);

        $this->get('/dashboard/test-admin-area')->assertOk()->assertSee('Admin area');
    }

    public function test_after_setting_up_two_factor_the_profile_links_back_to_the_admin_page(): void
    {
        $admin = $this->user(platformAdmin: true);
        $this->actingAs($admin)->get('/dashboard/test-admin-area');

        $this->startTwoFactorSetup($admin);
        $this->get('/profile')->assertDontSee('Continue to where you were going');
        $this->from('/profile');
        $this->finishTwoFactorSetup($admin);

        $this->get('/profile')->assertOk()
            ->assertSee($admin->fresh()->recoveryCodes()[0])
            ->assertSee('Continue to where you were going')
            ->assertSee(url('/dashboard/test-admin-area'));

        $this->get('/dashboard/test-admin-area')->assertOk();
        $this->get('/profile')->assertDontSee('Continue to where you were going');
    }

    public function test_the_requirement_does_not_apply_to_users_who_do_not_need_two_factor(): void
    {
        $user = $this->user(platformAdmin: false);

        $this->actingAs($user)->get('/dashboard/test-admin-area')->assertForbidden();
        $this->get('/dashboard')->assertOk();
    }

    public function test_json_requests_are_refused_rather_than_redirected(): void
    {
        $admin = $this->user(platformAdmin: true);

        $this->actingAs($admin)->getJson('/dashboard/test-admin-area')->assertForbidden();
    }
}
