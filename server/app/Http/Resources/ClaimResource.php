<?php

namespace App\Http\Resources;

use App\Models\Claim;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Claim */
class ClaimResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'donation_id' => $this->donation_id,
            'volunteer_id' => $this->volunteer_id,
            'status' => $this->status->value,
            'notes' => $this->notes,
            'picked_up_at' => $this->picked_up_at?->toISOString(),
            'delivered_at' => $this->delivered_at?->toISOString(),
            'cancelled_at' => $this->cancelled_at?->toISOString(),
            'cancel_reason' => $this->cancel_reason?->value,
            'pickup_deadline' => $this->pickupDeadline()?->toISOString(),
            'created_at' => $this->created_at?->toISOString(),
            'donation' => DonationResource::make($this->whenLoaded('donation')),
            'volunteer' => $this->whenLoaded('volunteer', fn() => [
                'id' => $this->volunteer->id,
                'name' => $this->volunteer->name,
            ]),
        ];
    }
}