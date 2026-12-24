<?php

namespace App\Actions\Donations;

use App\Enums\DonationStatus;
use App\Models\Donation;
use Illuminate\Pagination\LengthAwarePaginator;

class ListAvailableDonations
{
    /** @return LengthAwarePaginator<int, Donation> */
    public function execute(): LengthAwarePaginator
    {
        return Donation::query()
            ->select(['id', 'title', 'description', 'quantity_kg', 'expires_at'])
            ->where('status', DonationStatus::Available)
            ->where('expires_at', '>', now())
            ->orderByDesc('id')
            ->paginate(15);
    }
}