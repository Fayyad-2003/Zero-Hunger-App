<?php

namespace App\Actions\Profile;

use App\Enums\ClaimStatus;
use App\Enums\DonationStatus;
use App\Enums\UserRole;
use App\Models\User;

class ProfileStats
{
    /**
     * For a donor: their donations; for a volunteer: their deliveries.
     *
     * @return array{delivered_count: int, delivered_kg: float, in_progress_count: int}
     */
    public function execute(User $user): array
    {
        return match ($user->role) {
            UserRole::Donor => $this->forDonor($user),
            UserRole::Volunteer => $this->forVolunteer($user),
            default => ['delivered_count' => 0, 'delivered_kg' => 0.0, 'in_progress_count' => 0],
        };
    }

    /** @return array{delivered_count: int, delivered_kg: float, in_progress_count: int} */
    private function forDonor(User $user): array
    {
        $delivered = $user->donations()->where('status', DonationStatus::Delivered);

        return [
            'delivered_count' => (clone $delivered)->count(),
            'delivered_kg' => round((float) $delivered->sum('quantity_kg'), 2),
            'in_progress_count' => $user->donations()
                ->whereIn('status', [DonationStatus::Available, DonationStatus::Reserved, DonationStatus::PickedUp])
                ->count(),
        ];
    }

    /** @return array{delivered_count: int, delivered_kg: float, in_progress_count: int} */
    private function forVolunteer(User $user): array
    {
        $delivered = $user->claims()->where('claims.status', ClaimStatus::Delivered);

        return [
            'delivered_count' => (clone $delivered)->count(),
            'delivered_kg' => round((float) $delivered
                ->join('donations', 'donations.id', '=', 'claims.donation_id')
                ->sum('donations.quantity_kg'), 2),
            'in_progress_count' => $user->claims()->whereIn('status', ClaimStatus::open())->count(),
        ];
    }
}
