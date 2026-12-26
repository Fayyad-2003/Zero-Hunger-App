<?php

namespace App\Actions\Claims;

use App\Enums\ClaimStatus;
use App\Enums\DonationStatus;
use App\Models\Claim;
use App\Models\Donation;
use App\Models\User;
use App\Services\ClaimNotifier;
use Illuminate\Support\Facades\DB;

class ConfirmDelivery
{
    public function __construct(private ClaimNotifier $notifier) {}

    /**
     * Returns false unless the claim was picked up. Impact points are
     * given in the same transaction, so they are counted exactly once.
     */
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

            $donation = Donation::query()->findOrFail($claim->donation_id);

            Donation::query()
                ->whereKey($donation->getKey())
                ->where('status', DonationStatus::PickedUp)
                ->update(['status' => DonationStatus::Delivered]);

            $this->award($claim->volunteer_id, $donation->quantity_kg, config('impact.volunteer_points_per_kg'));
            $this->award($donation->donor_id, $donation->quantity_kg, config('impact.donor_points_per_kg'));

            return true;
        }, attempts: 3);

        if ($done) {
            $this->notifier->delivered($claim);
        }

        return $done;
    }

    /** Points per kilogram delivered, rounded up. */
    private function award(int $userId, string $kilograms, int $pointsPerKg): void
    {
        $points = (int) ceil((float) $kilograms * $pointsPerKg);

        if ($points > 0) {
            User::query()->whereKey($userId)->increment('impact_score', $points);
        }
    }
}
