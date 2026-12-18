<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ListDonationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_list_contains_only_available_and_unexpired_donations(): void
    {
        $donor = User::factory()->create(['role' => UserRole::Donor]);
        $volunteer = User::factory()->create(['role' => UserRole::Volunteer]);

        $attributes = [
            'quantity_kg' => '12.50',
            'pickup_address' => 'مخبز الحي، الرياض',
            'latitude' => '24.713600',
            'longitude' => '46.675300',
        ];

        $available = $donor->donations()->create([
            ...$attributes,
            'title' => 'تبرع متاح',
            'expires_at' => now()->addHour(),
        ]);

        $donor->donations()->create([
            ...$attributes,
            'title' => 'تبرع منتهي',
            'expires_at' => now()->subHour(),
        ]);

        $reserved = $donor->donations()->create([
            ...$attributes,
            'title' => 'تبرع محجوز',
            'expires_at' => now()->addHour(),
        ]);
        $reserved->forceFill(['status' => 'reserved'])->save();

        $this->withToken($volunteer->createToken('test')->plainTextToken)
            ->getJson('/api/v1/donations')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $available->id)
            ->assertJsonPath('total', 1)
            ->assertJsonMissingPath('data.0.pickup_address');
    }
}