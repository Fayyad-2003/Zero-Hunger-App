<?php

namespace App\Http\Controllers\Api\Donations;

use App\Actions\Donations\ListAvailableDonations;
use App\Http\Controllers\Controller;
use App\Http\Requests\Donations\ListDonationsRequest;
use App\Http\Resources\DonationResource;
use Illuminate\Http\JsonResponse;

class ListDonationsController extends Controller
{
    public function __invoke(ListDonationsRequest $request, ListAvailableDonations $listDonations): JsonResponse
    {
        $page = $listDonations->execute($request->near())
            ->through(fn ($donation) => DonationResource::make($donation));

        return response()->json($page);
    }
}
