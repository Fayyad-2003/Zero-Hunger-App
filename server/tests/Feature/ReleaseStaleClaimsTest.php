<?php

namespace Tests\Feature;

use App\Enums\ClaimCancelReason;
use App\Enums\ClaimStatus;
use App\Enums\DonationStatus;
use App\Enums\UserRole;
use App\Models\Claim;
use App\Models\Donation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class ReleaseStaleClaimsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['claims.pickup_window_minutes' => 45]);
    }

    public function test_claim_not_picked_up_in_time_is_released(): void
    {
        [$donation, , $claim] = $this->claim();

        $this->travel(46)->minutes();

        $this->artisan('claims:release-stale')
            ->expectsOutputToContain('Released 1 claim(s).')
            ->assertSuccessful();

        $claim->refresh();
        $this->assertSame(ClaimStatus::Cancelled, $claim->status);
        $this->assertSame(ClaimCancelReason::Timeout, $claim->cancel_reason);
        $this->assertNull($claim->pickup_code);
        $this->assertSame(DonationStatus::Available, $donation->refresh()->status);
    }

    public function test_released_donation_can_be_claimed_by_someone_else(): void
    {
        [$donation] = $this->claim(expiresInMinutes: 180);
        $this->travel(46)->minutes();
        $this->artisan('claims:release-stale')->assertSuccessful();

        $this->as($this->user(UserRole::Volunteer))
            ->postJson("/api/v1/donations/{$donation->id}/claim")
            ->assertCreated();

        $this->assertSame(DonationStatus::Reserved, $donation->refresh()->status);
    }

    public function test_recent_and_picked_up_claims_are_left_alone(): void
    {
        [, , $recent] = $this->claim();
        $this->travel(30)->minutes();

        [, $volunteer, $pickedUp] = $this->claim(expiresInMinutes: 180);
        $this->as($volunteer)
            ->postJson("/api/v1/claims/{$pickedUp->id}/pickup", ['pickup_code' => $pickedUp->pickup_code])
            ->assertOk();

        $this->travel(20)->minutes(); // recent: 50 min old, pickedUp: 20 min old

        $this->artisan('claims:release-stale')
            ->expectsOutputToContain('Released 1 claim(s).');

        $this->assertSame(ClaimStatus::Cancelled, $recent->refresh()->status);
        $this->assertSame(ClaimStatus::PickedUp, $pickedUp->refresh()->status);
    }

    public function test_release_after_expiry_marks_the_donation_expired(): void
    {
        [$donation] = $this->claim(expiresInMinutes: 30);
        $this->travel(46)->minutes();

        $this->artisan('claims:release-stale')->assertSuccessful();

        $this->assertSame(DonationStatus::Expired, $donation->refresh()->status);
    }

    public function test_window_comes_from_config(): void
    {
        config(['claims.pickup_window_minutes' => 10]);
        [, , $claim] = $this->claim();

        $this->travel(11)->minutes();
        $this->artisan('claims:release-stale')->assertSuccessful();

        $this->assertSame(ClaimStatus::Cancelled, $claim->refresh()->status);
    }

    public function test_released_claim_no_longer_shows_the_pickup_location(): void
    {
        [, $volunteer] = $this->claim();
        $this->travel(46)->minutes();
        $this->artisan('claims:release-stale')->assertSuccessful();

        $this->as($volunteer)
            ->getJson('/api/v1/claims')
            ->assertJsonPath('data.0.status', 'cancelled')
            ->assertJsonPath('data.0.cancel_reason', 'timeout')
            ->assertJsonPath('data.0.donation.title', 'فائض خبز اليوم')
            ->assertJsonMissingPath('data.0.donation.pickup_address')
            ->assertJsonMissingPath('data.0.donation.latitude');
    }

    public function test_volunteer_cancel_is_recorded_with_its_reason(): void
    {
        [, $volunteer, $claim] = $this->claim();

        $this->as($volunteer)
            ->deleteJson("/api/v1/claims/{$claim->id}")
            ->assertOk()
            ->assertJsonPath('data.cancel_reason', 'volunteer')
            ->assertJsonPath('data.pickup_deadline', null);
    }

    public function test_active_claim_shows_its_pickup_deadline(): void
    {
        $this->freezeSecond();
        [$donation, $volunteer, $claim] = $this->claim();
        $deadline = $claim->created_at->copy()->addMinutes(45)->toISOString();

        $this->as($volunteer)
            ->getJson('/api/v1/claims')
            ->assertJsonPath('data.0.pickup_deadline', $deadline)
            ->assertJsonPath('data.0.cancel_reason', null);

        $this->as($donation->donor)
            ->getJson('/api/v1/my-donations')
            ->assertJsonPath('data.0.active_claim.pickup_deadline', $deadline);
    }

    /** @return array{Donation, User, Claim} */
    private function claim(int $expiresInMinutes = 120): array
    {
        $donation = $this->user(UserRole::Donor)->donations()->create([
            'title' => 'فائض خبز اليوم',
            'quantity_kg' => '12.50',
            'pickup_address' => 'مخبز الحي، الرياض',
            'latitude' => '24.713600',
            'longitude' => '46.675300',
            'expires_at' => now()->addMinutes($expiresInMinutes),
        ]);
        $volunteer = $this->user(UserRole::Volunteer);

        $id = $this->as($volunteer)
            ->postJson("/api/v1/donations/{$donation->id}/claim")
            ->assertCreated()
            ->json('data.id');

        return [$donation, $volunteer, Claim::findOrFail($id)];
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
