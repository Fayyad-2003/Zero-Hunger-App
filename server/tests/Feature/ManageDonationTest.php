<?php

namespace Tests\Feature;

use App\Enums\DonationStatus;
use App\Enums\UserRole;
use App\Models\Donation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class ManageDonationTest extends TestCase
{
    use RefreshDatabase;

    public function test_anyone_signed_in_sees_an_available_donation_without_its_location(): void
    {
        $donation = $this->donation();

        $this->as($this->user(UserRole::Volunteer))
            ->getJson("/api/v1/donations/{$donation->id}")
            ->assertOk()
            ->assertJsonPath('data.title', 'فائض خبز اليوم')
            ->assertJsonPath('data.status', 'available')
            ->assertJsonPath('data.donor.name', $donation->donor->name)
            ->assertJsonMissingPath('data.pickup_address')
            ->assertJsonMissingPath('data.latitude')
            ->assertJsonMissingPath('data.donor.email');
    }

    public function test_owner_and_claiming_volunteer_see_the_location(): void
    {
        $donation = $this->donation();
        $volunteer = $this->user(UserRole::Volunteer);

        $this->as($donation->donor)
            ->getJson("/api/v1/donations/{$donation->id}")
            ->assertOk()
            ->assertJsonPath('data.pickup_address', 'مخبز الحي، الرياض');

        $this->as($volunteer)->postJson("/api/v1/donations/{$donation->id}/claim")->assertCreated();

        $this->as($volunteer)
            ->getJson("/api/v1/donations/{$donation->id}")
            ->assertOk()
            ->assertJsonPath('data.status', 'reserved')
            ->assertJsonPath('data.pickup_address', 'مخبز الحي، الرياض')
            ->assertJsonMissingPath('data.active_claim');

        $this->as($donation->donor)
            ->getJson("/api/v1/donations/{$donation->id}")
            ->assertJsonPath('data.active_claim.volunteer.name', $volunteer->name)
            ->assertJsonMissingPath('data.active_claim.pickup_code');
    }

    public function test_reserved_donation_is_hidden_from_other_users(): void
    {
        $donation = $this->donation(['status' => DonationStatus::Reserved]);

        $this->as($this->user(UserRole::Volunteer))
            ->getJson("/api/v1/donations/{$donation->id}")
            ->assertForbidden();
    }

    public function test_owner_updates_an_available_donation(): void
    {
        $donation = $this->donation();
        $expiresAt = now()->addHours(6)->startOfMinute();

        $this->as($donation->donor)
            ->patchJson("/api/v1/donations/{$donation->id}", [
                'title' => 'خبز وكعك',
                'quantity_kg' => '20.00',
                'expires_at' => $expiresAt->toISOString(),
            ])
            ->assertOk()
            ->assertJsonPath('data.title', 'خبز وكعك')
            ->assertJsonPath('data.quantity_kg', '20.00')
            ->assertJsonPath('data.pickup_address', 'مخبز الحي، الرياض');

        $donation->refresh();
        $this->assertTrue($donation->expires_at->equalTo($expiresAt));
    }

    public function test_update_is_validated(): void
    {
        $donation = $this->donation();

        $this->as($donation->donor)
            ->patchJson("/api/v1/donations/{$donation->id}", [
                'title' => '',
                'expires_at' => now()->subHour()->toISOString(),
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['title', 'expires_at']);
    }

    public function test_only_the_owner_can_update_or_cancel(): void
    {
        $donation = $this->donation();
        $this->as($this->user(UserRole::Donor));

        $this->patchJson("/api/v1/donations/{$donation->id}", ['title' => 'x'])->assertForbidden();
        $this->deleteJson("/api/v1/donations/{$donation->id}")->assertForbidden();

        $this->assertSame(DonationStatus::Available, $donation->refresh()->status);
    }

    public function test_claimed_donation_cannot_be_updated_or_cancelled(): void
    {
        $donation = $this->donation();
        $this->as($this->user(UserRole::Volunteer))
            ->postJson("/api/v1/donations/{$donation->id}/claim")
            ->assertCreated();

        $this->as($donation->donor);
        $this->patchJson("/api/v1/donations/{$donation->id}", ['title' => 'x'])->assertForbidden();
        $this->deleteJson("/api/v1/donations/{$donation->id}")->assertForbidden();

        $this->assertSame('فائض خبز اليوم', $donation->refresh()->title);
    }

    public function test_cancelling_keeps_the_record_even_after_an_earlier_claim(): void
    {
        $donation = $this->donation();
        $volunteer = $this->user(UserRole::Volunteer);

        $claimId = $this->as($volunteer)
            ->postJson("/api/v1/donations/{$donation->id}/claim")
            ->json('data.id');
        $this->as($volunteer)->deleteJson("/api/v1/claims/{$claimId}")->assertOk();

        $this->as($donation->donor)
            ->deleteJson("/api/v1/donations/{$donation->id}")
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled');

        $this->assertDatabaseHas('donations', ['id' => $donation->id, 'status' => 'cancelled']);

        $this->getJson('/api/v1/donations')->assertJsonCount(0, 'data');
    }

    public function test_expire_command_marks_only_unclaimed_past_donations(): void
    {
        $expired = $this->donation();
        $fresh = $this->donation(['expires_at' => now()->addDay()]);
        $reserved = $this->donation(['status' => DonationStatus::Reserved]);

        $this->travel(2)->hours();

        $this->artisan('donations:expire')
            ->expectsOutputToContain('Expired 1 donation(s).')
            ->assertSuccessful();

        $this->assertSame(DonationStatus::Expired, $expired->refresh()->status);
        $this->assertSame(DonationStatus::Available, $fresh->refresh()->status);
        $this->assertSame(DonationStatus::Reserved, $reserved->refresh()->status);
    }

    private function donation(array $overrides = []): Donation
    {
        $donation = $this->user(UserRole::Donor)->donations()->create([
            'title' => 'فائض خبز اليوم',
            'quantity_kg' => '12.50',
            'pickup_address' => 'مخبز الحي، الرياض',
            'latitude' => '24.713600',
            'longitude' => '46.675300',
            'expires_at' => $overrides['expires_at'] ?? now()->addHour(),
        ]);

        if (isset($overrides['status'])) {
            $donation->forceFill(['status' => $overrides['status']])->save();
        }

        return $donation->refresh();
    }

    private function user(UserRole $role): User
    {
        return User::factory()->create(['role' => $role]);
    }

    private function as(User $user): static
    {
        Auth::forgetGuards();

        return $this->withToken($user->createToken('test')->plainTextToken);
    }
}
