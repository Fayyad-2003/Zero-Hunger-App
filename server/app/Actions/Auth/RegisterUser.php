<?php

namespace App\Actions\Auth;

use App\Enums\UserRole;
use App\Models\User;

class RegisterUser
{
    public function execute(string $name, string $email, string $password, UserRole $role): User
    {
        $user = new User([
            'name' => $name,
            'email' => $email,
            'password' => $password,
        ]);

        $user->role = $role;
        $user->save();

        return $user;
    }
}
