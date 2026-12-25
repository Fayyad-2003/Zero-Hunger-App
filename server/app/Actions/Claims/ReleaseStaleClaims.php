<?php

namespace App\Actions\Claims;

use App\Enums\ClaimCancelReason;
use App\Enums\ClaimStatus;
use App\Models\Claim;

class ReleaseStaleClaims
{
    public function __construct(private CancelClaim $cancelClaim) {}

    /**
     * Cancels active claims older than the pickup window. Each claim goes
     * through CancelClaim's conditional update, so a pickup confirmed at
     * the same moment wins and that claim is simply skipped.
     */
    public function execute(): int
    {
        $cutoff = now()->subMinutes(Claim::pickupWindowMinutes());
        $released = 0;

        Claim::query()
            ->where('status', ClaimStatus::Active)
            ->where('created_at', '<=', $cutoff)
            ->with('donation.donor', 'volunteer')
            ->chunkById(100, function ($claims) use (&$released) {
                foreach ($claims as $claim) {
                    if ($this->cancelClaim->execute($claim, ClaimCancelReason::Timeout)) {
                        $released++;
                    }
                }
            });

        return $released;
    }
}
