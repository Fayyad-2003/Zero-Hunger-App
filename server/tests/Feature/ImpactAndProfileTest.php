<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Claim;
use App\Models\Donation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ImpactAndProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_points_are_given_on_delivery_only(): void
    {
        [$donation, $volunteer, $claim] = $this->claim('12.50');
        $donor = $donation->donor;
        $this->assertSame([0, 0], $this->scores($donor, $volunteer)); // nothing for claiming

        $this->as($volunteer)->postJson("/api/v1/claims/{$claim->id}/pickup", ['pickup_code' => $claim->pickup_code])->assertOk();
        $this->assertSame([0, 0], $this->scores($donor, $volunteer));

        $this->postJson("/api/v1/claims/{$claim->id}/deliver")->assertOk();
        $this->assertSame([13, 25], $this->scores($donor, $volunteer)); // 12.5 kg: 1/kg and 2/kg, rounded up

        $this->postJson("/api/v1/claims/{$claim->id}/deliver")->assertConflict();
        $this->assertSame([13, 25], $this->scores($donor, $volunteer)); // never counted twice
    }

    public function test_claiming_and_cancelling_earns_nothing(): void
    {
        [$donation, $volunteer, $claim] = $this->claim('20.00');

        $this->as($volunteer)->deleteJson("/api/v1/claims/{$claim->id}")->assertOk();
        $this->postJson("/api/v1/donations/{$donation->id}/claim")->assertCreated();

        $this->assertSame([0, 0], $this->scores($donation->donor, $volunteer));
    }

    public function test_points_per_kg_come_from_config(): void
    {
        config(['impact.volunteer_points_per_kg' => 3, 'impact.donor_points_per_kg' => 0]);
        [$donation, $volunteer, $claim] = $this->claim('1.10');

        $this->as($volunteer)->postJson("/api/v1/claims/{$claim->id}/pickup", ['pickup_code' => $claim->pickup_code]);
        $this->postJson("/api/v1/claims/{$claim->id}/deliver")->assertOk();

        $this->assertSame([0, 4], $this->scores($donation->donor, $volunteer)); // 3.3 rounds up to 4
    }

    public function test_profile_shows_score_and_stats_for_each_role(): void
    {
        [$donation, $volunteer, $claim] = $this->claim('12.50');
        $this->as($volunteer)->postJson("/api/v1/claims/{$claim->id}/pickup", ['pickup_code' => $claim->pickup_code]);
        $this->postJson("/api/v1/claims/{$claim->id}/deliver")->assertOk();

        $donor = $donation->donor;
        $this->donation($donor, '3.00'); // still available

        $this->as($donor)->getJson('/api/v1/profile')
            ->assertOk()
            ->assertJsonPath('data.user.id', $donor->id)
            ->assertJsonPath('data.user.impact_score', 13)
            ->assertJsonPath('data.stats.delivered_count', 1)
            ->assertJsonPath('data.stats.delivered_kg', 12.5)
            ->assertJsonPath('data.stats.in_progress_count', 1);

        $this->as($volunteer)->getJson('/api/v1/profile')
            ->assertOk()
            ->assertJsonPath('data.user.impact_score', 25)
            ->assertJsonPath('data.stats.delivered_count', 1)
            ->assertJsonPath('data.stats.delivered_kg', 12.5)
            ->assertJsonPath('data.stats.in_progress_count', 0);

        $this->as($this->user(UserRole::Recipient))->getJson('/api/v1/profile')
            ->assertOk()
            ->assertJsonPath('data.stats.delivered_count', 0);
    }

    public function test_profile_needs_sign_in(): void
    {
        $this->getJson('/api/v1/profile')->assertUnauthorized();
        $this->patchJson('/api/v1/profile', ['name' => 'x'])->assertUnauthorized();
        $this->putJson('/api/v1/profile/password')->assertUnauthorized();
    }

    public function test_user_updates_name_and_phone_only(): void
    {
        $user = $this->user(UserRole::Donor);

        $this->as($user)->patchJson('/api/v1/profile', [
            'name' => 'مخبز الحي',
            'phone' => ' +966 50 123 4567 ',
            'email' => 'new@example.test',
            'role' => 'admin',
            'impact_score' => 999,
        ])
            ->assertOk()
            ->assertJsonPath('data.name', 'مخبز الحي')
            ->assertJsonPath('data.phone', '+966 50 123 4567');

        $user->refresh();
        $this->assertNotSame('new@example.test', $user->email);
        $this->assertSame(UserRole::Donor, $user->role);
        $this->assertSame(0, $user->impact_score);

        $this->patchJson('/api/v1/profile', ['phone' => ''])->assertOk()->assertJsonPath('data.phone', null);

        $this->patchJson('/api/v1/profile', ['name' => '', 'phone' => '05-abc'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'phone']);
    }

    public function test_password_change_checks_the_current_one_and_signs_out_other_sessions(): void
    {
        $user = $this->user(UserRole::Volunteer);
        $user->createToken('phone'); // another device

        $this->as($user);
        $this->putJson('/api/v1/profile/password', [
            'current_password' => 'wrong-password',
            'password' => 'a-new-long-password',
            'password_confirmation' => 'a-new-long-password',
        ])->assertUnprocessable()->assertJsonValidationErrors('current_password');

        $this->putJson('/api/v1/profile/password', [
            'current_password' => 'password',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertUnprocessable()->assertJsonValidationErrors('password');

        $this->putJson('/api/v1/profile/password', [
            'current_password' => 'password',
            'password' => 'a-new-long-password',
            'password_confirmation' => 'a-new-long-password',
        ])->assertNoContent();

        $this->assertTrue(Hash::check('a-new-long-password', $user->fresh()->password));
        $this->assertSame(['test'], $user->tokens()->pluck('name')->all()); // only this session is left

        Auth::forgetGuards();
        $this->getJson('/api/v1/profile')->assertOk(); // still signed in here
    }

    /** @return array{Donation, User, Claim} */
    private function claim(string $kilograms): array
    {
        $donation = $this->donation($this->user(UserRole::Donor), $kilograms);
        $volunteer = $this->user(UserRole::Volunteer);

        $id = $this->as($volunteer)
            ->postJson("/api/v1/donations/{$donation->id}/claim")
            ->assertCreated()
            ->json('data.id');

        return [$donation, $volunteer, Claim::findOrFail($id)];
    }

    private function donation(User $donor, string $kilograms): Donation
    {
        return $donor->donations()->create([
            'title' => 'فائض خبز اليوم',
            'quantity_kg' => $kilograms,
            'pickup_address' => 'مخبز الحي، الرياض',
            'latitude' => '24.713600',
            'longitude' => '46.675300',
            'expires_at' => now()->addHours(2),
        ]);
    }

    /** @return array{int, int} */
    private function scores(User $donor, User $volunteer): array
    {
        return [$donor->fresh()->impact_score, $volunteer->fresh()->impact_score];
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
