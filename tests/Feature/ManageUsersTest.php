<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\EnablesTwoFactor;
use Tests\TestCase;

/**
 * Platform Admins manage Users: find them, deactivate and reactivate them,
 * and grant or remove Platform Admin, within the domain's invariants.
 */
class ManageUsersTest extends TestCase
{
    use EnablesTwoFactor;
    use RefreshDatabase;

    private function userIn(?string $status, array $attributes = []): User
    {
        $user = User::factory()->create($attributes);
        $user->forceFill(['status' => $status])->save();

        return $user;
    }

    private function platformAdmin(array $attributes = []): User
    {
        $admin = $this->userIn('approved', $attributes);
        $admin->forceFill(['is_platform_admin' => true])->save();
        $this->enableTwoFactor($admin);

        return $admin;
    }

    public function test_the_users_list_shows_every_user_and_can_be_searched(): void
    {
        $admin = $this->platformAdmin(['name' => 'Ada Admin']);
        $this->userIn('approved', ['name' => 'Jane Doe', 'email' => 'jane@example.com']);
        $this->userIn('pending', ['name' => 'Raj Patel', 'email' => 'raj@example.com']);

        $this->actingAs($admin)->get('/dashboard/users')
            ->assertOk()
            ->assertSee('Jane Doe')
            ->assertSee('Raj Patel')
            ->assertSee('Ada Admin');

        $this->actingAs($admin)->get('/dashboard/users?q=raj@')
            ->assertOk()
            ->assertSee('Raj Patel')
            ->assertDontSee('Jane Doe');
    }

    public function test_the_users_list_can_be_filtered_by_lifecycle_state(): void
    {
        $admin = $this->platformAdmin(['name' => 'Ada Admin']);
        $this->userIn('approved', ['name' => 'Jane Doe']);
        $this->userIn('deactivated', ['name' => 'Raj Patel']);

        $this->actingAs($admin)->get('/dashboard/users?status=deactivated')
            ->assertOk()
            ->assertSee('Raj Patel')
            ->assertDontSee('Jane Doe')
            ->assertDontSee('Ada Admin');
    }

    public function test_the_user_detail_page_shows_state_and_actions(): void
    {
        $admin = $this->platformAdmin();
        $user = $this->userIn('approved', ['name' => 'Jane Doe', 'email' => 'jane@example.com']);

        $this->actingAs($admin)->get("/dashboard/users/{$user->id}")
            ->assertOk()
            ->assertSee('Jane Doe')
            ->assertSee('jane@example.com')
            ->assertSee('Deactivate')
            ->assertSee('Grant Platform Admin');
    }

    /**
     * Pick up a User's existing session on their next request, the way the
     * session guard does: by id from the session, reloaded from the database.
     */
    private function resumeSessionOf(User $user): static
    {
        $this->app['auth']->forgetGuards();

        return $this->withSession([Auth::guard()->getName() => $user->id]);
    }

    public function test_deactivating_a_user_blocks_their_next_request_and_is_logged(): void
    {
        $admin = $this->platformAdmin(['name' => 'Ada Admin']);
        $user = $this->userIn('approved', ['name' => 'Jane Doe']);
        $this->resumeSessionOf($user)->get('/dashboard')->assertOk();

        $this->resumeSessionOf($admin)->post("/dashboard/users/{$user->id}/deactivate")
            ->assertRedirect("/dashboard/users/{$user->id}");

        $this->resumeSessionOf($user)->get('/dashboard')->assertRedirect('/account-status');
        $this->assertDatabaseHas('users', ['id' => $user->id, 'status' => 'deactivated']);
        $this->assertDatabaseHas('activity_log', [
            'actor_id' => $admin->id,
            'action' => 'user.deactivated',
            'subject_type' => 'user',
            'subject_id' => $user->id,
            'subject_name' => 'Jane Doe',
        ]);
    }

    public function test_deactivating_a_user_ends_their_remember_me_login(): void
    {
        $admin = $this->platformAdmin();
        $user = $this->userIn('approved');
        $recaller = $user->id.'|'.$user->remember_token.'|'.$user->password;

        $this->actingAs($admin)->post("/dashboard/users/{$user->id}/deactivate");

        $this->app['auth']->forgetGuards();
        $this->withCookie(Auth::guard()->getRecallerName(), $recaller)
            ->get('/dashboard')
            ->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_reactivating_a_user_restores_access_and_is_logged(): void
    {
        $admin = $this->platformAdmin();
        $user = $this->userIn('deactivated', ['name' => 'Jane Doe']);

        $this->resumeSessionOf($admin)->post("/dashboard/users/{$user->id}/reactivate")
            ->assertRedirect("/dashboard/users/{$user->id}");

        $this->resumeSessionOf($user)->get('/dashboard')->assertOk();
        $this->assertDatabaseHas('activity_log', [
            'actor_id' => $admin->id,
            'action' => 'user.reactivated',
            'subject_id' => $user->id,
        ]);
    }

    public function test_platform_admin_can_be_granted_and_removed_and_each_is_logged(): void
    {
        $admin = $this->platformAdmin();
        $user = $this->userIn('approved');

        $this->actingAs($admin)->post("/dashboard/users/{$user->id}/platform-admin")
            ->assertRedirect("/dashboard/users/{$user->id}");
        $this->resumeSessionOf($user)->get('/dashboard/users')->assertRedirect('/profile');
        $this->enableTwoFactor($user);
        $this->resumeSessionOf($user)->get('/dashboard/users')->assertOk();

        $this->resumeSessionOf($admin)->delete("/dashboard/users/{$user->id}/platform-admin")
            ->assertRedirect("/dashboard/users/{$user->id}");
        $this->resumeSessionOf($user)->get('/dashboard/users')->assertForbidden();

        $this->assertDatabaseHas('activity_log', ['action' => 'user.platform_admin_granted', 'subject_id' => $user->id, 'actor_id' => $admin->id]);
        $this->assertDatabaseHas('activity_log', ['action' => 'user.platform_admin_removed', 'subject_id' => $user->id, 'actor_id' => $admin->id]);
    }

    public function test_the_last_platform_admin_cannot_remove_their_own_flag(): void
    {
        $admin = $this->platformAdmin();

        $this->actingAs($admin)->from("/dashboard/users/{$admin->id}")
            ->delete("/dashboard/users/{$admin->id}/platform-admin")
            ->assertRedirect("/dashboard/users/{$admin->id}")
            ->assertSessionHasErrors('access');

        $this->assertTrue($admin->fresh()->is_platform_admin);
        $this->assertDatabaseCount('activity_log', 0);
    }

    public function test_a_platform_admin_can_remove_their_own_flag_when_another_remains(): void
    {
        $admin = $this->platformAdmin();
        $this->platformAdmin();

        $this->actingAs($admin)->delete("/dashboard/users/{$admin->id}/platform-admin")
            ->assertSessionHasNoErrors();

        $this->assertFalse($admin->fresh()->is_platform_admin);
    }

    public function test_the_last_platform_admin_cannot_be_deactivated(): void
    {
        // Only an Approved Platform Admin can act, so the last one can only
        // be targeted by themselves. A Deactivated admin doesn't count.
        $lastAdmin = $this->platformAdmin();
        $this->userIn('deactivated')->forceFill(['is_platform_admin' => true])->save();

        $this->actingAs($lastAdmin)->post("/dashboard/users/{$lastAdmin->id}/deactivate")
            ->assertSessionHasErrors('access');

        $this->assertSame('approved', $lastAdmin->fresh()->status->value);
        $this->assertDatabaseCount('activity_log', 0);
    }

    public function test_a_deactivated_platform_admin_does_not_count_toward_keeping_the_flag(): void
    {
        $lastAdmin = $this->platformAdmin();
        $this->userIn('deactivated')->forceFill(['is_platform_admin' => true])->save();

        $this->actingAs($lastAdmin)->delete("/dashboard/users/{$lastAdmin->id}/platform-admin")
            ->assertSessionHasErrors('access');

        $this->assertTrue($lastAdmin->fresh()->is_platform_admin);
    }

    public function test_an_admin_cannot_deactivate_themselves(): void
    {
        $admin = $this->platformAdmin();
        $this->platformAdmin();

        $this->actingAs($admin)->from("/dashboard/users/{$admin->id}")
            ->post("/dashboard/users/{$admin->id}/deactivate")
            ->assertRedirect("/dashboard/users/{$admin->id}")
            ->assertSessionHasErrors(['access' => "You can't deactivate yourself."]);

        $this->assertSame('approved', $admin->fresh()->status->value);
        $this->assertDatabaseCount('activity_log', 0);
    }

    public static function adminRoutes(): array
    {
        return [
            'users list' => ['get', '/dashboard/users'],
            'user detail' => ['get', '/dashboard/users/{id}'],
            'deactivate' => ['post', '/dashboard/users/{id}/deactivate'],
            'reactivate' => ['post', '/dashboard/users/{id}/reactivate'],
            'grant platform admin' => ['post', '/dashboard/users/{id}/platform-admin'],
            'remove platform admin' => ['delete', '/dashboard/users/{id}/platform-admin'],
        ];
    }

    #[DataProvider('adminRoutes')]
    public function test_an_approved_user_who_is_not_a_platform_admin_is_forbidden(string $method, string $uri): void
    {
        $target = $this->userIn('approved');

        $this->actingAs($this->userIn('approved'))
            ->{$method}(str_replace('{id}', $target->id, $uri))
            ->assertForbidden();

        $this->assertSame('approved', $target->fresh()->status->value);
        $this->assertDatabaseCount('activity_log', 0);
    }
}
