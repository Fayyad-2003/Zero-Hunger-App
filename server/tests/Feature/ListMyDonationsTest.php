<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class ListMyDonationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_donor_sees_own_donations_with_the_active_claim(): void
    {
        $donor = User::factory()->create(['role' => UserRole::Donor]);
        $volunteer = User::factory()->create(['role' => UserRole::Volunteer, 'name' => 'سارة']);
        $otherDonor = User::factory()->create(['role' => UserRole::Donor]);

        $attributes = [
            'quantity_kg' => '12.50',
            'pickup_address' => 'مخبز الحي، الرياض',
            'latitude' => '24.713600',
            'longitude' => '46.675300',
            'expires_at' => now()->addHour(),
        ];

        $open = $donor->donations()->create([...$attributes, 'title' => 'متاح']);
        $claimed = $donor->donations()->create([...$attributes, 'title' => 'محجوز']);
        $otherDonor->donations()->create([...$attributes, 'title' => 'ليس لي']);

        $this->withToken($volunteer->createToken('test')->plainTextToken)
            ->postJson("/api/v1/donations/{$claimed->id}/claim")
            ->assertCreated();

        Auth::forgetGuards();

        $this->withToken($donor->createToken('test')->plainTextToken)
            ->getJson('/api/v1/my-donations')
            ->assertOk()
            ->assertJsonPath('total', 2)
            ->assertJsonPath('data.0.id', $claimed->id)
            ->assertJsonPath('data.0.status', 'reserved')
            ->assertJsonPath('data.0.pickup_address', 'مخبز الحي، الرياض')
            ->assertJsonPath('data.0.active_claim.status', 'active')
            ->assertJsonPath('data.0.active_claim.volunteer.name', 'سارة')
            ->assertJsonMissingPath('data.0.active_claim.pickup_code')
            ->assertJsonMissingPath('data.0.active_claim.volunteer.email')
            ->assertJsonPath('data.1.id', $open->id)
            ->assertJsonPath('data.1.active_claim', null);
    }
}
