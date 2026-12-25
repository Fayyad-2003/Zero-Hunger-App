<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Claim;
use App\Models\Donation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Tests\TestCase;

class ClaimNotificationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_donor_is_told_about_each_step_of_the_claim(): void
    {
        [$donation, $volunteer, $claim] = $this->claim();
        $this->as($volunteer);

        $this->postJson("/api/v1/claims/{$claim->id}/pickup", ['pickup_code' => $claim->pickup_code])->assertOk();
        $this->postJson("/api/v1/claims/{$claim->id}/deliver")->assertOk();

        $events = $donation->donor->notifications()->oldest()->get()->pluck('data.event')->all();
        $this->assertSame(['claimed', 'picked_up', 'delivered'], $events);

        $first = $donation->donor->notifications()->oldest()->first();
        $this->assertSame('claim-activity', $first->type);
        $this->assertSame([
            'event' => 'claimed',
            'claim_id' => $claim->id,
            'donation_id' => $donation->id,
            'donation_title' => 'فائض خبز اليوم',
            'volunteer_name' => 'سارة',
        ], $first->data);

        $this->assertSame(0, $volunteer->notifications()->count());
    }

    public function test_volunteer_cancel_notifies_the_donor_only(): void
    {
        [$donation, $volunteer, $claim] = $this->claim();
        $this->travel(1)->second(); // timestamps are per second

        $this->as($volunteer)->deleteJson("/api/v1/claims/{$claim->id}")->assertOk();

        $this->assertSame('cancelled', $donation->donor->notifications()->latest()->first()->data['event']);
        $this->assertSame(0, $volunteer->notifications()->count());
    }

    public function test_timeout_release_notifies_donor_and_volunteer(): void
    {
        [$donation, $volunteer] = $this->claim();
        $this->travel(config('claims.pickup_window_minutes') + 1)->minutes();

        $this->artisan('claims:release-stale')->assertSuccessful();

        $this->assertSame('released', $donation->donor->notifications()->latest()->first()->data['event']);
        $this->assertSame('released', $volunteer->notifications()->sole()->data['event']);
    }

    public function test_failed_steps_send_nothing(): void
    {
        [$donation, $volunteer, $claim] = $this->claim();
        $this->as($volunteer);

        $this->postJson("/api/v1/claims/{$claim->id}/deliver")->assertConflict();
        $this->postJson("/api/v1/claims/{$claim->id}/pickup", ['pickup_code' => 'bad'])->assertUnprocessable();

        $this->as($this->user(UserRole::Volunteer))
            ->postJson("/api/v1/donations/{$donation->id}/claim")
            ->assertConflict();

        $this->assertSame(1, $donation->donor->notifications()->count()); // only "claimed"
    }

    public function test_user_lists_counts_and_reads_their_notifications(): void
    {
        [$donation, $volunteer, $claim] = $this->claim();
        $this->travel(1)->second(); // timestamps are per second
        $this->as($volunteer)->deleteJson("/api/v1/claims/{$claim->id}")->assertOk();
        $donor = $donation->donor;

        $this->as($donor)->getJson('/api/v1/notifications/unread-count')
            ->assertOk()->assertJsonPath('data.count', 2);

        $list = $this->getJson('/api/v1/notifications')
            ->assertOk()
            ->assertJsonPath('total', 2)
            ->assertJsonPath('data.0.data.event', 'cancelled')
            ->assertJsonPath('data.0.read_at', null);

        $id = $list->json('data.0.id');
        $this->postJson("/api/v1/notifications/{$id}/read")
            ->assertOk()
            ->assertJsonPath('data.id', $id);
        $this->assertNotNull($donor->notifications()->find($id)->read_at);

        $this->getJson('/api/v1/notifications/unread-count')->assertJsonPath('data.count', 1);

        $this->postJson('/api/v1/notifications/read-all')->assertNoContent();
        $this->getJson('/api/v1/notifications/unread-count')->assertJsonPath('data.count', 0);
    }

    public function test_users_cannot_touch_each_others_notifications(): void
    {
        [$donation] = $this->claim();
        $id = $donation->donor->notifications()->first()->id;

        $this->as($this->user(UserRole::Donor))
            ->postJson("/api/v1/notifications/{$id}/read")
            ->assertNotFound();
        $this->getJson('/api/v1/notifications')->assertJsonPath('total', 0);

        $this->postJson('/api/v1/notifications/'.Str::uuid().'/read')->assertNotFound();
        $this->assertNull($donation->donor->notifications()->first()->read_at);
    }

    /** @return array{Donation, User, Claim} */
    private function claim(): array
    {
        $donation = $this->user(UserRole::Donor)->donations()->create([
            'title' => 'فائض خبز اليوم',
            'quantity_kg' => '12.50',
            'pickup_address' => 'مخبز الحي، الرياض',
            'latitude' => '24.713600',
            'longitude' => '46.675300',
            'expires_at' => now()->addHours(2),
        ]);
        $volunteer = User::factory()->create(['role' => UserRole::Volunteer, 'name' => 'سارة']);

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
