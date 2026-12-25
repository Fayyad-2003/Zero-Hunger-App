<?php

namespace App\Actions\Donations;

use App\Enums\DonationStatus;
use App\Models\Claim;
use App\Models\Donation;
use App\Models\User;
use App\Services\ClaimNotifier;
use Illuminate\Support\Facades\DB;

class ClaimDonation
{
    public function __construct(private ClaimNotifier $notifier) {}

    public function execute(Donation $donation, User $volunteer): ?Claim
    {
        $claim = DB::transaction(function () use ($donation, $volunteer): ?Claim {
            $updated = Donation::query()
                ->whereKey($donation->getKey())
                ->where('status', DonationStatus::Available)
                ->where('expires_at', '>', now())
                ->update(['status' => DonationStatus::Reserved]);

            if ($updated === 0) {
                return null;
            }

            $claim = new Claim;
            $claim->donation()->associate($donation);
            $claim->volunteer()->associate($volunteer);
            // Shown to the donor only; the volunteer types it in at pickup.
            $claim->pickup_code = self::newPickupCode();
            $claim->save();

            return $claim->refresh();
        }, attempts: 3);

        if ($claim !== null) {
            $this->notifier->claimed($claim);
        }

        return $claim;
    }

    private static function newPickupCode(): string
    {
        return str_pad((string) random_int(0, 999_999), 6, '0', STR_PAD_LEFT);
    }
}
