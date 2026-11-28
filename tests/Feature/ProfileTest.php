<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * The profile page: name, email and password.
 */
class ProfileTest extends TestCase
{
    use RefreshDatabase;

    private function approvedUser(): User
    {
        $user = User::factory()->create(['email' => 'jane@example.com', 'name' => 'Jane Doe']);
        $user->forceFill(['status' => 'approved'])->save();

        return $user;
    }

    public function test_the_profile_page_shows_the_users_details(): void
    {
        $user = $this->approvedUser();

        $this->actingAs($user)->get('/profile')->assertOk()
            ->assertSee('Profile')
            ->assertSee('jane@example.com')
            ->assertSee('Two-factor authentication');
    }

    public function test_the_dashboard_links_to_the_profile(): void
    {
        $this->actingAs($this->approvedUser())->get('/dashboard')->assertOk()
            ->assertSee('href="'.url('/profile').'"', false);
    }

    public function test_only_approved_users_reach_the_profile(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['status' => 'pending'])->save();

        $this->actingAs($user)->get('/profile')->assertRedirect('/account-status');
    }

    public function test_the_name_can_be_updated(): void
    {
        $user = $this->approvedUser();

        $this->actingAs($user)->from('/profile')
            ->put('/user/profile-information', ['name' => 'Jane Smith', 'email' => 'jane@example.com'])
            ->assertRedirect('/profile')
            ->assertSessionHasNoErrors();

        $this->get('/profile')->assertSee('Jane Smith')
            ->assertSee('Your profile was saved.')
            ->assertDontSee('profile-information-updated');
        $this->get('/dashboard')->assertOk();
    }

    public function test_changing_the_email_requires_verifying_the_new_address(): void
    {
        Notification::fake();
        $user = $this->approvedUser();

        $this->actingAs($user)->from('/profile')
            ->put('/user/profile-information', ['name' => 'Jane Doe', 'email' => 'jane.new@example.com'])
            ->assertRedirect('/profile')
            ->assertSessionHasNoErrors();

        Notification::assertSentTo($user, VerifyEmail::class);
        $this->get('/dashboard')->assertRedirect('/email/verify');
        $this->get('/profile')->assertRedirect('/email/verify');
    }

    public function test_the_email_cannot_be_changed_to_one_another_user_has(): void
    {
        $user = $this->approvedUser();
        User::factory()->create(['email' => 'taken@example.com']);

        $this->actingAs($user)->from('/profile')
            ->put('/user/profile-information', ['name' => 'Jane Doe', 'email' => 'taken@example.com'])
            ->assertRedirect('/profile')
            ->assertSessionHasErrorsIn('updateProfileInformation', 'email');

        $this->get('/profile')->assertSee('The email has already been taken.');
    }

    public function test_the_password_can_be_changed_with_the_current_one(): void
    {
        $user = $this->approvedUser();

        $this->actingAs($user)->from('/profile')->put('/user/password', [
            'current_password' => 'password',
            'password' => 'a-brand-new-passphrase',
            'password_confirmation' => 'a-brand-new-passphrase',
        ])->assertRedirect('/profile')->assertSessionHasNoErrors();

        $this->post('/logout');
        $this->post('/login', ['email' => 'jane@example.com', 'password' => 'a-brand-new-passphrase'])
            ->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
    }

    public function test_the_password_is_not_changed_without_the_right_current_one(): void
    {
        $user = $this->approvedUser();

        $this->actingAs($user)->from('/profile')->put('/user/password', [
            'current_password' => 'wrong-password',
            'password' => 'a-brand-new-passphrase',
            'password_confirmation' => 'a-brand-new-passphrase',
        ])->assertRedirect('/profile')->assertSessionHasErrorsIn('updatePassword', 'current_password');

        $this->get('/profile')->assertSee('The provided password does not match your current password.');

        $this->post('/logout');
        $this->post('/login', ['email' => 'jane@example.com', 'password' => 'a-brand-new-passphrase']);
        $this->assertGuest();
    }
}
