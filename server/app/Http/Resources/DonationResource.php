<?php

namespace App\Http\Resources;

use App\Models\Donation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Donation */
class DonationResource extends JsonResource
{
    /**
     * Columns that were not selected are left out of the response,
     * so the public list can stay small without a second resource.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'donor_id' => $this->whenHas('donor_id'),
            'title' => $this->title,
            'description' => $this->description,
            'quantity_kg' => $this->quantity_kg,
            'pickup_address' => $this->whenHas('pickup_address'),
            'latitude' => $this->whenHas('latitude'),
            'longitude' => $this->whenHas('longitude'),
            'approx_latitude' => $this->whenHas('approx_latitude'),
            'approx_longitude' => $this->whenHas('approx_longitude'),
            'distance_km' => $this->whenHas('distance_km'),
            'expires_at' => $this->expires_at?->toISOString(),
            'status' => $this->whenHas('status', fn () => $this->status->value),
            'created_at' => $this->whenHas('created_at', fn () => $this->created_at?->toISOString()),
            'donor' => $this->whenLoaded('donor', fn () => [
                'id' => $this->donor->id,
                'name' => $this->donor->name,
            ]),
            'active_claim' => ClaimResource::make($this->whenLoaded('activeClaim')),
        ];
    }
}
