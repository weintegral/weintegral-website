<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\EnablesTwoFactor;
use Tests\TestCase;

/**
 * The Workbook page: a Platform Admin adds Workbook entries and sees the
 * full table with Margin, Consultant payout and totals. Everything is set
 * up and observed over HTTP.
 */
class WorkbookEntryTest extends TestCase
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

    public function test_a_platform_admin_adds_an_entry_and_sees_it_in_the_workbook(): void
    {
        $consultant = $this->userIn('approved', ['name' => 'Jane Doe']);
        $vendorId = $this->addVendor('Acme Corp');

        $this->actingAs($this->admin)->get('/dashboard/workbook')
            ->assertOk()
            ->assertSee('There are no Workbook entries yet.');

        $this->actingAs($this->admin)
            ->post('/dashboard/workbook', [
                'consultant_id' => $consultant->id,
                'vendor_id' => $vendorId,
                'start_date' => '2026-01-01',
                'end_date' => '2026-01-31',
                'vendor_amount' => '1000.00',
            ])
            ->assertRedirect('/dashboard/workbook')
            ->assertSessionHasNoErrors();

        $this->actingAs($this->admin)->get('/dashboard/workbook')
            ->assertSee('Workbook entry for Jane Doe is added.')
            ->assertDontSee('There are no Workbook entries yet.')
            ->assertSeeInOrder(['Start date', 'End date', 'Vendor', 'Consultant', 'Vendor amount', 'Margin', 'Consultant payout'])
            ->assertSeeInOrder(['2026-01-01', '2026-01-31', 'Acme Corp', 'Jane Doe', '$1,000.00', '$200.00', '$800.00']);
    }

    public function test_margin_is_rounded_to_the_cent_and_payout_is_the_rest(): void
    {
        $consultant = $this->userIn('approved', ['name' => 'Jane Doe']);
        $vendorId = $this->addVendor('Acme Corp');

        // 20% of $12.33 is $2.466, so the Margin rounds up to $2.47.
        $this->addEntry($consultant->id, $vendorId, '12.33');

        $this->actingAs($this->admin)->get('/dashboard/workbook')
            ->assertSeeInOrder(['Jane Doe', '$12.33', '$2.47', '$9.86']);
    }

    public function test_the_table_totals_vendor_amount_margin_and_consultant_payout(): void
    {
        $jane = $this->userIn('approved', ['name' => 'Jane Doe']);
        $sam = $this->userIn('approved', ['name' => 'Sam Roe']);
        $acme = $this->addVendor('Acme Corp');
        $globex = $this->addVendor('Globex');

        $this->addEntry($jane->id, $acme, '12.33');
        $this->addEntry($sam->id, $globex, '$1,000');
        $this->addEntry($jane->id, $globex, '0.01');

        // Margins: $2.47 + $200.00 + $0.00 (20% of a cent rounds down).
        $this->actingAs($this->admin)->get('/dashboard/workbook')
            ->assertSeeInOrder(['Total', '$1,012.34', '$202.47', '$809.87']);
    }

    public function test_the_consultant_must_be_an_approved_user(): void
    {
        $vendorId = $this->addVendor('Acme Corp');
        $pending = $this->userIn('pending', ['name' => 'Pat Pending']);
        $deactivated = $this->userIn('deactivated', ['name' => 'Dee Activated']);

        $this->actingAs($this->admin)->get('/dashboard/workbook')
            ->assertDontSee('Pat Pending')
            ->assertDontSee('Dee Activated');

        foreach ([$pending->id, $deactivated->id, 999999] as $consultantId) {
            $this->actingAs($this->admin)
                ->from('/dashboard/workbook')
                ->post('/dashboard/workbook', $this->entryInput($consultantId, $vendorId))
                ->assertRedirect('/dashboard/workbook')
                ->assertSessionHasErrors(['consultant_id' => 'Choose an approved User as the Consultant.']);
        }

        $this->actingAs($this->admin)->get('/dashboard/workbook')->assertSee('There are no Workbook entries yet.');
    }

    public function test_the_vendor_must_be_from_the_vendors_list(): void
    {
        $consultant = $this->userIn('approved');

        $this->actingAs($this->admin)
            ->from('/dashboard/workbook')
            ->post('/dashboard/workbook', $this->entryInput($consultant->id, 999999))
            ->assertSessionHasErrors(['vendor_id' => 'Choose a Vendor from the Vendors list.']);
    }

    public function test_the_end_date_must_be_on_or_after_the_start_date(): void
    {
        $consultant = $this->userIn('approved', ['name' => 'Jane Doe']);
        $vendorId = $this->addVendor('Acme Corp');

        $this->actingAs($this->admin)
            ->from('/dashboard/workbook')
            ->post('/dashboard/workbook', $this->entryInput($consultant->id, $vendorId, ['start_date' => '2026-02-01', 'end_date' => '2026-01-31']))
            ->assertSessionHasErrors(['end_date' => 'The end date must be on or after the start date.']);

        $this->actingAs($this->admin)
            ->post('/dashboard/workbook', $this->entryInput($consultant->id, $vendorId, ['start_date' => '2026-02-01', 'end_date' => '2026-02-01']))
            ->assertSessionHasNoErrors();

        $this->actingAs($this->admin)->get('/dashboard/workbook')->assertSeeInOrder(['2026-02-01', '2026-02-01', 'Acme Corp', 'Jane Doe']);
    }

    public function test_overlapping_periods_for_the_same_consultant_and_vendor_are_allowed(): void
    {
        $consultant = $this->userIn('approved');
        $vendorId = $this->addVendor('Acme Corp');

        $this->addEntry($consultant->id, $vendorId, '100.00');
        $this->addEntry($consultant->id, $vendorId, '50.00');

        $this->actingAs($this->admin)->get('/dashboard/workbook')
            ->assertSee('$100.00')
            ->assertSee('$50.00')
            ->assertSeeInOrder(['Total', '$150.00', '$30.00', '$120.00']);
    }

    public function test_the_vendor_amount_must_be_a_positive_dollar_amount(): void
    {
        $consultant = $this->userIn('approved');
        $vendorId = $this->addVendor('Acme Corp');

        foreach (['', 'abc', '12.345', '-5', '0', '0.00', '1,23'] as $amount) {
            $this->actingAs($this->admin)
                ->from('/dashboard/workbook')
                ->post('/dashboard/workbook', $this->entryInput($consultant->id, $vendorId, ['vendor_amount' => $amount]))
                ->assertSessionHasErrors('vendor_amount');
        }

        $this->actingAs($this->admin)->get('/dashboard/workbook')->assertSee('There are no Workbook entries yet.');
    }

    public function test_adding_an_entry_writes_one_activity_log_entry(): void
    {
        $consultant = $this->userIn('approved', ['name' => 'Jane Doe']);
        $vendorId = $this->addVendor('Acme Corp');

        $this->addEntry($consultant->id, $vendorId, '12.33');

        $this->assertDatabaseCount('activity_log', 2); // the Vendor, then the entry
        $this->actingAs($this->admin)->get('/dashboard/activity')
            ->assertSeeInOrder([
                'Ada Admin',
                'Workbook entry added',
                'Jane Doe / Acme Corp, 2026-01-01 to 2026-01-31',
                'Vendor Amount: $12.33',
                'Margin Rate: 20.00%',
                'Margin: $2.47',
                'Consultant Payout: $9.86',
            ]);
    }

    public function test_a_rejected_entry_writes_nothing_to_the_activity_log(): void
    {
        $consultant = $this->userIn('approved');
        $vendorId = $this->addVendor('Acme Corp');

        $this->actingAs($this->admin)
            ->post('/dashboard/workbook', $this->entryInput($consultant->id, $vendorId, ['end_date' => '2025-12-31']))
            ->assertSessionHasErrors('end_date');

        $this->assertDatabaseCount('activity_log', 1); // only the Vendor
    }

    public function test_users_who_are_not_platform_admins_are_forbidden(): void
    {
        $consultant = $this->userIn('approved');
        $vendorId = $this->addVendor('Acme Corp');
        $staff = $this->userWithPermissions(['workbook.manage']);
        $nobody = $this->userIn('approved');

        foreach ([$staff, $nobody, $consultant] as $user) {
            $this->actingAs($user)->get('/dashboard/workbook')->assertForbidden();
            $this->actingAs($user)->post('/dashboard/workbook', $this->entryInput($consultant->id, $vendorId))->assertForbidden();
        }

        $this->actingAs($this->admin)->get('/dashboard/workbook')->assertSee('There are no Workbook entries yet.');
    }

    public function test_the_dashboard_links_to_the_workbook_for_platform_admins_only(): void
    {
        $staff = $this->userWithPermissions(['workbook.manage']);

        $this->actingAs($this->admin)->get('/dashboard')->assertSee(route('workbook.entries.index'));
        $this->actingAs($staff)->get('/dashboard')->assertDontSee(route('workbook.entries.index'));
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
    private function addEntry(int $consultantId, int $vendorId, string $vendorAmount): void
    {
        $this->actingAs($this->admin)
            ->post('/dashboard/workbook', $this->entryInput($consultantId, $vendorId, ['vendor_amount' => $vendorAmount]))
            ->assertSessionHasNoErrors();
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
