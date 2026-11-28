<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Sign in, remember me, sign out and password reset, and where each lifecycle state lands.
 */
class SignInTest extends TestCase
{
    use RefreshDatabase;

    private function user(?string $state): User
    {
        $user = User::factory()->create(['email' => 'jane@example.com', 'name' => 'Jane Doe']);
        $user->forceFill(['status' => $state])->save();

        return $user;
    }

    private function signIn(array $extra = []): \Illuminate\Testing\TestResponse
    {
        return $this->post('/login', ['email' => 'jane@example.com', 'password' => 'password'] + $extra);
    }

    public function test_login_page_renders(): void
    {
        $this->get('/login')->assertOk()->assertSee('Log in')->assertSee('Remember me');
    }

    public function test_an_approved_user_lands_on_a_dashboard_with_no_tools_assigned(): void
    {
        $this->user('approved');

        $this->signIn()->assertRedirect('/dashboard');

        $this->get('/dashboard')->assertOk()->assertSee('No tools are assigned to you yet');
        $this->get('/account-status')->assertRedirect('/dashboard');
    }

    public static function inactiveStates(): array
    {
        return ['rejected' => ['rejected'], 'deactivated' => ['deactivated']];
    }

    #[DataProvider('inactiveStates')]
    public function test_a_rejected_or_deactivated_user_sees_only_the_not_active_page(string $state): void
    {
        $this->user($state);

        $this->signIn();

        $this->get('/dashboard')->assertRedirect('/account-status');
        $this->get('/account-status')->assertOk()
            ->assertSee('Your account is not active')
            ->assertDontSee('awaiting approval');
    }

    public function test_signed_out_visitors_are_sent_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/account-status')->assertRedirect('/login');
    }

    public function test_wrong_password_is_refused(): void
    {
        $this->user('approved');

        $this->from('/login')->post('/login', ['email' => 'jane@example.com', 'password' => 'nope'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_remember_me_sets_a_remember_cookie(): void
    {
        $this->user('approved');

        $response = $this->signIn(['remember' => '1']);

        $response->assertCookie(Auth::guard()->getRecallerName());
        $this->assertNotNull(User::first()->remember_token);
    }

    public function test_logout_ends_the_session(): void
    {
        $this->user('approved');
        $this->signIn();

        $this->post('/logout')->assertRedirect('/');

        $this->assertGuest();
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_repeated_failed_logins_are_rate_limited(): void
    {
        $this->user('approved');

        foreach (range(1, 5) as $attempt) {
            $this->post('/login', ['email' => 'jane@example.com', 'password' => 'nope']);
        }

        $this->post('/login', ['email' => 'jane@example.com', 'password' => 'password'])
            ->assertStatus(429);
        $this->assertGuest();
    }

    public function test_a_forgotten_password_can_be_reset_by_email(): void
    {
        Notification::fake();
        $user = $this->user('approved');

        $this->get('/forgot-password')->assertOk()->assertSee('Reset your password');
        $this->post('/forgot-password', ['email' => 'jane@example.com'])->assertSessionHasNoErrors();

        $token = null;
        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use (&$token) {
            $token = $notification->token;

            return true;
        });

        $this->get('/reset-password/'.$token.'?email=jane@example.com')->assertOk()->assertSee('Choose a new password');
        $this->post('/reset-password', [
            'token' => $token,
            'email' => 'jane@example.com',
            'password' => 'a-brand-new-passphrase',
            'password_confirmation' => 'a-brand-new-passphrase',
        ])->assertRedirect('/login')->assertSessionHasNoErrors();

        $this->post('/login', ['email' => 'jane@example.com', 'password' => 'a-brand-new-passphrase'])
            ->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
    }
}
