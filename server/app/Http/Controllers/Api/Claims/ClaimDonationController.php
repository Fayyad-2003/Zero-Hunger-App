<?php

namespace App\Http\Controllers\Api\Claims;

use App\Actions\Donations\ClaimDonation;
use App\Http\Controllers\Controller;
use App\Http\Requests\Claims\ClaimDonationRequest;
use App\Http\Resources\ClaimResource;
use App\Models\Donation;
use Illuminate\Http\JsonResponse;

class ClaimDonationController extends Controller
{
    public function __invoke(
        ClaimDonationRequest $request,
        Donation $donation,
        ClaimDonation $claimDonation,
    ): JsonResponse {
        $claim = $claimDonation->execute($donation, $request->user());

        abort_if($claim === null, 409, 'هذا التبرع غير متاح للحجز.');

        return ClaimResource::make($claim)
            ->response()
            ->setStatusCode(201);
    }
}
