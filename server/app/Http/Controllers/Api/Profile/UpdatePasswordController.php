<?php

namespace App\Http\Controllers\Api\Profile;

use App\Http\Controllers\Controller;
use App\Http\Requests\Profile\UpdatePasswordRequest;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\PersonalAccessToken;

class UpdatePasswordController extends Controller
{
    /**
     * Signs out every other session: if the old password had leaked,
     * whoever used it loses access. The current session stays.
     */
    public function __invoke(UpdatePasswordRequest $request): Response
    {
        $user = $request->user();
        $current = $user->currentAccessToken();
        $keepId = $current instanceof PersonalAccessToken ? $current->getKey() : null;

        DB::transaction(function () use ($user, $keepId, $request): void {
            $user->update(['password' => $request->validated('password')]);

            $user->tokens()
                ->when($keepId, fn ($query, $id) => $query->whereKeyNot($id))
                ->delete();
        });

        return response()->noContent();
    }
}
