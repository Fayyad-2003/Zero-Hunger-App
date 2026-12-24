<?php

namespace App\Http\Controllers\Api\Donations;

use App\Actions\Donations\CreateDonation;
use App\Http\Controllers\Controller;
use App\Http\Requests\Donations\StoreDonationRequest;
use App\Http\Resources\DonationResource;
use Illuminate\Http\JsonResponse;

class StoreDonationController extends Controller
{
    public function __invoke(StoreDonationRequest $request, CreateDonation $createDonation): JsonResponse
    {
        $donation = $createDonation->execute(
            $request->user(),
            $request->validated(),
        );

        return DonationResource::make($donation)
            ->response()
            ->setStatusCode(201);
    }
}
