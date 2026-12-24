<?php

namespace Tests\Feature;

use App\Enums\ClaimStatus;
use App\Enums\DonationStatus;
use App\Enums\UserRole;
use App\Models\Claim;
use App\Models\Donation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ClaimLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_pickup_code_is_stored_encrypted_and_shown_only_to_the_donor(): void
    {
        [$donation, $volunteer, $claim] = $this->claimedDonation();

        $code = $claim->pickup_code;
        $this->assertMatchesRegularExpression('/^\d{6}$/', $code);
        $this->assertNotSame($code, DB::table('claims')->value('pickup_code'));

        $this->as($donation->donor)
            ->getJson("/api/v1/donations/{$donation->id}/pickup-code")
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertJsonPath('data.pickup_code', $code);

        $this->as($volunteer)
            ->getJson("/api/v1/donations/{$donation->id}/pickup-code")
            ->assertForbidden();

        $this->as($this->user(UserRole::Donor))
            ->getJson("/api/v1/donations/{$donation->id}/pickup-code")
            ->assertForbidden();
    }

    public function test_volunteer_picks_up_with_the_correct_code(): void
    {
        [$donation, $volunteer, $claim] = $this->claimedDonation();

        $this->as($volunteer)
            ->postJson("/api/v1/claims/{$claim->id}/pickup", ['pickup_code' => $claim->pickup_code])
            ->assertOk()
            ->assertJsonPath('data.status', 'picked_up')
            ->assertJsonPath('data.donation.status', 'picked_up')
            ->assertJsonMissingPath('data.pickup_code');

        $claim->refresh();
        $this->assertSame(ClaimStatus::PickedUp, $claim->status);
        $this->assertNotNull($claim->picked_up_at);
        $this->assertNull($claim->pickup_code);
        $this->assertSame(DonationStatus::PickedUp, $donation->refresh()->status);

        Auth::forgetGuards();
        $this->as($donation->donor)
            ->getJson("/api/v1/donations/{$donation->id}/pickup-code")
            ->assertConflict();
    }

    public function test_wrong_code_is_rejected_and_changes_nothing(): void
    {
        [$donation, $volunteer, $claim] = $this->claimedDonation();
        $wrong = $claim->pickup_code === '000000' ? '111111' : '000000';

        $this->as($volunteer)
            ->postJson("/api/v1/claims/{$claim->id}/pickup", ['pickup_code' => $wrong])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('pickup_code');

        $this->assertSame(ClaimStatus::Active, $claim->refresh()->status);
        $this->assertSame(DonationStatus::Reserved, $donation->refresh()->status);
    }

    public function test_pickup_attempts_are_rate_limited(): void
    {
        [, $volunteer, $claim] = $this->claimedDonation();
        $this->as($volunteer);

        foreach (range(1, 5) as $attempt) {
            $this->postJson("/api/v1/claims/{$claim->id}/pickup", ['pickup_code' => 'abc'])
                ->assertUnprocessable();
        }

        $this->postJson("/api/v1/claims/{$claim->id}/pickup", ['pickup_code' => $claim->pickup_code])
            ->assertTooManyRequests();
    }

    public function test_only_the_claiming_volunteer_can_manage_the_claim(): void
    {
        [$donation, , $claim] = $this->claimedDonation();
        $other = $this->user(UserRole::Volunteer);

        $this->as($other)
            ->postJson("/api/v1/claims/{$claim->id}/pickup", ['pickup_code' => $claim->pickup_code])
            ->assertForbidden();
        $this->postJson("/api/v1/claims/{$claim->id}/deliver")->assertForbidden();
        $this->deleteJson("/api/v1/claims/{$claim->id}")->assertForbidden();

        Auth::forgetGuards();
        $this->as($donation->donor)
            ->deleteJson("/api/v1/claims/{$claim->id}")
            ->assertForbidden();

        $this->assertSame(ClaimStatus::Active, $claim->refresh()->status);
    }

    public function test_delivery_requires_pickup_first(): void
    {
        [$donation, $volunteer, $claim] = $this->claimedDonation();
        $this->as($volunteer);

        $this->postJson("/api/v1/claims/{$claim->id}/deliver")->assertConflict();

        $this->postJson("/api/v1/claims/{$claim->id}/pickup", ['pickup_code' => $claim->pickup_code])
            ->assertOk();

        $this->postJson("/api/v1/claims/{$claim->id}/deliver", ['notes' => 'سُلّمت لجمعية الحي'])
            ->assertOk()
            ->assertJsonPath('data.status', 'delivered')
            ->assertJsonPath('data.notes', 'سُلّمت لجمعية الحي')
            ->assertJsonPath('data.donation.status', 'delivered');

        $this->assertNotNull($claim->refresh()->delivered_at);
        $this->assertSame(DonationStatus::Delivered, $donation->refresh()->status);

        $this->postJson("/api/v1/claims/{$claim->id}/deliver")->assertConflict();
    }

    public function test_cancelled_donation_can_be_claimed_again(): void
    {
        [$donation, $volunteer, $claim] = $this->claimedDonation();

        $this->as($volunteer)
            ->deleteJson("/api/v1/claims/{$claim->id}")
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled');

        $this->assertNull($claim->refresh()->pickup_code);
        $this->assertSame(DonationStatus::Available, $donation->refresh()->status);

        Auth::forgetGuards();
        $this->as($this->user(UserRole::Volunteer))
            ->postJson("/api/v1/donations/{$donation->id}/claim")
            ->assertCreated();

        $this->assertSame(DonationStatus::Reserved, $donation->refresh()->status);
        $this->assertDatabaseCount('claims', 2);
    }

    public function test_cancelling_after_expiry_marks_the_donation_expired(): void
    {
        [$donation, $volunteer, $claim] = $this->claimedDonation();
        $this->travel(2)->hours();

        $this->as($volunteer)
            ->deleteJson("/api/v1/claims/{$claim->id}")
            ->assertOk();

        $this->assertSame(DonationStatus::Expired, $donation->refresh()->status);
    }

    public function test_claim_cannot_be_cancelled_after_pickup(): void
    {
        [$donation, $volunteer, $claim] = $this->claimedDonation();
        $this->as($volunteer);

        $this->postJson("/api/v1/claims/{$claim->id}/pickup", ['pickup_code' => $claim->pickup_code])
            ->assertOk();

        $this->deleteJson("/api/v1/claims/{$claim->id}")->assertConflict();
        $this->assertSame(DonationStatus::PickedUp, $donation->refresh()->status);
    }

    public function test_volunteer_lists_only_their_own_claims(): void
    {
        [, $volunteer, $claim] = $this->claimedDonation();
        $this->claimedDonation();

        $this->as($volunteer)
            ->getJson('/api/v1/claims')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $claim->id)
            ->assertJsonPath('data.0.donation.pickup_address', 'مخبز الحي، الرياض')
            ->assertJsonMissingPath('data.0.pickup_code')
            ->assertJsonPath('total', 1);
    }

    /** @return array{Donation, User, Claim} */
    private function claimedDonation(): array
    {
        $donor = $this->user(UserRole::Donor);
        $volunteer = $this->user(UserRole::Volunteer);

        $donation = $donor->donations()->create([
            'title' => 'فائض خبز اليوم',
            'quantity_kg' => '12.50',
            'pickup_address' => 'مخبز الحي، الرياض',
            'latitude' => '24.713600',
            'longitude' => '46.675300',
            'expires_at' => now()->addHour(),
        ]);

        $id = $this->as($volunteer)
            ->postJson("/api/v1/donations/{$donation->id}/claim")
            ->assertCreated()
            ->assertJsonMissingPath('data.pickup_code')
            ->json('data.id');

        Auth::forgetGuards();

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
