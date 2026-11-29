<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\EnablesTwoFactor;
use Tests\TestCase;

/**
 * Permission keys work with Laravel's `can` mechanisms. Proven on the
 * test-only route /_test/can/payroll.edit, guarded by `can:payroll.edit`.
 * Everything else is set up the way a Platform Admin would, over HTTP.
 */
class PermissionCheckTest extends TestCase
{
    use EnablesTwoFactor;
    use RefreshDatabase;

    private const GUARDED = '/_test/can/payroll.edit';

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = $this->userIn('approved');
        $this->admin->forceFill(['is_platform_admin' => true])->save();
        $this->enableTwoFactor($this->admin);
    }

    private function userIn(?string $status, array $attributes = []): User
    {
        $user = User::factory()->create($attributes);
        $user->forceFill(['status' => $status])->save();

        return $user;
    }

    private function createPermission(string $key): int
    {
        $this->actingAs($this->admin)
            ->followingRedirects()->post('/dashboard/permissions', ['key' => $key, 'description' => "Allows {$key}"])
            ->assertSessionHasNoErrors();

        $html = $this->actingAs($this->admin)->get('/dashboard/permissions')->getContent();
        preg_match('#'.preg_quote($key, '#').'.*?permissions\\\\?/(\d+)#s', $html, $match);

        return (int) $match[1];
    }

    /**
     * A Role holding exactly these Permission ids.
     */
    private function createRole(string $name, array $permissionIds): int
    {
        $this->actingAs($this->admin)
            ->followingRedirects()->post('/dashboard/roles', ['name' => $name, 'description' => 'Something'])
            ->assertSessionHasNoErrors();

        $html = $this->actingAs($this->admin)->get('/dashboard/roles')->getContent();
        preg_match('#'.preg_quote($name, '#').'.*?roles\\\\?/(\d+)#s', $html, $match);
        $roleId = (int) $match[1];

        $this->actingAs($this->admin)
            ->put("/dashboard/roles/{$roleId}/permissions", ['permissions' => $permissionIds])
            ->assertSessionHasNoErrors();

        return $roleId;
    }

    private function assignRoles(User $user, array $roleIds): void
    {
        $this->actingAs($this->admin)
            ->put("/dashboard/users/{$user->id}/roles", ['roles' => $roleIds])
            ->assertRedirect("/dashboard/users/{$user->id}");
    }

    public function test_a_permission_granted_through_a_role_opens_the_route(): void
    {
        $user = $this->userIn('approved');
        $role = $this->createRole('Payroll clerk', [$this->createPermission('payroll.edit')]);

        $this->actingAs($user)->get(self::GUARDED)->assertForbidden();

        $this->assignRoles($user, [$role]);

        $this->actingAs($user)->get(self::GUARDED)->assertOk();
    }

    public function test_revoking_the_permission_from_the_role_closes_the_route(): void
    {
        $user = $this->userIn('approved');
        $edit = $this->createPermission('payroll.edit');
        $view = $this->createPermission('payroll.view');
        $role = $this->createRole('Payroll clerk', [$edit, $view]);
        $this->assignRoles($user, [$role]);
        $this->actingAs($user)->get(self::GUARDED)->assertOk();

        $this->actingAs($this->admin)->put("/dashboard/roles/{$role}/permissions", ['permissions' => [$view]]);

        $this->actingAs($user)->get(self::GUARDED)->assertForbidden();
    }

    public function test_removing_the_role_from_the_user_closes_the_route(): void
    {
        $user = $this->userIn('approved');
        $clerk = $this->createRole('Payroll clerk', [$this->createPermission('payroll.edit')]);
        $auditor = $this->createRole('Auditor', [$this->createPermission('reports.view')]);
        $this->assignRoles($user, [$clerk, $auditor]);
        $this->actingAs($user)->get(self::GUARDED)->assertOk();

        $this->assignRoles($user, [$auditor]);

        $this->actingAs($user)->get(self::GUARDED)->assertForbidden();
    }

    public function test_deleting_the_role_closes_the_route(): void
    {
        $user = $this->userIn('approved');
        $role = $this->createRole('Payroll clerk', [$this->createPermission('payroll.edit')]);
        $this->assignRoles($user, [$role]);
        $this->actingAs($user)->get(self::GUARDED)->assertOk();

        $this->actingAs($this->admin)->delete("/dashboard/roles/{$role}")->assertSessionHasNoErrors();

        $this->actingAs($user)->get(self::GUARDED)->assertForbidden();
    }

    public function test_a_key_with_no_permission_behind_it_is_denied(): void
    {
        $user = $this->userIn('approved');
        $role = $this->createRole('Payroll clerk', [
            $this->createPermission('payroll.view'),
            $this->createPermission('payroll.edit_all'),
        ]);
        $this->assignRoles($user, [$role]);

        $this->actingAs($user)->get(self::GUARDED)->assertForbidden();
    }

    public function test_deleting_the_permission_closes_the_route(): void
    {
        $user = $this->userIn('approved');
        $edit = $this->createPermission('payroll.edit');
        $this->assignRoles($user, [$this->createRole('Payroll clerk', [$edit])]);
        $this->actingAs($user)->get(self::GUARDED)->assertOk();

        $this->actingAs($this->admin)->delete("/dashboard/permissions/{$edit}")->assertSessionHasNoErrors();

        $this->actingAs($user)->get(self::GUARDED)->assertForbidden();
    }

    public function test_a_platform_admin_passes_with_no_roles_and_even_without_the_permission(): void
    {
        $this->actingAs($this->admin)->get(self::GUARDED)->assertOk();
    }

    public static function notApproved(): array
    {
        return [
            'unverified' => [null],
            'pending' => ['pending'],
            'rejected' => ['rejected'],
            'deactivated' => ['deactivated'],
        ];
    }

    #[DataProvider('notApproved')]
    public function test_a_user_who_is_not_approved_is_denied_even_holding_the_permission(?string $status): void
    {
        $user = $this->userIn($status);
        $this->assignRoles($user, [$this->createRole('Payroll clerk', [$this->createPermission('payroll.edit')])]);

        $this->actingAs($user)->get(self::GUARDED)->assertForbidden();
    }

    public function test_a_deactivated_platform_admin_is_denied(): void
    {
        $other = $this->userIn('approved');
        $other->forceFill(['is_platform_admin' => true])->save();
        $this->actingAs($this->admin)->post("/dashboard/users/{$other->id}/deactivate")->assertSessionHasNoErrors();

        // Deactivation ended their old sessions, so they sign in afresh.
        $this->app['auth']->forgetGuards();
        $this->flushSession()->post('/login', ['email' => $other->email, 'password' => 'password']);
        $this->get(self::GUARDED)->assertForbidden();
        $this->assertAuthenticatedAs($other);
    }

    public function test_a_guest_is_sent_to_sign_in(): void
    {
        $this->get(self::GUARDED)->assertRedirect('/login');
    }
}
