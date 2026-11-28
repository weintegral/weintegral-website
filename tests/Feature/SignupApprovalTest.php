<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\SignupApproved;
use App\Notifications\SignupAwaitingApproval;
use App\Notifications\SignupRejected;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\EnablesTwoFactor;
use Tests\TestCase;

/**
 * Platform Admins review Signups: notified on verification, then approve,
 * reject, or move a Rejected User back to Pending.
 */
class SignupApprovalTest extends TestCase
{
    use EnablesTwoFactor;
    use RefreshDatabase;

    private function userIn(?string $status, array $attributes = []): User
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

    public function test_every_platform_admin_is_emailed_when_a_signup_verifies_its_email(): void
    {
        Notification::fake();
        $first = $this->platformAdmin();
        $second = $this->platformAdmin();
        $plainUser = $this->userIn('approved');
        $signup = $this->userIn(null, ['email_verified_at' => null, 'name' => 'Jane Doe']);

        $this->actingAs($signup)->get(URL::temporarySignedRoute('verification.verify', now()->addHour(), [
            'id' => $signup->getKey(),
            'hash' => sha1($signup->getEmailForVerification()),
        ]));

        Notification::assertSentTo([$first, $second], SignupAwaitingApproval::class);
        Notification::assertNotSentTo($plainUser, SignupAwaitingApproval::class);
        Notification::assertNotSentTo($signup, SignupAwaitingApproval::class);
    }

    public static function adminRoutes(): array
    {
        return [
            'pending list' => ['get', '/dashboard/signups'],
            'review' => ['get', '/dashboard/signups/{id}'],
            'approve' => ['post', '/dashboard/signups/{id}/approve'],
            'reject' => ['post', '/dashboard/signups/{id}/reject'],
            'return to pending' => ['post', '/dashboard/signups/{id}/return-to-pending'],
        ];
    }

    #[DataProvider('adminRoutes')]
    public function test_an_approved_user_who_is_not_a_platform_admin_is_forbidden(string $method, string $uri): void
    {
        $signup = $this->userIn('pending');

        $this->actingAs($this->userIn('approved'))
            ->{$method}(str_replace('{id}', $signup->id, $uri))
            ->assertForbidden();

        $this->assertSame('pending', $signup->fresh()->status->value);
    }

    #[DataProvider('adminRoutes')]
    public function test_a_guest_is_sent_to_sign_in(string $method, string $uri): void
    {
        $signup = $this->userIn('pending');

        $this->{$method}(str_replace('{id}', $signup->id, $uri))->assertRedirect('/login');
    }

    public function test_approving_a_pending_user_emails_them_logs_it_and_opens_the_dashboard(): void
    {
        Notification::fake();
        $admin = $this->platformAdmin(['name' => 'Ada Admin']);
        $signup = $this->userIn('pending', ['name' => 'Jane Doe']);

        $this->actingAs($admin)
            ->get("/dashboard/signups/{$signup->id}")
            ->assertOk()
            ->assertSee('Jane Doe')
            ->assertSee('Approve');

        $this->post("/dashboard/signups/{$signup->id}/approve")
            ->assertRedirect('/dashboard/signups');

        $this->assertSame('approved', $signup->fresh()->status->value);
        Notification::assertSentTo($signup, SignupApproved::class);
        $this->assertDatabaseCount('activity_log', 1);
        $this->assertDatabaseHas('activity_log', [
            'actor_id' => $admin->id,
            'actor_name' => 'Ada Admin',
            'action' => 'user.approved',
            'subject_type' => 'user',
            'subject_id' => $signup->id,
            'subject_name' => 'Jane Doe',
        ]);

        $this->actingAs($signup->fresh())->get('/dashboard')->assertOk();
    }

    public function test_rejecting_a_pending_user_is_confirmed_on_the_page_emails_them_and_logs_it(): void
    {
        Notification::fake();
        $admin = $this->platformAdmin();
        $signup = $this->userIn('pending', ['name' => 'Jane Doe']);

        $this->actingAs($admin)
            ->get("/dashboard/signups/{$signup->id}")
            ->assertSee('Reject Jane Doe?')
            ->assertSee('Yes, reject Signup');

        $this->post("/dashboard/signups/{$signup->id}/reject")
            ->assertRedirect('/dashboard/signups');

        $this->assertSame('rejected', $signup->fresh()->status->value);
        Notification::assertSentTo($signup, SignupRejected::class);
        $this->assertDatabaseCount('activity_log', 1);
        $this->assertDatabaseHas('activity_log', [
            'actor_id' => $admin->id,
            'action' => 'user.rejected',
            'subject_id' => $signup->id,
            'subject_name' => 'Jane Doe',
        ]);

        $this->actingAs($signup->fresh())->get('/dashboard')->assertRedirect('/account-status');
    }

    public function test_a_rejected_user_can_be_moved_back_to_pending_and_it_is_logged(): void
    {
        $admin = $this->platformAdmin();
        $rejected = $this->userIn('rejected', ['name' => 'Rita Reyes']);

        $this->actingAs($admin)->get('/dashboard/signups')->assertSee('Rita Reyes');

        $this->post("/dashboard/signups/{$rejected->id}/return-to-pending")
            ->assertRedirect('/dashboard/signups');

        $this->assertSame('pending', $rejected->fresh()->status->value);
        $this->assertDatabaseCount('activity_log', 1);
        $this->assertDatabaseHas('activity_log', [
            'actor_id' => $admin->id,
            'action' => 'user.returned_to_pending',
            'subject_id' => $rejected->id,
            'subject_name' => 'Rita Reyes',
        ]);
    }

    public static function refusedTransitions(): array
    {
        return [
            'approve an approved user' => ['approved', 'approve'],
            'approve a rejected user' => ['rejected', 'approve'],
            'reject an approved user' => ['approved', 'reject'],
            'return a pending user to pending' => ['pending', 'return-to-pending'],
            'return an approved user to pending' => ['approved', 'return-to-pending'],
        ];
    }

    #[DataProvider('refusedTransitions')]
    public function test_an_operation_that_does_not_fit_the_users_state_is_refused_and_not_logged(string $state, string $operation): void
    {
        Notification::fake();
        $user = $this->userIn($state);

        $this->actingAs($this->platformAdmin())
            ->from("/dashboard/signups/{$user->id}")
            ->post("/dashboard/signups/{$user->id}/{$operation}")
            ->assertRedirect("/dashboard/signups/{$user->id}")
            ->assertSessionHasErrors('access');

        $this->assertSame($state, $user->fresh()->status->value);
        $this->assertDatabaseCount('activity_log', 0);
        Notification::assertNothingSent();
    }

    public function test_the_dashboard_links_platform_admins_to_pending_signups(): void
    {
        $this->actingAs($this->platformAdmin())->get('/dashboard')->assertSee('/dashboard/signups');
        $this->actingAs($this->userIn('approved'))->get('/dashboard')->assertDontSee('/dashboard/signups');
    }

    public function test_the_pending_list_shows_verified_pending_users_only(): void
    {
        $this->userIn('pending', ['name' => 'Pending Paula', 'email' => 'paula@example.com']);
        $this->userIn(null, ['name' => 'Unverified Uma', 'email_verified_at' => null]);
        $this->userIn('approved', ['name' => 'Approved Arjun']);
        $this->userIn('rejected', ['name' => 'Rejected Rita']);

        $this->actingAs($this->platformAdmin())
            ->get('/dashboard/signups')
            ->assertOk()
            ->assertSee('Pending Paula')
            ->assertSee('paula@example.com')
            ->assertDontSee('Unverified Uma')
            ->assertDontSee('Approved Arjun');
    }
}
