<?php

namespace App\Http\Controllers\Api\Claims;

use App\Enums\ClaimStatus;
use App\Http\Controllers\Controller;
use App\Models\Donation;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class ShowPickupCodeController extends Controller
{
    public function __invoke(Donation $donation): JsonResponse
    {
        Gate::authorize('viewPickupCode', $donation);

        $claim = $donation->activeClaim;

        abort_unless(
            $claim?->status === ClaimStatus::Active,
            409,
            'لا يوجد حجز بانتظار الاستلام لهذا التبرع.',
        );

        return response()->json([
            'data' => [
                'claim_id' => $claim->id,
                'pickup_code' => $claim->pickup_code,
            ],
        ])->header('Cache-Control', 'no-store');
    }
}
