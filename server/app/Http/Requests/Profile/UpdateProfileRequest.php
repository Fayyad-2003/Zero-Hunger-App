<?php

namespace App\Http\Requests\Profile;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        // An empty field clears the value.
        foreach (['phone', 'latitude', 'longitude'] as $field) {
            $value = $this->input($field);

            if (is_string($value)) {
                $value = trim($value);
                $this->merge([$field => $value === '' ? null : $value]);
            }
        }
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:20', 'regex:/\A\+?[0-9 ]{7,19}\z/'],
            // The saved location is the default point for "near me". No
            // "sometimes" here: one half without the other must fail.
            'latitude' => ['nullable', 'required_with:longitude', 'numeric', 'between:-90,90', 'decimal:0,6'],
            'longitude' => ['nullable', 'required_with:latitude', 'numeric', 'between:-180,180', 'decimal:0,6'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'phone.regex' => 'رقم الهاتف غير صالح. استخدم الأرقام فقط، ويمكن أن يبدأ بـ +.',
        ];
    }
}
