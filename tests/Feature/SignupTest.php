<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Signup → verification email → verify → Pending, awaiting a Platform Admin.
 */
class SignupTest extends TestCase
{
    use RefreshDatabase;

    private function signUp(string $email = 'jane@example.com'): \Illuminate\Testing\TestResponse
    {
        return $this->post('/register', [
            'name' => 'Jane Doe',
            'email' => $email,
            'password' => 'correct-horse-battery',
            'password_confirmation' => 'correct-horse-battery',
        ]);
    }

    public function test_signup_page_renders(): void
    {
        $this->get('/register')->assertOk()->assertSee('Sign up');
    }

    public function test_signup_sends_a_verification_email_and_holds_the_user_at_the_verification_notice(): void
    {
        Notification::fake();

        $this->signUp()->assertRedirect('/dashboard');

        $user = User::where('email', 'jane@example.com')->firstOrFail();
        Notification::assertSentTo($user, VerifyEmail::class);

        $this->get('/dashboard')->assertRedirect('/email/verify');
        $this->get('/email/verify')->assertOk()->assertSee('Check your email');
    }

    public function test_verifying_the_email_makes_the_user_pending_and_they_see_only_the_awaiting_approval_page(): void
    {
        Notification::fake();
        $this->signUp();
        $user = User::where('email', 'jane@example.com')->firstOrFail();

        $this->get($this->verificationUrl($user))->assertRedirect();

        $this->assertDatabaseHas('users', ['email' => 'jane@example.com', 'status' => 'pending']);
        $this->get('/dashboard')->assertRedirect('/account-status');
        $this->get('/account-status')->assertOk()->assertSee('awaiting approval');
    }

    public function test_a_pending_user_who_signs_in_sees_only_the_awaiting_approval_page(): void
    {
        Notification::fake();
        $this->signUp();
        $user = User::where('email', 'jane@example.com')->firstOrFail();
        $this->get($this->verificationUrl($user));
        $this->post('/logout');

        $this->post('/login', ['email' => 'jane@example.com', 'password' => 'correct-horse-battery'])
            ->assertRedirect('/dashboard');

        $this->get('/dashboard')->assertRedirect('/account-status');
        $this->get('/account-status')->assertOk()->assertSee('awaiting approval');
    }

    public static function existingStates(): array
    {
        return [
            'unverified' => [null],
            'pending' => ['pending'],
            'approved' => ['approved'],
            'rejected' => ['rejected'],
            'deactivated' => ['deactivated'],
        ];
    }

    #[DataProvider('existingStates')]
    public function test_signup_with_an_email_that_already_has_an_account_is_refused(?string $state): void
    {
        $existing = User::factory()->create(['email' => 'jane@example.com']);
        $existing->forceFill(['status' => $state])->save();

        $this->from('/register')->signUp('Jane@Example.com')
            ->assertRedirect('/register')
            ->assertSessionHasErrors(['email' => 'An account already exists for this email. Contact WeIntegral if you need help with it.']);

        $this->assertGuest();
        $this->assertSame(1, User::count());
    }

    public function test_repeated_signups_from_one_address_are_rate_limited(): void
    {
        Notification::fake();

        foreach (range(1, 5) as $attempt) {
            $this->signUp("jane{$attempt}@example.com")->assertRedirect();
            $this->post('/logout');
        }

        $this->signUp('jane6@example.com')->assertStatus(429);
        $this->assertDatabaseMissing('users', ['email' => 'jane6@example.com']);
    }

    private function verificationUrl(User $user): string
    {
        return URL::temporarySignedRoute('verification.verify', now()->addHour(), [
            'id' => $user->getKey(),
            'hash' => sha1($user->getEmailForVerification()),
        ]);
    }
}
