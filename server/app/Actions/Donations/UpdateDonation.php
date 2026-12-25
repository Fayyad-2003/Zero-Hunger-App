<?php

namespace App\Actions\Donations;

use App\Enums\DonationStatus;
use App\Models\Donation;
use Carbon\CarbonImmutable;

class UpdateDonation
{
    /**
     * Updates only while the donation is still available, in one
     * conditional query, so a claim that lands first wins.
     */
    public function execute(Donation $donation, array $attributes): bool
    {
        if (isset($attributes['expires_at'])) {
            $attributes['expires_at'] = CarbonImmutable::parse($attributes['expires_at'])->utc();
        }

        if ($attributes === []) {
            return $donation->status === DonationStatus::Available;
        }

        return Donation::query()
            ->whereKey($donation->getKey())
            ->where('status', DonationStatus::Available)
            ->update($attributes) === 1;
    }
}