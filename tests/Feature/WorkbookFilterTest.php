<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\EnablesTwoFactor;
use Tests\TestCase;

/**
 * Filtering the full Workbook by date range, Consultant and Vendor through
 * GET query parameters. Each entry gets a distinct Vendor amount so the
 * rows shown can be told apart from the names in the filter selects.
 */
class WorkbookFilterTest extends TestCase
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

    public function test_the_date_range_keeps_entries_whose_period_overlaps_it(): void
    {
        $jane = $this->userIn('approved', ['name' => 'Jane Doe']);
        $acme = $this->addVendor('Acme Corp');

        $this->addEntry($jane->id, $acme, '2026-01-01', '2026-01-31', '101.00'); // before
        $this->addEntry($jane->id, $acme, '2026-01-20', '2026-02-10', '102.00'); // overlaps the start
        $this->addEntry($jane->id, $acme, '2026-02-05', '2026-02-20', '103.00'); // inside
        $this->addEntry($jane->id, $acme, '2026-02-25', '2026-03-15', '104.00'); // overlaps the end
        $this->addEntry($jane->id, $acme, '2026-01-01', '2026-03-31', '105.00'); // spans the range
        $this->addEntry($jane->id, $acme, '2026-03-01', '2026-03-31', '106.00'); // after
        $this->addEntry($jane->id, $acme, '2026-02-28', '2026-02-28', '107.00'); // on the last day

        $this->actingAs($this->admin)->get('/dashboard/workbook?from=2026-02-01&to=2026-02-28')
            ->assertOk()
            ->assertDontSee('$101.00')
            ->assertSee('$102.00')
            ->assertSee('$103.00')
            ->assertSee('$104.00')
            ->assertSee('$105.00')
            ->assertDontSee('$106.00')
            ->assertSee('$107.00');
    }

    public function test_either_end_of_the_date_range_may_be_left_open(): void
    {
        $jane = $this->userIn('approved', ['name' => 'Jane Doe']);
        $acme = $this->addVendor('Acme Corp');

        $this->addEntry($jane->id, $acme, '2026-01-01', '2026-01-31', '101.00');
        $this->addEntry($jane->id, $acme, '2026-03-01', '2026-03-31', '102.00');

        $this->actingAs($this->admin)->get('/dashboard/workbook?from=2026-02-01')
            ->assertDontSee('$101.00')
            ->assertSee('$102.00');

        $this->actingAs($this->admin)->get('/dashboard/workbook?to=2026-02-01')
            ->assertSee('$101.00')
            ->assertDontSee('$102.00');
    }

    public function test_the_workbook_filters_by_consultant_and_vendor_in_any_combination(): void
    {
        $jane = $this->userIn('approved', ['name' => 'Jane Doe']);
        $sam = $this->userIn('approved', ['name' => 'Sam Roe']);
        $acme = $this->addVendor('Acme Corp');
        $globex = $this->addVendor('Globex');

        $this->addEntry($jane->id, $acme, '2026-01-01', '2026-01-31', '101.00');
        $this->addEntry($jane->id, $globex, '2026-01-01', '2026-01-31', '102.00');
        $this->addEntry($sam->id, $acme, '2026-01-01', '2026-01-31', '103.00');
        $this->addEntry($sam->id, $globex, '2026-03-01', '2026-03-31', '104.00');

        $cases = [
            "consultant={$jane->id}" => ['101.00', '102.00'],
            "vendor={$acme}" => ['101.00', '103.00'],
            "consultant={$sam->id}&vendor={$globex}" => ['104.00'],
            "consultant={$sam->id}&vendor={$globex}&from=2026-01-01&to=2026-01-31" => [],
            "vendor={$globex}&from=2026-02-01" => ['104.00'],
        ];

        foreach ($cases as $query => $shown) {
            $response = $this->actingAs($this->admin)->get("/dashboard/workbook?{$query}")->assertOk();
            foreach (['101.00', '102.00', '103.00', '104.00'] as $amount) {
                in_array($amount, $shown, true)
                    ? $response->assertSee("\${$amount}")
                    : $response->assertDontSee("\${$amount}");
            }
        }
    }

    public function test_totals_reflect_only_the_filtered_rows(): void
    {
        $jane = $this->userIn('approved', ['name' => 'Jane Doe']);
        $sam = $this->userIn('approved', ['name' => 'Sam Roe']);
        $acme = $this->addVendor('Acme Corp');

        $this->addEntry($jane->id, $acme, '2026-01-01', '2026-01-31', '100.00');
        $this->addEntry($jane->id, $acme, '2026-02-01', '2026-02-28', '50.00');
        $this->addEntry($sam->id, $acme, '2026-01-01', '2026-01-31', '1000.00');

        $this->actingAs($this->admin)->get('/dashboard/workbook')
            ->assertSeeInOrder(['Total', '$1,150.00', '$230.00', '$920.00']);

        $this->actingAs($this->admin)->get("/dashboard/workbook?consultant={$jane->id}")
            ->assertSeeInOrder(['Total', '$150.00', '$30.00', '$120.00']);

        $this->actingAs($this->admin)->get("/dashboard/workbook?consultant={$jane->id}&from=2026-02-01")
            ->assertSeeInOrder(['Total', '$50.00', '$10.00', '$40.00']);
    }

    public function test_the_filter_form_submits_by_get_and_shows_the_current_filters(): void
    {
        $jane = $this->userIn('approved', ['name' => 'Jane Doe']);
        $acme = $this->addVendor('Acme Corp');
        $this->addVendor('Globex');

        $this->actingAs($this->admin)->get('/dashboard/workbook')
            ->assertSee('<form method="GET" action="'.route('workbook.entries.index').'"', false)
            ->assertSee('name="from"', false)
            ->assertSee('name="to"', false)
            ->assertSee('name="consultant"', false)
            ->assertSee('name="vendor"', false)
            ->assertDontSee('Clear filters');

        $this->actingAs($this->admin)->get("/dashboard/workbook?from=2026-02-01&to=2026-02-28&consultant={$jane->id}&vendor={$acme}")
            ->assertSee('value="2026-02-01"', false)
            ->assertSee('value="2026-02-28"', false)
            ->assertSee('<option value="'.$jane->id.'" selected>Jane Doe</option>', false)
            ->assertSee('<option value="'.$acme.'" selected>Acme Corp</option>', false)
            ->assertSee('Clear filters');
    }

    public function test_no_matching_entries_says_so_and_malformed_filters_are_ignored(): void
    {
        $jane = $this->userIn('approved', ['name' => 'Jane Doe']);
        $acme = $this->addVendor('Acme Corp');
        $this->addEntry($jane->id, $acme, '2026-01-01', '2026-01-31', '101.00');

        $this->actingAs($this->admin)->get('/dashboard/workbook?from=2027-01-01')
            ->assertSee('No Workbook entries match these filters.')
            ->assertDontSee('$101.00');

        $this->actingAs($this->admin)->get('/dashboard/workbook?from=2026-02-31&to=junk&consultant=abc&vendor[]=1')
            ->assertOk()
            ->assertSee('$101.00');
    }

    public function test_staff_who_cannot_see_the_workbook_cannot_filter_it(): void
    {
        $jane = $this->userIn('approved', ['name' => 'Jane Doe']);

        $this->actingAs($jane)->get("/dashboard/workbook?consultant={$jane->id}")->assertForbidden();
    }

    private function userIn(?string $status, array $attributes = []): User
    {
        $user = User::factory()->create($attributes);
        $user->forceFill(['status' => $status])->save();

        return $user;
    }

    /**
     * Add a Workbook entry over HTTP as the Platform Admin.
     */
    private function addEntry(int $consultantId, int $vendorId, string $start, string $end, string $vendorAmount): void
    {
        $this->actingAs($this->admin)
            ->post('/dashboard/workbook', [
                'consultant_id' => $consultantId,
                'vendor_id' => $vendorId,
                'start_date' => $start,
                'end_date' => $end,
                'vendor_amount' => $vendorAmount,
            ])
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
