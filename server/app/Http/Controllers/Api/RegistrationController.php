<?php

namespace App\Http\Controllers\Api;

use App\Actions\Auth\RegisterUser;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterRequest;
use App\Http\Resources\UserResource;
use Illuminate\Http\JsonResponse;

class RegistrationController extends Controller
{
    public function __invoke(RegisterRequest $request, RegisterUser $registerUser): JsonResponse
    {
        $data = $request->validated();

        $user = $registerUser->execute(
            name: $data['name'],
            email: $data['email'],
            password: $data['password'],
            role: UserRole::from($data['role']),
        );

        return UserResource::make($user->refresh())
            ->response()
            ->setStatusCode(201);
    }
}
