<?php

namespace App\Models;

use App\Enums\ClaimCancelReason;
use App\Enums\ClaimStatus;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Hidden(['pickup_code'])]
class Claim extends Model
{
    protected $attributes = [
        'status' => 'active',
    ];

    public function donation(): BelongsTo
    {
        return $this->belongsTo(Donation::class);
    }

    public function volunteer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'volunteer_id');
    }

    public static function pickupWindowMinutes(): int
    {
        return max(1, (int) config('claims.pickup_window_minutes'));
    }

    /** When an active claim will be released if not picked up. */
    public function pickupDeadline(): ?CarbonInterface
    {
        if ($this->status !== ClaimStatus::Active || $this->created_at === null) {
            return null;
        }

        return $this->created_at->copy()->addMinutes(self::pickupWindowMinutes());
    }

    protected function casts(): array
    {
        return [
            'status' => ClaimStatus::class,
            'cancel_reason' => ClaimCancelReason::class,
            'pickup_code' => 'encrypted',
            'picked_up_at' => 'datetime',
            'delivered_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }
}
