<?php

namespace App\Http\Requests\Auth;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $email = $this->input('email');

        if (is_string($email)) {
            $this->merge(['email' => mb_strtolower($email)]);
        }
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => [
                'bail',
                'required',
                'string',
                'confirmed',
                Password::min(12),
                'regex:/\A[^\x00]{1,72}\z/',
            ],
            'role' => [
                'required',
                Rule::enum(UserRole::class)->only([
                    UserRole::Donor,
                    UserRole::Volunteer,
                    UserRole::Recipient,
                ]),
            ],
        ];
    }
}
