<?php

namespace App\Http\Controllers\Api;

use App\Actions\Donations\ListAvailableDonations;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class ListDonationsController extends Controller
{
    public function __invoke(ListAvailableDonations $listDonations): JsonResponse
    {
        return response()->json($listDonations->execute());
    }
}