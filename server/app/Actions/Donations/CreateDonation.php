<?php

namespace App\Actions\Donations;

use App\Models\Donation;
use App\Models\User;
use Carbon\CarbonImmutable;

class CreateDonation
{
    public function execute(User $donor, array $attributes): Donation
    {
        $attributes['expires_at'] = CarbonImmutable::parse(
            $attributes['expires_at'],
        )->utc();

        $donation = $donor->donations()->create($attributes);

        return $donation->refresh();
    }
}
