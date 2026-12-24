<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use App\Models\Donation;
use Illuminate\Foundation\Http\FormRequest;

class StoreDonationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Donation::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'quantity_kg' => ['required', 'numeric', 'between:0.01,99999.99', 'decimal:0,2'],
            'pickup_address' => ['required', 'string', 'max:255'],
            'latitude' => ['required', 'numeric', 'between:-90,90', 'decimal:0,6'],
            'longitude' => ['required', 'numeric', 'between:-180,180', 'decimal:0,6'],
            'expires_at' => ['required', 'date', 'after:now'],
        ];
    }
}
