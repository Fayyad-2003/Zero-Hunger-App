<?php

namespace App\Models;

use App\Enums\ClaimStatus;
use App\Enums\DonationStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'title',
    'description',
    'quantity_kg',
    'pickup_address',
    'latitude',
    'longitude',
    'expires_at',
])]
class Donation extends Model
{
    /** Mirrors the column default, so a new model knows its status before refresh(). */
    protected $attributes = [
        'status' => 'available',
    ];

    public function donor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'donor_id');
    }

    public function claims(): HasMany
    {
        return $this->hasMany(Claim::class);
    }

    public function activeClaim(): HasOne
    {
        return $this->hasOne(Claim::class)->ofMany(
            ['id' => 'max'],
            fn($query) => $query->whereIn('status', ClaimStatus::open()),
        );
    }

    protected function casts(): array
    {
        return [
            'quantity_kg' => 'decimal:2',
            'latitude' => 'decimal:6',
            'longitude' => 'decimal:6',
            'expires_at' => 'datetime',
            'status' => DonationStatus::class,
        ];
    }
}