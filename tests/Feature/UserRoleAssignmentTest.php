<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\SignupApproved;
use App\Notifications\UserRolesChanged;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\EnablesTwoFactor;
use Tests\TestCase;

/**
 * Platform Admins assign and remove Roles on a User's detail page and while
 * approving a Signup. The User is emailed, each change is logged, the detail
 * page shows the effective Permissions and the Users list filters by Role.
 */
class UserRoleAssignmentTest extends TestCase
{
    use EnablesTwoFactor;
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        $this->admin = $this->userIn('approved', ['name' => 'Ada Admin']);
        $this->admin->forceFill(['is_platform_admin' => true])->save();
        $this->enableTwoFactor($this->admin);
    }

    private function userIn(?string $status, array $attributes = []): User
    {
        $user = User::factory()->create($attributes);
        $user->forceFill(['status' => $status])->save();

        return $user;
    }

    private function createPermission(string $key, string $description): int
    {
        $this->actingAs($this->admin)
            ->followingRedirects()->post('/dashboard/permissions', ['key' => $key, 'description' => $description])
            ->assertSessionHasNoErrors();

        $html = $this->actingAs($this->admin)->get('/dashboard/permissions')->getContent();
        preg_match('#'.preg_quote($key, '#').'.*?permissions\\\\?/(\d+)#s', $html, $match);

        return (int) $match[1];
    }

    private function createRole(string $name, array $permissionIds = []): int
    {
        $this->actingAs($this->admin)
            ->followingRedirects()->post('/dashboard/roles', ['name' => $name, 'description' => 'Something'])
            ->assertSessionHasNoErrors();

        $html = $this->actingAs($this->admin)->get('/dashboard/roles')->getContent();
        preg_match('#'.preg_quote($name, '#').'.*?roles\\\\?/(\d+)#s', $html, $match);
        $roleId = (int) $match[1];

        if ($permissionIds) {
            $this->actingAs($this->admin)->put("/dashboard/roles/{$roleId}/permissions", ['permissions' => $permissionIds]);
        }

        return $roleId;
    }

    /**
     * Whether the User's Role checklist shows each Role's box ticked or not.
     */
    private function assertRoleChecklist(User $user, array $ticked, array $unticked): void
    {
        $html = $this->actingAs($this->admin)->get("/dashboard/users/{$user->id}")->assertOk()->getContent();
        foreach ($ticked as $id) {
            $this->assertMatchesRegularExpression('#name="roles\[\]" value="'.$id.'" checked#', $html);
        }
        foreach ($unticked as $id) {
            $this->assertMatchesRegularExpression('#name="roles\[\]" value="'.$id.'"(?! checked)#', $html);
        }
    }

    public function test_roles_are_assigned_and_removed_on_the_user_detail_page(): void
    {
        $user = $this->userIn('approved', ['name' => 'Jane Doe']);
        $clerk = $this->createRole('Payroll clerk');
        $auditor = $this->createRole('Auditor');
        $this->assertRoleChecklist($user, [], [$clerk, $auditor]);

        $this->actingAs($this->admin)
            ->put("/dashboard/users/{$user->id}/roles", ['roles' => [$clerk, $auditor]])
            ->assertRedirect("/dashboard/users/{$user->id}");

        $this->assertRoleChecklist($user, [$clerk, $auditor], []);
        $this->assertDatabaseHas('activity_log', [
            'actor_name' => 'Ada Admin',
            'action' => 'user.roles_changed',
            'subject_type' => 'user',
            'subject_id' => $user->id,
            'subject_name' => 'Jane Doe',
        ]);

        $this->actingAs($this->admin)
            ->put("/dashboard/users/{$user->id}/roles", ['roles' => [$auditor]])
            ->assertRedirect("/dashboard/users/{$user->id}");

        $this->assertRoleChecklist($user, [$auditor], [$clerk]);

        $this->actingAs($this->admin)->get('/dashboard/activity')
            ->assertSee('Roles changed')
            ->assertSee('Roles Added: Auditor, Payroll clerk')
            ->assertSee('Roles Removed: Payroll clerk');
        $this->assertDatabaseCount('activity_log', 4);
    }

    public function test_the_user_is_emailed_with_the_roles_they_now_hold(): void
    {
        $user = $this->userIn('approved');
        $clerk = $this->createRole('Payroll clerk');
        $auditor = $this->createRole('Auditor');

        $this->actingAs($this->admin)->put("/dashboard/users/{$user->id}/roles", ['roles' => [$clerk, $auditor]]);
        Notification::assertSentTo($user, UserRolesChanged::class,
            fn ($notification) => str_contains(implode(' ', $notification->toMail($user)->introLines), 'Auditor, Payroll clerk'));

        $this->actingAs($this->admin)->put("/dashboard/users/{$user->id}/roles", ['roles' => []]);
        Notification::assertSentTo($user, UserRolesChanged::class,
            fn ($notification) => str_contains(implode(' ', $notification->toMail($user)->introLines), 'no longer hold any Roles'));
        Notification::assertSentToTimes($user, UserRolesChanged::class, 2);
    }

    public function test_saving_the_same_roles_sends_nothing_and_logs_nothing(): void
    {
        $user = $this->userIn('approved');
        $clerk = $this->createRole('Payroll clerk');
        $this->actingAs($this->admin)->put("/dashboard/users/{$user->id}/roles", ['roles' => [$clerk]]);

        $this->actingAs($this->admin)->put("/dashboard/users/{$user->id}/roles", ['roles' => [$clerk]])
            ->assertRedirect("/dashboard/users/{$user->id}");

        Notification::assertSentToTimes($user, UserRolesChanged::class, 1);
        $this->assertDatabaseCount('activity_log', 2);
    }

    public function test_an_unknown_role_id_is_refused(): void
    {
        $user = $this->userIn('approved');

        $this->actingAs($this->admin)
            ->put("/dashboard/users/{$user->id}/roles", ['roles' => [999]])
            ->assertSessionHasErrors('roles.0');

        Notification::assertNothingSent();
        $this->assertDatabaseCount('activity_log', 0);
    }

    public function test_the_detail_page_shows_effective_permissions_from_every_role(): void
    {
        $user = $this->userIn('approved');
        $edit = $this->createPermission('payroll.edit', 'Edit payroll runs');
        $view = $this->createPermission('payroll.view', 'See payroll runs');
        $this->createPermission('reports.view', 'See reports');
        $clerk = $this->createRole('Payroll clerk', [$edit, $view]);
        $auditor = $this->createRole('Auditor', [$view]);

        $this->actingAs($this->admin)->get("/dashboard/users/{$user->id}")
            ->assertSee('Effective Permissions')
            ->assertSee('No Permissions yet');

        $this->actingAs($this->admin)->put("/dashboard/users/{$user->id}/roles", ['roles' => [$clerk, $auditor]]);

        $this->actingAs($this->admin)->get("/dashboard/users/{$user->id}")
            ->assertSeeInOrder(['Effective Permissions', 'payroll.edit', 'Edit payroll runs', 'Payroll clerk', 'payroll.view', 'Auditor, Payroll clerk'])
            ->assertDontSee('reports.view');
    }

    public function test_a_platform_admin_is_shown_holding_every_permission(): void
    {
        $this->actingAs($this->admin)->get("/dashboard/users/{$this->admin->id}")
            ->assertSee('Effective Permissions')
            ->assertSee('Every Permission, as a Platform Admin');
    }

    public function test_the_users_list_can_be_filtered_by_role(): void
    {
        $clerk = $this->createRole('Payroll clerk');
        $auditor = $this->createRole('Auditor');
        $jane = $this->userIn('approved', ['name' => 'Jane Doe']);
        $raj = $this->userIn('approved', ['name' => 'Raj Patel']);
        $this->userIn('approved', ['name' => 'Lin Wu']);
        $this->actingAs($this->admin)->put("/dashboard/users/{$jane->id}/roles", ['roles' => [$clerk]]);
        $this->actingAs($this->admin)->put("/dashboard/users/{$raj->id}/roles", ['roles' => [$auditor, $clerk]]);

        $this->actingAs($this->admin)->get("/dashboard/users?role={$clerk}")
            ->assertOk()
            ->assertSee('Jane Doe')
            ->assertSee('Raj Patel')
            ->assertDontSee('Lin Wu')
            ->assertDontSee('Ada Admin');

        $this->actingAs($this->admin)->get("/dashboard/users?role={$auditor}")
            ->assertSee('Raj Patel')
            ->assertDontSee('Jane Doe');

        $this->actingAs($this->admin)->get('/dashboard/users')
            ->assertSee('Lin Wu')
            ->assertSee('<option value="'.$auditor.'"', false);
    }

    public function test_roles_can_be_assigned_while_approving_a_signup_in_one_email(): void
    {
        $signup = $this->userIn('pending', ['name' => 'Jane Doe']);
        $clerk = $this->createRole('Payroll clerk');
        $this->createRole('Auditor');

        $this->actingAs($this->admin)->get("/dashboard/signups/{$signup->id}")
            ->assertSee('name="roles[]" value="'.$clerk.'"', false);

        $this->actingAs($this->admin)
            ->post("/dashboard/signups/{$signup->id}/approve", ['roles' => [$clerk]])
            ->assertRedirect('/dashboard/signups');

        $this->assertSame('approved', $signup->fresh()->status->value);
        $this->assertRoleChecklist($signup, [$clerk], []);
        Notification::assertSentTo($signup, SignupApproved::class,
            fn ($notification) => str_contains(implode(' ', $notification->toMail($signup)->introLines), 'Payroll clerk'));
        Notification::assertNotSentTo($signup, UserRolesChanged::class);
        $entries = DB::table('activity_log')->where('subject_type', 'user')->where('subject_id', $signup->id)->get();
        $this->assertCount(1, $entries);
        $this->assertSame('user.approved', $entries[0]->action);
        $this->assertSame(['roles' => ['Payroll clerk']], json_decode($entries[0]->details, true));
    }

    public function test_approving_without_roles_still_works_and_logs_no_role_change(): void
    {
        $signup = $this->userIn('pending');

        $this->actingAs($this->admin)->post("/dashboard/signups/{$signup->id}/approve")
            ->assertRedirect('/dashboard/signups');

        $this->assertSame('approved', $signup->fresh()->status->value);
        $this->assertDatabaseMissing('activity_log', ['action' => 'user.roles_changed']);
    }

    public function test_approving_with_an_unknown_role_is_refused_and_leaves_the_signup_pending(): void
    {
        $signup = $this->userIn('pending');

        $this->actingAs($this->admin)->post("/dashboard/signups/{$signup->id}/approve", ['roles' => [999]])
            ->assertSessionHasErrors('roles.0');

        $this->assertSame('pending', $signup->fresh()->status->value);
    }

    public function test_an_approved_user_who_is_not_a_platform_admin_cannot_assign_roles(): void
    {
        $user = $this->userIn('approved');
        $role = $this->createRole('Payroll clerk');

        $this->actingAs($user)->put("/dashboard/users/{$user->id}/roles", ['roles' => [$role]])->assertForbidden();

        $this->assertDatabaseMissing('activity_log', ['action' => 'user.roles_changed']);
    }
}
