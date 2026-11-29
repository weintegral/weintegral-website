<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\VisitorRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\EnablesTwoFactor;
use Tests\TestCase;

/**
 * The Dashboard shows Platform Admins site-wide stats: Users by state,
 * Page views of the public site, and Visitor requests from the contact
 * form. Navigation lives in the sidebar, which ends with Profile and
 * Log out; the Dashboard body carries no links of its own.
 */
class DashboardTest extends TestCase
{
    use EnablesTwoFactor;
    use RefreshDatabase;

    private function userIn(?string $status, array $attributes = []): User
    {
        $user = User::factory()->create($attributes);
        $user->forceFill(['status' => $status])->save();

        return $user;
    }

    private function platformAdmin(): User
    {
        $admin = $this->userIn('approved');
        $admin->forceFill(['is_platform_admin' => true])->save();
        $this->enableTwoFactor($admin);

        return $admin;
    }

    private function stat(string $key, int $value): string
    {
        return 'data-stat="'.$key.'">'.$value.'<';
    }

    public function test_a_platform_admin_sees_user_counts_by_state(): void
    {
        $admin = $this->platformAdmin();
        $this->userIn('pending');
        $this->userIn('pending');
        $this->userIn('approved');
        $this->userIn('deactivated');

        $this->actingAs($admin)->get('/dashboard')->assertOk()
            ->assertSee($this->stat('users.total', 5), false)
            ->assertSee($this->stat('users.approved', 2), false)
            ->assertSee($this->stat('users.pending', 2), false);
    }

    public function test_public_page_views_are_counted_and_shown(): void
    {
        $this->get('/')->assertOk();
        $this->get('/')->assertOk();
        $this->get('/about')->assertOk();

        $admin = $this->platformAdmin();

        $this->actingAs($admin)->get('/dashboard')
            ->assertSee($this->stat('page_views.today', 3), false)
            ->assertSee($this->stat('page_views.last_7_days', 3), false)
            ->assertSee($this->stat('page_views.last_30_days', 3), false);
    }

    public function test_signed_in_pages_missing_pages_and_bots_are_not_counted(): void
    {
        $admin = $this->platformAdmin();

        $this->get('/no-such-page-here');
        $this->withHeader('User-Agent', 'Mozilla/5.0 (compatible; Googlebot/2.1)')->get('/')->assertOk();
        $this->withHeader('User-Agent', 'Mozilla/5.0')->actingAs($admin)->get('/dashboard')->assertOk();

        $this->actingAs($admin)->get('/dashboard')
            ->assertSee($this->stat('page_views.today', 0), false);
    }

    public function test_page_views_older_than_the_window_drop_out(): void
    {
        Carbon::setTestNow('2025-12-01 10:00:00');
        $this->get('/')->assertOk();
        Carbon::setTestNow('2026-01-20 10:00:00');
        $this->get('/')->assertOk();
        Carbon::setTestNow('2026-01-25 10:00:00');
        $this->get('/')->assertOk();

        $admin = $this->platformAdmin();

        $this->actingAs($admin)->get('/dashboard')
            ->assertSee($this->stat('page_views.today', 1), false)
            ->assertSee($this->stat('page_views.last_7_days', 2), false)
            ->assertSee($this->stat('page_views.last_30_days', 2), false);

        Carbon::setTestNow();
    }

    public function test_a_platform_admin_sees_visitor_requests_by_status(): void
    {
        foreach (['active', 'active', 'progress', 'resolved', 'archived'] as $status) {
            VisitorRequest::create(['name' => 'A', 'email' => 'a@example.test', 'subject' => 'S', 'message' => 'M', 'status' => $status]);
        }
        $old = VisitorRequest::create(['name' => 'B', 'email' => 'b@example.test', 'subject' => 'S', 'message' => 'M', 'status' => 'resolved']);
        $old->forceFill(['created_at' => now()->subDays(45)])->save();

        $admin = $this->platformAdmin();

        $this->actingAs($admin)->get('/dashboard')
            ->assertSee($this->stat('visitor_requests.total', 6), false)
            ->assertSee($this->stat('visitor_requests.last_30_days', 5), false)
            ->assertSee($this->stat('visitor_requests.active', 2), false)
            ->assertSee($this->stat('visitor_requests.progress', 1), false)
            ->assertSee($this->stat('visitor_requests.resolved', 2), false)
            ->assertSee($this->stat('visitor_requests.archived', 1), false);
    }

    public function test_users_who_are_not_platform_admins_see_no_stats(): void
    {
        $user = $this->userIn('approved');

        $this->actingAs($user)->get('/dashboard')->assertOk()
            ->assertDontSee('data-stat=', false)
            ->assertSee('No tools are assigned to you yet');
    }

    public function test_the_dashboard_body_has_no_links_and_the_sidebar_ends_with_profile_and_log_out(): void
    {
        $admin = $this->platformAdmin();

        $html = $this->actingAs($admin)->get('/dashboard')->assertOk()->getContent();

        $main = substr($html, strpos($html, 'data-dashboard-body'));
        $main = substr($main, 0, strpos($main, 'data-dashboard-body-end'));
        $this->assertStringNotContainsString('<a ', $main);

        $nav = substr($html, strpos($html, 'aria-label="Admin sections"'));
        $nav = substr($nav, 0, strpos($nav, '</nav>'));
        $this->assertMatchesRegularExpression('#Margin rate.*'.preg_quote(route('profile'), '#').'.*'.preg_quote(route('logout'), '#').'#s', $nav);
    }

    public function test_every_signed_in_user_gets_profile_and_log_out_in_the_sidebar(): void
    {
        $user = $this->userIn('approved');

        $this->actingAs($user)->get('/dashboard')
            ->assertSee(route('profile'))
            ->assertSee('action="'.route('logout').'"', false);
    }
}
