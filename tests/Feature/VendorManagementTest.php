<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\EnablesTwoFactor;
use Tests\TestCase;

/**
 * The Vendors page: a Platform Admin, or a User whose Role holds
 * workbook.manage, lists, adds and renames Vendors. Permissions are set up
 * the way a Platform Admin would, over HTTP.
 */
class VendorManagementTest extends TestCase
{
    use EnablesTwoFactor;
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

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

    public function test_a_platform_admin_adds_a_vendor(): void
    {
        $this->actingAs($this->admin)->get('/dashboard/vendors')
            ->assertOk()
            ->assertSee('There are no Vendors yet.');

        $this->actingAs($this->admin)
            ->post('/dashboard/vendors', ['name' => 'Acme Corp'])
            ->assertRedirect('/dashboard/vendors');

        $this->actingAs($this->admin)->get('/dashboard/vendors')
            ->assertSee('Acme Corp')
            ->assertDontSee('There are no Vendors yet.');
    }

    public function test_a_platform_admin_renames_a_vendor(): void
    {
        $id = $this->addVendor($this->admin, 'Acme Crop');

        $this->actingAs($this->admin)->get("/dashboard/vendors/{$id}")
            ->assertOk()
            ->assertSee('value="Acme Crop"', false);

        $this->actingAs($this->admin)
            ->put("/dashboard/vendors/{$id}", ['name' => 'Acme Corp'])
            ->assertRedirect('/dashboard/vendors')
            ->assertSessionHasNoErrors();

        $this->actingAs($this->admin)->get('/dashboard/vendors')
            ->assertSee('Vendor Acme Corp is saved.')
            ->assertSee('Acme Corp')
            ->assertDontSee('Acme Crop');
    }

    public function test_a_duplicate_vendor_name_is_rejected_when_adding(): void
    {
        $this->addVendor($this->admin, 'Acme Corp');

        $this->actingAs($this->admin)
            ->from('/dashboard/vendors')
            ->post('/dashboard/vendors', ['name' => 'Acme Corp'])
            ->assertRedirect('/dashboard/vendors')
            ->assertSessionHasErrors(['name' => 'A Vendor with this name already exists.']);

        $this->assertDatabaseCount('vendors', 1);
        $this->assertDatabaseCount('activity_log', 1);
    }

    public function test_a_duplicate_vendor_name_is_rejected_when_renaming(): void
    {
        $this->addVendor($this->admin, 'Acme Corp');
        $globex = $this->addVendor($this->admin, 'Globex');

        $this->actingAs($this->admin)
            ->from("/dashboard/vendors/{$globex}")
            ->put("/dashboard/vendors/{$globex}", ['name' => 'Acme Corp'])
            ->assertRedirect("/dashboard/vendors/{$globex}")
            ->assertSessionHasErrors(['name' => 'A Vendor with this name already exists.']);

        $this->actingAs($this->admin)->get('/dashboard/vendors')->assertSee('Globex');
    }

    public function test_keeping_a_vendors_own_name_is_not_a_duplicate_and_logs_nothing(): void
    {
        $id = $this->addVendor($this->admin, 'Acme Corp');

        $this->actingAs($this->admin)
            ->put("/dashboard/vendors/{$id}", ['name' => 'Acme Corp'])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('activity_log', ['action' => 'vendor.renamed']);
    }

    public function test_each_add_and_rename_writes_one_activity_log_entry(): void
    {
        $id = $this->addVendor($this->admin, 'Acme Crop');
        $this->actingAs($this->admin)->put("/dashboard/vendors/{$id}", ['name' => 'Acme Corp']);

        $this->assertDatabaseCount('activity_log', 2);
        $this->assertDatabaseHas('activity_log', [
            'actor_name' => 'Ada Admin',
            'action' => 'vendor.added',
            'subject_type' => 'vendor',
            'subject_id' => $id,
            'subject_name' => 'Acme Crop',
        ]);
        $this->assertDatabaseHas('activity_log', [
            'actor_name' => 'Ada Admin',
            'action' => 'vendor.renamed',
            'subject_type' => 'vendor',
            'subject_id' => $id,
            'subject_name' => 'Acme Corp',
        ]);

        $this->actingAs($this->admin)->get('/dashboard/activity')
            ->assertSeeInOrder(['Vendor renamed', 'Acme Corp', 'Acme Crop', 'Acme Corp', 'Vendor added', 'Acme Crop']);
    }

    public function test_a_user_with_workbook_manage_adds_and_renames_vendors(): void
    {
        $manager = $this->userWithPermissions(['workbook.manage'], ['name' => 'Mo Manager']);

        $this->actingAs($manager)->get('/dashboard/vendors')->assertOk();
        $id = $this->addVendor($manager, 'Acme Crop');

        $this->actingAs($manager)->get("/dashboard/vendors/{$id}")->assertOk();
        $this->actingAs($manager)
            ->put("/dashboard/vendors/{$id}", ['name' => 'Acme Corp'])
            ->assertRedirect('/dashboard/vendors');

        $this->actingAs($manager)->get('/dashboard/vendors')->assertSee('Acme Corp')->assertDontSee('Acme Crop');
        $this->assertDatabaseHas('activity_log', ['actor_name' => 'Mo Manager', 'action' => 'vendor.added']);
        $this->assertDatabaseHas('activity_log', ['actor_name' => 'Mo Manager', 'action' => 'vendor.renamed']);
    }

    public function test_a_user_with_workbook_manage_does_not_see_the_platform_admin_sections(): void
    {
        $manager = $this->userWithPermissions(['workbook.manage']);

        $this->actingAs($manager)->get('/dashboard/vendors')
            ->assertOk()
            ->assertDontSee(route('admin.users.index'))
            ->assertDontSee(route('admin.roles.index'));
    }

    public function test_a_user_without_workbook_manage_is_forbidden(): void
    {
        $id = $this->addVendor($this->admin, 'Acme Corp');
        $other = $this->userWithPermissions(['workbook.view_own']);
        $nobody = $this->userIn('approved');

        foreach ([$other, $nobody] as $user) {
            $this->actingAs($user)->get('/dashboard/vendors')->assertForbidden();
            $this->actingAs($user)->post('/dashboard/vendors', ['name' => 'Globex'])->assertForbidden();
            $this->actingAs($user)->get("/dashboard/vendors/{$id}")->assertForbidden();
            $this->actingAs($user)->put("/dashboard/vendors/{$id}", ['name' => 'Globex'])->assertForbidden();
        }

        $this->actingAs($this->admin)->get('/dashboard/vendors')->assertSee('Acme Corp')->assertDontSee('Globex');
    }

    public function test_workbook_manage_is_a_permission_key_in_use(): void
    {
        $this->userWithPermissions(['workbook.manage']);

        $this->actingAs($this->admin)->get('/dashboard/permissions')
            ->assertSee('workbook.manage')
            ->assertDontSee('Not in use');
    }

    public function test_the_dashboard_links_to_vendors_for_platform_admins_and_workbook_managers_only(): void
    {
        $manager = $this->userWithPermissions(['workbook.manage']);
        $nobody = $this->userIn('approved');

        $this->actingAs($this->admin)->get('/dashboard')->assertSee(route('workbook.vendors.index'));

        $this->actingAs($manager)->get('/dashboard')
            ->assertSee(route('workbook.vendors.index'))
            ->assertDontSee('No tools are assigned to you yet');

        $this->actingAs($nobody)->get('/dashboard')
            ->assertDontSee(route('workbook.vendors.index'))
            ->assertSee('No tools are assigned to you yet');
    }

    /**
     * An Approved User holding one Role with exactly these Permissions,
     * created and assigned by the Platform Admin over HTTP.
     */
    private function userWithPermissions(array $keys, array $attributes = []): User
    {
        $permissionIds = array_map(fn (string $key) => $this->createPermission($key), $keys);

        $roleName = 'Role for '.implode(' ', $keys);
        $this->actingAs($this->admin)
            ->post('/dashboard/roles', ['name' => $roleName, 'description' => 'Something'])
            ->assertSessionHasNoErrors();
        $html = $this->actingAs($this->admin)->get('/dashboard/roles')->getContent();
        preg_match('#'.preg_quote($roleName, '#').'.*?roles\\\\?/(\d+)#s', $html, $match);
        $roleId = (int) $match[1];

        $this->actingAs($this->admin)
            ->put("/dashboard/roles/{$roleId}/permissions", ['permissions' => $permissionIds])
            ->assertSessionHasNoErrors();

        $user = $this->userIn('approved', $attributes);
        $this->actingAs($this->admin)
            ->put("/dashboard/users/{$user->id}/roles", ['roles' => [$roleId]])
            ->assertSessionHasNoErrors();

        return $user;
    }

    private function createPermission(string $key): int
    {
        $this->actingAs($this->admin)
            ->post('/dashboard/permissions', ['key' => $key, 'description' => "Allows {$key}"])
            ->assertSessionHasNoErrors();

        $html = $this->actingAs($this->admin)->get('/dashboard/permissions')->getContent();
        preg_match('#'.preg_quote($key, '#').'.*?permissions\\\\?/(\d+)#s', $html, $match);

        return (int) $match[1];
    }

    /**
     * Add a Vendor over HTTP as $actor and return its id, scraped from the list.
     */
    private function addVendor(User $actor, string $name): int
    {
        $this->actingAs($actor)
            ->post('/dashboard/vendors', ['name' => $name])
            ->assertSessionHasNoErrors();

        $html = $this->actingAs($actor)->get('/dashboard/vendors')->getContent();
        preg_match('#'.preg_quote(e($name), '#').'</td>.*?vendors/(\d+)#s', $html, $match);

        return (int) $match[1];
    }
}
