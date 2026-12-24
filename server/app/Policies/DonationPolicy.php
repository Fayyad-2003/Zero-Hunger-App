<?php

namespace App\Policies;

use App\Enums\ClaimStatus;
use App\Enums\DonationStatus;
use App\Enums\UserRole;
use App\Models\Donation;
use App\Models\User;

class DonationPolicy
{
    public function create(User $user): bool
    {
        return $user->hasRole(UserRole::Donor);
    }

    public function view(User $user, Donation $donation): bool
    {
        if ($donation->status === DonationStatus::Available || $this->owns($user, $donation)) {
            return true;
        }

        return $donation->claims()
            ->where('volunteer_id', $user->id)
            ->whereIn('status', ClaimStatus::open())
            ->exists();
    }

    public function viewPickupCode(User $user, Donation $donation): bool
    {
        return $this->owns($user, $donation);
    }

    public function update(User $user, Donation $donation): bool
    {
        return $this->owns($user, $donation) && $donation->status->isEditable();
    }

    public function delete(User $user, Donation $donation): bool
    {
        return $this->update($user, $donation);
    }

    /**
     * Availability is checked atomically inside ClaimDonation,
     * so the policy only answers who may try.
     */
    public function claim(User $user, Donation $donation): bool
    {
        return $user->hasRole(UserRole::Volunteer);
    }

    private function owns(User $user, Donation $donation): bool
    {
        return $donation->donor_id === $user->id;
    }
}