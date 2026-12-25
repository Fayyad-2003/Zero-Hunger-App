<?php

namespace App\Services;

use App\Enums\ClaimCancelReason;
use App\Enums\ClaimEvent;
use App\Models\Claim;
use App\Notifications\ClaimActivity;

/** Decides who hears about each claim step. Called after commit. */
class ClaimNotifier
{
    public function claimed(Claim $claim): void
    {
        $this->toDonor($claim, ClaimEvent::Claimed);
    }

    public function pickedUp(Claim $claim): void
    {
        $this->toDonor($claim, ClaimEvent::PickedUp);
    }

    public function delivered(Claim $claim): void
    {
        $this->toDonor($claim, ClaimEvent::Delivered);
    }

    public function cancelled(Claim $claim, ClaimCancelReason $reason): void
    {
        if ($reason === ClaimCancelReason::Timeout) {
            $this->toDonor($claim, ClaimEvent::Released);
            $claim->volunteer->notify(new ClaimActivity($claim, ClaimEvent::Released));

            return;
        }

        $this->toDonor($claim, ClaimEvent::Cancelled);
    }

    private function toDonor(Claim $claim, ClaimEvent $event): void
    {
        $claim->loadMissing('donation.donor', 'volunteer');
        $claim->donation->donor->notify(new ClaimActivity($claim, $event));
    }
}
