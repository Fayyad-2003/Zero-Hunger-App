<?php

namespace App\Http\Controllers\Api\Donations;

use App\Actions\Donations\ListAvailableDonations;
use App\Http\Controllers\Controller;
use App\Http\Resources\DonationResource;
use Illuminate\Http\JsonResponse;

class ListDonationsController extends Controller
{
    public function __invoke(ListAvailableDonations $listDonations): JsonResponse
    {
        $page = $listDonations->execute()
            ->through(fn ($donation) => DonationResource::make($donation));

        return response()->json($page);
    }
}
