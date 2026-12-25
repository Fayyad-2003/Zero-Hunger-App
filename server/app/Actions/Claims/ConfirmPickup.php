<?php

namespace App\Actions\Claims;

use App\Enums\ClaimStatus;
use App\Enums\DonationStatus;
use App\Models\Claim;
use App\Models\Donation;
use App\Services\ClaimNotifier;
use Illuminate\Support\Facades\DB;

class ConfirmPickup
{
    public function __construct(private ClaimNotifier $notifier) {}

    /** Returns false if the claim was no longer active. */
    public function execute(Claim $claim): bool
    {
        $done = DB::transaction(function () use ($claim): bool {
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

        if ($done) {
            $this->notifier->pickedUp($claim);
        }

        return $done;
    }
}
