<?php

namespace App\Actions\Donations;

use App\Models\Claim;
use App\Models\Donation;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ClaimDonation
{
    public function execute(Donation $donation, User $volunteer): ?Claim
    {
        return DB::transaction(function () use ($donation, $volunteer): ?Claim {
            $updated = Donation::query()
                ->whereKey($donation->getKey())
                ->where('status', 'available')
                ->where('expires_at', '>', now())
                ->update(['status' => 'reserved']);

            if ($updated === 0) {
                return null;
            }

            $claim = new Claim;
            $claim->donation()->associate($donation);
            $claim->volunteer()->associate($volunteer);
            $claim->save();

            return $claim->refresh();
        }, attempts: 3);
    }
}