<?php

namespace App\Http\Controllers\Api\Profile;

use App\Actions\Profile\ProfileStats;
use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ShowProfileController extends Controller
{
    public function __invoke(Request $request, ProfileStats $stats): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'data' => [
                'user' => UserResource::make($user),
                'stats' => $stats->execute($user),
            ],
        ]);
    }
}
