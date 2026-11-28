<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The bootstrap command that makes the first Platform Admin on a fresh deploy.
 */
class MakePlatformAdminCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_promotes_an_existing_account_to_an_approved_verified_platform_admin(): void
    {
        $user = User::factory()->unverified()->create(['email' => 'owner@example.com']);

        $this->artisan('platform-admin:make', ['email' => 'owner@example.com'])
            ->expectsOutputToContain('owner@example.com is now a Platform Admin')
            ->assertSuccessful();

        $this->assertDatabaseHas('users', [
            'email' => 'owner@example.com',
            'status' => 'approved',
            'is_platform_admin' => true,
        ]);
        $this->assertNotNull($user->fresh()->email_verified_at);

        $this->post('/login', ['email' => 'owner@example.com', 'password' => 'password']);
        $this->get('/dashboard')->assertRedirect('/profile');
        $this->get('/profile')->assertOk()->assertSee('Turn on two-factor authentication to continue.');
    }

    public function test_it_refuses_an_unknown_email_without_the_create_option(): void
    {
        $this->artisan('platform-admin:make', ['email' => 'typo@example.com'])
            ->expectsOutputToContain('No account exists for typo@example.com')
            ->assertFailed();

        $this->assertDatabaseCount('users', 0);
    }

    public function test_it_creates_the_account_with_the_create_option(): void
    {
        $this->artisan('platform-admin:make', ['email' => 'Owner@Example.com', '--create' => true])
            ->expectsQuestion('Name', 'Site Owner')
            ->expectsQuestion('Password', 'a-long-owner-passphrase')
            ->expectsOutputToContain('owner@example.com is now a Platform Admin')
            ->assertSuccessful();

        $this->assertDatabaseHas('users', [
            'email' => 'owner@example.com',
            'name' => 'Site Owner',
            'status' => 'approved',
            'is_platform_admin' => true,
        ]);

        $this->post('/login', ['email' => 'owner@example.com', 'password' => 'a-long-owner-passphrase'])
            ->assertRedirect('/dashboard');
        $this->get('/dashboard')->assertRedirect('/profile');
        $this->get('/profile')->assertOk();
    }

    public function test_it_refuses_a_too_short_password_when_creating(): void
    {
        $this->artisan('platform-admin:make', ['email' => 'owner@example.com', '--create' => true])
            ->expectsQuestion('Name', 'Site Owner')
            ->expectsQuestion('Password', 'short')
            ->assertFailed();

        $this->assertDatabaseCount('users', 0);
    }
}
