<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\EnablesTwoFactor;
use Tests\TestCase;

/**
 * Users holding a Role marked "requires 2FA" are sent to set up two-factor
 * authentication before they reach anything else in the signed-in area.
 */
class RoleTwoFactorRequirementTest extends TestCase
{
    use EnablesTwoFactor;
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        $this->admin = $this->approvedUser(['name' => 'Ada Admin']);
        $this->admin->forceFill(['is_platform_admin' => true])->save();
        $this->enableTwoFactor($this->admin);
    }

    private function approvedUser(array $attributes = []): User
    {
        $user = User::factory()->create($attributes);
        $user->forceFill(['status' => 'approved'])->save();

        return $user;
    }

    private function createRole(string $name, bool $requiresTwoFactor): int
    {
        $this->actingAs($this->admin)
            ->followingRedirects()->post('/dashboard/roles', ['name' => $name, 'description' => 'Something'])
            ->assertSessionHasNoErrors();

        $html = $this->actingAs($this->admin)->get('/dashboard/roles')->getContent();
        preg_match('#'.preg_quote($name, '#').'.*?roles\\\\?/(\d+)#s', $html, $match);
        $roleId = (int) $match[1];

        if ($requiresTwoFactor) {
            $this->setRequiresTwoFactor($roleId, $name, true);
        }

        return $roleId;
    }

    private function setRequiresTwoFactor(int $roleId, string $name, bool $required): void
    {
        $this->actingAs($this->admin)
            ->put("/dashboard/roles/{$roleId}", array_filter([
                'name' => $name,
                'description' => 'Something',
                'requires_two_factor' => $required ? '1' : null,
            ]))
            ->assertSessionHasNoErrors();
    }

    private function assignRoles(User $user, array $roleIds): void
    {
        $this->actingAs($this->admin)
            ->put("/dashboard/users/{$user->id}/roles", ['roles' => $roleIds])
            ->assertRedirect("/dashboard/users/{$user->id}");
    }

    public function test_a_user_holding_a_role_that_requires_two_factor_is_sent_to_set_it_up(): void
    {
        $role = $this->createRole('Payroll clerk', requiresTwoFactor: true);
        $user = $this->approvedUser();
        $this->assignRoles($user, [$role]);

        $this->actingAs($user)->get('/dashboard')->assertRedirect('/profile');
        $this->get('/profile')->assertOk()->assertSee('Turn on two-factor authentication to continue.');
    }

    public function test_setting_up_two_factor_restores_access(): void
    {
        $role = $this->createRole('Payroll clerk', requiresTwoFactor: true);
        $user = $this->approvedUser();
        $this->assignRoles($user, [$role]);
        $this->actingAs($user)->get('/dashboard')->assertRedirect('/profile');

        $this->enableTwoFactor($user);

        $this->actingAs($user)->get('/dashboard')->assertOk();
    }

    public function test_removing_the_role_restores_access(): void
    {
        $role = $this->createRole('Payroll clerk', requiresTwoFactor: true);
        $user = $this->approvedUser();
        $this->assignRoles($user, [$role]);
        $this->actingAs($user)->get('/dashboard')->assertRedirect('/profile');

        $this->assignRoles($user, []);

        $this->actingAs($user)->get('/dashboard')->assertOk();
    }

    public function test_clearing_the_requires_two_factor_flag_restores_access(): void
    {
        $role = $this->createRole('Payroll clerk', requiresTwoFactor: true);
        $user = $this->approvedUser();
        $this->assignRoles($user, [$role]);
        $this->actingAs($user)->get('/dashboard')->assertRedirect('/profile');

        $this->setRequiresTwoFactor($role, 'Payroll clerk', false);

        $this->actingAs($user)->get('/dashboard')->assertOk();
    }

    public function test_users_whose_roles_do_not_require_two_factor_are_unaffected(): void
    {
        $role = $this->createRole('Auditor', requiresTwoFactor: false);
        $withRole = $this->approvedUser();
        $this->assignRoles($withRole, [$role]);

        $this->actingAs($withRole)->get('/dashboard')->assertOk();
        $this->actingAs($this->approvedUser())->get('/dashboard')->assertOk();
    }

    public function test_one_role_that_requires_two_factor_is_enough(): void
    {
        $auditor = $this->createRole('Auditor', requiresTwoFactor: false);
        $clerk = $this->createRole('Payroll clerk', requiresTwoFactor: true);
        $user = $this->approvedUser();
        $this->assignRoles($user, [$auditor, $clerk]);

        $this->actingAs($user)->get('/dashboard')->assertRedirect('/profile');
    }
}
