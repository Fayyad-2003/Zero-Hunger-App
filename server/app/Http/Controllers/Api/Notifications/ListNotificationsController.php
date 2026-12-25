<?php

namespace App\Http\Controllers\Api\Notifications;

use App\Http\Controllers\Controller;
use App\Http\Resources\NotificationResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ListNotificationsController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $notifications = $request->user()->notifications()
            ->paginate(20)
            ->through(fn ($notification) => NotificationResource::make($notification));

        return response()->json($notifications);
    }
}
