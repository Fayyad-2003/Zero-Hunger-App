<?php

namespace App\Http\Controllers\Api\Donations;

use App\Enums\ClaimStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\DonationResource;
use App\Models\Donation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ShowDonationController extends Controller
{
    public function __invoke(Request $request, Donation $donation): DonationResource
    {
        Gate::authorize('view', $donation);

        $user = $request->user();
        $isOwner = $donation->donor_id === $user->id;
        $isClaimer = $donation->claims()
            ->where('volunteer_id', $user->id)
            ->whereIn('status', ClaimStatus::open())
            ->exists();

        $donation->load('donor');

        if ($isOwner) {
            $donation->load('activeClaim.volunteer');
        }

        // Like the public list, the exact location is shared only
        // with the donor and the volunteer who claimed it.
        if (!$isOwner && !$isClaimer) {
            foreach (['pickup_address', 'latitude', 'longitude'] as $attribute) {
                $donation->offsetUnset($attribute);
            }
        }

        return DonationResource::make($donation);
    }
}