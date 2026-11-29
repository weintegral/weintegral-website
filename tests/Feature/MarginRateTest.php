<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\WorkbookEntry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\EnablesTwoFactor;
use Tests\TestCase;

/**
 * The Margin rate: a Platform Admin sets the default that new Workbook
 * entries take, and can change one entry's rate. Earlier entries keep the
 * rate they were added with. Everything is set up and observed over HTTP.
 */
class MarginRateTest extends TestCase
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

    public function test_a_platform_admin_sees_and_changes_the_default_margin_rate(): void
    {
        $this->actingAs($this->admin)->get('/dashboard/margin-rate')
            ->assertOk()
            ->assertSee('value="20"', false);

        $this->actingAs($this->admin)
            ->put('/dashboard/margin-rate', ['margin_rate' => '17.5'])
            ->assertRedirect('/dashboard/margin-rate')
            ->assertSessionHasNoErrors();

        $this->actingAs($this->admin)->get('/dashboard/margin-rate')
            ->assertSee('The default Margin rate is saved.')
            ->assertSee('value="17.5"', false);
    }

    public function test_new_entries_take_the_new_default_and_earlier_entries_keep_theirs(): void
    {
        $jane = $this->userIn('approved', ['name' => 'Jane Doe']);
        $sam = $this->userIn('approved', ['name' => 'Sam Roe']);
        $vendorId = $this->addVendor('Acme Corp');

        $this->addEntry($jane->id, $vendorId, '1000.00');
        $this->actingAs($this->admin)->put('/dashboard/margin-rate', ['margin_rate' => '12.5'])->assertSessionHasNoErrors();
        $this->addEntry($sam->id, $vendorId, '1000.00');

        // Same period, so newest entry first: Sam at 12.5%, then Jane at 20%.
        $this->actingAs($this->admin)->get('/dashboard/workbook')
            ->assertSee('The Margin rate is 12.5%.')
            ->assertSeeInOrder(['Sam Roe', '$1,000.00', '$125.00', '$875.00', 'Jane Doe', '$1,000.00', '$200.00', '$800.00']);
    }

    public function test_a_platform_admin_changes_one_entrys_margin_rate_and_its_amounts_recalculate(): void
    {
        $jane = $this->userIn('approved', ['name' => 'Jane Doe']);
        $sam = $this->userIn('approved', ['name' => 'Sam Roe']);
        $vendorId = $this->addVendor('Acme Corp');
        $this->addEntry($jane->id, $vendorId, '1000.00');
        $janeEntry = $this->latestEntryId();
        $this->addEntry($sam->id, $vendorId, '1000.00');

        $this->actingAs($this->admin)->get("/dashboard/workbook/{$janeEntry}/edit")
            ->assertOk()
            ->assertSee('Jane Doe')
            ->assertSee('value="20"', false);

        $this->actingAs($this->admin)
            ->put("/dashboard/workbook/{$janeEntry}/margin-rate", ['margin_rate' => '10'])
            ->assertRedirect("/dashboard/workbook/{$janeEntry}/edit")
            ->assertSessionHasNoErrors();

        $this->actingAs($this->admin)->get("/dashboard/workbook/{$janeEntry}/edit")
            ->assertSee('The Margin rate for this entry is saved.')
            ->assertSee('value="10"', false);

        // Sam keeps 20%; Jane is now 10%. The default is unchanged.
        $this->actingAs($this->admin)->get('/dashboard/workbook')
            ->assertSee('The Margin rate is 20%.')
            ->assertSeeInOrder(['Sam Roe', '$1,000.00', '$200.00', '$800.00', 'Jane Doe', '$1,000.00', '$100.00', '$900.00'])
            ->assertSeeInOrder(['Total', '$2,000.00', '$300.00', '$1,700.00']);
    }

    public function test_an_entrys_margin_rate_must_be_from_0_to_100_percent(): void
    {
        $consultant = $this->userIn('approved');
        $this->addEntry($consultant->id, $this->addVendor('Acme Corp'), '1000.00');
        $entry = $this->latestEntryId();

        foreach (['', 'abc', '-1', '100.5', '12.345'] as $rate) {
            $this->actingAs($this->admin)
                ->from("/dashboard/workbook/{$entry}/edit")
                ->put("/dashboard/workbook/{$entry}/margin-rate", ['margin_rate' => $rate])
                ->assertRedirect("/dashboard/workbook/{$entry}/edit")
                ->assertSessionHasErrors('margin_rate');
        }

        $this->actingAs($this->admin)->get('/dashboard/workbook')->assertSeeInOrder(['$1,000.00', '$200.00', '$800.00']);
    }

    public function test_nobody_but_a_platform_admin_can_change_a_margin_rate(): void
    {
        $consultant = $this->userIn('approved');
        $this->addEntry($consultant->id, $this->addVendor('Acme Corp'), '1000.00');
        $entry = $this->latestEntryId();
        $manager = $this->userWithPermissions(['workbook.manage']);
        $nobody = $this->userIn('approved');

        foreach ([$manager, $nobody, $consultant] as $user) {
            $this->actingAs($user)->get('/dashboard/margin-rate')->assertForbidden();
            $this->actingAs($user)->put('/dashboard/margin-rate', ['margin_rate' => '5'])->assertForbidden();
            $this->actingAs($user)->put("/dashboard/workbook/{$entry}/margin-rate", ['margin_rate' => '5'])->assertForbidden();
        }

        $this->actingAs($this->admin)->get('/dashboard/workbook')
            ->assertSee('The Margin rate is 20%.')
            ->assertSeeInOrder(['$1,000.00', '$200.00', '$800.00']);
    }

    public function test_each_rate_change_writes_one_activity_log_entry(): void
    {
        $consultant = $this->userIn('approved', ['name' => 'Jane Doe']);
        $this->addEntry($consultant->id, $this->addVendor('Acme Corp'), '1000.00');
        $entry = $this->latestEntryId();
        $this->assertDatabaseCount('activity_log', 2); // the Vendor, then the entry

        $this->actingAs($this->admin)->put('/dashboard/margin-rate', ['margin_rate' => '15']);
        $this->assertDatabaseCount('activity_log', 3);
        $this->actingAs($this->admin)->get('/dashboard/activity')
            ->assertSeeInOrder(['Ada Admin', 'Default Margin rate changed', 'Default Margin rate', '20.00%', '15.00%']);

        $this->actingAs($this->admin)->put("/dashboard/workbook/{$entry}/margin-rate", ['margin_rate' => '10']);
        $this->assertDatabaseCount('activity_log', 4);
        $this->actingAs($this->admin)->get('/dashboard/activity')
            ->assertSeeInOrder([
                'Ada Admin',
                'Margin rate changed',
                'Jane Doe / Acme Corp, 2026-01-01 to 2026-01-31',
                '20.00%', '10.00%',
                '$200.00', '$100.00',
                '$800.00', '$900.00',
            ]);

        // Saving the rate a thing already has changes and logs nothing.
        $this->actingAs($this->admin)->put('/dashboard/margin-rate', ['margin_rate' => '15.00'])->assertSessionHasNoErrors();
        $this->actingAs($this->admin)->put("/dashboard/workbook/{$entry}/margin-rate", ['margin_rate' => '10'])->assertSessionHasNoErrors();
        $this->actingAs($this->admin)->put('/dashboard/margin-rate', ['margin_rate' => '101']);
        $this->assertDatabaseCount('activity_log', 4);
    }

    public function test_platform_admins_reach_the_default_margin_rate_from_the_dashboard_and_workbook(): void
    {
        $this->vendorsExist();
        $manager = $this->userWithPermissions(['workbook.manage']);

        $this->actingAs($this->admin)->get('/dashboard')->assertSee(route('workbook.margin-rate.edit'));
        $this->actingAs($this->admin)->get('/dashboard/workbook')->assertSee(route('workbook.margin-rate.edit'));
        $this->actingAs($manager)->get('/dashboard')->assertDontSee(route('workbook.margin-rate.edit'));
    }

    public function test_the_default_margin_rate_must_be_from_0_to_100_percent(): void
    {
        foreach (['', 'abc', '-5', '100.01', '101', '12.345', '1,5'] as $rate) {
            $this->actingAs($this->admin)
                ->from('/dashboard/margin-rate')
                ->put('/dashboard/margin-rate', ['margin_rate' => $rate])
                ->assertRedirect('/dashboard/margin-rate')
                ->assertSessionHasErrors('margin_rate');
        }

        $this->actingAs($this->admin)
            ->from('/dashboard/margin-rate')
            ->put('/dashboard/margin-rate', ['margin_rate' => '101'])
            ->assertSessionHasErrors(['margin_rate' => 'The Margin rate must be between 0% and 100%.']);

        $this->vendorsExist();
        $this->actingAs($this->admin)->get('/dashboard/workbook')->assertSee('The Margin rate is 20%.');

        foreach (['0' => '0', '100' => '100', '7.25%' => '7.25'] as $rate => $shown) {
            $this->actingAs($this->admin)->put('/dashboard/margin-rate', ['margin_rate' => (string) $rate])->assertSessionHasNoErrors();
            $this->actingAs($this->admin)->get('/dashboard/workbook')->assertSee("The Margin rate is {$shown}%.");
        }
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

    /**
     * The new-entry form, which states the default rate, shows only once a Vendor exists.
     */
    private function vendorsExist(): void
    {
        $this->addVendor('Acme Corp');
    }

    /**
     * The id of the Workbook entry added last. Entry pages are reached by id.
     */
    private function latestEntryId(): int
    {
        return WorkbookEntry::query()->latest('id')->value('id');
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
