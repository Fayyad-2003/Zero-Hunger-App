<?php

namespace Tests\Feature;

use App\Enums\ClaimStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Donation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_users_start_active_with_zero_impact_score(): void
    {
        $user = User::factory()->create(['role' => UserRole::Donor])->refresh();

        $this->assertSame(UserStatus::Active, $user->status);
        $this->assertSame(0, $user->impact_score);

        $this->withToken($user->createToken('test')->plainTextToken)
            ->getJson('/api/v1/me')
            ->assertOk()
            ->assertJsonPath('data.status', 'active')
            ->assertJsonPath('data.impact_score', 0)
            ->assertJsonMissingPath('data.password');
    }

    public function test_status_and_impact_score_cannot_be_mass_assigned(): void
    {
        $user = User::factory()->create();

        $user->fill(['status' => 'suspended', 'impact_score' => 999])->save();

        $user->refresh();
        $this->assertSame(UserStatus::Active, $user->status);
        $this->assertSame(0, $user->impact_score);
    }

    public function test_active_claim_ignores_cancelled_claims(): void
    {
        $donation = $this->donation();
        $volunteer = User::factory()->create(['role' => UserRole::Volunteer]);

        $cancelled = $donation->claims()->make();
        $cancelled->volunteer()->associate($volunteer);
        $cancelled->forceFill(['status' => ClaimStatus::Cancelled])->save();

        $this->assertNull($donation->activeClaim()->first());

        $active = $donation->claims()->make();
        $active->volunteer()->associate($volunteer);
        $active->save();

        $this->assertTrue($donation->activeClaim()->first()->is($active));
        $this->assertCount(2, $volunteer->claims);
    }

    public function test_claim_response_never_exposes_the_pickup_code_hash(): void
    {
        $donation = $this->donation();
        $volunteer = User::factory()->create(['role' => UserRole::Volunteer]);

        $this->withToken($volunteer->createToken('test')->plainTextToken)
            ->postJson("/api/v1/donations/{$donation->id}/claim")
            ->assertCreated()
            ->assertJsonMissingPath('data.pickup_code_hash')
            ->assertJsonPath('data.donation_id', $donation->id);
    }

    public function test_donation_policy_limits_editing_to_the_owner_while_available(): void
    {
        $donation = $this->donation();
        $owner = $donation->donor;
        $other = User::factory()->create(['role' => UserRole::Donor]);

        $this->assertTrue($owner->can('update', $donation));
        $this->assertFalse($other->can('update', $donation));

        $donation->forceFill(['status' => 'reserved'])->save();

        $this->assertFalse($owner->can('update', $donation));
        $this->assertFalse($other->can('view', $donation));
        $this->assertTrue($owner->can('view', $donation));
    }

    public function test_claim_policy_lets_volunteer_manage_and_donor_view(): void
    {
        $donation = $this->donation();
        $volunteer = User::factory()->create(['role' => UserRole::Volunteer]);
        $stranger = User::factory()->create(['role' => UserRole::Volunteer]);

        $claim = $donation->claims()->make();
        $claim->volunteer()->associate($volunteer);
        $claim->save();

        $this->assertTrue($volunteer->can('manage', $claim));
        $this->assertTrue($donation->donor->can('view', $claim));
        $this->assertFalse($donation->donor->can('manage', $claim));
        $this->assertFalse($stranger->can('view', $claim));
    }

    private function donation(): Donation
    {
        $donor = User::factory()->create(['role' => UserRole::Donor]);

        return $donor->donations()->create([
            'title' => 'فائض خبز اليوم',
            'quantity_kg' => '12.50',
            'pickup_address' => 'مخبز الحي، الرياض',
            'latitude' => '24.713600',
            'longitude' => '46.675300',
            'expires_at' => now()->addHour(),
        ]);
    }
}