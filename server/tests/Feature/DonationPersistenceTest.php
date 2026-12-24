<?php

namespace Tests\Feature;

use App\Enums\DonationStatus;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DonationPersistenceTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_donation_belongs_to_its_donor_and_starts_available(): void
    {
        $donor = User::factory()->create(['role' => UserRole::Donor]);

        $donation = $donor->donations()->create([
            'title' => 'فائض خبز اليوم',
            'description' => 'خبز معبأ وجاهز للاستلام.',
            'quantity_kg' => '12.50',
            'pickup_address' => 'مخبز الحي، الرياض',
            'latitude' => '24.713600',
            'longitude' => '46.675300',
            'expires_at' => now()->addHours(4),
        ]);

        $donation->refresh();

        $this->assertTrue($donation->donor->is($donor));
        $this->assertSame(DonationStatus::Available, $donation->status);
        $this->assertSame('12.50', $donation->quantity_kg);
        $this->assertTrue($donation->expires_at->isFuture());
    }
}