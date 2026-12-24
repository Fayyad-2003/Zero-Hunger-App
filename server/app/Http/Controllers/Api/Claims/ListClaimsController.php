<?php

namespace App\Http\Controllers\Api\Claims;

use App\Http\Controllers\Controller;
use App\Http\Resources\ClaimResource;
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
            ->through(fn ($claim) => ClaimResource::make($claim));

        return response()->json($claims);
    }
}
