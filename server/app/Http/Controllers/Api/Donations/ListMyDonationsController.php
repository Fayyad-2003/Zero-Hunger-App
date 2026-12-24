<?php

namespace App\Http\Controllers\Api\Donations;

use App\Http\Controllers\Controller;
use App\Http\Resources\DonationResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ListMyDonationsController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $donations = $request->user()->donations()
            ->with('activeClaim.volunteer')
            ->orderByDesc('id')
            ->paginate(15)
            ->through(fn ($donation) => DonationResource::make($donation));

        return response()->json($donations);
    }
}
