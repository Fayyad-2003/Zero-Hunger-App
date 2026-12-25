<?php

namespace App\Http\Requests\Donations;

use Illuminate\Foundation\Http\FormRequest;

class UpdateDonationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('donation')) ?? false;
    }

    public function rules(): array
    {
        return [
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'quantity_kg' => ['sometimes', 'required', 'numeric', 'between:0.01,99999.99', 'decimal:0,2'],
            'pickup_address' => ['sometimes', 'required', 'string', 'max:255'],
            'latitude' => ['sometimes', 'required', 'numeric', 'between:-90,90', 'decimal:0,6'],
            'longitude' => ['sometimes', 'required', 'numeric', 'between:-180,180', 'decimal:0,6'],
            'expires_at' => ['sometimes', 'required', 'date', 'after:now'],
        ];
    }
}