<?php

namespace App\Actions\Claims;

use App\Enums\ClaimCancelReason;
use App\Enums\ClaimStatus;
use App\Enums\DonationStatus;
use App\Models\Claim;
use App\Models\Donation;
use App\Services\ClaimNotifier;
use Illuminate\Support\Facades\DB;

class CancelClaim
{
    public function __construct(private ClaimNotifier $notifier) {}

    /**
     * Only an active claim can be cancelled: once the food has been
     * picked up it cannot go back on the list. The donation is offered
     * again, or marked expired if its time has passed.
     */
    public function execute(Claim $claim, ClaimCancelReason $reason = ClaimCancelReason::Volunteer): bool
    {
        $done = DB::transaction(function () use ($claim, $reason): bool {
            $updated = Claim::query()
                ->whereKey($claim->getKey())
                ->where('status', ClaimStatus::Active)
                ->update([
                    'status' => ClaimStatus::Cancelled,
                    'cancelled_at' => now(),
                    'cancel_reason' => $reason,
                    'pickup_code' => null,
                ]);

            if ($updated === 0) {
                return false;
            }

            $donation = Donation::query()->findOrFail($claim->donation_id);

            Donation::query()
                ->whereKey($donation->getKey())
                ->where('status', DonationStatus::Reserved)
                ->update([
                    'status' => $donation->expires_at->isFuture()
                        ? DonationStatus::Available
                        : DonationStatus::Expired,
                ]);

            return true;
        }, attempts: 3);

        if ($done) {
            $this->notifier->cancelled($claim, $reason);
        }

        return $done;
    }
}
