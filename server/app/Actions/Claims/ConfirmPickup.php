<?php

namespace App\Actions\Claims;

use App\Enums\ClaimStatus;
use App\Enums\DonationStatus;
use App\Models\Claim;
use App\Models\Donation;
use Illuminate\Support\Facades\DB;

class ConfirmPickup
{
    /** Returns false if the claim was no longer active. */
    public function execute(Claim $claim): bool
    {
        return DB::transaction(function () use ($claim): bool {
            $updated = Claim::query()
                ->whereKey($claim->getKey())
                ->where('status', ClaimStatus::Active)
                ->update([
                    'status' => ClaimStatus::PickedUp,
                    'picked_up_at' => now(),
                    'pickup_code' => null,
                ]);

            if ($updated === 0) {
                return false;
            }

            Donation::query()
                ->whereKey($claim->donation_id)
                ->where('status', DonationStatus::Reserved)
                ->update(['status' => DonationStatus::PickedUp]);

            return true;
        }, attempts: 3);
    }
}