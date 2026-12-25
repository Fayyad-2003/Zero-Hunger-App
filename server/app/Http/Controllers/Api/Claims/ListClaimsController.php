<?php

namespace App\Http\Controllers\Api\Claims;

use App\Enums\ClaimStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\ClaimResource;
use App\Models\Claim;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ListClaimsController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $claims = $request->user()->claims()
            ->with('donation')
            ->orderByDesc('id')
            ->paginate(15)
            ->through(function (Claim $claim) {
                // The pickup location is needed only until delivery; a
                // cancelled claim no longer entitles the volunteer to it.
                if ($claim->status === ClaimStatus::Cancelled && $claim->donation) {
                    foreach (['pickup_address', 'latitude', 'longitude'] as $attribute) {
                        $claim->donation->offsetUnset($attribute);
                    }
                }

                return ClaimResource::make($claim);
            });

        return response()->json($claims);
    }
}
