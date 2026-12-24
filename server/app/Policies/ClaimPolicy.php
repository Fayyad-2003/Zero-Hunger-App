<?php

namespace App\Policies;

use App\Models\Claim;
use App\Models\User;

class ClaimPolicy
{
    public function view(User $user, Claim $claim): bool
    {
        return $this->ownsClaim($user, $claim)
            || $claim->donation()->where('donor_id', $user->id)->exists();
    }

    /** Pick up, deliver and cancel all belong to the volunteer who claimed. */
    public function manage(User $user, Claim $claim): bool
    {
        return $this->ownsClaim($user, $claim);
    }

    private function ownsClaim(User $user, Claim $claim): bool
    {
        return $claim->volunteer_id === $user->id;
    }
}