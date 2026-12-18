<?php

namespace App\Actions\Auth;

use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Auth;

class IssueLoginToken
{
    /**
     * @return array{user: User, token: string, expiresAt: CarbonInterface}|null
     */
    public function execute(string $email, string $password): ?array
    {
        $guard = Auth::guard('web');

        if (! $guard->once(['email' => $email, 'password' => $password])) {
            return null;
        }

        /** @var User $user */
        $user = $guard->user();
        $expiresAt = now()->addDay();
        $token = $user->createToken('zerohunger', ['*'], $expiresAt);

        return [
            'user' => $user,
            'token' => $token->plainTextToken,
            'expiresAt' => $expiresAt,
        ];
    }
}
