<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_admin_profile(): void
    {
        $this->getJson('/api/v1/admin/me')
            ->assertUnauthorized();
    }

    public function test_donor_cannot_access_admin_profile(): void
    {
        $donor = User::factory()->create(['role' => UserRole::Donor]);
        $token = $donor->createToken('test')->plainTextToken;

        $this->withToken($token)
            ->getJson('/api/v1/admin/me')
            ->assertForbidden();
    }

    public function test_admin_can_access_admin_profile(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $token = $admin->createToken('test')->plainTextToken;

        $this->withToken($token)
            ->getJson('/api/v1/admin/me')
            ->assertOk()
            ->assertJsonPath('data.id', $admin->id)
            ->assertJsonPath('data.role', 'admin');
    }
}