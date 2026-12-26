<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Donation;
use App\Models\User;
use App\Support\Geo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NearbyDonationsTest extends TestCase
{
    use RefreshDatabase;

    // Riyadh, Kingdom Centre.
    private const LAT = 24.7114;

    private const LNG = 46.6744;

    public function test_nearby_list_is_sorted_by_distance_within_the_radius(): void
    {
        $far = $this->donation('بعيد', 24.7700, 46.6744);      // ~6.5 km north
        $near = $this->donation('قريب', 24.7200, 46.6744);     // ~1 km north
        $this->donation('خارج النطاق', 24.9500, 46.6744);       // ~26 km north
        $this->donation('مدينة أخرى', 21.4858, 39.1925);        // Jeddah

        $response = $this->asVolunteer()
            ->getJson('/api/v1/donations?lat='.self::LAT.'&lng='.self::LNG.'&radius_km=10')
            ->assertOk()
            ->assertJsonPath('total', 2)
            ->assertJsonPath('data.0.id', $near->id)
            ->assertJsonPath('data.1.id', $far->id);

        $this->assertEqualsWithDelta(1.0, $response->json('data.0.distance_km'), 0.6);
        $this->assertEqualsWithDelta(6.5, $response->json('data.1.distance_km'), 0.6);
    }

    public function test_nearby_results_show_only_an_approximate_position(): void
    {
        $this->donation('قريب', 24.723456, 46.678912);

        $item = $this->asVolunteer()
            ->getJson('/api/v1/donations?lat='.self::LAT.'&lng='.self::LNG)
            ->assertOk()
            ->assertJsonMissingPath('data.0.latitude')
            ->assertJsonMissingPath('data.0.longitude')
            ->assertJsonMissingPath('data.0.pickup_address')
            ->json('data.0');

        $this->assertSame(24.72, $item['approx_latitude']);
        $this->assertSame(46.68, $item['approx_longitude']);
    }

    public function test_default_radius_is_ten_km_and_plain_list_is_unchanged(): void
    {
        $this->donation('على بعد 6 كم', 24.7650, 46.6744);
        $this->donation('على بعد 15 كم', 24.8460, 46.6744);

        $this->asVolunteer()
            ->getJson('/api/v1/donations?lat='.self::LAT.'&lng='.self::LNG)
            ->assertJsonPath('total', 1);

        $this->getJson('/api/v1/donations')
            ->assertOk()
            ->assertJsonPath('total', 2)
            ->assertJsonMissingPath('data.0.distance_km');
    }

    public function test_nearby_list_skips_unavailable_and_expired_donations(): void
    {
        $this->donation('محجوز', 24.7200, 46.6744)->forceFill(['status' => 'reserved'])->save();
        $this->donation('منتهي', 24.7200, 46.6744)->forceFill(['expires_at' => now()->subMinute()])->save();
        $ok = $this->donation('متاح', 24.7200, 46.6744);

        $this->asVolunteer()
            ->getJson('/api/v1/donations?lat='.self::LAT.'&lng='.self::LNG)
            ->assertJsonPath('total', 1)
            ->assertJsonPath('data.0.id', $ok->id);
    }

    public function test_nearby_list_is_paginated(): void
    {
        foreach (range(1, 17) as $i) {
            $this->donation("تبرع $i", 24.7114 + $i / 1000, 46.6744);
        }

        $this->asVolunteer()
            ->getJson('/api/v1/donations?lat='.self::LAT.'&lng='.self::LNG.'&page=2')
            ->assertOk()
            ->assertJsonPath('total', 17)
            ->assertJsonPath('current_page', 2)
            ->assertJsonPath('last_page', 2)
            ->assertJsonCount(2, 'data');
    }

    public function test_location_query_is_validated(): void
    {
        $this->asVolunteer();

        $this->getJson('/api/v1/donations?lat=24.7')->assertUnprocessable()->assertJsonValidationErrors('lng');
        $this->getJson('/api/v1/donations?lat=91&lng=46')->assertJsonValidationErrors('lat');
        $this->getJson('/api/v1/donations?lat=24&lng=46&radius_km=500')->assertJsonValidationErrors('radius_km');
    }

    public function test_user_saves_and_clears_their_location(): void
    {
        $user = User::factory()->create(['role' => UserRole::Volunteer]);
        $this->withToken($user->createToken('test')->plainTextToken);

        $this->patchJson('/api/v1/profile', ['latitude' => '24.7114', 'longitude' => '46.6744'])
            ->assertOk()
            ->assertJsonPath('data.latitude', '24.711400')
            ->assertJsonPath('data.longitude', '46.674400');

        $this->getJson('/api/v1/me')->assertJsonPath('data.latitude', '24.711400');

        $this->patchJson('/api/v1/profile', ['name' => 'سارة'])
            ->assertOk()
            ->assertJsonPath('data.latitude', '24.711400'); // untouched when not sent

        $this->patchJson('/api/v1/profile', ['latitude' => '24.7'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('longitude');

        $this->patchJson('/api/v1/profile', ['latitude' => '', 'longitude' => ''])
            ->assertOk()
            ->assertJsonPath('data.latitude', null);
    }

    public function test_geo_helpers(): void
    {
        // Riyadh to Jeddah is about 850 km.
        $this->assertEqualsWithDelta(850, Geo::distanceKm(24.7136, 46.6753, 21.4858, 39.1925), 15);
        $this->assertSame(0.0, Geo::distanceKm(24.7, 46.6, 24.7, 46.6));

        $box = Geo::boundingBox(self::LAT, self::LNG, 10);
        $this->assertEqualsWithDelta(0.09, $box['maxLat'] - self::LAT, 0.001);
        $this->assertGreaterThan($box['maxLat'] - self::LAT, $box['maxLng'] - self::LNG); // wider east-west
    }

    private function donation(string $title, float $lat, float $lng): Donation
    {
        return User::factory()->create(['role' => UserRole::Donor])->donations()->create([
            'title' => $title,
            'quantity_kg' => '5.00',
            'pickup_address' => 'الرياض',
            'latitude' => $lat,
            'longitude' => $lng,
            'expires_at' => now()->addHours(2),
        ]);
    }

    private function asVolunteer(): static
    {
        return $this->withToken(User::factory()->create(['role' => UserRole::Volunteer])->createToken('test')->plainTextToken);
    }
}
