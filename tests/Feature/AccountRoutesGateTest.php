<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Fortify's signed-in /user/* routes (profile, password, two-factor, confirm
 * password) are for Approved Users only, like the rest of the signed-in area.
 */
class AccountRoutesGateTest extends TestCase
{
    use RefreshDatabase;

    public static function accountRoutes(): array
    {
        return [
            'profile information' => ['PUT', '/user/profile-information'],
            'password' => ['PUT', '/user/password'],
            'enable 2FA' => ['POST', '/user/two-factor-authentication'],
            'disable 2FA' => ['DELETE', '/user/two-factor-authentication'],
            'confirm 2FA' => ['POST', '/user/confirmed-two-factor-authentication'],
            'recovery codes' => ['GET', '/user/two-factor-recovery-codes'],
            'regenerate recovery codes' => ['POST', '/user/two-factor-recovery-codes'],
            'qr code' => ['GET', '/user/two-factor-qr-code'],
            'secret key' => ['GET', '/user/two-factor-secret-key'],
            'confirm password page' => ['GET', '/user/confirm-password'],
            'confirm password' => ['POST', '/user/confirm-password'],
            'confirmed password status' => ['GET', '/user/confirmed-password-status'],
        ];
    }

    private function userIn(?string $status): User
    {
        $user = User::factory()->create(['name' => 'Jane Doe']);
        $user->forceFill(['status' => $status])->save();

        return $user;
    }

    #[DataProvider('accountRoutes')]
    public function test_a_user_who_is_not_approved_is_sent_to_the_account_status_page(string $method, string $uri): void
    {
        foreach (['pending', 'rejected', 'deactivated'] as $status) {
            $this->actingAs($this->userIn($status))
                ->withSession(['auth.password_confirmed_at' => time()])
                ->call($method, $uri, ['name' => 'Changed', 'email' => 'changed@example.com'])
                ->assertRedirect('/account-status');
        }

        $this->assertDatabaseMissing('users', ['name' => 'Changed']);
    }

    #[DataProvider('accountRoutes')]
    public function test_a_json_request_from_a_user_who_is_not_approved_is_forbidden(string $method, string $uri): void
    {
        $this->actingAs($this->userIn('pending'))
            ->withSession(['auth.password_confirmed_at' => time()])
            ->json($method, $uri)
            ->assertForbidden();
    }

    public function test_an_approved_user_still_reaches_the_account_routes(): void
    {
        $user = $this->userIn('approved');

        $this->actingAs($user)->from('/profile')
            ->put('/user/profile-information', ['name' => 'Jane Smith', 'email' => $user->email])
            ->assertRedirect('/profile');
        $this->assertDatabaseHas('users', ['id' => $user->id, 'name' => 'Jane Smith']);

        $this->get('/user/confirm-password')->assertOk();
    }

    public function test_a_platform_admin_made_to_set_up_2fa_can_still_turn_it_on(): void
    {
        $admin = $this->userIn('approved');
        $admin->forceFill(['is_platform_admin' => true])->save();

        $this->actingAs($admin)->get('/dashboard')->assertRedirect('/profile');

        $this->withSession(['auth.password_confirmed_at' => time()])
            ->post('/user/two-factor-authentication')
            ->assertSessionHasNoErrors()
            ->assertRedirect();
        $this->assertNotNull($admin->fresh()->two_factor_secret);
    }
}
