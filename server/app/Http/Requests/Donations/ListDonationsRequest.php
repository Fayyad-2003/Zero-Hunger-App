<?php

namespace App\Http\Requests\Donations;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ListDonationsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'lat' => ['nullable', 'required_with:lng', 'numeric', 'between:-90,90'],
            'lng' => ['nullable', 'required_with:lat', 'numeric', 'between:-180,180'],
            'radius_km' => ['nullable', 'integer', 'between:1,50'],
        ];
    }

    /** @return array{lat: float, lng: float, radiusKm: int}|null */
    public function near(): ?array
    {
        if (! $this->filled('lat')) {
            return null;
        }

        return [
            'lat' => (float) $this->validated('lat'),
            'lng' => (float) $this->validated('lng'),
            'radiusKm' => (int) ($this->validated('radius_km') ?? 10),
        ];
    }
}
