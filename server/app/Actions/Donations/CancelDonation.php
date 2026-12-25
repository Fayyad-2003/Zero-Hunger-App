<?php

namespace App\Actions\Donations;

use App\Enums\DonationStatus;
use App\Models\Donation;

class CancelDonation
{
    /**
     * Donations are cancelled, not deleted: earlier (cancelled) claims
     * still point at them, and the history stays readable.
     */
    public function execute(Donation $donation): bool
    {
        return Donation::query()
            ->whereKey($donation->getKey())
            ->where('status', DonationStatus::Available)
            ->update(['status' => DonationStatus::Cancelled]) === 1;
    }
}