<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\EnablesTwoFactor;
use Tests\TestCase;

/**
 * The bootstrap command that makes the first Platform Admin on a fresh deploy.
 */
class MakePlatformAdminCommandTest extends TestCase
{
    use EnablesTwoFactor;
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

    public function test_the_grant_is_written_to_the_activity_log_with_artisan_as_the_actor(): void
    {
        $user = User::factory()->create(['email' => 'owner@example.com', 'name' => 'Site Owner']);

        $this->artisan('platform-admin:make', ['email' => 'owner@example.com'])->assertSuccessful();

        $this->assertDatabaseCount('activity_log', 1);
        $this->assertDatabaseHas('activity_log', [
            'actor_id' => null,
            'actor_name' => 'artisan',
            'action' => 'user.platform_admin_granted',
            'subject_type' => 'user',
            'subject_id' => $user->id,
            'subject_name' => 'Site Owner',
        ]);

        $this->enableTwoFactor($user->fresh());
        $this->actingAs($user->fresh())->get('/dashboard/activity')
            ->assertOk()
            ->assertSeeInOrder(['artisan', 'Made Platform Admin', 'Site Owner']);
    }

    public function test_an_account_created_by_the_command_is_logged_too(): void
    {
        $this->artisan('platform-admin:make', ['email' => 'owner@example.com', '--create' => true])
            ->expectsQuestion('Name', 'Site Owner')
            ->expectsQuestion('Password', 'a-long-owner-passphrase')
            ->assertSuccessful();

        $this->assertDatabaseHas('activity_log', [
            'actor_id' => null,
            'actor_name' => 'artisan',
            'action' => 'user.platform_admin_granted',
            'subject_name' => 'Site Owner',
        ]);
    }

    public static function closedStates(): array
    {
        return ['rejected' => ['rejected'], 'deactivated' => ['deactivated']];
    }

    #[DataProvider('closedStates')]
    public function test_it_refuses_a_rejected_or_deactivated_user_without_force(string $state): void
    {
        $user = User::factory()->create(['email' => 'owner@example.com']);
        $user->forceFill(['status' => $state])->save();

        $this->artisan('platform-admin:make', ['email' => 'owner@example.com'])
            ->expectsOutputToContain('--force')
            ->assertFailed();

        $this->assertDatabaseHas('users', ['id' => $user->id, 'status' => $state, 'is_platform_admin' => false]);
        $this->assertDatabaseCount('activity_log', 0);
    }

    #[DataProvider('closedStates')]
    public function test_force_makes_a_rejected_or_deactivated_user_a_platform_admin(string $state): void
    {
        $user = User::factory()->create(['email' => 'owner@example.com']);
        $user->forceFill(['status' => $state])->save();

        $this->artisan('platform-admin:make', ['email' => 'owner@example.com', '--force' => true])
            ->expectsOutputToContain('owner@example.com is now a Platform Admin')
            ->assertSuccessful();

        $this->assertDatabaseHas('users', ['id' => $user->id, 'status' => 'approved', 'is_platform_admin' => true]);
        $this->assertDatabaseHas('activity_log', ['actor_name' => 'artisan', 'action' => 'user.platform_admin_granted']);
    }

    public function test_it_refuses_an_unknown_email_without_the_create_option(): void
    {
        $this->artisan('platform-admin:make', ['email' => 'typo@example.com'])
            ->expectsOutputToContain('No User exists for typo@example.com')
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
