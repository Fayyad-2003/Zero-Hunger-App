<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StoreDonationTest extends TestCase
{
    use RefreshDatabase;

    private const PATH = '/api/v1/donations';

    public function test_donor_can_publish_a_donation(): void
    {
        $donor = User::factory()->create(['role' => UserRole::Donor]);

        $this->withToken($donor->createToken('test')->plainTextToken)
            ->postJson(self::PATH, $this->donationData())
            ->assertCreated()
            ->assertJsonPath('data.donor_id', $donor->id)
            ->assertJsonPath('data.status', 'available');

        $this->assertDatabaseCount('donations', 1);
    }

    public function test_volunteer_cannot_publish_a_donation(): void
    {
        $volunteer = User::factory()->create(['role' => UserRole::Volunteer]);

        $this->withToken($volunteer->createToken('test')->plainTextToken)
            ->postJson(self::PATH, $this->donationData())
            ->assertForbidden();

        $this->assertDatabaseCount('donations', 0);
    }

    public function test_donor_cannot_publish_an_expired_donation(): void
    {
        $donor = User::factory()->create(['role' => UserRole::Donor]);

        $this->withToken($donor->createToken('test')->plainTextToken)
            ->postJson(self::PATH, [
                ...$this->donationData(),
                'expires_at' => now()->subHour()->toISOString(),
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('expires_at');

        $this->assertDatabaseCount('donations', 0);
    }

    private function donationData(): array
    {
        return [
            'title' => 'فائض خبز اليوم',
            'quantity_kg' => '12.50',
            'pickup_address' => 'مخبز الحي، الرياض',
            'latitude' => '24.713600',
            'longitude' => '46.675300',
            'expires_at' => now()->addHours(4)->toISOString(),
        ];
    }
}
