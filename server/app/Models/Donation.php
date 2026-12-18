<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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
    public function donor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'donor_id');
    }

    protected function casts(): array
    {
        return [
            'quantity_kg' => 'decimal:2',
            'latitude' => 'decimal:6',
            'longitude' => 'decimal:6',
            'expires_at' => 'datetime',
        ];
    }
}
