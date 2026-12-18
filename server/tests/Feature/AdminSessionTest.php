<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class AdminSessionTest extends TestCase
{
    use RefreshDatabase;

    private const PATH = '/api/v1/admin/session';

    public function test_admin_session_can_be_restored_and_is_invalidated_on_logout(): void
    {
        config(['session.driver' => 'database']);
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $login = $this->postJson(self::PATH, [
            'email' => $admin->email,
            'password' => 'password',
        ], ['Origin' => config('admin.origin')])
            ->assertOk()
            ->assertJsonPath('data.role', 'admin')
            ->assertJsonMissingPath('data.token');

        $cookie = $login->getCookie(config('session.cookie'), false);
        $this->assertNotNull($cookie);
        $this->assertTrue($cookie->isHttpOnly());

        Auth::forgetGuards();
        $this->withCredentials()
            ->withUnencryptedCookie($cookie->getName(), $cookie->getValue())
            ->getJson(self::PATH)
            ->assertOk()
            ->assertJsonPath('data.id', $admin->id);

        Auth::forgetGuards();
        $this->deleteJson(self::PATH, headers: ['Origin' => config('admin.origin')])
            ->assertNoContent();

        Auth::forgetGuards();
        $this->getJson(self::PATH)->assertUnauthorized();
    }

    public function test_valid_donor_credentials_do_not_create_an_admin_session(): void
    {
        $donor = User::factory()->create(['role' => UserRole::Donor]);

        $this->postJson(self::PATH, [
            'email' => $donor->email,
            'password' => 'password',
        ], ['Origin' => config('admin.origin')])->assertForbidden();

        Auth::forgetGuards();
        $this->getJson(self::PATH)->assertUnauthorized();
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_only_requests_from_the_admin_origin_can_change_the_session(): void
    {
        $this->postJson(self::PATH)->assertForbidden();
        $this->deleteJson(self::PATH, headers: ['Origin' => 'https://other.example'])->assertForbidden();
    }

    public function test_invalid_credentials_do_not_open_an_admin_session(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $this->postJson(self::PATH, [
            'email' => $admin->email,
            'password' => 'wrong-password',
        ], ['Origin' => config('admin.origin')])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');
    }
}
