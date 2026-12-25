<?php

namespace App\Http\Controllers\Api\Notifications;

use App\Http\Controllers\Controller;
use App\Http\Resources\NotificationResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MarkNotificationReadController extends Controller
{
    /** Looked up through the user's own notifications: others' ids give 404. */
    public function __invoke(Request $request, string $notification): JsonResponse
    {
        $found = $request->user()->notifications()->findOrFail($notification);
        $found->markAsRead();

        // Wrapped by hand: a resource whose array has its own "data" key
        // is not wrapped again by Laravel.
        return response()->json(['data' => NotificationResource::make($found)]);
    }
}
