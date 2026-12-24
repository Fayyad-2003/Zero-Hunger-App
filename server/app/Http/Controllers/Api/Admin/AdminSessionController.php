<?php

namespace App\Http\Controllers\Api\Admin;

use App\Actions\Auth\StartAdminSession;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AdminSessionController extends Controller
{
    public function store(LoginRequest $request, StartAdminSession $startSession): JsonResponse
    {
        $credentials = $request->validated();
        $user = $startSession->execute($credentials['email'], $credentials['password']);

        if ($user === null) {
            throw ValidationException::withMessages([
                'email' => ['البريد الإلكتروني أو كلمة المرور غير صحيحة.'],
            ]);
        }

        return $this->profile($user);
    }

    public function show(Request $request): JsonResponse
    {
        return $this->profile($request->user());
    }

    public function destroy(Request $request): Response
    {
        Auth::guard('admin')->logoutCurrentDevice();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->noContent()->header('Cache-Control', 'no-store');
    }

    private function profile(User $user): JsonResponse
    {
        return UserResource::make($user)
            ->response()
            ->header('Cache-Control', 'no-store');
    }
}
