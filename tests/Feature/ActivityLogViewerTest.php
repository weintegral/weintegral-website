<?php

namespace Tests\Feature;

use App\Enums\ActivityAction;
use App\Models\ActivityLogEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\EnablesTwoFactor;
use Tests\TestCase;

/**
 * Platform Admins read the activity log: newest first, filterable by User,
 * and readable from its name snapshots after a subject is deleted.
 */
class ActivityLogViewerTest extends TestCase
{
    use EnablesTwoFactor;
    use RefreshDatabase;

    private function userIn(string $status, array $attributes = []): User
    {
        $user = User::factory()->create($attributes);
        $user->forceFill(['status' => $status])->save();

        return $user;
    }

    private function platformAdmin(array $attributes = []): User
    {
        $admin = $this->userIn('approved', $attributes);
        $admin->forceFill(['is_platform_admin' => true])->save();
        $this->enableTwoFactor($admin);

        return $admin;
    }

    public function test_the_log_lists_entries_newest_first(): void
    {
        $admin = $this->platformAdmin(['name' => 'Ada Admin']);
        $first = $this->userIn('approved', ['name' => 'First Person']);
        $second = $this->userIn('rejected', ['name' => 'Second Person']);

        $this->travelTo(now()->subHour());
        ActivityLogEntry::record($admin, ActivityAction::UserApproved, $first);
        $this->travelBack();
        ActivityLogEntry::record($admin, ActivityAction::UserRejected, $second);

        $this->actingAs($admin)
            ->get('/dashboard/activity')
            ->assertOk()
            ->assertSee('Ada Admin')
            ->assertSeeInOrder(['Rejected', 'Second Person', 'Approved', 'First Person']);
    }

    public function test_an_entry_stays_readable_with_its_details_after_its_subject_and_actor_are_deleted(): void
    {
        $viewer = $this->platformAdmin();
        $actor = $this->platformAdmin(['name' => 'Gone Admin']);
        $subject = $this->userIn('approved', ['name' => 'Gone Person']);

        ActivityLogEntry::record($actor, ActivityAction::UserApproved, $subject, [
            'roles_added' => ['Payroll Clerk', 'Reviewer'],
            'note' => 'Checked by phone',
        ]);
        $subject->delete();
        $actor->delete();

        $this->actingAs($viewer)
            ->get('/dashboard/activity')
            ->assertOk()
            ->assertSeeInOrder(['Gone Admin', 'Approved', 'Gone Person'])
            ->assertSee('Roles Added: Payroll Clerk, Reviewer')
            ->assertSee('Note: Checked by phone');
    }

    public function test_an_entry_with_an_action_this_code_does_not_know_still_renders(): void
    {
        DB::table('activity_log')->insert([
            'actor_id' => null,
            'actor_name' => 'Old Admin',
            'action' => 'widget.retired_forever',
            'subject_type' => 'widget',
            'subject_id' => 7,
            'subject_name' => 'Blue Widget',
            'details' => null,
            'created_at' => now(),
        ]);

        $this->actingAs($this->platformAdmin())
            ->get('/dashboard/activity')
            ->assertOk()
            ->assertSeeInOrder(['Old Admin', 'Widget Retired Forever', 'Blue Widget']);
    }

    public function test_a_user_who_is_not_a_platform_admin_is_forbidden_from_the_log(): void
    {
        $this->actingAs($this->userIn('approved'))
            ->get('/dashboard/activity')
            ->assertForbidden();
    }

    public function test_a_guest_is_sent_to_sign_in_from_the_log(): void
    {
        $this->get('/dashboard/activity')->assertRedirect('/login');
    }

    public function test_the_log_can_be_filtered_to_entries_a_user_made_or_was_the_subject_of(): void
    {
        $admin = $this->platformAdmin(['name' => 'Ada Admin']);
        $otherAdmin = $this->platformAdmin(['name' => 'Otto Admin']);
        $jane = $this->userIn('approved', ['name' => 'Jane Doe']);
        $bob = $this->userIn('rejected', ['name' => 'Bob Roe']);

        ActivityLogEntry::record($admin, ActivityAction::UserApproved, $jane);
        ActivityLogEntry::record($otherAdmin, ActivityAction::UserRejected, $bob);

        $this->actingAs($admin);

        $this->get("/dashboard/activity?user={$jane->id}")
            ->assertOk()
            ->assertSee('Approved')
            ->assertDontSee('Rejected');

        $this->get("/dashboard/activity?user={$otherAdmin->id}")
            ->assertOk()
            ->assertSee('Rejected')
            ->assertDontSee('Approved');

        $this->get('/dashboard/activity')
            ->assertSee('Approved')
            ->assertSee('Rejected');
    }
}
