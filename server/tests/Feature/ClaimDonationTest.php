<?php

namespace Tests\Feature;

use App\Enums\DonationStatus;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class ClaimDonationTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_one_volunteer_can_claim_a_donation(): void
    {
        $donor = User::factory()->create(['role' => UserRole::Donor]);
        $first = User::factory()->create(['role' => UserRole::Volunteer]);
        $second = User::factory()->create(['role' => UserRole::Volunteer]);

        $donation = $donor->donations()->create([
            'title' => 'فائض خبز اليوم',
            'quantity_kg' => '12.50',
            'pickup_address' => 'مخبز الحي، الرياض',
            'latitude' => '24.713600',
            'longitude' => '46.675300',
            'expires_at' => now()->addHour(),
        ]);

        $path = "/api/v1/donations/{$donation->id}/claim";

        $this->withToken($first->createToken('test')->plainTextToken)
            ->postJson($path)
            ->assertCreated()
            ->assertJsonPath('data.volunteer_id', $first->id)
            ->assertJsonPath('data.status', 'active');

        $this->assertSame(DonationStatus::Reserved, $donation->refresh()->status);
        Auth::forgetGuards();

        $this->withToken($second->createToken('test')->plainTextToken)
            ->postJson($path)
            ->assertConflict();

        $this->assertDatabaseCount('claims', 1);
    }
}