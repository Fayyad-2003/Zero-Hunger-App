<?php

namespace App\Http\Controllers\Api;

use App\Actions\Auth\IssueLoginToken;
use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(LoginRequest $request, IssueLoginToken $issueLoginToken): JsonResponse
    {
        $data = $request->validated();
        $login = $issueLoginToken->execute($data['email'], $data['password']);

        if ($login === null) {
            throw ValidationException::withMessages([
                'email' => ['البريد الإلكتروني أو كلمة المرور غير صحيحة.'],
            ]);
        }

        return response()->json([
            'data' => [
                'user' => $login['user']->only(['id', 'name', 'email', 'role']),
                'token' => $login['token'],
                'token_type' => 'Bearer',
                'expires_at' => $login['expiresAt']->toISOString(),
            ],
        ])->header('Cache-Control', 'no-store');
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'data' => $request->user()->only(['id', 'name', 'email', 'role']),
        ]);
    }

    public function logout(Request $request): Response
    {
        $request->user()->currentAccessToken()->delete();

        return response()->noContent();
    }
}
