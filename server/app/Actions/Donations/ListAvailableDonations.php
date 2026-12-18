<?php

namespace App\Actions\Donations;

use App\Models\Donation;
use Illuminate\Pagination\LengthAwarePaginator;

class ListAvailableDonations
{
    /** @return LengthAwarePaginator<int, Donation> */
    public function execute(): LengthAwarePaginator
    {
        return Donation::query()
            ->select(['id', 'title', 'description', 'quantity_kg', 'expires_at'])
            ->where('status', 'available')
            ->where('expires_at', '>', now())
            ->orderByDesc('id')
            ->paginate(15);
    }
}