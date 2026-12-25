<?php

namespace App\Actions\Donations;

use App\Enums\DonationStatus;
use App\Models\Donation;

class ExpireDonations
{
    /**
     * Marks unclaimed donations whose time has passed as expired.
     * Reserved ones are left to their volunteer.
     */
    public function execute(): int
    {
        return Donation::query()
            ->where('status', DonationStatus::Available)
            ->where('expires_at', '<=', now())
            ->update(['status' => DonationStatus::Expired]);
    }
}
