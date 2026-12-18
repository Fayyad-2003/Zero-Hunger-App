<?php

namespace App\Http\Controllers\Api;

use App\Actions\Donations\CreateDonation;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDonationRequest;
use Illuminate\Http\JsonResponse;

class StoreDonationController extends Controller
{
    public function __invoke(StoreDonationRequest $request, CreateDonation $createDonation): JsonResponse
    {
        $donation = $createDonation->execute(
            $request->user(),
            $request->validated(),
        );

        return response()->json(['data' => $donation], 201);
    }
}
