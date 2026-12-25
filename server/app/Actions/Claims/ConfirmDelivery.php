<?php

namespace App\Actions\Claims;

use App\Enums\ClaimStatus;
use App\Enums\DonationStatus;
use App\Models\Claim;
use App\Models\Donation;
use App\Services\ClaimNotifier;
use Illuminate\Support\Facades\DB;

class ConfirmDelivery
{
    public function __construct(private ClaimNotifier $notifier) {}

    /** Returns false unless the claim was picked up. */
    public function execute(Claim $claim, ?string $notes): bool
    {
        $done = DB::transaction(function () use ($claim, $notes): bool {
            $updated = Claim::query()
                ->whereKey($claim->getKey())
                ->where('status', ClaimStatus::PickedUp)
                ->update([
                    'status' => ClaimStatus::Delivered,
                    'delivered_at' => now(),
                    'notes' => $notes,
                ]);

            if ($updated === 0) {
                return false;
            }

            Donation::query()
                ->whereKey($claim->donation_id)
                ->where('status', DonationStatus::PickedUp)
                ->update(['status' => DonationStatus::Delivered]);

            return true;
        }, attempts: 3);

        if ($done) {
            $this->notifier->delivered($claim);
        }

        return $done;
    }
}
