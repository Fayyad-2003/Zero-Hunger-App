<?php

namespace App\Actions\Auth;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;

class StartAdminSession
{
    public function execute(string $email, string $password): ?User
    {
        $guard = Auth::guard('admin');

        if (! $guard->once(['email' => $email, 'password' => $password])) {
            return null;
        }

        /** @var User $user */
        $user = $guard->user();

        if ($user->role !== UserRole::Admin) {
            throw new AuthorizationException('هذا الحساب لا يملك صلاحية الإدارة.');
        }

        $guard->login($user);

        return $user;
    }
}
