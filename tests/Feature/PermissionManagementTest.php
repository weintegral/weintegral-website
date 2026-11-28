<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\EnablesTwoFactor;
use Tests\TestCase;

/**
 * Platform Admins create Permissions, edit their descriptions and delete the
 * ones code doesn't check. Keys are lowercase dotted, unique and locked.
 */
class PermissionManagementTest extends TestCase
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

    public function test_a_platform_admin_creates_a_permission_and_sees_it_listed(): void
    {
        $admin = $this->platformAdmin(['name' => 'Ada Admin']);

        $this->actingAs($admin)
            ->post('/dashboard/permissions', ['key' => 'payroll.edit', 'description' => 'Edit payroll runs'])
            ->assertRedirect('/dashboard/permissions');

        $this->actingAs($admin)->get('/dashboard/permissions')
            ->assertOk()
            ->assertSee('payroll.edit')
            ->assertSee('Edit payroll runs');

        $this->assertDatabaseHas('activity_log', [
            'actor_name' => 'Ada Admin',
            'action' => 'permission.created',
            'subject_type' => 'permission',
            'subject_name' => 'payroll.edit',
        ]);
    }

    private function createPermission(User $admin, string $key, string $description = 'Something'): void
    {
        $this->actingAs($admin)
            ->post('/dashboard/permissions', ['key' => $key, 'description' => $description])
            ->assertSessionHasNoErrors();
    }

    /**
     * The id in the Permission's edit link on the list page.
     */
    private function permissionId(string $key): int
    {
        $html = $this->actingAs($this->platformAdmin())->get('/dashboard/permissions')->getContent();
        $this->assertMatchesRegularExpression('#'.preg_quote($key, '#').'.*?permissions\\\\?/(\d+)#s', $html);
        preg_match('#'.preg_quote($key, '#').'.*?permissions\\\\?/(\d+)#s', $html, $match);

        return (int) $match[1];
    }

    public static function badKeys(): array
    {
        return [
            'uppercase' => ['Payroll.edit'],
            'no dot' => ['payroll'],
            'spaces' => ['payroll edit'],
            'leading dot' => ['.payroll.edit'],
            'trailing dot' => ['payroll.edit.'],
            'double dot' => ['payroll..edit'],
            'hyphen' => ['payroll.edit-runs'],
            'empty' => [''],
        ];
    }

    #[DataProvider('badKeys')]
    public function test_a_key_that_is_not_lowercase_dotted_segments_is_refused(string $key): void
    {
        $this->actingAs($this->platformAdmin())
            ->from('/dashboard/permissions')
            ->post('/dashboard/permissions', ['key' => $key, 'description' => 'Edit payroll'])
            ->assertRedirect('/dashboard/permissions')
            ->assertSessionHasErrors('key');

        $this->assertDatabaseCount('permissions', 0);
        $this->assertDatabaseCount('activity_log', 0);
    }

    public function test_keys_with_more_segments_digits_and_underscores_are_accepted(): void
    {
        $admin = $this->platformAdmin();

        $this->createPermission($admin, 'reports.view_all');
        $this->createPermission($admin, 'payroll.runs.edit2');

        $this->actingAs($admin)->get('/dashboard/permissions')
            ->assertSee('reports.view_all')
            ->assertSee('payroll.runs.edit2');
    }

    public function test_a_duplicate_key_is_refused(): void
    {
        $admin = $this->platformAdmin();
        $this->createPermission($admin, 'payroll.edit', 'First');

        $this->actingAs($admin)
            ->post('/dashboard/permissions', ['key' => 'payroll.edit', 'description' => 'Second'])
            ->assertSessionHasErrors('key');

        $this->assertDatabaseCount('permissions', 1);
        $this->assertDatabaseHas('permissions', ['key' => 'payroll.edit', 'description' => 'First']);
    }

    public function test_a_description_is_required(): void
    {
        $this->actingAs($this->platformAdmin())
            ->post('/dashboard/permissions', ['key' => 'payroll.edit', 'description' => ''])
            ->assertSessionHasErrors('description');

        $this->assertDatabaseCount('permissions', 0);
    }

    public function test_the_description_can_be_edited_but_the_key_cannot(): void
    {
        $admin = $this->platformAdmin(['name' => 'Ada Admin']);
        $this->createPermission($admin, 'payroll.edit', 'Edit payroll');
        $id = $this->permissionId('payroll.edit');

        $this->actingAs($admin)
            ->put("/dashboard/permissions/{$id}", ['key' => 'payroll.delete', 'description' => 'Edit payroll runs'])
            ->assertRedirect("/dashboard/permissions/{$id}");

        $this->actingAs($admin)->get("/dashboard/permissions/{$id}")
            ->assertOk()
            ->assertSee('payroll.edit')
            ->assertDontSee('payroll.delete')
            ->assertSee('Edit payroll runs');

        $this->assertDatabaseHas('activity_log', [
            'actor_name' => 'Ada Admin',
            'action' => 'permission.updated',
            'subject_type' => 'permission',
            'subject_id' => $id,
            'subject_name' => 'payroll.edit',
        ]);
    }

    public function test_the_edit_page_has_no_key_field(): void
    {
        $admin = $this->platformAdmin();
        $this->createPermission($admin, 'payroll.edit');
        $id = $this->permissionId('payroll.edit');

        $this->actingAs($admin)->get("/dashboard/permissions/{$id}")
            ->assertOk()
            ->assertDontSee('name="key"', false)
            ->assertSee('name="description"', false);
    }

    public function test_a_permission_whose_key_is_on_the_in_use_list_shows_in_use_and_cannot_be_deleted(): void
    {
        config(['permissions.in_use' => ['payroll.edit']]);
        $admin = $this->platformAdmin();
        $this->createPermission($admin, 'payroll.edit');
        $this->createPermission($admin, 'reports.view');
        $id = $this->permissionId('payroll.edit');

        $this->actingAs($admin)->get('/dashboard/permissions')
            ->assertSeeInOrder(['payroll.edit', 'In use', 'reports.view', 'Not in use']);

        $this->actingAs($admin)->get("/dashboard/permissions/{$id}")
            ->assertSee("can't be deleted", false)
            ->assertDontSee('Yes, delete Permission');

        $this->actingAs($admin)
            ->from("/dashboard/permissions/{$id}")
            ->delete("/dashboard/permissions/{$id}")
            ->assertRedirect("/dashboard/permissions/{$id}")
            ->assertSessionHasErrors('access');

        $this->actingAs($admin)->get('/dashboard/permissions')->assertSee('payroll.edit');
        $this->assertDatabaseMissing('activity_log', ['action' => 'permission.deleted']);
    }

    public function test_a_permission_not_in_use_can_be_deleted(): void
    {
        $admin = $this->platformAdmin(['name' => 'Ada Admin']);
        $this->createPermission($admin, 'payroll.edit');
        $id = $this->permissionId('payroll.edit');

        $this->actingAs($admin)->get("/dashboard/permissions/{$id}")->assertSee('Yes, delete Permission');

        $this->actingAs($admin)
            ->delete("/dashboard/permissions/{$id}")
            ->assertRedirect('/dashboard/permissions');

        $this->actingAs($admin)->get('/dashboard/permissions')
            ->assertSee('There are no Permissions yet.');
        $this->actingAs($admin)->get("/dashboard/permissions/{$id}")->assertNotFound();

        $this->assertDatabaseHas('activity_log', [
            'actor_name' => 'Ada Admin',
            'action' => 'permission.deleted',
            'subject_type' => 'permission',
            'subject_id' => $id,
            'subject_name' => 'payroll.edit',
        ]);
    }

    public function test_a_fresh_install_has_no_permissions_and_no_key_is_in_use(): void
    {
        $this->seed();

        $this->assertDatabaseCount('permissions', 0);
        $this->assertSame([], config('permissions.in_use'));
        $this->actingAs($this->platformAdmin())->get('/dashboard/permissions')
            ->assertOk()
            ->assertSee('There are no Permissions yet.');
    }

    public static function permissionRoutes(): array
    {
        return [
            'list' => ['get', '/dashboard/permissions'],
            'create' => ['post', '/dashboard/permissions'],
            'edit page' => ['get', '/dashboard/permissions/{id}'],
            'update' => ['put', '/dashboard/permissions/{id}'],
            'delete' => ['delete', '/dashboard/permissions/{id}'],
        ];
    }

    #[DataProvider('permissionRoutes')]
    public function test_an_approved_user_who_is_not_a_platform_admin_is_forbidden(string $method, string $uri): void
    {
        $admin = $this->platformAdmin();
        $this->createPermission($admin, 'payroll.edit', 'Edit payroll');
        $id = $this->permissionId('payroll.edit');
        $user = User::factory()->create();
        $user->forceFill(['status' => 'approved'])->save();

        $this->actingAs($user)
            ->{$method}(str_replace('{id}', $id, $uri), ['key' => 'reports.view', 'description' => 'Changed'])
            ->assertForbidden();

        $this->actingAs($admin)->get('/dashboard/permissions')
            ->assertSee('Edit payroll')
            ->assertDontSee('reports.view');
    }
}
