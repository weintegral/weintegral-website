<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\EnablesTwoFactor;
use Tests\TestCase;

/**
 * Platform Admins create, rename and delete Roles, set their "requires 2FA"
 * flag and grant or revoke Permissions from a checklist. Each Role shows who
 * holds it.
 */
class RoleManagementTest extends TestCase
{
    use EnablesTwoFactor;
    use RefreshDatabase;

    private function platformAdmin(array $attributes = []): User
    {
        $admin = User::factory()->create($attributes);
        $admin->forceFill(['status' => 'approved', 'is_platform_admin' => true])->save();
        $this->enableTwoFactor($admin);

        return $admin;
    }

    public function test_a_platform_admin_creates_a_role_and_sees_it_listed(): void
    {
        $admin = $this->platformAdmin(['name' => 'Ada Admin']);

        $this->actingAs($admin)
            ->post('/dashboard/roles', ['name' => 'Payroll clerk', 'description' => 'Runs payroll'])
            ->assertRedirect('/dashboard/roles');

        $this->actingAs($admin)->get('/dashboard/roles')
            ->assertOk()
            ->assertSee('Payroll clerk')
            ->assertSee('Runs payroll');

        $this->assertDatabaseHas('activity_log', [
            'actor_name' => 'Ada Admin',
            'action' => 'role.created',
            'subject_type' => 'role',
            'subject_name' => 'Payroll clerk',
        ]);
    }

    private function createRole(User $admin, string $name, string $description = 'Something'): int
    {
        $this->actingAs($admin)
            ->followingRedirects()->post('/dashboard/roles', ['name' => $name, 'description' => $description])
            ->assertSessionHasNoErrors();

        return $this->roleId($name);
    }

    /**
     * The id in the Role's edit link on the list page.
     */
    private function roleId(string $name): int
    {
        $html = $this->actingAs($this->platformAdmin())->get('/dashboard/roles')->getContent();
        $pattern = '#'.preg_quote($name, '#').'.*?roles\\\\?/(\d+)#s';
        $this->assertMatchesRegularExpression($pattern, $html);
        preg_match($pattern, $html, $match);

        return (int) $match[1];
    }

    public function test_a_duplicate_role_name_is_refused(): void
    {
        $admin = $this->platformAdmin();
        $this->createRole($admin, 'Payroll clerk', 'First');

        $this->actingAs($admin)
            ->post('/dashboard/roles', ['name' => 'Payroll clerk', 'description' => 'Second'])
            ->assertSessionHasErrors('name');

        $this->assertDatabaseCount('roles', 1);
        $this->assertDatabaseCount('activity_log', 1);
    }

    public function test_a_name_and_description_are_required(): void
    {
        $this->actingAs($this->platformAdmin())
            ->post('/dashboard/roles', ['name' => '', 'description' => ''])
            ->assertSessionHasErrors(['name', 'description']);

        $this->assertDatabaseCount('roles', 0);
    }

    public function test_a_role_can_be_renamed_and_its_description_edited(): void
    {
        $admin = $this->platformAdmin(['name' => 'Ada Admin']);
        $id = $this->createRole($admin, 'Payroll clerk', 'Runs payroll');

        $this->actingAs($admin)
            ->put("/dashboard/roles/{$id}", ['name' => 'Payroll lead', 'description' => 'Runs and signs off payroll'])
            ->assertRedirect("/dashboard/roles/{$id}");

        $this->actingAs($admin)->get("/dashboard/roles/{$id}")
            ->assertOk()
            ->assertSee('Payroll lead')
            ->assertSee('Runs and signs off payroll');
        $this->actingAs($admin)->get('/dashboard/roles')->assertDontSee('Payroll clerk');

        $this->assertDatabaseHas('activity_log', [
            'actor_name' => 'Ada Admin',
            'action' => 'role.updated',
            'subject_type' => 'role',
            'subject_id' => $id,
            'subject_name' => 'Payroll lead',
        ]);
    }

    public function test_renaming_a_role_to_another_roles_name_is_refused_but_keeping_its_own_name_is_fine(): void
    {
        $admin = $this->platformAdmin();
        $this->createRole($admin, 'Payroll clerk');
        $id = $this->createRole($admin, 'Auditor');

        $this->actingAs($admin)
            ->put("/dashboard/roles/{$id}", ['name' => 'Payroll clerk', 'description' => 'Something'])
            ->assertSessionHasErrors('name');

        $this->actingAs($admin)
            ->put("/dashboard/roles/{$id}", ['name' => 'Auditor', 'description' => 'Reads the books'])
            ->assertSessionHasNoErrors();

        $this->actingAs($admin)->get("/dashboard/roles/{$id}")->assertSee('Reads the books');
    }

    public function test_saving_a_role_unchanged_writes_no_log_entry(): void
    {
        $admin = $this->platformAdmin();
        $id = $this->createRole($admin, 'Auditor', 'Reads the books');

        $this->actingAs($admin)
            ->put("/dashboard/roles/{$id}", ['name' => 'Auditor', 'description' => 'Reads the books'])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('activity_log', ['action' => 'role.updated']);
    }

    public function test_the_requires_2fa_flag_can_be_set_and_cleared(): void
    {
        $admin = $this->platformAdmin(['name' => 'Ada Admin']);
        $id = $this->createRole($admin, 'Payroll clerk', 'Runs payroll');

        $this->actingAs($admin)->get('/dashboard/roles')->assertDontSee('Requires 2FA');

        $this->actingAs($admin)
            ->put("/dashboard/roles/{$id}", ['name' => 'Payroll clerk', 'description' => 'Runs payroll', 'requires_two_factor' => '1'])
            ->assertSessionHasNoErrors();

        $this->actingAs($admin)->get('/dashboard/roles')->assertSee('Requires 2FA');
        $this->actingAs($admin)->get("/dashboard/roles/{$id}")
            ->assertSee('name="requires_two_factor" value="1" checked', false);
        $this->assertDatabaseHas('activity_log', ['action' => 'role.two_factor_required', 'subject_id' => $id]);

        $this->actingAs($admin)
            ->put("/dashboard/roles/{$id}", ['name' => 'Payroll clerk', 'description' => 'Runs payroll'])
            ->assertSessionHasNoErrors();

        $this->actingAs($admin)->get('/dashboard/roles')->assertDontSee('Requires 2FA');
        $this->assertDatabaseHas('activity_log', ['action' => 'role.two_factor_not_required', 'subject_id' => $id]);
        $this->assertDatabaseMissing('activity_log', ['action' => 'role.updated']);
    }

    public function test_saving_a_roles_details_and_its_2fa_flag_together_writes_one_entry(): void
    {
        $admin = $this->platformAdmin();
        $id = $this->createRole($admin, 'Payroll clerk', 'Runs payroll');
        $before = DB::table('activity_log')->count();

        $this->actingAs($admin)
            ->put("/dashboard/roles/{$id}", ['name' => 'Payroll lead', 'description' => 'Runs payroll', 'requires_two_factor' => '1'])
            ->assertSessionHasNoErrors();

        $this->assertSame($before + 1, DB::table('activity_log')->count());
        $this->assertSame([
            'name' => ['from' => 'Payroll clerk', 'to' => 'Payroll lead'],
            'requires_two_factor' => ['from' => false, 'to' => true],
        ], $this->latestLogEntry('role.updated'));
        $this->assertDatabaseMissing('activity_log', ['action' => 'role.two_factor_required']);
    }

    private function createPermission(User $admin, string $key): int
    {
        $this->actingAs($admin)
            ->followingRedirects()->post('/dashboard/permissions', ['key' => $key, 'description' => "Allows {$key}"])
            ->assertSessionHasNoErrors();

        $html = $this->actingAs($admin)->get('/dashboard/permissions')->getContent();
        preg_match('#'.preg_quote($key, '#').'.*?permissions\\\\?/(\d+)#s', $html, $match);

        return (int) $match[1];
    }

    /**
     * Whether the Role's checklist shows the Permission's box ticked.
     */
    private function assertChecklist(User $admin, int $roleId, array $ticked, array $unticked): void
    {
        $html = $this->actingAs($admin)->get("/dashboard/roles/{$roleId}")->assertOk()->getContent();
        foreach ($ticked as $id) {
            $this->assertMatchesRegularExpression('#name="permissions\[\]" value="'.$id.'" checked#', $html);
        }
        foreach ($unticked as $id) {
            $this->assertMatchesRegularExpression('#name="permissions\[\]" value="'.$id.'"(?! checked)#', $html);
        }
    }

    public function test_permissions_are_granted_and_revoked_from_the_checklist(): void
    {
        $admin = $this->platformAdmin(['name' => 'Ada Admin']);
        $edit = $this->createPermission($admin, 'payroll.edit');
        $view = $this->createPermission($admin, 'payroll.view');
        $reports = $this->createPermission($admin, 'reports.view');
        $id = $this->createRole($admin, 'Payroll clerk');

        $this->assertChecklist($admin, $id, [], [$edit, $view, $reports]);

        $this->actingAs($admin)
            ->put("/dashboard/roles/{$id}/permissions", ['permissions' => [$edit, $view]])
            ->assertRedirect("/dashboard/roles/{$id}");

        $this->assertChecklist($admin, $id, [$edit, $view], [$reports]);
        $granted = $this->latestLogEntry('role.permissions_changed');
        $this->assertSame(['payroll.edit', 'payroll.view'], $granted['permissions_granted']);
        $this->assertArrayNotHasKey('permissions_revoked', $granted);

        $this->actingAs($admin)
            ->put("/dashboard/roles/{$id}/permissions", ['permissions' => [$view, $reports]])
            ->assertRedirect("/dashboard/roles/{$id}");

        $this->assertChecklist($admin, $id, [$view, $reports], [$edit]);
        $changed = $this->latestLogEntry('role.permissions_changed');
        $this->assertSame(['reports.view'], $changed['permissions_granted']);
        $this->assertSame(['payroll.edit'], $changed['permissions_revoked']);

        $this->actingAs($admin)
            ->put("/dashboard/roles/{$id}/permissions", [])
            ->assertRedirect("/dashboard/roles/{$id}");

        $this->assertChecklist($admin, $id, [], [$edit, $view, $reports]);
        $this->assertSame(['payroll.view', 'reports.view'], $this->latestLogEntry('role.permissions_changed')['permissions_revoked']);

        $this->assertDatabaseHas('activity_log', [
            'actor_name' => 'Ada Admin',
            'action' => 'role.permissions_changed',
            'subject_type' => 'role',
            'subject_id' => $id,
            'subject_name' => 'Payroll clerk',
        ]);
    }

    /**
     * The details of the newest activity log entry with this action, as shown in the activity log.
     */
    private function latestLogEntry(string $action): array
    {
        $entry = DB::table('activity_log')->where('action', $action)->orderByDesc('id')->first();
        $this->assertNotNull($entry, "No {$action} entry");

        return json_decode($entry->details, true);
    }

    public function test_saving_the_checklist_unchanged_writes_no_log_entry(): void
    {
        $admin = $this->platformAdmin();
        $edit = $this->createPermission($admin, 'payroll.edit');
        $id = $this->createRole($admin, 'Payroll clerk');
        $this->actingAs($admin)->put("/dashboard/roles/{$id}/permissions", ['permissions' => [$edit]]);

        $this->actingAs($admin)
            ->put("/dashboard/roles/{$id}/permissions", ['permissions' => [$edit]])
            ->assertSessionHasNoErrors();

        $this->assertSame(1, DB::table('activity_log')->where('action', 'role.permissions_changed')->count());
    }

    public function test_an_unknown_permission_id_is_refused(): void
    {
        $admin = $this->platformAdmin();
        $id = $this->createRole($admin, 'Payroll clerk');

        $this->actingAs($admin)
            ->put("/dashboard/roles/{$id}/permissions", ['permissions' => [999]])
            ->assertSessionHasErrors('permissions.0');

        $this->assertDatabaseMissing('activity_log', ['action' => 'role.permissions_changed']);
    }

    public function test_deleting_a_permission_takes_it_off_every_role(): void
    {
        $admin = $this->platformAdmin();
        $edit = $this->createPermission($admin, 'payroll.edit');
        $view = $this->createPermission($admin, 'payroll.view');
        $id = $this->createRole($admin, 'Payroll clerk');
        $this->actingAs($admin)->put("/dashboard/roles/{$id}/permissions", ['permissions' => [$edit, $view]]);

        $this->actingAs($admin)->followingRedirects()->delete("/dashboard/permissions/{$edit}")->assertOk();

        $this->actingAs($admin)->get("/dashboard/roles/{$id}")
            ->assertDontSee('payroll.edit')
            ->assertSee('payroll.view');
        $this->assertChecklist($admin, $id, [$view], []);
    }

    /**
     * Role assignment is ticket #76; until then tests give Users Roles directly.
     */
    private function holder(string $name, string $email, int $roleId): User
    {
        $user = User::factory()->create(['name' => $name, 'email' => $email]);
        $user->forceFill(['status' => 'approved'])->save();
        DB::table('role_user')->insert(['role_id' => $roleId, 'user_id' => $user->id]);

        return $user;
    }

    public function test_the_role_shows_how_many_users_hold_it_and_who(): void
    {
        $admin = $this->platformAdmin();
        $clerk = $this->createRole($admin, 'Payroll clerk');
        $auditor = $this->createRole($admin, 'Auditor');
        $this->holder('Grace Hopper', 'grace@example.com', $clerk);
        $this->holder('Alan Turing', 'alan@example.com', $clerk);
        $this->holder('Edsger Dijkstra', 'edsger@example.com', $auditor);

        $this->actingAs($admin)->get('/dashboard/roles')
            ->assertSeeInOrder(['Auditor', '1', 'Payroll clerk', '2']);

        $this->actingAs($admin)->get("/dashboard/roles/{$clerk}")
            ->assertOk()
            ->assertSee('2 Users hold this Role')
            ->assertSeeInOrder(['Alan Turing', 'alan@example.com', 'Grace Hopper', 'grace@example.com'])
            ->assertDontSee('Edsger Dijkstra');

        $this->actingAs($admin)->get("/dashboard/roles/{$auditor}")
            ->assertSee('1 User holds this Role');
    }

    public function test_a_role_nobody_holds_says_so(): void
    {
        $admin = $this->platformAdmin();
        $id = $this->createRole($admin, 'Payroll clerk');

        $this->actingAs($admin)->get("/dashboard/roles/{$id}")
            ->assertSee('No Users hold this Role.');
    }

    public function test_deleting_a_role_warns_how_many_users_hold_it_and_takes_it_from_them(): void
    {
        $admin = $this->platformAdmin(['name' => 'Ada Admin']);
        $edit = $this->createPermission($admin, 'payroll.edit');
        $id = $this->createRole($admin, 'Payroll clerk');
        $this->actingAs($admin)->put("/dashboard/roles/{$id}/permissions", ['permissions' => [$edit]]);
        $this->holder('Grace Hopper', 'grace@example.com', $id);
        $this->holder('Alan Turing', 'alan@example.com', $id);

        $this->actingAs($admin)->get("/dashboard/roles/{$id}")
            ->assertSee('2 Users will lose it')
            ->assertSee('Yes, delete Role');

        $this->actingAs($admin)
            ->delete("/dashboard/roles/{$id}")
            ->assertRedirect('/dashboard/roles');

        $this->actingAs($admin)->get('/dashboard/roles')->assertSee('There are no Roles yet.');
        $this->actingAs($admin)->get("/dashboard/roles/{$id}")->assertNotFound();
        $this->assertDatabaseCount('role_user', 0);
        $this->assertDatabaseCount('permission_role', 0);
        $this->actingAs($admin)->get('/dashboard/permissions')->assertSee('payroll.edit');

        $this->assertDatabaseHas('activity_log', [
            'actor_name' => 'Ada Admin',
            'action' => 'role.deleted',
            'subject_type' => 'role',
            'subject_id' => $id,
            'subject_name' => 'Payroll clerk',
        ]);
        $this->assertSame(2, $this->latestLogEntry('role.deleted')['users_affected']);
    }

    public function test_a_fresh_install_has_no_roles(): void
    {
        $this->seed();

        $this->assertDatabaseCount('roles', 0);
        $this->actingAs($this->platformAdmin())->get('/dashboard/roles')
            ->assertOk()
            ->assertSee('There are no Roles yet.');
    }

    public function test_roles_are_in_the_admin_navigation(): void
    {
        $admin = $this->platformAdmin();

        $this->actingAs($admin)->get('/dashboard')->assertSee('/dashboard/roles', false);
        $this->actingAs($admin)->get('/dashboard/permissions')->assertSee('/dashboard/roles', false);
    }

    public static function roleRoutes(): array
    {
        return [
            'list' => ['get', '/dashboard/roles'],
            'create' => ['post', '/dashboard/roles'],
            'edit page' => ['get', '/dashboard/roles/{id}'],
            'update' => ['put', '/dashboard/roles/{id}'],
            'permissions' => ['put', '/dashboard/roles/{id}/permissions'],
            'delete' => ['delete', '/dashboard/roles/{id}'],
        ];
    }

    #[DataProvider('roleRoutes')]
    public function test_an_approved_user_who_is_not_a_platform_admin_is_forbidden(string $method, string $uri): void
    {
        $admin = $this->platformAdmin();
        $id = $this->createRole($admin, 'Payroll clerk', 'Runs payroll');
        $user = User::factory()->create();
        $user->forceFill(['status' => 'approved'])->save();

        $this->actingAs($user)
            ->{$method}(str_replace('{id}', $id, $uri), ['name' => 'Hacked', 'description' => 'Changed', 'permissions' => []])
            ->assertForbidden();

        $this->actingAs($admin)->get('/dashboard/roles')
            ->assertSee('Runs payroll')
            ->assertDontSee('Hacked');
    }
}
