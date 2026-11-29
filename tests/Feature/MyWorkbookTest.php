<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\EnablesTwoFactor;
use Tests\TestCase;

/**
 * My Workbook: a read-only page where a User with workbook.view_own sees
 * the Workbook entries where they are the Consultant, with their Consultant
 * payout and its total, and nothing about Vendor amount or Margin.
 * Everything is set up and observed over HTTP.
 */
class MyWorkbookTest extends TestCase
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

    public function test_a_consultant_sees_only_their_own_entries(): void
    {
        $jane = $this->userWithPermissions(['workbook.view_own'], ['name' => 'Jane Doe']);
        $sam = $this->userIn('approved', ['name' => 'Sam Roe']);
        $acme = $this->addVendor('Acme Corp');
        $globex = $this->addVendor('Globex');

        $this->addEntry($jane->id, $acme, '1000.00', ['start_date' => '2026-01-01', 'end_date' => '2026-01-31']);
        $this->addEntry($sam->id, $globex, '500.00', ['start_date' => '2026-03-01', 'end_date' => '2026-03-31']);

        $this->actingAs($jane)->get('/dashboard/workbook/mine')
            ->assertOk()
            ->assertSeeInOrder(['Start date', 'End date', 'Vendor', 'Consultant', 'Amount'])
            ->assertSeeInOrder(['2026-01-01', '2026-01-31', 'Acme Corp', 'Jane Doe', '$800.00'])
            ->assertDontSee('Sam Roe')
            ->assertDontSee('Globex')
            ->assertDontSee('2026-03-01');
    }

    public function test_a_consultant_filters_their_entries_by_date_range_and_the_total_follows(): void
    {
        $jane = $this->userWithPermissions(['workbook.view_own'], ['name' => 'Jane Doe']);
        $acme = $this->addVendor('Acme Corp');

        // Payouts $80.00, $40.00 and $8.00 at 20%.
        $this->addEntry($jane->id, $acme, '100.00', ['start_date' => '2026-01-01', 'end_date' => '2026-01-31']);
        $this->addEntry($jane->id, $acme, '50.00', ['start_date' => '2026-01-25', 'end_date' => '2026-02-10']);
        $this->addEntry($jane->id, $acme, '10.00', ['start_date' => '2026-03-01', 'end_date' => '2026-03-31']);

        $this->actingAs($jane)->get('/dashboard/workbook/mine?from=2026-02-01&to=2026-02-28')
            ->assertOk()
            ->assertSee('<form method="GET" action="'.route('workbook.mine').'"', false)
            ->assertSee('value="2026-02-01"', false)
            ->assertDontSee('name="consultant"', false)
            ->assertDontSee('name="vendor"', false)
            ->assertDontSee('$80.00')
            ->assertDontSee('$8.00')
            ->assertSeeInOrder(['Total', '$40.00']);

        $this->actingAs($jane)->get('/dashboard/workbook/mine?from=2027-01-01')
            ->assertSee('You have no Workbook entries in this date range.');
    }

    public function test_a_consultant_cannot_widen_the_filter_to_other_consultants(): void
    {
        $jane = $this->userWithPermissions(['workbook.view_own'], ['name' => 'Jane Doe']);
        $sam = $this->userIn('approved', ['name' => 'Sam Roe']);
        $acme = $this->addVendor('Acme Corp');
        $globex = $this->addVendor('Globex');

        $this->addEntry($jane->id, $acme, '100.00');
        $this->addEntry($sam->id, $globex, '500.00');

        foreach (["consultant={$sam->id}", "consultant={$sam->id}&vendor={$globex}", "consultant_id={$sam->id}", "vendor={$globex}"] as $query) {
            $this->actingAs($jane)->get("/dashboard/workbook/mine?{$query}")
                ->assertOk()
                ->assertDontSee('Sam Roe')
                ->assertDontSee('Globex')
                ->assertDontSee('$400.00')
                ->assertSee('$80.00');
        }
    }

    public function test_vendor_amount_margin_and_margin_rate_never_appear(): void
    {
        $jane = $this->userWithPermissions(['workbook.view_own'], ['name' => 'Jane Doe']);
        $this->addEntry($jane->id, $this->addVendor('Acme Corp'), '1000.00');

        // Vendor amount $1,000.00, Margin $200.00 at 20%; payout $800.00.
        $this->actingAs($jane)->get('/dashboard/workbook/mine')
            ->assertSee('$800.00')
            ->assertDontSee('Vendor amount')
            ->assertDontSee('$1,000.00')
            ->assertDontSee('Margin')
            ->assertDontSee('$200.00')
            ->assertDontSee('20%')
            ->assertDontSee('20.00');
    }

    public function test_the_page_has_no_add_edit_or_delete_controls(): void
    {
        $jane = $this->userWithPermissions(['workbook.view_own'], ['name' => 'Jane Doe']);
        $this->addEntry($jane->id, $this->addVendor('Acme Corp'), '1000.00');

        $this->actingAs($jane)->get('/dashboard/workbook/mine')
            ->assertSee('Acme Corp')
            ->assertDontSee('action="'.route('workbook.entries.store').'"', false) // the sidebar's Log out is the only POST form
            ->assertDontSee('name="_method"', false)
            ->assertDontSee('Add entry')
            ->assertDontSee('Edit')
            ->assertDontSee('Delete');
    }

    public function test_the_total_is_the_sum_of_the_consultant_payouts(): void
    {
        $jane = $this->userWithPermissions(['workbook.view_own'], ['name' => 'Jane Doe']);
        $sam = $this->userIn('approved', ['name' => 'Sam Roe']);
        $acme = $this->addVendor('Acme Corp');

        // Payouts: $800.00 + $9.86 (Margin on $12.33 rounds up to $2.47).
        $this->addEntry($jane->id, $acme, '1000.00');
        $this->addEntry($jane->id, $acme, '12.33');
        $this->addEntry($sam->id, $acme, '5000.00');

        $this->actingAs($jane)->get('/dashboard/workbook/mine')
            ->assertSeeInOrder(['Total', '$809.86'])
            ->assertDontSee('$4,000.00')
            ->assertDontSee('$4,809.86');
    }

    public function test_a_consultant_with_no_entries_sees_an_empty_state(): void
    {
        $jane = $this->userWithPermissions(['workbook.view_own']);

        $this->actingAs($jane)->get('/dashboard/workbook/mine')
            ->assertOk()
            ->assertSee('You have no Workbook entries yet.');
    }

    public function test_without_workbook_view_own_the_page_is_forbidden(): void
    {
        $consultant = $this->userIn('approved');
        $this->addEntry($consultant->id, $this->addVendor('Acme Corp'), '1000.00');
        $manager = $this->userWithPermissions(['workbook.manage']);

        $this->actingAs($consultant)->get('/dashboard/workbook/mine')->assertForbidden();
        $this->actingAs($manager)->get('/dashboard/workbook/mine')->assertForbidden();
    }

    public function test_a_user_with_only_workbook_view_own_cannot_open_the_full_workbook(): void
    {
        $jane = $this->userWithPermissions(['workbook.view_own']);

        $this->actingAs($jane)->get('/dashboard/workbook')->assertForbidden();
    }

    public function test_workbook_view_own_is_a_permission_key_in_use(): void
    {
        $this->createPermission('workbook.view_own');

        $this->actingAs($this->admin)->get('/dashboard/permissions')
            ->assertSee('workbook.view_own')
            ->assertDontSee('Not in use');
    }

    public function test_the_dashboard_links_to_my_workbook_for_holders_of_workbook_view_own(): void
    {
        $jane = $this->userWithPermissions(['workbook.view_own']);
        $nobody = $this->userIn('approved');

        $this->actingAs($jane)->get('/dashboard')
            ->assertSee(route('workbook.mine'))
            ->assertDontSee('No tools are assigned to you yet');

        $this->actingAs($nobody)->get('/dashboard')
            ->assertDontSee(route('workbook.mine'))
            ->assertSee('No tools are assigned to you yet');
    }

    public function test_the_dashboard_links_to_my_workbook_for_platform_admins(): void
    {
        $this->actingAs($this->admin)->get('/dashboard')->assertSee(route('workbook.mine'));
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
     * Add a Workbook entry over HTTP as the Platform Admin.
     */
    private function addEntry(int $consultantId, int $vendorId, string $vendorAmount, array $overrides = []): void
    {
        $this->actingAs($this->admin)
            ->post('/dashboard/workbook', $this->entryInput($consultantId, $vendorId, ['vendor_amount' => $vendorAmount, ...$overrides]))
            ->assertSessionHasNoErrors();

        // Drop the "entry for <Consultant> is added" flash so it can't show
        // on the next page a test looks at.
        $this->flushSession();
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
