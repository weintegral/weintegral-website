<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\EnablesTwoFactor;
use Tests\TestCase;

/**
 * Editing and deleting Workbook entries, and Users' access to the Workbook
 * through the workbook.* Permissions: workbook.manage to add and edit,
 * workbook.delete to delete, workbook.view_revenue to see Margin. Platform
 * Admins can do everything. Everything is set up and observed over HTTP.
 */
class WorkbookEntryAccessTest extends TestCase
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

    public function test_a_platform_admin_edits_an_entry(): void
    {
        $jane = $this->userIn('approved', ['name' => 'Jane Doe']);
        $sam = $this->userIn('approved', ['name' => 'Sam Roe']);
        $acme = $this->addVendor('Acme Corp');
        $globex = $this->addVendor('Globex');
        $entryId = $this->addEntry($jane->id, $acme, '1000.00');

        $this->actingAs($this->admin)->get("/dashboard/workbook/{$entryId}/edit")
            ->assertOk()
            ->assertSee('2026-01-01')
            ->assertSee('2026-01-31')
            ->assertSee('$1,000.00');

        $this->actingAs($this->admin)
            ->put("/dashboard/workbook/{$entryId}", $this->entryInput($sam->id, $globex, [
                'start_date' => '2026-02-01',
                'end_date' => '2026-02-28',
                'vendor_amount' => '500.00',
            ]))
            ->assertRedirect('/dashboard/workbook')
            ->assertSessionHasNoErrors();

        $this->actingAs($this->admin)->get('/dashboard/workbook')
            ->assertSee('Workbook entry for Sam Roe is saved.')
            ->assertSeeInOrder(['2026-02-01', '2026-02-28', 'Globex', 'Sam Roe', '$500.00', '$100.00', '$400.00'])
            ->assertDontSee('Acme Corp</td>', false);
    }

    public function test_an_edit_writes_one_activity_log_entry_and_an_unchanged_save_writes_none(): void
    {
        $jane = $this->userIn('approved', ['name' => 'Jane Doe']);
        $acme = $this->addVendor('Acme Corp');
        $entryId = $this->addEntry($jane->id, $acme, '1000.00');

        $this->actingAs($this->admin)
            ->put("/dashboard/workbook/{$entryId}", $this->entryInput($jane->id, $acme))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseCount('activity_log', 2); // the Vendor, then the entry

        $this->actingAs($this->admin)
            ->put("/dashboard/workbook/{$entryId}", $this->entryInput($jane->id, $acme, ['end_date' => '2026-02-15', 'vendor_amount' => '1,250']))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('activity_log', 3);
        $this->actingAs($this->admin)->get('/dashboard/activity')
            ->assertSeeInOrder([
                'Ada Admin',
                'Workbook entry edited',
                'Jane Doe / Acme Corp, 2026-01-01 to 2026-02-15',
                '2026-01-31',
                '2026-02-15',
                '$1,000.00',
                '$1,250.00',
            ]);
    }

    public function test_changing_the_consultant_to_another_user_with_the_same_name_is_saved_and_logged(): void
    {
        $firstJane = $this->userIn('approved', ['name' => 'Jane Doe']);
        $secondJane = $this->userIn('approved', ['name' => 'Jane Doe']);
        $acme = $this->addVendor('Acme Corp');
        $entryId = $this->addEntry($firstJane->id, $acme, '1000.00');

        $this->actingAs($this->admin)
            ->put("/dashboard/workbook/{$entryId}", $this->entryInput($secondJane->id, $acme))
            ->assertSessionHasNoErrors();

        $this->actingAs($this->admin)->get("/dashboard/workbook/{$entryId}/edit")
            ->assertSee('<option value="'.$secondJane->id.'" selected', false);
        $this->assertDatabaseCount('activity_log', 3);
        $this->actingAs($this->admin)->get('/dashboard/activity')
            ->assertSeeInOrder(['Ada Admin', 'Workbook entry edited', 'Jane Doe / Acme Corp']);
    }

    public function test_an_edit_is_validated_like_a_new_entry(): void
    {
        $jane = $this->userIn('approved');
        $acme = $this->addVendor('Acme Corp');
        $entryId = $this->addEntry($jane->id, $acme, '1000.00');

        $this->actingAs($this->admin)
            ->from("/dashboard/workbook/{$entryId}/edit")
            ->put("/dashboard/workbook/{$entryId}", $this->entryInput($jane->id, $acme, ['end_date' => '2025-12-31', 'vendor_amount' => '0']))
            ->assertRedirect("/dashboard/workbook/{$entryId}/edit")
            ->assertSessionHasErrors(['end_date', 'vendor_amount']);

        $this->assertDatabaseCount('activity_log', 2);
    }

    public function test_a_platform_admin_deletes_an_entry_and_the_log_keeps_it(): void
    {
        $jane = $this->userIn('approved', ['name' => 'Jane Doe']);
        $acme = $this->addVendor('Acme Corp');
        $entryId = $this->addEntry($jane->id, $acme, '1000.00');

        $this->actingAs($this->admin)->get("/dashboard/workbook/{$entryId}/edit")->assertSee('Yes, delete entry');

        $this->actingAs($this->admin)
            ->delete("/dashboard/workbook/{$entryId}")
            ->assertRedirect('/dashboard/workbook');

        $this->actingAs($this->admin)->get('/dashboard/workbook')
            ->assertSee('Workbook entry for Jane Doe is deleted.')
            ->assertSee('There are no Workbook entries yet.');
        $this->actingAs($this->admin)->get("/dashboard/workbook/{$entryId}/edit")->assertNotFound();

        $this->assertDatabaseCount('activity_log', 3);
        $this->actingAs($this->admin)->get('/dashboard/activity')
            ->assertSeeInOrder(['Ada Admin', 'Workbook entry deleted', 'Jane Doe / Acme Corp, 2026-01-01 to 2026-01-31', '$1,000.00']);
    }

    public function test_a_user_with_workbook_manage_adds_and_edits_entries_but_cannot_delete_them(): void
    {
        $manager = $this->userWithPermissions(['workbook.manage'], ['name' => 'Mo Manager']);
        $jane = $this->userIn('approved', ['name' => 'Jane Doe']);
        $acme = $this->addVendor('Acme Corp');

        $this->actingAs($manager)->get('/dashboard/workbook')->assertOk()->assertSee('New Workbook entry');
        $this->actingAs($manager)
            ->post('/dashboard/workbook', $this->entryInput($jane->id, $acme))
            ->assertRedirect('/dashboard/workbook')
            ->assertSessionHasNoErrors();

        $html = $this->actingAs($manager)->get('/dashboard/workbook')->getContent();
        preg_match('#workbook/(\d+)/edit#', $html, $match);
        $entryId = (int) $match[1];

        $this->actingAs($manager)->get("/dashboard/workbook/{$entryId}/edit")
            ->assertOk()
            ->assertSee('Save entry')
            ->assertDontSee('Delete entry')
            ->assertDontSee('name="_method" value="DELETE"', false);
        $this->actingAs($manager)
            ->put("/dashboard/workbook/{$entryId}", $this->entryInput($jane->id, $acme, ['vendor_amount' => '400.00']))
            ->assertSessionHasNoErrors();
        $this->actingAs($manager)->delete("/dashboard/workbook/{$entryId}")->assertForbidden();

        $this->actingAs($this->admin)->get('/dashboard/workbook')->assertSeeInOrder(['Jane Doe', '$400.00']);
        $this->actingAs($this->admin)->get('/dashboard/activity')
            ->assertSeeInOrder(['Mo Manager', 'Workbook entry edited', 'Mo Manager', 'Workbook entry added']);
    }

    public function test_a_user_with_workbook_delete_deletes_entries(): void
    {
        $deleter = $this->userWithPermissions(['workbook.delete'], ['name' => 'Dan Deleter']);
        $jane = $this->userIn('approved', ['name' => 'Jane Doe']);
        $acme = $this->addVendor('Acme Corp');
        $entryId = $this->addEntry($jane->id, $acme, '1000.00');

        $this->actingAs($deleter)->get('/dashboard/workbook')->assertOk()->assertSee(route('workbook.entries.edit', $entryId));
        $this->actingAs($deleter)->get("/dashboard/workbook/{$entryId}/edit")
            ->assertOk()
            ->assertSee('Yes, delete entry')
            ->assertDontSee('Save entry');

        $this->actingAs($deleter)->delete("/dashboard/workbook/{$entryId}")->assertRedirect('/dashboard/workbook');

        $this->actingAs($this->admin)->get('/dashboard/workbook')->assertSee('There are no Workbook entries yet.');
        $this->actingAs($this->admin)->get('/dashboard/activity')->assertSeeInOrder(['Dan Deleter', 'Workbook entry deleted']);
    }

    public function test_a_user_with_only_workbook_delete_cannot_add_or_edit_entries(): void
    {
        $deleter = $this->userWithPermissions(['workbook.delete']);
        $jane = $this->userIn('approved');
        $acme = $this->addVendor('Acme Corp');
        $entryId = $this->addEntry($jane->id, $acme, '1000.00');

        $this->actingAs($deleter)->get('/dashboard/workbook')->assertDontSee('New Workbook entry');
        $this->actingAs($deleter)->post('/dashboard/workbook', $this->entryInput($jane->id, $acme))->assertForbidden();
        $this->actingAs($deleter)->put("/dashboard/workbook/{$entryId}", $this->entryInput($jane->id, $acme, ['vendor_amount' => '5.00']))->assertForbidden();

        $this->actingAs($this->admin)->get('/dashboard/workbook')->assertSee('$1,000.00')->assertDontSee('$5.00');
    }

    public function test_a_user_with_manage_and_delete_does_both(): void
    {
        $managerAndDeleter = $this->userWithPermissions(['workbook.manage', 'workbook.delete']);
        $jane = $this->userIn('approved');
        $acme = $this->addVendor('Acme Corp');
        $entryId = $this->addEntry($jane->id, $acme, '1000.00');

        $this->actingAs($managerAndDeleter)->get("/dashboard/workbook/{$entryId}/edit")
            ->assertSee('Save entry')
            ->assertSee('Yes, delete entry');
        $this->actingAs($managerAndDeleter)->delete("/dashboard/workbook/{$entryId}")->assertRedirect('/dashboard/workbook');
    }

    public function test_users_without_workbook_view_revenue_see_no_margin(): void
    {
        $manager = $this->userWithPermissions(['workbook.manage', 'workbook.delete']);
        $jane = $this->userIn('approved', ['name' => 'Jane Doe']);
        $acme = $this->addVendor('Acme Corp');
        $entryId = $this->addEntry($jane->id, $acme, '1000.00');
        $this->addEntry($jane->id, $acme, '12.33');

        $this->actingAs($manager)->get('/dashboard/workbook')
            ->assertSeeInOrder(['Vendor amount', 'Consultant payout'])
            ->assertDontSee('>Margin</th>', false)
            ->assertSeeInOrder(['$1,000.00', '$800.00'])
            ->assertDontSee('$200.00')
            ->assertSeeInOrder(['Total', '$1,012.33', '$809.86'])
            ->assertDontSee('$202.47')
            ->assertDontSee('Margin rate is');
        $this->actingAs($manager)->get("/dashboard/workbook/{$entryId}/edit")->assertDontSee('Margin rate is');
    }

    public function test_workbook_view_revenue_shows_the_margin_column_and_total(): void
    {
        $revenueViewer = $this->userWithPermissions(['workbook.manage', 'workbook.view_revenue']);
        $jane = $this->userIn('approved', ['name' => 'Jane Doe']);
        $acme = $this->addVendor('Acme Corp');
        $this->addEntry($jane->id, $acme, '1000.00');
        $this->addEntry($jane->id, $acme, '12.33');

        foreach ([$revenueViewer, $this->admin] as $user) {
            $this->actingAs($user)->get('/dashboard/workbook')
                ->assertSeeInOrder(['Vendor amount', 'Margin', 'Consultant payout'])
                ->assertSee('>Margin</th>', false)
                ->assertSeeInOrder(['$1,000.00', '$200.00', '$800.00'])
                ->assertSeeInOrder(['Total', '$1,012.33', '$202.47', '$809.86']);
        }
    }

    public function test_workbook_view_revenue_alone_does_not_open_the_workbook(): void
    {
        $revenueViewer = $this->userWithPermissions(['workbook.view_revenue']);

        $this->actingAs($revenueViewer)->get('/dashboard/workbook')->assertForbidden();
    }

    public function test_a_user_with_no_workbook_permission_cannot_reach_the_workbook(): void
    {
        $nobody = $this->userWithPermissions(['reports.view']);
        $plain = $this->userIn('approved');
        $jane = $this->userIn('approved');
        $acme = $this->addVendor('Acme Corp');
        $entryId = $this->addEntry($jane->id, $acme, '1000.00');

        foreach ([$nobody, $plain, $jane] as $user) {
            $this->actingAs($user)->get('/dashboard/workbook')->assertForbidden();
            $this->actingAs($user)->post('/dashboard/workbook', $this->entryInput($jane->id, $acme))->assertForbidden();
            $this->actingAs($user)->get("/dashboard/workbook/{$entryId}/edit")->assertForbidden();
            $this->actingAs($user)->put("/dashboard/workbook/{$entryId}", $this->entryInput($jane->id, $acme))->assertForbidden();
            $this->actingAs($user)->delete("/dashboard/workbook/{$entryId}")->assertForbidden();
            $this->actingAs($user)->get('/dashboard')
                ->assertOk()
                ->assertDontSee(route('workbook.entries.index'))
                ->assertSee('No tools are assigned to you yet');
        }

        $this->actingAs($this->admin)->get('/dashboard/workbook')->assertSee('$1,000.00');
    }

    public function test_the_dashboard_links_to_the_workbook_for_holders_of_manage_or_delete(): void
    {
        $manager = $this->userWithPermissions(['workbook.manage']);
        $deleter = $this->userWithPermissions(['workbook.delete']);

        foreach ([$this->admin, $manager, $deleter] as $user) {
            $this->actingAs($user)->get('/dashboard')->assertSee(route('workbook.entries.index'));
        }
        $this->actingAs($manager)->get('/dashboard')->assertSee(route('workbook.vendors.index'));
        $this->actingAs($deleter)->get('/dashboard')
            ->assertDontSee(route('workbook.vendors.index'))
            ->assertDontSee('No tools are assigned to you yet');
    }

    public function test_the_workbook_permission_keys_are_in_use(): void
    {
        $this->userWithPermissions(['workbook.manage', 'workbook.delete', 'workbook.view_revenue']);

        $this->actingAs($this->admin)->get('/dashboard/permissions')
            ->assertSee('workbook.delete')
            ->assertSee('workbook.view_revenue')
            ->assertDontSee('Not in use');
    }

    private function userIn(?string $status, array $attributes = []): User
    {
        $user = User::factory()->create($attributes);
        $user->forceFill(['status' => $status])->save();

        return $user;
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

        // The first page shows the "is created" flash, which names the key
        // ahead of its row; the second page has only the rows.
        $this->actingAs($this->admin)->get('/dashboard/permissions');
        $html = $this->actingAs($this->admin)->get('/dashboard/permissions')->getContent();
        preg_match('#'.preg_quote($key, '#').'.*?permissions\\\\?/(\d+)#s', $html, $match);

        return (int) $match[1];
    }

    private function entryInput(int $consultantId, int $vendorId, array $overrides = []): array
    {
        return array_merge([
            'consultant_id' => $consultantId,
            'vendor_id' => $vendorId,
            'start_date' => '2026-01-01',
            'end_date' => '2026-01-31',
            'vendor_amount' => '1000.00',
        ], $overrides);
    }

    /**
     * Add a Workbook entry over HTTP as the Platform Admin and return its
     * id, read from the newest edit link on the Workbook page.
     */
    private function addEntry(int $consultantId, int $vendorId, string $vendorAmount, array $overrides = []): int
    {
        $this->actingAs($this->admin)
            ->post('/dashboard/workbook', $this->entryInput($consultantId, $vendorId, ['vendor_amount' => $vendorAmount] + $overrides))
            ->assertSessionHasNoErrors();

        $html = $this->actingAs($this->admin)->get('/dashboard/workbook')->getContent();
        preg_match_all('#workbook/(\d+)/edit#', $html, $matches);

        return max(array_map('intval', $matches[1]));
    }

    /**
     * Add a Vendor over HTTP as the Platform Admin and return its id.
     */
    private function addVendor(string $name): int
    {
        $this->actingAs($this->admin)
            ->post('/dashboard/vendors', ['name' => $name])
            ->assertSessionHasNoErrors();

        $html = $this->actingAs($this->admin)->get('/dashboard/vendors')->getContent();
        preg_match('#'.preg_quote(e($name), '#').'</td>.*?vendors/(\d+)#s', $html, $match);

        return (int) $match[1];
    }
}
